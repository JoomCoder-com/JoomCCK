<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Api;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Access\Policy;
use JoomCoder\Component\Joomcck\Administrator\Files\Pictures;
use JoomCoder\Component\Joomcck\Administrator\Form\SchemaBuilder;
use JoomCoder\Component\Joomcck\Administrator\Structure\Names;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use JoomCoder\Component\Joomcck\Administrator\Structure\Transaction;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormFactoryInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\Table\Table;
use Joomla\CMS\User\User;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\DI\Container;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** What the actions share: forms from XML, validated saving, unique aliases. */
abstract class Actions
{
    /** Fields that hold one plain value; a list sent for one of them is refused. */
    private const PLAIN = ['text', 'textarea', 'number', 'email', 'url', 'list', 'radio', 'accesslevel', 'media', 'contentlanguage'];

    protected readonly DatabaseInterface $db;

    public function __construct(protected readonly Container $container)
    {
        $this->db = $container->get(DatabaseInterface::class);
    }

    protected function structure(): StructureRepository
    {
        return $this->container->get(StructureRepository::class);
    }

    protected function table(string $name): Table
    {
        return $this->container->get(MVCFactoryInterface::class)->createTable($name, 'Administrator');
    }

    protected function form(string $name): Form
    {
        $form = $this->container->get(FormFactoryInterface::class)
            ->createForm('com_joomcck.' . $name, ['control' => 'jform']);
        $form->loadFile(JPATH_ADMINISTRATOR . '/components/com_joomcck/forms/' . $name . '.xml');

        return $form;
    }

    protected function schema(Form $form, array $data): array
    {
        $form->bind($data);

        return $this->container->get(SchemaBuilder::class)->describe($form);
    }

    protected function validated(Form $form, array $input): array
    {
        $registry = new Registry($input);

        foreach ($form->getFieldset() as $field) {
            $path = ($field->group ? $field->group . '.' : '') . $field->fieldname;

            if (!$field->multiple && !\is_scalar($registry->get($path) ?? '') && \in_array(strtolower($field->type), self::PLAIN, true)) {
                throw new ApiError(422, Text::sprintf('JLIB_FORM_VALIDATE_FIELD_INVALID', Text::_((string) $field->getAttribute('label'))));
            }
        }

        $data = $form->filter($input);

        if (!$form->validate($data)) {
            $messages = array_map(
                static fn ($error) => $error instanceof \Throwable ? $error->getMessage() : (string) $error,
                $form->getErrors()
            );

            throw new ApiError(422, $messages[0] ?? '', $messages);
        }

        return $data;
    }

    /**
     * You can only give access you have yourself, and only change a level you are in: otherwise someone
     * who builds Apps could open a field that was closed to them.
     *
     * @param array<string, mixed> $old
     * @param array<string, mixed> $new
     */
    protected function guardLevels(array $old, array $new, User $user): void
    {
        $policy = $this->container->get(Policy::class);

        // Every setting with a view level is named like this, also those of field types: access, access_view, submit_access.
        foreach (preg_grep('/^access(_|$)|_access$/', array_map('strval', array_keys($new + $old))) as $name) {
            $before = isset($old[$name]) ? (int) $old[$name] : null;
            $after  = isset($new[$name]) ? (int) $new[$name] : $before;

            if ($after === $before) {
                continue;
            }

            // Level 0 is "nobody", and -1 the author of a record: closing something gives no access away.
            if (($after > 0 && !$policy->inLevel($user, $after)) || ($before !== null && !$policy->inLevel($user, $before))) {
                throw new ApiError(403, Text::_('COM_JOOMCCK_ERROR_LEVEL'));
            }
        }
    }

    protected function addOption(\SimpleXMLElement $field, string $value, string $label): void
    {
        $option    = $field->addChild('option');
        $option[0] = $label;
        $option->addAttribute('value', $value);
    }

    /**
     * The orders a list can have: those of every record, and the sortable fields of these types.
     *
     * @param int[] $typeIds
     */
    protected function addSorts(\SimpleXMLElement $sort, array $typeIds): void
    {
        foreach (['newest', 'oldest', 'title', 'rating'] as $name) {
            $this->addOption($sort, $name, Text::_('COM_JOOMCCK_SORT_' . strtoupper($name)));
        }

        $known = [];

        foreach ($typeIds as $typeId) {
            foreach ($this->structure()->fieldsOf($typeId) as $field) {
                if ($field->sortable && $field->state === 1 && !isset($known[$field->name])) {
                    $known[$field->name] = true;
                    $this->addOption($sort, $field->name . '.asc', Text::sprintf('COM_JOOMCCK_SORT_ASC', $field->label));
                    $this->addOption($sort, $field->name . '.desc', Text::sprintf('COM_JOOMCCK_SORT_DESC', $field->label));
                }
            }
        }
    }

    /** @return int[] The Apps in which this person looks after comments and ratings */
    protected function moderatedApps(User $user): array
    {
        return $this->container->get(Policy::class)->appsFor($user, Ability::Moderate);
    }

    /** All or nothing, also when one action uses another. */
    protected function transaction(callable $work): mixed
    {
        try {
            return Transaction::run($this->db, $work);
        } catch (\Throwable $error) {
            $this->structure()->reset();

            throw $error;
        }
    }

    protected function store(Table $table, array $data, User $user): int
    {
        $now  = Factory::getDate()->toSql();
        $data = ['modified' => $now, 'modified_by' => (int) $user->id] + $data;

        if (isset($data['params']) && \is_array($data['params'])) {
            $data['params'] = json_encode($data['params'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }

        if (!(int) $table->id) {
            $data += ['created' => $now, 'created_by' => (int) $user->id];
        }

        $closes = false;

        foreach (['state', 'access', 'access_view'] as $name) {
            $closes = $closes || ((int) $table->id > 0 && isset($data[$name]) && (int) $data[$name] !== (int) $table->$name);
        }

        if (!$table->bind($data) || !$table->check() || !$table->store()) {
            throw new \RuntimeException('Could not save');
        }

        $this->structure()->reset();

        if ($closes) {
            $this->withdrawPictures();
        }

        return (int) $table->id;
    }

    /**
     * After fewer people can see something, no public copy of a picture may stay. They come back by themselves for
     * the ones that are still public.
     */
    protected function withdrawPictures(): void
    {
        $this->container->get(Pictures::class)->clear(true);
    }

    /** The columns of a row, name => value. */
    protected function columns(Table $row): array
    {
        return array_intersect_key(get_object_vars($row), $row->getFields());
    }

    /** The row with this id, a new one for id 0, or a 404. */
    protected function row(string $table, int $id): Table
    {
        $row = $this->table($table);

        if ($id > 0 && !$row->load($id)) {
            throw new ApiError(404, Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'));
        }

        return $row;
    }

    /** A free alias made from the wanted one, or from the title. */
    protected function alias(string $table, string $wanted, string $title, int $id): string
    {
        return Names::alias($wanted, $title, fn (string $alias) => $this->taken($table, $alias, $id));
    }

    private function taken(string $table, string $alias, int $id): bool
    {
        $query = $this->db->createQuery()
            ->select('COUNT(*)')
            ->from($this->db->quoteName($table))
            ->where($this->db->quoteName('alias') . ' = :alias')
            ->where($this->db->quoteName('id') . ' <> :id')
            ->bind(':alias', $alias)
            ->bind(':id', $id, ParameterType::INTEGER);

        return (int) $this->db->setQuery($query)->loadResult() > 0;
    }
}

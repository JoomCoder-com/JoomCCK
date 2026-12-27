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
use JoomCoder\Component\Joomcck\Administrator\Form\SettingsForm;
use JoomCoder\Component\Joomcck\Administrator\Structure\Names;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use JoomCoder\Component\Joomcck\Administrator\Structure\Transaction;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\Table\Table;
use Joomla\CMS\User\User;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\DI\Container;

\defined('_JEXEC') or die;

/** What the actions share: checked settings, saving, unique aliases. */
abstract class Actions
{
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

    /**
     * The settings that were sent, checked. You can only give access you have yourself, and only change a level you are
     * in: otherwise someone who builds Apps could open a field that was closed to them.
     *
     * @param bool $isNew Nobody has decided anything about it yet
     */
    protected function checked(SettingsForm $form, array $sent, User $user, bool $isNew): array
    {
        $answers = $form->change($sent);
        $policy  = $this->container->get(Policy::class);
        $wrong   = $answers->errors();

        if ($wrong !== []) {
            throw ApiError::inForm(422, $wrong);
        }

        foreach ($form->levels() as $path) {
            $before = $isNew ? null : (int) $form->value($path);
            $after  = (int) $answers->get($path);

            // Level 0 is "nobody", and -1 the author of a record: closing something gives no access away.
            if ($after !== $before && (($after > 0 && !$policy->inLevel($user, $after)) || ($before > 0 && !$policy->inLevel($user, $before)))) {
                $wrong[$path] = [Text::_('COM_JOOMCCK_ERROR_LEVEL')];
            }
        }

        if ($wrong !== []) {
            throw ApiError::inForm(403, $wrong);
        }

        return $answers->all();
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
        $policy = $this->container->get(Policy::class);

        // What everybody can see afterwards needs nothing: pages that are open or cached keep their pictures.
        foreach (['state', 'access', 'access_view'] as $name) {
            $closes = $closes || ((int) $table->id > 0 && isset($data[$name]) && (int) $data[$name] !== (int) $table->$name
                && !($name === 'state' ? (int) $data[$name] === 1 : $policy->inLevel(new User(), (int) $data[$name])));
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

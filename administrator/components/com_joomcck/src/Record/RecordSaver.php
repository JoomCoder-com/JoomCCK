<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Access\AccessDenied;
use JoomCoder\Component\Joomcck\Administrator\Access\Policy;
use JoomCoder\Component\Joomcck\Administrator\Fields\FieldRegistry;
use JoomCoder\Component\Joomcck\Administrator\Fields\FileField;
use JoomCoder\Component\Joomcck\Administrator\Files\RecordFiles;
use JoomCoder\Component\Joomcck\Administrator\Form\Answers;
use JoomCoder\Component\Joomcck\Administrator\Form\Form;
use JoomCoder\Component\Joomcck\Administrator\Form\SpamCheck;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Transaction;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use JoomCoder\Component\Joomcck\Administrator\Structure\TypeDefinition;
use Joomla\CMS\Application\ApplicationHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\User\User;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** The only way to write records. Checks the permission, the form and the values, then saves all or nothing. */
final class RecordSaver
{
    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly MVCFactoryInterface $mvc,
        private readonly StructureRepository $structure,
        private readonly FieldRegistry $registry,
        private readonly RecordFormBuilder $forms,
        private readonly FormChoice $formChoice,
        private readonly CategoryChoice $categories,
        private readonly TagChoice $tagChoice,
        private readonly TagStore $tags,
        private readonly RecordFiles $files,
        private readonly Policy $policy
    ) {
    }

    /**
     * @param array<string, mixed> $input  What was sent, as it came: title, categories, tags, fields and so on
     * @param string               $wanted The alias of the form that was used, when it is not the usual one. Only what
     *                                     this form asks for is saved; the rest stays as it is
     *
     * @throws InvalidRecord With everything that is wrong, by the path of the input
     */
    public function save(AppDefinition $app, TypeDefinition $type, ?Record $record, array $input, User $user, string $wanted = ''): int
    {
        [$form, $data, $chosen, $tags, $values] = $this->read($app, $type, $record, $input, $user, $wanted);

        // Last, because an answer often counts only once.
        if ($data->errors() === [] && $form->input('captcha') && !SpamCheck::passes((string) (\is_scalar($input['captcha'] ?? null) ? $input['captcha'] : ''))) {
            $data->refuse('captcha', Text::_('COM_JOOMCCK_ERROR_CAPTCHA'));
        }

        if ($data->errors() !== []) {
            throw new InvalidRecord($data->errors());
        }

        $row = $this->rowOf($app, $type, $record, $form, $data, $chosen, $user);
        $id  = Transaction::run($this->db, function () use ($record, $row, $values, $chosen, $tags, $data, $user): int {
            // The lock has to be the first query: from the first one on, MySQL shows this transaction the
            // data as it was then, and making a table object already runs a query.
            if ($record !== null) {
                $row['version'] = $this->lockVersion($record->id, (int) $data->get('version')) + 1;
            }

            $table = $this->mvc->createTable('Record', 'Administrator');

            if ($record !== null) {
                $table->load($record->id);
            }

            if (!$table->bind($row) || !$table->check() || !$table->store()) {
                throw new \RuntimeException('The record could not be saved.');
            }

            $stored = $record !== null ? $this->storedSlots($record->id) : [];

            foreach ($values as [$field, $list]) {
                $this->storeValues((int) $table->id, $field, $list, $stored[$field->id] ?? []);

                if ($this->registry->get($field->fieldType) instanceof FileField) {
                    $this->files->attach((int) $table->id, $field->id, $list);
                }
            }

            $this->storeCategories((int) $table->id, $chosen);

            if ($tags !== null) {
                $this->tags->put((int) $table->id, $this->tagChoice->ids($tags, $user), (int) $user->id);
            }

            return (int) $table->id;
        });

        $this->files->tidy($id);

        return $id;
    }

    /**
     * What the record would be after save(), as this person would see it. Nothing is stored, and mistakes do not
     * matter: what is wrong is left out.
     *
     * @param array<string, mixed> $input
     */
    public function preview(AppDefinition $app, TypeDefinition $type, ?Record $record, array $input, User $user, string $wanted = ''): Preview
    {
        [$form, $data, $chosen, $tags, $values] = $this->read($app, $type, $record, $input, $user, $wanted);

        $row   = $this->rowOf($app, $type, $record, $form, $data, $chosen, $user);
        $open  = $this->policy->viewableCategories($user, $app);
        $seen  = $record->values ?? [];
        $wrong = [];

        foreach ($values as [$field, $list]) {
            $seen[$field->name] = $list;
        }

        foreach ($form->inputs as $path => $question) {
            if ($data->isRefused($path)) {
                $wrong[] = $question->labelText();
                unset($seen[preg_replace('/^fields\./', '', $path)]);
            }
        }

        foreach ($this->structure->fieldsOf($type->id) as $field) {
            if (!$this->policy->canViewField($user, $field)) {
                unset($seen[$field->name]);
            }
        }

        $shown = $tags === null ? $record->tags ?? [] : array_map(static fn (Tag|string $tag) => \is_string($tag) ? new Tag(0, $tag) : $tag, $tags);

        return new Preview(new Record(
            id: $record->id ?? 0,
            appId: $app->id,
            typeId: $type->id,
            title: $row['title'],
            alias: $row['alias'],
            state: $row['state'] ?? $record->state,
            featured: (bool) ($row['featured'] ?? $record->featured ?? false),
            access: $row['access'] ?? $record->access,
            created: $record->created ?? $row['created'],
            createdBy: $record->createdBy ?? $row['created_by'],
            modified: $row['modified'],
            publishUp: $record?->publishUp,
            publishDown: $record?->publishDown,
            metadesc: $record->metadesc ?? '',
            values: $seen,
            version: $record->version ?? 0,
            categoryIds: array_values(array_filter($chosen ?? $record->categoryIds ?? [], static fn (int $id) => $open->get($id) !== null)),
            tags: $this->policy->canViewTags($user, $type) ? array_values($shown) : [],
            stars: $record->stars ?? 0,
            votes: $record->votes ?? 0
        ), $wrong);
    }

    /**
     * Checks the permission and all answers. What is wrong is in the answers.
     *
     * @param array<string, mixed> $input
     *
     * @return array{Form, Answers, int[]|null, array<Tag|string>|null, array<int, array{FieldDefinition, string[]}>}
     *         The form, the answers, the categories, the tags when the form asks for them, and the values of the fields
     */
    private function read(AppDefinition $app, TypeDefinition $type, ?Record $record, array $input, User $user, string $wanted): array
    {
        if ($record !== null && $record->typeId !== $type->id) {
            throw new AccessDenied();
        }

        $this->policy->demand($user, $record ? Ability::EditRecord : Ability::CreateRecord, $app, $type, $record);

        $form    = $this->forms->build($app, $type, $this->formChoice->of($app, $type, $record === null, $user, $wanted), $record, $user);
        $data    = $form->read($input);
        $isAsked = self::isAsked($form, $data, $record);
        $chosen  = $this->orRefuse($data, fn () => $this->categories->check(
            $app,
            $type,
            $record,
            $data->get('categories'),
            $user,
            $isAsked('categories') && $form->input('categories')->is !== 'hidden'
        ));
        $tags    = $isAsked('tags') ? $this->orRefuse($data, fn () => $this->tagChoice->check($app, $type, $data->get('tags'), $record->tags ?? [], $user)) : null;
        $values  = $this->checkedValues($app, $type, $record, $form, $data, $user);

        if ($data->get('title') === '' && !$data->isRefused('title')) {
            $data->refuse('title', $form->input('title')->requiredText());
        }

        return [$form, $data, $chosen, $tags, $values];
    }

    /** What is locked stays in a record that exists. A new one gets what the form says. */
    private static function isAsked(Form $form, Answers $data, ?Record $record): \Closure
    {
        return static fn (string $path): bool => $form->input($path) !== null && !$data->isSkipped($path) && ($record === null || !$data->isKept($path));
    }

    /**
     * What is written into the row of the record.
     *
     * @param int[]|null $chosen The categories
     *
     * @return array<string, mixed>
     */
    private function rowOf(AppDefinition $app, TypeDefinition $type, ?Record $record, Form $form, Answers $data, ?array $chosen, User $user): array
    {
        $isAsked = self::isAsked($form, $data, $record);

        $now = Factory::getDate()->toSql();
        $row = [
            'title'       => $data->get('title'),
            'modified'    => $now,
            'modified_by' => (int) $user->id,
        ];
        $row['alias'] = $this->alias($row['title']);

        if ($record === null) {
            $row['access'] = $this->accessOfNew($app, $type, $chosen[0] ?? 0);
        }

        if ($isAsked('featured')) {
            $row['featured'] = (int) $data->get('featured');
        }

        if ($isAsked('access')) {
            $row['access'] = (int) $data->get('access');

            // You can only give a view level you have yourself.
            if ($row['access'] !== $record?->access && !$this->policy->inLevel($user, $row['access'])) {
                throw new AccessDenied();
            }
        }

        // Who may publish decides, and what they save is published when the form does not ask.
        if ($isAsked('state')) {
            $row['state'] = (int) $data->get('state');
        } elseif ($this->policy->can($user, Ability::ChangeState, $app)) {
            $row += $record === null ? ['state' => 1] : [];
        } elseif ($record === null) {
            $row['state'] = (int) $type->params->get('autopublish', 0) === 1 ? 1 : 0;
        } elseif ((int) $type->params->get('review_edits', 1) === 1) {
            $row['state'] = 0;
        }

        if ($record === null) {
            $row += ['app_id' => $app->id, 'type_id' => $type->id, 'created' => $now, 'created_by' => (int) $user->id];
        }

        return $row;
    }

    /** Publish (1), unpublish (0), archive (2) or trash (-2). */
    public function setState(AppDefinition $app, Record $record, int $state, User $user): void
    {
        if (!\in_array($state, [1, 0, 2, -2], true)) {
            throw new \InvalidArgumentException('Unknown state', 400);
        }

        $this->policy->demand($user, $state === -2 ? Ability::DeleteRecord : Ability::ChangeState, $app, null, $record);

        $id    = $record->id;
        $query = $this->db->createQuery()
            ->update($this->db->quoteName('#__joomcck_records'))
            ->set($this->db->quoteName('state') . ' = :state')
            ->where($this->db->quoteName('id') . ' = :id')
            ->bind(':state', $state, ParameterType::INTEGER)
            ->bind(':id', $id, ParameterType::INTEGER);
        $this->db->setQuery($query)->execute();
        $this->files->tidy($id);
    }

    /**
     * Adds tags to a record on its own page, or takes some away.
     *
     * @param mixed $add    Titles
     * @param int[] $remove Tag ids
     */
    public function changeTags(AppDefinition $app, Record $record, mixed $add, array $remove, User $user): void
    {
        $this->policy->demand($user, Ability::TagRecord, $app, null, $record);

        $type   = $this->structure->type($record->typeId);
        $remove = array_map('intval', $remove);

        foreach ($record->tags as $tag) {
            if (\in_array($tag->id, $remove, true) && !$this->policy->canRemoveTag($user, $app, $record, $tag)) {
                throw new AccessDenied();
            }
        }

        $chosen = $this->tagChoice->check($app, $type, $add, $record->tags, $user);

        Transaction::run($this->db, function () use ($type, $record, $chosen, $remove, $user): void {
            $version = $this->lockVersion($record->id, 0);
            $had     = array_keys($this->tags->idsOf($record->id));
            $ids     = array_values(array_unique([...array_diff($had, $remove), ...$this->tagChoice->ids($chosen, $user)]));

            if ($ids === $had) {
                return;
            }

            $this->tagChoice->demandRoom($type, \count($ids), \count($had));
            $this->tags->put($record->id, $ids, (int) $user->id);
            // Whoever has the form open now has to look again: it still holds the old tags.
            $row = (object) ['id' => $record->id, 'version' => $version + 1];
            $this->db->updateObject('#__joomcck_records', $row, 'id');
        });
    }

    /** @return array<int, array{FieldDefinition, string[]}> Only fields this person may edit and the form asks for; the rest stays as it is. */
    private function checkedValues(AppDefinition $app, TypeDefinition $type, ?Record $record, Form $form, Answers $data, User $user): array
    {
        $checked = [];

        foreach ($this->forms->editableFields($type, $user, $record === null) as $field) {
            $path  = 'fields.' . $field->name;
            $input = $form->input($path);

            if ($input === null || ($record !== null && $data->isKept($path))) {
                continue;
            }

            $plugin = $this->registry->get($field->fieldType);
            $values = $plugin->normalise($data->get($path), $field);

            if ($plugin instanceof FileField) {
                [$values, $wrong] = $this->files->check($plugin, $field, $values, $record, $app, $user);

                if ($wrong !== []) {
                    $data->refuse($path, ...$wrong);
                }
            }

            if ($data->isRefused($path)) {
                continue;
            }

            // The rules saw what was typed. What is left of it can still be nothing, or not fit.
            $error = match (true) {
                $values !== []                                         => $plugin->validate($values, $field),
                $input->isRequired($data) && !$data->isSkipped($path) && !$data->isKept($path) => $input->requiredText(),
                default                                                => null,
            };

            if ($error !== null) {
                $data->refuse($path, $error);
            }

            $checked[] = [$field, $values];
        }

        return $checked;
    }

    /** Runs a check, and keeps what it says with everything else that is wrong. */
    private function orRefuse(Answers $data, callable $check): ?array
    {
        try {
            return $check();
        } catch (InvalidRecord $error) {
            foreach ($error->errors as $path => $texts) {
                if (!$data->isRefused($path)) {
                    $data->refuse($path, ...$texts);
                }
            }

            return null;
        }
    }

    /** A category can pass its view level on to the records that are added to it. */
    private function accessOfNew(AppDefinition $app, TypeDefinition $type, int $categoryId): int
    {
        $category = $this->structure->categories($app->id)->get($categoryId);

        return $category !== null && (int) $category->setting('inherit_access', 0) === 1
            ? $category->access
            : (int) $type->params->get('default_access', 1);
    }

    /** @param int[] $ids The main category first */
    private function storeCategories(int $recordId, array $ids): void
    {
        $name  = $this->db->quoteName('#__joomcck_record_categories');
        $links = [];

        foreach (array_values($ids) as $ordering => $id) {
            $links[] = '(' . $recordId . ',' . (int) $id . ',' . $ordering . ')';
        }

        $gone = $this->db->createQuery()->delete($name)->where($this->db->quoteName('record_id') . ' = ' . $recordId);

        if ($links !== []) {
            $gone->where($this->db->quoteName('category_id') . ' NOT IN (' . implode(',', array_map('intval', $ids)) . ')');
        }

        $this->db->setQuery($gone)->execute();

        if ($links !== []) {
            $this->db->setQuery('REPLACE INTO ' . $name . ' (' . implode(',', $this->db->quoteName(['record_id', 'category_id', 'ordering']))
                . ') VALUES ' . implode(',', $links))->execute();
        }
    }

    /**
     * Holds the record until the end of the transaction, so two people cannot save it at the same moment.
     * Someone who opened the form before the last change has to look again instead of undoing it unseen.
     *
     * @param int $seen The version the form was made from, 0 when the caller does not say
     */
    private function lockVersion(int $id, int $seen): int
    {
        $query = $this->db->createQuery()
            ->select($this->db->quoteName('version'))
            ->from($this->db->quoteName('#__joomcck_records'))
            ->where($this->db->quoteName('id') . ' = ' . $id);
        $version = (int) $this->db->setQuery($query . ' FOR UPDATE')->loadResult();

        if ($seen > 0 && $seen !== $version) {
            throw new InvalidRecord(['version' => Text::_('COM_JOOMCCK_ERROR_CHANGED')]);
        }

        return $version;
    }

    /** @return array<int, array<int, int>> Field id => [position => row id] */
    private function storedSlots(int $recordId): array
    {
        $query = $this->db->createQuery()
            ->select($this->db->quoteName(['id', 'field_id', 'ordering']))
            ->from($this->db->quoteName('#__joomcck_values'))
            ->where($this->db->quoteName('record_id') . ' = ' . $recordId);
        $slots = [];

        foreach ($this->db->setQuery($query)->loadObjectList() ?: [] as $row) {
            $slots[(int) $row->field_id][(int) $row->ordering] = (int) $row->id;
        }

        return $slots;
    }

    /**
     * Changes rows by their id only. Deleting "all values of this field" first would lock the space next to
     * them, and two people saving different records at once would block each other.
     *
     * @param string[]        $values
     * @param array<int, int> $slots Position => row id of what is stored now
     */
    private function storeValues(int $recordId, FieldDefinition $field, array $values, array $slots): void
    {
        $plugin = $this->registry->get($field->fieldType);

        foreach (array_values($values) as $ordering => $value) {
            $row = ValueRow::make($plugin, $recordId, $field->id, $ordering, $value);

            if (isset($slots[$ordering])) {
                $row->id = $slots[$ordering];
                $this->db->updateObject('#__joomcck_values', $row, 'id', true);
                unset($slots[$ordering]);
            } else {
                $this->db->insertObject('#__joomcck_values', $row);
            }
        }

        if ($slots !== []) {
            $this->db->setQuery(
                $this->db->createQuery()
                    ->delete($this->db->quoteName('#__joomcck_values'))
                    ->where($this->db->quoteName('id') . ' IN (' . implode(',', $slots) . ')')
            )->execute();
        }
    }

    private function alias(string $title): string
    {
        $alias = mb_substr(ApplicationHelper::stringURLSafe($title), 0, 191);

        return trim($alias, '-') !== '' ? $alias : Factory::getDate()->format('Y-m-d-H-i-s');
    }
}

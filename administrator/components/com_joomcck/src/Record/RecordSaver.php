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
use JoomCoder\Component\Joomcck\Administrator\Activity\Announcer;
use JoomCoder\Component\Joomcck\Administrator\Activity\Happening;
use JoomCoder\Component\Joomcck\Administrator\Activity\Milestones;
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
        private readonly Policy $policy,
        private readonly RecordDetails $details,
        private readonly TitleRules $titles,
        private readonly Announcer $announcer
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
        $form                            = $this->formOf($app, $type, $record, $user, $wanted);
        [$data, $chosen, $tags, $values] = $this->read($form, $app, $type, $record, $input, $user);

        // Last, because an answer often counts only once.
        if ($data->errors() === [] && $form->input('captcha') && !SpamCheck::passes((string) (\is_scalar($input['captcha'] ?? null) ? $input['captcha'] : ''))) {
            $data->refuse('captcha', Text::_('COM_JOOMCCK_ERROR_CAPTCHA'));
        }

        if ($data->errors() !== []) {
            throw new InvalidRecord($data->errors());
        }

        return $this->store($record, $this->rowOf($app, $type, $record, $form, $data, $chosen, $user), $values, $chosen, $tags, (int) $data->get('version'), $user);
    }

    /**
     * Makes a new record of the form of another one, with files of its own. For the rest it is like any new record:
     * the form and the rules for those count, and what this person may not fill in there is not copied.
     *
     * @param array<string, mixed> $input
     *
     * @throws InvalidRecord
     */
    public function copy(AppDefinition $app, TypeDefinition $type, Record $record, array $input, User $user, string $wanted = ''): int
    {
        // Files are copied before the record is saved, so both are asked here.
        $this->policy->demand($user, Ability::EditRecord, $app, $type, $record);
        $this->policy->demand($user, Ability::CreateRecord, $app, $type);

        // Two records with one name are hard to tell apart, and an address is for one of them.
        $input['alias'] = '';

        if (($input['title'] ?? null) === $record->title) {
            $input['title'] = $this->titles->next($type, $record->title);
        }

        $made = [];

        try {
            foreach ($this->forms->editableFields($type, $user, true) as $field) {
                $plugin = $this->registry->get($field->fieldType);
                $rows   = $input['fields'][$field->name] ?? null;

                if ($plugin instanceof FileField && \is_array($rows)) {
                    $may                                     = $this->policy->inLevel($user, $plugin->accessTo('file', $field));
                    [$input['fields'][$field->name], $files] = $this->files->copied($rows, $field->id, $record, $user, $may);
                    $made                                    = [...$made, ...$files];
                }
            }

            return $this->save($app, $type, null, $input, $user, $this->formChoice->again($app, $type, true, $user, $wanted));
        } catch (\Throwable $error) {
            $this->files->forget($made);

            throw $error;
        }
    }

    /**
     * Changes the answer to one question of a record that exists. All rules of its form count, and everything else
     * stays as it is stored, also what would not be taken any more today.
     *
     * @param array<string, mixed> $input The answer, at its path, and the version it was made from
     *
     * @return bool Whether something is different now
     */
    public function change(AppDefinition $app, TypeDefinition $type, Record $record, string $path, array $input, User $user): bool
    {
        $form = $this->formOf($app, $type, $record, $user);
        $this->alone($form, $app, $type, $path, $user);

        $sent = new Answers($form->values());
        $sent->set($path, Answers::dig($input, $path));
        $sent->set('version', Answers::dig($input, 'version'));

        // Once as it is, and once with the change: the difference is what comes of it.
        [$had, $hadCategories, $hadTags, $hadValues] = $this->read($form, $app, $type, $record, $form->values(), $user);
        [$data, $categories, $tags, $values]         = $this->read($form, $app, $type, $record, $sent->all(), $user);

        // Without it nobody knows what the answer was made from, and a broken message would empty it.
        if ((int) $data->get('version') < 1) {
            throw new InvalidRecord(['version' => Text::_('COM_JOOMCCK_ERROR_CHANGED')]);
        }

        $isAbout = static fn (string $at): bool => $at === $path || str_starts_with($at, $path . '.');
        $wrong   = array_filter(
            $data->errors(),
            static fn (array $texts, string $at) => $isAbout($at) || $texts !== ($had->errors()[$at] ?? null),
            ARRAY_FILTER_USE_BOTH
        );
        $before  = [];

        foreach ($hadValues as [$field, $list]) {
            $before[$field->id] = $list;
        }

        $values = array_filter($values, static fn (array $one) => !$data->isRefused('fields.' . $one[0]->name) && $one[1] !== ($before[$one[0]->id] ?? null));

        // Nobody sees the other questions here, so nobody would know that their answers are gone.
        foreach ($values as [$field, $list]) {
            if ($list === [] && !$isAbout('fields.' . $field->name)) {
                $lost[] = $form->input('fields.' . $field->name)->labelText();
            }
        }

        if (isset($lost)) {
            $wrong[$path][] = Text::sprintf('COM_JOOMCCK_CHANGE_LOSES', implode(', ', $lost));
        }

        if ($wrong !== []) {
            throw new InvalidRecord($wrong);
        }

        $row  = $this->rowOf($app, $type, $record, $form, $data, $categories, $user);
        $was  = $this->rowOf($app, $type, $record, $form, $had, $hadCategories, $user);
        $new  = array_diff_assoc(array_intersect_key($row, array_flip(['title', 'featured', 'access', 'state'])), array_diff_key($was, ['params' => 0]));
        $kept = $categories === $hadCategories ? null : $categories;
        $tags = $tags == $hadTags ? null : $tags;

        if ($new === [] && $values === [] && $kept === null && $tags === null) {
            return false;
        }

        // The state is no answer when the form does not ask for it: then it says that somebody has to approve the change.
        $new += isset($new['title']) ? ['alias' => $row['alias']] : [];
        $new += self::isAsked($form, $data, $record)('state') ? [] : array_intersect_key($row, ['state' => 0]);
        $new += ['modified' => $row['modified'], 'modified_by' => $row['modified_by']];
        $this->store($record, $new, $values, $kept, $tags, (int) $data->get('version'), $user);

        return true;
    }

    /** One question of a record, as a form of its own. */
    public function question(AppDefinition $app, TypeDefinition $type, Record $record, string $path, User $user): Form
    {
        return $this->alone($this->formOf($app, $type, $record, $user), $app, $type, $path, $user);
    }

    private function alone(Form $form, AppDefinition $app, TypeDefinition $type, string $path, User $user): Form
    {
        $single = $this->forms->single($type, $this->formChoice->of($app, $type, false, $user, ''), $user);

        return (isset($single[$path]) ? $form->alone($path) : null) ?? throw new AccessDenied();
    }

    /** Does somebody have to approve what this person changes? */
    public function needsApproval(AppDefinition $app, TypeDefinition $type, User $user): bool
    {
        return !$this->policy->can($user, Ability::ChangeState, $app) && (int) $type->params->get('review_edits', 1) === 1;
    }

    /**
     * Writes all of it, or nothing.
     *
     * @param array<string, mixed>                          $row    What changes in the row of the record
     * @param array<int, array{FieldDefinition, string[]}>  $values
     * @param int[]|null                                    $chosen The categories, or null to leave them
     * @param array<Tag|string>|null                        $tags   The same for the tags
     * @param int                                           $seen   The version the form was made from
     */
    private function store(?Record $record, array $row, array $values, ?array $chosen, ?array $tags, int $seen, User $user): int
    {
        [$id, $what] = Transaction::run($this->db, function () use ($record, $row, $values, $chosen, $tags, $seen, $user): array {
            // The lock has to be the first query: from the first one on, MySQL shows this transaction the
            // data as it was then, and making a table object already runs a query.
            $type = $this->structure->type($record->typeId ?? $row['type_id']);

            if (isset($row['title']) && $row['title'] !== $record?->title) {
                $this->titles->hold($type);
            }

            if ($record !== null) {
                $row['version'] = $this->lockVersion($record->id, $seen) + 1;
            }

            // Somebody else can have taken it since the form was checked.
            if (isset($row['title']) && !$this->titles->allows($type, $row['title'], $record)) {
                throw new InvalidRecord(['title' => Text::_('COM_JOOMCCK_ERROR_TITLE_TAKEN')]);
            }

            $table = $this->mvc->createTable('Record', 'Administrator');

            $had   = null;

            if ($record !== null) {
                $table->load($record->id);
                $had = (object) ['state' => $table->state, 'featured' => $table->featured, 'announced' => $table->announced];
            }

            if (isset($row['params'])) {
                $row['params'] = json_encode((object) array_filter($row['params'] + (array) json_decode((string) $table->params, true), static fn (mixed $one) => $one !== ''), JSON_THROW_ON_ERROR);
            }

            if (!$table->bind($row) || !$table->check()) {
                throw new \RuntimeException('The record could not be saved.');
            }

            $what = Milestones::reached($table, $had, true, !$this->policy->can($user, Ability::ChangeState, $this->structure->app((int) $table->app_id)));

            if (!$table->store()) {
                throw new \RuntimeException('The record could not be saved.');
            }

            $stored = $record !== null ? $this->storedSlots($record->id) : [];

            foreach ($values as [$field, $list]) {
                $this->storeValues((int) $table->id, $field, $list, $stored[$field->id] ?? []);

                if ($this->registry->get($field->fieldType) instanceof FileField) {
                    $this->files->attach((int) $table->id, $field->id, $list);
                }
            }

            if ($chosen !== null) {
                $this->storeCategories((int) $table->id, $chosen);
            }

            if ($tags !== null) {
                $this->tags->put((int) $table->id, $this->tagChoice->ids($tags, $user), (int) $user->id);
            }

            return [(int) $table->id, $what];
        });

        $this->files->tidy($id);
        $this->announcer->tell($what, $id, $user);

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
        $form                            = $this->formOf($app, $type, $record, $user, $wanted);
        [$data, $chosen, $tags, $values] = $this->read($form, $app, $type, $record, $input, $user);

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
            createdBy: $row['created_by'] ?? $record->createdBy,
            modified: $row['modified'],
            publishUp: \array_key_exists('publish_up', $row) ? $row['publish_up'] : $record?->publishUp,
            publishDown: \array_key_exists('publish_down', $row) ? $row['publish_down'] : $record?->publishDown,
            metadesc: $row['metadesc'] ?? $record->metadesc ?? '',
            values: $seen,
            version: $record->version ?? 0,
            categoryIds: array_values(array_filter($chosen ?? $record->categoryIds ?? [], static fn (int $id) => $open->get($id) !== null)),
            tags: $this->policy->canViewTags($user, $type) ? array_values($shown) : [],
            stars: $record->stars ?? 0,
            votes: $record->votes ?? 0,
            language: $row['language'] ?? $record->language
        ), $wrong);
    }

    /** The form this person has for the record, when they may use it. */
    private function formOf(AppDefinition $app, TypeDefinition $type, ?Record $record, User $user, string $wanted = ''): Form
    {
        if ($record !== null && $record->typeId !== $type->id) {
            throw new AccessDenied();
        }

        $this->policy->demand($user, $record ? Ability::EditRecord : Ability::CreateRecord, $app, $type, $record);

        return $this->forms->build($app, $type, $this->formChoice->of($app, $type, $record === null, $user, $wanted), $record, $user);
    }

    /**
     * Checks all answers. What is wrong is in them.
     *
     * @param array<string, mixed> $input
     *
     * @return array{Answers, int[]|null, array<Tag|string>|null, array<int, array{FieldDefinition, string[]}>}
     *         The answers, the categories, the tags when the form asks for them, and the values of the fields
     */
    private function read(Form $form, AppDefinition $app, TypeDefinition $type, ?Record $record, array $input, User $user): array
    {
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
        $this->details->check($data, $isAsked, $record);

        if ($data->get('title') === '' && !$data->isRefused('title')) {
            $data->refuse('title', $form->input('title')->requiredText());
        } elseif (!$data->isRefused('title') && !$this->titles->allows($type, (string) $data->get('title'), $record)) {
            $data->refuse('title', Text::_('COM_JOOMCCK_ERROR_TITLE_TAKEN'));
        }

        return [$data, $chosen, $tags, $values];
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
        $row += $this->details->row($app, $data, $isAsked, $record);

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
        } elseif ($this->needsApproval($app, $type, $user)) {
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

        $what = Transaction::run($this->db, function () use ($record, $state): array {
            $query = $this->db->createQuery()
                ->select($this->db->quoteName(['id', ...Milestones::COLUMNS]))
                ->from($this->db->quoteName('#__joomcck_records'))
                ->where($this->db->quoteName('id') . ' = ' . $record->id);
            $had = $this->db->setQuery($query . ' FOR UPDATE')->loadObject();
            $row = clone $had;

            $row->state = $state;
            $what       = Milestones::reached($row, $had, false, false);
            $this->db->updateObject('#__joomcck_records', $row, 'id', true);

            return $what;
        });
        $this->files->tidy($record->id);
        $this->announcer->tell($what, $record->id, $user);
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

        $new = Transaction::run($this->db, function () use ($type, $record, $chosen, $remove, $user): array {
            $version = $this->lockVersion($record->id, 0);
            $had     = array_keys($this->tags->idsOf($record->id));
            $ids     = array_values(array_unique([...array_diff($had, $remove), ...$this->tagChoice->ids($chosen, $user)]));

            if ($ids === $had) {
                return [];
            }

            $this->tagChoice->demandRoom($type, \count($ids), \count($had));
            $this->tags->put($record->id, $ids, (int) $user->id);
            // Whoever has the form open now has to look again: it still holds the old tags.
            $row = (object) ['id' => $record->id, 'version' => $version + 1];
            $this->db->updateObject('#__joomcck_records', $row, 'id');

            return array_values(array_diff($ids, $had));
        });

        if ($new !== []) {
            $this->announcer->tell([Happening::RecordTagged], $record->id, $user, more: ['tags' => $new]);
        }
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
}

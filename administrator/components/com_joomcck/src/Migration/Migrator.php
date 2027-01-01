<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Migration;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldRegistry;
use JoomCoder\Component\Joomcck\Administrator\Fields\FileField;
use JoomCoder\Component\Joomcck\Administrator\Files\FileStore;
use JoomCoder\Component\Joomcck\Administrator\Files\Pictures;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use JoomCoder\Component\Joomcck\Administrator\Structure\Transaction;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * Copies the data of JoomCCK 6 into the tables of version 7. The old tables are only read, all ids stay the
 * same, and it works in small pieces: when it is stopped, it goes on where it was.
 */
final class Migrator
{
    /** Old table => new table. In the new tables an id that exists in both would be somebody else's data. */
    private const COPIES = ['record' => 'records', 'fields' => 'fields', 'types' => 'types', 'sections' => 'apps', 'categories' => 'categories', 'files' => 'files', 'tags' => 'tags', 'comments' => 'comments'];

    /** Old table => the column that is 0 in the root of its tree, which is not copied. */
    private const TREES = ['categories' => 'section_id', 'comments' => 'record_id'];

    private readonly Version6 $source;

    private readonly Notes $notes;

    private readonly FieldConverter $converter;

    private readonly OldFiles $files;

    /** @var array<string, Step> In this order: permissions before the first record can be seen. */
    private readonly array $steps;

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly StructureRepository $structure,
        FieldRegistry $registry,
        private readonly MVCFactoryInterface $mvc,
        private readonly FileStore $store,
        Pictures $pictures
    ) {
        $this->source    = new Version6($db);
        $this->notes     = new Notes($db);
        $this->converter = new FieldConverter($registry);
        $this->files     = new OldFiles($db, $this->source, $store, $pictures);
        $this->steps     = [
            'structure'   => new StructureStep($db, $this->source, $this->converter, $this->notes),
            'permissions' => new PermissionStep($db, $mvc, $this->source, $this->notes),
            'categories'  => new CategoryStep($db, $this->source, $this->notes),
            'tags'        => new TagStep($db, $this->source),
            'files'       => new FileStep($this->source, $this->files),
            'records'     => new RecordStep($db, $this->source, $this->converter, $this->files, $this->notes),
            'comments'    => new CommentStep($db, $this->source, $this->files, $this->notes),
            'votes'       => new VoteStep($db, $this->source),
            'follows'     => new FollowStep($db, $this->source, $this->notes),
            'choices'     => new ChoiceStep($db, $this->source, $this->notes),
            'menu'        => new MenuStep($db, $this->source, $this->notes),
        ];
    }

    /** Is there data of version 6 on this site? */
    public function hasSource(): bool
    {
        return $this->source->exists();
    }

    /** "none", "ready", "blocked", "running" or "done". */
    public function state(): string
    {
        if (!$this->hasSource()) {
            return 'none';
        }

        $steps = $this->progress();

        if ($steps === []) {
            return $this->conflicts() === [] ? 'ready' : 'blocked';
        }

        return array_filter($steps, static fn (object $step) => $step->finished === null) === [] ? 'done' : 'running';
    }

    /** @return array<string, int> New table => how many of its ids version 6 uses too */
    public function conflicts(): array
    {
        $found = [];

        foreach ($this->copies() as $old => $new) {
            $query = $this->db->createQuery()
                ->select('COUNT(*)')
                ->from($this->db->quoteName('#__joomcck_' . $new, 'n'))
                ->join('INNER', $this->db->quoteName('#__js_res_' . $old, 'o'), $this->db->quoteName('o.id') . ' = ' . $this->db->quoteName('n.id'));

            if (isset(self::TREES[$old])) {
                $query->where($this->db->quoteName('o.' . self::TREES[$old]) . ' > 0');
            }

            $found[$new] = (int) $this->db->setQuery($query)->loadResult();
        }

        return array_filter($found);
    }

    /** What there is to copy, and what will happen to each kind of field. */
    public function preview(): array
    {
        $kinds = [];

        foreach ($this->source->all('fields') as $field) {
            $found = $this->converter->find((string) $field->field_type, Version6::part(Version6::params($field->params), 'params'));
            $key   = $field->field_type . '|' . ($found ? $found[0]->type() : '');

            $kinds[$key] ??= ['type' => (string) $field->field_type, 'becomes' => $found ? $found[0]->title() : null, 'fields' => 0];
            $kinds[$key]['fields']++;
        }

        ksort($kinds);

        return [
            'apps'       => $this->source->count('sections'),
            'categories' => \count($this->source->categories()),
            'types'      => $this->source->count('types'),
            'fields'     => $this->source->count('fields'),
            'records'    => $this->source->count('record'),
            'files'      => $this->source->count('files'),
            'tags'       => $this->source->count('tags'),
            'comments'   => $this->source->comments(),
            'follows'    => $this->steps['follows']->total(),
            'fieldTypes' => array_values($kinds),
        ];
    }

    /** @return array<string, object> Step name => how far it came; empty before the start */
    public function progress(): array
    {
        $rows = $this->db->setQuery(
            $this->db->createQuery()->select('*')->from($this->db->quoteName('#__joomcck_migration'))
        )->loadObjectList('step') ?: [];

        return array_filter(array_replace(array_fill_keys(array_keys($this->steps), null), array_intersect_key($rows, $this->steps)));
    }

    public function notes(): array
    {
        return $this->notes->texts();
    }

    /**
     * Works for about this many seconds, then returns. Call it again until state() is "done".
     */
    public function run(float $seconds): void
    {
        $this->alone(function () use ($seconds): void {
            $until = microtime(true) + $seconds;
            $this->start();

            foreach ($this->steps as $name => $step) {
                while (!$this->piece($name, $step)) {
                    if (microtime(true) >= $until) {
                        return;
                    }
                }
            }
        });
    }

    /**
     * Removes what was copied and what was added to it since, so the upgrade can start again. The tables of
     * version 6 are not touched.
     */
    public function undo(): void
    {
        $this->alone(fn () => $this->takeBack());
    }

    /** @return array<string, string> Old table => new table; very old sites have no table of files */
    private function copies(): array
    {
        return array_filter(self::COPIES, $this->source->has(...), ARRAY_FILTER_USE_KEY);
    }

    private function takeBack(): void
    {
        if ($this->progress() === []) {
            return;
        }

        foreach ($this->source->all('sections') as $section) {
            $table = $this->mvc->createTable('App', 'Administrator');
            $table->load((int) $section->id) && $table->delete((int) $section->id);
        }

        Transaction::run($this->db, function (): void {
            foreach ($this->notes->stored() as $note) {
                if ($note->code === 'menu' && preg_match('/\((\d+)\)$/', $note->item, $match)) {
                    $row = (object) ['id' => (int) $match[1], 'link' => json_decode($note->detail, true)[0]];
                    $this->db->updateObject('#__menu', $row, 'id');
                }
            }

            $this->store->dropAdded(
                'SELECT id FROM ' . $this->db->quoteName('#__joomcck_records')
                . ' WHERE app_id IN (SELECT id FROM ' . $this->db->quoteName('#__js_res_sections') . ')'
                . ' OR id IN (SELECT id FROM ' . $this->db->quoteName('#__js_res_record') . ')'
            );

            // The votes of comments only know their comment, so they go before it.
            foreach (['values', 'record_categories', 'record_tags', 'votes', 'files', 'comment_votes', 'comments'] as $table) {
                $this->db->setQuery(
                    'DELETE v FROM ' . $this->db->quoteName('#__joomcck_' . $table, 'v')
                    . ($table === 'comment_votes' ? ' INNER JOIN ' . $this->db->quoteName('#__joomcck_comments', 'c') . ' ON c.id = v.comment_id' : '')
                    . ' INNER JOIN ' . $this->db->quoteName('#__joomcck_records', 'r') . ' ON r.id = ' . ($table === 'comment_votes' ? 'c' : 'v') . '.record_id'
                    . ' WHERE r.app_id IN (SELECT id FROM ' . $this->db->quoteName('#__js_res_sections') . ')'
                    . ' OR r.id IN (SELECT id FROM ' . $this->db->quoteName('#__js_res_record') . ')'
                )->execute();
            }

            $this->remove('follows', 'app_id', 'sections');
            $this->remove('messages', 'app_id', 'sections');
            $this->remove('categories', 'app_id', 'sections');
            $this->remove('records', 'app_id', 'sections');
            $this->remove('fields', 'type_id', 'types');
            $this->remove('app_types', 'app_id', 'sections');
            $this->remove('app_types', 'type_id', 'types');
            $this->remove('arrangements', 'subject_id', 'types', " AND kind = 'form'");
            $this->remove('arrangements', 'subject_id', 'sections', " AND kind = 'filters'");

            // Trees are gone with their App or record: by number, something that was made here could be the old root.
            foreach (array_diff_key($this->copies(), self::TREES) as $old => $new) {
                $this->remove($new, 'id', $old);
            }

            foreach (['migration_notes', 'migration'] as $table) {
                $this->db->setQuery($this->db->createQuery()->delete($this->db->quoteName('#__joomcck_' . $table)))->execute();
            }
        });

        $this->files->removeAll();
        $this->structure->reset();
    }

    /** @return array<int, array{id: int, type: string, label: string, typeTitle: string, ready: bool}> Fields that wait for a field type */
    public function waiting(): array
    {
        $rows = $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName(['f.id', 'f.label', 'f.field_type', 'f.params', 't.title']))
                ->from($this->db->quoteName('#__joomcck_fields', 'f'))
                ->join('INNER', $this->db->quoteName('#__joomcck_types', 't'), $this->db->quoteName('t.id') . ' = ' . $this->db->quoteName('f.type_id'))
                ->where($this->db->quoteName('f.field_type') . ' LIKE ' . $this->db->quote(FieldConverter::KEPT . '%'))
                ->order($this->db->quoteName(['t.title', 'f.ordering']))
        )->loadObjectList() ?: [];

        return array_map(fn (object $row) => [
            'id'        => (int) $row->id,
            'type'      => substr($row->field_type, \strlen(FieldConverter::KEPT)),
            'label'     => $row->label,
            'typeTitle' => $row->title,
            'ready'     => $this->taker($row) !== null,
        ], $rows);
    }

    /** Converts one kept field after a field type for it was installed. */
    public function convert(int $fieldId): void
    {
        $this->alone(fn () => $this->convertField($fieldId));
    }

    private function convertField(int $fieldId): void
    {
        $done = Transaction::run($this->db, function () use ($fieldId): bool {
            $query = $this->db->createQuery()
                ->select('*')
                ->from($this->db->quoteName('#__joomcck_fields'))
                ->where($this->db->quoteName('id') . ' = ' . $fieldId);
            $field = $this->db->setQuery($query . ' FOR UPDATE')->loadObject();
            $found = $field && str_starts_with($field->field_type, FieldConverter::KEPT) ? $this->taker($field) : null;

            if ($found === null) {
                return false;
            }

            [$type, $columns] = $found;
            $old              = new Registry((new Registry($field->params))->get('version6'));
            $settings         = new Registry($columns['params'] ?? []);
            $lastId           = 0;

            do {
                $rows = $this->db->setQuery(
                    $this->db->createQuery()
                        ->select($this->db->quoteName(['id', 'record_id', 'value_data']))
                        ->from($this->db->quoteName('#__joomcck_values'))
                        ->where($this->db->quoteName('field_id') . ' = ' . $fieldId)
                        ->where($this->db->quoteName('id') . ' > ' . $lastId)
                        ->order($this->db->quoteName('id')),
                    0,
                    500
                )->loadObjectList() ?: [];
                // New rows get higher ids: only the first look may see rows that are still to do.
                $last    = $last ?? (int) $this->db->setQuery(
                    $this->db->createQuery()->select('MAX(' . $this->db->quoteName('id') . ')')->from($this->db->quoteName('#__joomcck_values'))
                )->loadResult();
                $rows    = array_filter($rows, static fn (object $row) => (int) $row->id <= $last);
                $records = [];

                foreach ($rows as $row) {
                    $lastId         = (int) $row->id;
                    [$values, $lost] = $this->converter->values($type, json_decode((string) $row->value_data, true), $old);

                    if ($type instanceof FileField) {
                        [$values, $gone] = $this->files->place([['record' => (int) $row->record_id, 'field' => $fieldId, 'values' => $values]])[0];
                        $gone > 0 && $this->notes->add('file_gone', $field->label, '#' . $row->record_id);
                    }

                    if ($lost > 0) {
                        $this->notes->add('value_lost', $field->label, '#' . $row->record_id);
                    }

                    // A value that cannot be read at all stays as it is, instead of disappearing.
                    if ($values === []) {
                        continue;
                    }

                    $records[] = $values;
                    $this->db->setQuery(
                        $this->db->createQuery()->delete($this->db->quoteName('#__joomcck_values'))->where($this->db->quoteName('id') . ' = ' . $lastId)
                    )->execute();

                    foreach ($this->converter->rows($type, (int) $row->record_id, $fieldId, $values) as $new) {
                        $this->db->insertObject('#__joomcck_values', $new);
                    }
                }

                $type->accept($settings, $records);
            } while ($rows !== []);

            $row = (object) ['id' => $fieldId, 'field_type' => $type->type(), 'params' => (string) $settings];

            if (isset($columns['access_view'])) {
                $row->access_view = (new Levels($this->db))->strictest((int) $field->access_view, (int) $columns['access_view']);
            }

            $this->db->updateObject('#__joomcck_fields', $row, 'id');
            $this->files->dropUnused();
            $this->notes->save();

            return true;
        });

        if (!$done) {
            throw new \InvalidArgumentException(Text::_('COM_JOOMCCK_UPGRADE_NO_TYPE'));
        }

        $this->structure->reset();
    }

    private function taker(object $field): ?array
    {
        return $this->converter->find(
            substr($field->field_type, \strlen(FieldConverter::KEPT)),
            new Registry((new Registry($field->params))->get('version6'))
        );
    }

    /** Only one window or command at a time; another one waits a moment, and then goes on after what this one did. */
    private function alone(callable $work): void
    {
        $lock = $this->db->quote('joomcck.' . md5(JPATH_ROOT . $this->db->getPrefix()));

        if ((int) $this->db->setQuery('SELECT GET_LOCK(' . $lock . ', 15)')->loadResult() !== 1) {
            throw new \InvalidArgumentException(Text::_('COM_JOOMCCK_UPGRADE_BUSY'));
        }

        try {
            $work();
        } finally {
            $this->db->setQuery('SELECT RELEASE_LOCK(' . $lock . ')')->loadResult();
        }
    }

    private function start(): void
    {
        $state = $this->state();

        if ($state === 'running' || $state === 'done') {
            return;
        }

        if ($state !== 'ready') {
            throw new \InvalidArgumentException(Text::_('COM_JOOMCCK_UPGRADE_' . ($state === 'none' ? 'NOTHING' : 'BLOCKED')));
        }

        // Records that people add from now on must not take the ids of old ones.
        foreach ($this->copies() as $old => $new) {
            $highest = (int) $this->db->setQuery(
                $this->db->createQuery()->select('MAX(' . $this->db->quoteName('id') . ')')->from($this->db->quoteName('#__js_res_' . $old))
            )->loadResult();
            $this->db->setQuery('ALTER TABLE ' . $this->db->quoteName('#__joomcck_' . $new) . ' AUTO_INCREMENT = ' . ($highest + 1))->execute();
        }

        foreach ($this->steps as $name => $step) {
            $this->db->setQuery(
                'INSERT IGNORE INTO ' . $this->db->quoteName('#__joomcck_migration')
                . ' (' . implode(', ', $this->db->quoteName(['step', 'last_id', 'done', 'total', 'started'])) . ')'
                . ' VALUES (' . $this->db->quote($name) . ', 0, 0, ' . $step->total() . ', ' . $this->db->quote(Factory::getDate()->toSql()) . ')'
            )->execute();
        }
    }

    /** One piece of a step; true when nothing was left to do. */
    private function piece(string $name, Step $step): bool
    {
        $work = function () use ($name, $step): bool {
            $this->notes->forget();

            $query = $this->db->createQuery()
                ->select('*')
                ->from($this->db->quoteName('#__joomcck_migration'))
                ->where($this->db->quoteName('step') . ' = ' . $this->db->quote($name));
            $row = $this->db->setQuery($query)->loadObject();

            if ($row->finished !== null) {
                return true;
            }

            $result = $step->next((int) $row->last_id);
            $change = (object) ($result === null
                ? ['step' => $name, 'finished' => Factory::getDate()->toSql()]
                : ['step' => $name, 'last_id' => $result['lastId'], 'done' => (int) $row->done + $result['done']]);
            $this->notes->save();
            $this->db->updateObject('#__joomcck_migration', $change, 'step');

            return $result === null;
        };
        $finished = $step->inTransaction() ? Transaction::run($this->db, $work) : $work();
        $this->structure->reset();

        return $finished;
    }

    private function remove(string $table, string $column, string $old, string $and = ''): void
    {
        $this->db->setQuery(
            'DELETE FROM ' . $this->db->quoteName('#__joomcck_' . $table)
            . ' WHERE ' . $this->db->quoteName($column) . ' IN (SELECT ' . $this->db->quoteName('id')
            . ' FROM ' . $this->db->quoteName('#__js_res_' . $old) . ')' . $and
        )->execute();
    }
}

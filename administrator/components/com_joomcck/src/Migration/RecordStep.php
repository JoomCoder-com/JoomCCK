<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Migration;

use JoomCoder\Component\Joomcck\Administrator\Fields\FileField;
use JoomCoder\Component\Joomcck\Administrator\Record\RecordDetails;
use JoomCoder\Component\Joomcck\Administrator\Record\TagStore;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** Copies the records with their values, a few hundred at a time. */
final class RecordStep implements Step
{
    private const BATCH = 200;

    /** Rows are saved together up to this many bytes, far below what every MySQL accepts. */
    private const BYTES = 400000;

    /** @var array<int, array<int, array{name: string, type: mixed, old: Registry, settings: Registry}>>|null By type id, field id */
    private ?array $fields = null;

    /** @var array<int, int[]> App id => the types it has */
    private array $apps = [];

    /** @var array<int, int> Category id => its App */
    private array $categories = [];

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly Version6 $source,
        private readonly FieldConverter $converter,
        private readonly OldFiles $files,
        private readonly Notes $notes
    ) {
    }

    public function total(): int
    {
        return $this->source->count('record');
    }

    public function inTransaction(): bool
    {
        return true;
    }

    public function next(int $lastId): ?array
    {
        $records = $this->source->after('record', $lastId, self::BATCH);

        if ($records === []) {
            $this->files->dropUnused();

            return null;
        }

        // Read again for every piece: a try that was rolled back must not leave settings behind.
        $this->loadFields();

        $rows  = $values = $perField = $links = $places = [];
        $known = $this->source->categoriesOf(array_column($records, 'id'));
        $tags  = $this->tags($records);

        foreach ($records as $record) {
            $row    = $this->record($record);
            $rows[] = $row;
            array_push($links, ...$this->categories($record, $row, $known[(int) $record->id] ?? []));
            $stored = json_decode((string) $record->fields, true);

            if (!\is_array($stored)) {
                if (trim((string) $record->fields) !== '') {
                    $this->notes->add('unreadable', '', '#' . $record->id);
                }

                continue;
            }

            foreach ($this->fields[(int) $record->type_id] ?? [] as $id => $field) {
                $value = $stored[$id] ?? null;

                if (FieldConverter::isEmpty($value)) {
                    continue;
                }

                if ($field['type'] === null) {
                    $values[] = $this->converter->kept((int) $record->id, $id, $value);
                    continue;
                }

                [$good, $lost] = $this->converter->values($field['type'], $value, $field['old']);

                if ($lost > 0) {
                    $this->notes->add('value_lost', $field['name'], '#' . $record->id);
                }

                if ($field['type'] instanceof FileField) {
                    $places[] = ['record' => (int) $record->id, 'field' => $id, 'values' => $good, 'as' => $field];
                    continue;
                }

                $perField[$id][] = $good;
                array_push($values, ...$this->converter->rows($field['type'], (int) $record->id, $id, $good));
            }
        }

        foreach ($this->files->place($places) as $key => [$good, $gone]) {
            ['record' => $recordId, 'field' => $id, 'as' => $field] = $places[$key];

            if ($gone > 0) {
                $this->notes->add('file_gone', $field['name'], '#' . $recordId);
            }

            $perField[$id][] = $good;
            array_push($values, ...$this->converter->rows($field['type'], $recordId, $id, $good));
        }

        $this->insert('#__joomcck_records', $rows);
        $this->insert('#__joomcck_values', $values);
        $this->insert('#__joomcck_record_categories', $links);
        $this->insert('#__joomcck_record_tags', $tags);
        $this->widenSettings($perField);

        return ['lastId' => (int) end($records)->id, 'done' => \count($records)];
    }

    /**
     * @param object[] $known The links in version 6
     *
     * @return object[] The links of the new record
     */
    private function categories(object $old, object $row, array $known): array
    {
        $links = $lost = [];

        foreach ($known as $link) {
            $id = (int) $link->catid;

            if (($this->categories[$id] ?? 0) === $row->app_id) {
                $links[$id] ??= (object) ['record_id' => $row->id, 'category_id' => $id, 'ordering' => \count($links)];
            } else {
                $lost[] = $link;
            }
        }

        $had = !\in_array(trim((string) ($old->categories ?? '')), ['', '[]', '{}', 'null'], true);

        // It was hidden together with a category that is gone. Without any category everybody would see it now.
        if ($had && $links === [] && $row->state === 1 && !array_filter($lost, static fn (object $link) => (int) $link->published === 1 && (int) $link->access === 1)) {
            $row->state = 0;
            $this->notes->add('hidden', '', '#' . $row->id);
        }

        return array_values($links);
    }

    /**
     * A record of version 6 holds the tags it shows itself. Who added them, and when, is in a table of its own that
     * can also have some that were taken away.
     *
     * @param object[] $records
     *
     * @return object[]
     */
    private function tags(array $records): array
    {
        $wanted = $known = $links = [];

        foreach ($records as $record) {
            $tags = json_decode((string) ($record->tags ?? ''), true);

            foreach (\is_array($tags) ? array_keys($tags) : [] as $tagId) {
                $wanted[(int) $record->id][(int) $tagId] = $record;
            }
        }

        if ($wanted === []) {
            return [];
        }

        $words = array_column($this->source->rows('tags', 'id', array_keys(array_replace(...$wanted))), 'tag', 'id');
        $new   = (new TagStore($this->db))->find($words = array_map(static fn (string $title) => TagStore::title($title), $words));

        foreach ($this->source->rows('tags_history', 'record_id', array_keys($wanted)) as $row) {
            $known[(int) $row->record_id][(int) $row->tag_id] ??= $row;
        }

        foreach ($wanted as $recordId => $tags) {
            foreach ($tags as $tagId => $record) {
                $tag = $new[TagStore::word($words[$tagId] ?? '') . ' '] ?? null;

                if ($tag !== null) {
                    $links[$recordId . '.' . $tag->id] ??= (object) [
                        'record_id'  => $recordId,
                        'tag_id'     => $tag->id,
                        'ordering'   => \count($links),
                        'created'    => Version6::date($known[$recordId][$tagId]->ctime ?? null) ?? Version6::date($record->ctime) ?? Factory::getDate()->toSql(),
                        'created_by' => max(0, (int) ($known[$recordId][$tagId]->user_id ?? 0)),
                    ];
                }
            }
        }

        return array_values($links);
    }

    private function record(object $old): object
    {
        $id      = (int) $old->id;
        $now     = Factory::getDate()->toSql();
        $created = Version6::date($old->ctime) ?? Version6::date($old->mtime) ?? $now;
        $hidden  = (int) ($old->hidden ?? 0) === 1;
        $title   = trim((string) $old->title);
        $ends    = Version6::date($old->ftime ?? null);

        if ($hidden) {
            $this->notes->add('hidden', '', '#' . $id);
        }

        if (!isset($this->apps[(int) $old->section_id])) {
            $this->notes->add('no_app', '', '#' . $id);
        } elseif (!\in_array((int) $old->type_id, $this->apps[(int) $old->section_id], true)) {
            $this->notes->add('type_not_in_app', $this->titleOf('apps', (int) $old->section_id) . ' / '
                . $this->titleOf('types', (int) $old->type_id), '#' . $id);
        }

        return (object) [
            'id'           => $id,
            'app_id'       => (int) $old->section_id,
            'type_id'      => (int) $old->type_id,
            'title'        => $title !== '' ? $title : '#' . $id,
            'alias'        => mb_substr((string) $old->alias, 0, 191),
            'state'        => match (true) {
                (int) $old->archive === 1                => 2,
                $hidden || (int) $old->published !== 1   => 0,
                default                                  => 1,
            },
            'featured'     => (int) ((int) $old->featured === 1 && ($ends === null || $ends > $now)),
            'access'       => max(0, (int) $old->access),
            'language'     => Version6::language($old->langs),
            'created'      => $created,
            'created_by'   => max(0, (int) $old->user_id),
            'modified'     => Version6::date($old->mtime) ?? $created,
            'modified_by'  => max(0, (int) $old->user_id),
            // A date of creation in the future was how version 6 published later.
            'publish_up'   => $created > $now ? $created : null,
            'publish_down' => Version6::date($old->extime),
            'featured_down' => (int) $old->featured === 1 && $ends > $now ? $ends : null,
            'hits'         => max(0, (int) $old->hits),
            'rating'       => min(100, max(0, (int) ($old->votes_result ?? 0))),
            'votes'        => max(0, (int) ($old->votes ?? 0)),
            'version'      => max(1, (int) $old->version),
            'metadesc'     => mb_substr((string) $old->meta_descr, 0, 320),
            'params'       => json_encode((object) array_filter([
                'robots'   => RecordDetails::robots((string) ($old->meta_index ?? '')),
                'keywords' => mb_substr(trim((string) ($old->meta_key ?? '')), 0, 255),
            ]), JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE),
        ];
    }

    private function loadFields(): void
    {
        $old = array_column($this->source->all('fields'), 'params', 'id');

        $this->fields = [];

        foreach ($this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName(['f.id', 'f.type_id', 'f.label', 'f.field_type', 'f.params', 't.title']))
                ->from($this->db->quoteName('#__joomcck_fields', 'f'))
                ->join('INNER', $this->db->quoteName('#__joomcck_types', 't'), $this->db->quoteName('t.id') . ' = ' . $this->db->quoteName('f.type_id'))
        )->loadObjectList() ?: [] as $row) {
            if (isset($old[$row->id])) {
                $this->fields[(int) $row->type_id][(int) $row->id] = [
                    'name'     => $row->title . ' / ' . $row->label,
                    'type'     => $this->converter->type($row->field_type),
                    'old'      => Version6::part(Version6::params($old[$row->id]), 'params'),
                    'settings' => new Registry($row->params),
                ];
            }
        }

        $this->categories = array_map('intval', $this->db->setQuery(
            $this->db->createQuery()->select($this->db->quoteName(['id', 'app_id']))->from($this->db->quoteName('#__joomcck_categories'))
        )->loadAssocList('id', 'app_id') ?: []);
        $this->apps = [];

        foreach ($this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName(['a.id', 't.type_id']))
                ->from($this->db->quoteName('#__joomcck_apps', 'a'))
                ->join('LEFT', $this->db->quoteName('#__joomcck_app_types', 't'), $this->db->quoteName('t.app_id') . ' = ' . $this->db->quoteName('a.id'))
        )->loadObjectList() ?: [] as $row) {
            $this->apps[(int) $row->id][] = (int) $row->type_id;
        }
    }

    /** What people stored stays valid: a longer text, one more decimal, a choice that was typed in. */
    private function widenSettings(array $perField): void
    {
        foreach ($this->fields as $fields) {
            foreach (array_intersect_key($fields, $perField) as $id => $field) {
                $before = (string) $field['settings'];
                $field['type']->accept($field['settings'], $perField[$id]);

                if ((string) $field['settings'] !== $before) {
                    $row = (object) ['id' => $id, 'params' => (string) $field['settings']];
                    $this->db->updateObject('#__joomcck_fields', $row, 'id');
                }
            }
        }
    }

    /** @param object[] $rows */
    private function insert(string $table, array $rows): void
    {
        $lines = [];
        $bytes = 0;

        foreach ($rows as $position => $row) {
            $lines[] = $line = implode(',', array_map(
                fn (mixed $value) => $value === null ? 'NULL' : (\is_int($value) ? (string) $value : $this->db->quote((string) $value)),
                (array) $row
            ));
            $bytes += \strlen($line);

            if ($bytes > self::BYTES || $position === array_key_last($rows)) {
                $this->db->setQuery(
                    $this->db->createQuery()
                        ->insert($this->db->quoteName($table))
                        ->columns($this->db->quoteName(array_keys((array) $row)))
                        ->values($lines)
                )->execute();
                $lines = [];
                $bytes = 0;
            }
        }
    }

    private function titleOf(string $table, int $id): string
    {
        return (string) $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName('title'))
                ->from($this->db->quoteName('#__joomcck_' . $table))
                ->where($this->db->quoteName('id') . ' = ' . $id)
        )->loadResult() ?: '#' . $id;
    }
}

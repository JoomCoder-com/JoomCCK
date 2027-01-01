<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */
namespace JoomCoder\Component\Joomcck\Administrator\Migration;

use JoomCoder\Component\Joomcck\Administrator\Files\AudioTags;
use JoomCoder\Component\Joomcck\Administrator\Files\FileState;
use JoomCoder\Component\Joomcck\Administrator\Files\FileStore;
use JoomCoder\Component\Joomcck\Administrator\Files\FileTypes;
use JoomCoder\Component\Joomcck\Administrator\Files\MediaPicture;
use JoomCoder\Component\Joomcck\Administrator\Files\Pictures;
use JoomCoder\Component\Joomcck\Administrator\Files\StoredFile;
use JoomCoder\Component\Joomcck\Administrator\Files\Uploader;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Brings the uploads of version 6 to the files of version 7, and gives each one to its record. */
final class OldFiles
{
    /** @var array<int, string>|null Field id => the folder of its uploads */
    private ?array $folders = null;

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly Version6 $source,
        private readonly FileStore $store,
        private readonly Pictures $pictures
    ) {
    }

    /** Takes over one row of the old table, under its number. A file that is gone is no error: see place(). */
    public function import(object $old): void
    {
        $source = $this->find((string) $old->fullpath, (int) $old->field_id);

        if ($source === null) {
            return;
        }

        $ext  = strtolower((string) $old->ext) ?: FileTypes::of((string) $old->filename);
        $name = (string) $old->realname ?: (string) $old->filename;

        $this->bring($source, FileTypes::of($name) === $ext ? $name : $name . '.' . $ext, [
            'field_id'   => max(0, (int) $old->field_id),
            'hits'       => max(0, (int) $old->hits),
            'created'    => Version6::date($old->ctime) ?? Factory::getDate()->toSql(),
            'created_by' => max(0, (int) $old->user_id),
        ], (int) $old->id);
    }

    /**
     * Gives files to records, and writes what is known about them into the values. A value says which file it
     * means with its old number ("file") or its old path ("path"); any other value stays as it is. The files of a
     * comment have no field, but the number of the comment.
     *
     * @param array<int, array{record: int, field: int, values: string[], comment?: int}> $places
     *
     * @return array<int, array{string[], int}> By the same keys: the values, and how many files are gone
     */
    public function place(array $places): array
    {
        $rows  = array_map(static fn (array $place) => array_map(static fn (string $value) => (array) json_decode($value, true), $place['values']), $places);
        $all   = array_merge([], ...$rows);
        $paths = $this->numbers(array_column($all, 'path'));
        $files = $this->store->many([...$this->existing(array_column($all, 'file')), ...$paths]);
        $done  = $taken = [];

        foreach ($places as $key => $place) {
            $values = $mine = $seen = [];
            $gone   = 0;
            $for    = $place['record'] . '/' . $place['field'] . (isset($place['comment']) ? '/' . $place['comment'] : '');

            foreach ($rows[$key] as $row) {
                if (!isset($row['file']) && !isset($row['path'])) {
                    $values[] = $row;
                    continue;
                }

                $file = isset($row['file'])
                    ? $files[$row['file']] ?? null
                    : $files[$paths[$row['path']] ?? 0] ?? $this->fromPath((string) $row['path'], (string) ($row['name'] ?? ''), $place['field'], $for);

                if ($file === null) {
                    $gone++;
                    continue;
                }

                // Twice in one field is once; in another record it is a file of its own there.
                if (isset($seen[$file->id])) {
                    continue;
                }

                $seen[$file->id] = true;

                if ($file->state !== FileState::Imported || isset($taken[$file->id])) {
                    $file = $this->bring($this->store->pathOf($file), $file->name, ['field_id' => $place['field'], 'created_by' => $file->createdBy], 0, $for);
                }

                $mine[]   = $file->id;
                $values[] = $file->facts() + array_diff_key($row, ['path' => 0]);
            }

            if (!$this->store->attach($place['record'], $place['field'], $mine, [], $place['comment'] ?? 0)) {
                throw new \RuntimeException('Files of record ' . $place['record'] . ' were taken by somebody else.');
            }

            $taken += array_fill_keys($mine, true);
            $done[$key] = [array_map(static fn (array $row) => json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), $values), $gone];
        }

        return $done;
    }

    /** Files that no record uses can go. Those of a field without a field type stay until it is converted. */
    public function dropUnused(): void
    {
        $waiting = $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName('id'))
                ->from($this->db->quoteName('#__joomcck_fields'))
                ->where($this->db->quoteName('field_type') . ' LIKE ' . $this->db->quote(FieldConverter::KEPT . '%'))
        )->loadColumn();

        $this->store->dropImported($waiting);
    }

    /** After the upgrade was taken back: the files themselves. The ones of version 6 are somewhere else. */
    public function removeAll(): void
    {
        $this->store->forgetImports();
        $this->pictures->clear();

        foreach ($this->store->leftovers(0) as $file) {
            $this->store->delete($file);
        }
    }

    /** The folder version 6 kept its uploads in; null when there is none. */
    private function folder(): ?string
    {
        $setting = trim((string) ComponentHelper::getParams('com_joomcck')->get('general_upload', ''), '/\\ ') ?: 'media/com_joomcck/uploads';
        $folder  = realpath(JPATH_ROOT . '/' . $setting);

        // The whole website is no folder for uploads.
        return $folder && is_dir($folder) && str_starts_with($folder, realpath(JPATH_ROOT) . DIRECTORY_SEPARATOR) ? $folder : null;
    }

    /** The path on the disk, and only when it is in the folder for uploads. */
    private function find(string $path, int $fieldId): ?string
    {
        $folder = $this->folder();
        $path   = self::clean($path);

        if ($folder === null || $path === '') {
            return null;
        }

        if ($this->folders === null) {
            $this->folders = [];

            foreach ($this->source->all('fields') as $field) {
                $this->folders[(int) $field->id] = self::clean((string) Version6::part(Version6::params($field->params), 'params')->get('subfolder', '')) ?: (string) $field->field_type;
            }
        }

        // Those of comments were in a folder of their own, and had the number of the record in place of a field.
        foreach ([$folder . '/' . ($this->folders[$fieldId] ?? 'uploads') . '/' . $path, $folder . '/comment/' . $path, JPATH_ROOT . '/' . $path, $folder . '/' . $path] as $try) {
            $found = realpath($try);

            if ($found && is_file($found) && str_starts_with($found, $folder . DIRECTORY_SEPARATOR)) {
                return $found;
            }
        }

        return null;
    }

    /**
     * Only files of version 6 itself: a number that was never one of them could be an upload of today.
     *
     * @param int[] $ids
     *
     * @return int[]
     */
    private function existing(array $ids): array
    {
        return $ids === [] || !$this->source->has('files') ? [] : $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName('id'))
                ->from($this->db->quoteName('#__js_res_files'))
                ->where($this->db->quoteName('id') . ' IN (' . implode(',', array_map('intval', $ids)) . ')')
        )->loadColumn();
    }

    /**
     * Picture fields stored a path, and not every one of them is in the table of files.
     *
     * @param string[] $paths
     *
     * @return array<string, int> Path => number, for those that are in it
     */
    private function numbers(array $paths): array
    {
        if ($paths === [] || !$this->source->has('files')) {
            return [];
        }

        $wanted = array_combine($paths, array_map(self::clean(...), $paths));
        $names  = array_unique(array_map('basename', $wanted));
        $known  = [];

        foreach ($this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName(['id', 'fullpath']))
                ->from($this->db->quoteName('#__js_res_files'))
                ->where($this->db->quoteName('filename') . ' IN (' . implode(',', array_map($this->db->quote(...), $names)) . ')')
                ->order($this->db->quoteName('id') . ' DESC')
        )->loadObjectList() ?: [] as $row) {
            $known[self::clean((string) $row->fullpath)] = (int) $row->id;
        }

        return array_filter(array_map(static fn (string $path) => $known[$path] ?? 0, $wanted));
    }

    /** A picture that is only known by its path: one of the uploads, or of the images folder. Nothing else. */
    private function fromPath(string $path, string $name, int $fieldId, string $for): ?StoredFile
    {
        $source = $this->find($path, $fieldId);

        if ($source === null) {
            $media  = MediaPicture::row(self::clean($path));
            $source = isset($media['width']) ? realpath(JPATH_ROOT . '/' . $media['media']) : null;
        }

        $ext = FileTypes::of((string) $source);

        if (!$source || FileTypes::kind($ext) !== FileTypes::PICTURE || Pictures::measure($source, $ext) === null) {
            return null;
        }

        return $this->bring($source, FileTypes::of($name) === $ext ? $name : basename($source), ['field_id' => $fieldId], 0, $for);
    }

    /** @param string $for Two rows never share a file on the disk: removing one would take it from the other. */
    private function bring(string $source, string $name, array $columns, int $id, string $for = ''): StoredFile
    {
        $name  = Uploader::cleanName($name);
        $ext   = FileTypes::of($name);
        $kind  = FileTypes::kind($ext);
        $found = $kind === FileTypes::PICTURE ? Pictures::measure($source, $ext) : null;
        $tags  = $kind === FileTypes::AUDIO ? AudioTags::read($source) : [];
        $file  = $this->store->import($source, $columns + [
            'name'       => $name,
            'size'       => (int) filesize($source),
            'width'      => $found['width'] ?? 0,
            'height'     => $found['height'] ?? 0,
            'info'       => json_encode($tags ? ['tags' => $tags] : $found['info'] ?? [], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
            'created'    => Factory::getDate()->toSql(),
            'created_by' => 0,
        ], $id, $for);

        return $file ?? throw new \InvalidArgumentException(Text::sprintf('COM_JOOMCCK_UPGRADE_NO_COPY', $this->store->folder()));
    }

    private static function clean(string $path): string
    {
        return trim((string) preg_replace('#[/\\\\]+#', '/', $path), '/ ');
    }
}

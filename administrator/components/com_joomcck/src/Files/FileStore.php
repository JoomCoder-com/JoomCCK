<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Files;

use JoomCoder\Component\Joomcck\Administrator\Access\Visitor;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\User\User;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/**
 * The files on the disk and their rows. Files lie under random names without an ending, in a folder the web
 * server does not serve: the only way to one of them is the file controller, which asks for permission.
 */
final class FileStore
{
    private const TABLE = '#__joomcck_files';

    /** An upload whose record was never saved is deleted after this many hours. */
    private const HOURS = 24;

    /** The files of an upgrade are together, so taking it back is one step. */
    private const IMPORTS = 'v6';

    private ?string $folder = null;

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /** The folder of all files, made and closed on the first call. */
    public function folder(): string
    {
        if ($this->folder === null) {
            $setting = rtrim(trim((string) ComponentHelper::getParams('com_joomcck')->get('files_folder', '')), '/\\');
            $folder  = $setting === '' ? JPATH_ROOT . '/media/com_joomcck/files' : $setting;
            $folder  = preg_match('#^([a-z]:)?[/\\\\]#i', $folder) ? $folder : JPATH_ROOT . '/' . $folder;

            $this->folder = strtr($folder, '\\', '/');
            self::close($this->folder);
        }

        return $this->folder;
    }

    public function pathOf(StoredFile $file): string
    {
        return $this->folder() . '/' . $file->path;
    }

    public function find(int $id): ?StoredFile
    {
        return $this->many([$id])[$id] ?? null;
    }

    /**
     * @param int[] $ids
     *
     * @return array<int, StoredFile> By id
     */
    public function many(array $ids): array
    {
        return $this->select($this->db->quoteName('id') . ' IN (' . implode(',', array_map('intval', $ids) ?: [0]) . ')');
    }

    /** @return array<int, StoredFile> The files a record has now */
    public function ofRecord(int $recordId, FileState $state = FileState::Attached): array
    {
        return $recordId > 0 ? $this->select($this->db->quoteName('record_id') . ' = ' . $recordId
            . ' AND ' . $this->db->quoteName('state') . ' = ' . $state->value) : [];
    }

    /**
     * @param int[] $ids
     *
     * @return array<int, array<int, StoredFile>> The files of comments, by the number of the comment and then by name: several go up at once, so their numbers say nothing
     */
    public function ofComments(array $ids): array
    {
        $found = [];

        foreach ($ids === [] ? [] : $this->select($this->ofComment($ids) . ' AND ' . $this->db->quoteName('state') . ' = ' . FileState::Attached->value) as $file) {
            $found[$file->commentId][$file->id] = $file;
        }

        foreach ($found as &$files) {
            uasort($files, static fn (StoredFile $a, StoredFile $b) => strnatcasecmp($a->name, $b->name) ?: $a->id <=> $b->id);
        }

        return $found;
    }

    /** Before a comment is deleted. */
    public function dropOfComment(int $id): void
    {
        $this->db->setQuery(
            $this->db->createQuery()
                ->update($this->db->quoteName(self::TABLE))
                ->set($this->db->quoteName('state') . ' = ' . FileState::Removed->value)
                ->where($this->ofComment([$id]))
        )->execute();
    }

    /** A row and an empty file for an upload that starts. @param int $fieldId 0 when it comes with a comment */
    public function begin(int $fieldId, string $name, int $size, string $subfolder, User $user): StoredFile
    {
        $row = (object) [
            'field_id'   => $fieldId,
            'state'      => FileState::Uploading->value,
            'name'       => $name,
            'ext'        => FileTypes::of($name),
            'size'       => $size,
            'path'       => $this->newPath($subfolder),
            'created'    => Factory::getDate()->toSql(),
            'created_by' => (int) $user->id,
            'guest'      => $this->guest($user),
            'address'    => $this->address(),
        ];
        $this->db->insertObject(self::TABLE, $row, 'id');

        return $this->find((int) $row->id);
    }

    /**
     * Brings a file of JoomCCK 6 here, under the same number if it had one. It is linked, not copied, when the
     * disk allows that: both versions then share one file, and removing one leaves the other.
     *
     * @param array<string, mixed> $columns name, size, width, height, info, hits, created, created_by, field_id
     * @param string               $for     Something that is different for every row with the same source
     *
     * @return StoredFile|null Null when it could not be linked or copied
     */
    public function import(string $source, array $columns, int $id = 0, string $for = ''): ?StoredFile
    {
        // The same path at every try, so a try that was rolled back leaves nothing behind.
        $name   = $this->sign('v6' . $source . '|' . $for);
        $path   = self::IMPORTS . '/' . substr($name, 0, 2) . '/' . $name;
        $target = $this->folder() . '/' . $path;

        if (!is_file($source) || !Folders::create(\dirname($target))) {
            return null;
        }

        // A copy that was cut off half way has another size.
        if (!is_file($target) || filesize($target) !== filesize($source)) {
            is_file($target) && @unlink($target);

            if (!@link($source, $target) && !@copy($source, $target)) {
                @unlink($target);

                return null;
            }
        }

        $row = (object) (['state' => FileState::Imported->value, 'ext' => FileTypes::of($columns['name']), 'path' => $path] + $columns);

        if ($id > 0) {
            $row->id = $id;
        }

        $this->db->insertObject(self::TABLE, $row, 'id');

        return $this->find((int) $row->id);
    }

    /** The same file once more, for another record. It waits for that one like an upload. @return StoredFile|null Null when the disk refuses */
    public function copy(StoredFile $file, User $user): ?StoredFile
    {
        $folder = \dirname($file->path, 2);
        // What an upgrade brought goes again when the upgrade is taken back.
        $path   = $this->newPath(\in_array($folder, ['.', self::IMPORTS], true) ? '' : $folder);
        $target = $this->folder() . '/' . $path;

        // What is on the disk never changes, so both can be the same file.
        if (!Folders::create(\dirname($target)) || (!@link($this->pathOf($file), $target) && !@copy($this->pathOf($file), $target))) {
            return null;
        }

        $row = (object) [
            'field_id'   => $file->fieldId,
            'state'      => FileState::Ready->value,
            'name'       => $file->name,
            'ext'        => $file->ext,
            'size'       => $file->size,
            'width'      => $file->width,
            'height'     => $file->height,
            'info'       => json_encode((object) $file->info, JSON_THROW_ON_ERROR),
            'path'       => $path,
            'created'    => Factory::getDate()->toSql(),
            'created_by' => (int) $user->id,
            'guest'      => $this->guest($user),
            'address'    => $this->address(),
        ];
        $this->db->insertObject(self::TABLE, $row, 'id');

        return $this->find((int) $row->id);
    }

    /** @param array<string, mixed> $columns width, height, size, info */
    public function finish(StoredFile $file, array $columns): StoredFile
    {
        $row = (object) (['id' => $file->id, 'state' => FileState::Ready->value] + $columns);
        $this->db->updateObject(self::TABLE, $row, 'id');

        return $this->find($file->id);
    }

    /** Is this the person who uploaded it? Guests are known by their session. */
    public function isOwner(StoredFile $file, User $user): bool
    {
        return (int) $user->id > 0
            ? $file->createdBy === (int) $user->id
            : $file->createdBy === 0 && $file->guest !== '' && hash_equals($file->guest, $this->guest($user));
    }

    /** How many uploads of this person wait for a record. For guests everything from their address counts. */
    public function waiting(User $user): int
    {
        $who = (int) $user->id > 0
            ? $this->db->quoteName('created_by') . ' = ' . (int) $user->id
            : $this->db->quoteName('created_by') . ' = 0 AND ' . $this->db->quoteName('address') . ' = ' . $this->db->quote($this->address());

        return (int) $this->db->setQuery(
            $this->db->createQuery()
                ->select('COUNT(*)')
                ->from($this->db->quoteName(self::TABLE))
                ->where($this->db->quoteName('state') . ' IN (' . FileState::Uploading->value . ',' . FileState::Ready->value . ')')
                ->where('(' . $this->db->quoteName('created') . ' > ' . $this->db->quote(Factory::getDate('-' . self::HOURS . ' hours')->toSql())
                    . ' OR ' . $this->db->quoteName('draft_id') . ' > 0)')
                ->where($who)
        )->loadResult();
    }

    /** The uploads in a draft stay as long as it does. @param int[] $ids All that are in it now */
    public function hold(int $draftId, array $ids, User $user): void
    {
        $draft = $this->db->quoteName('draft_id');
        $in    = $this->db->quoteName('id') . ' IN (' . implode(',', array_map('intval', $ids) ?: [0]) . ')';
        $query = fn () => $this->db->createQuery()->update($this->db->quoteName(self::TABLE));

        $this->db->setQuery($query()->set($draft . ' = 0')->where($draft . ' = ' . $draftId)->where('NOT ' . $in))->execute();

        if ($ids !== []) {
            $this->db->setQuery(
                $query()->set($draft . ' = ' . $draftId)->where($in)
                    ->where($this->db->quoteName('state') . ' = ' . FileState::Ready->value)
                    ->where($this->db->quoteName('created_by') . ' = ' . (int) $user->id)
            )->execute();
        }
    }

    /** After drafts are gone: their uploads wait for a record like all others, and leave after the same time. */
    public function release(): void
    {
        $drafts = $this->db->createQuery()->select($this->db->quoteName('id'))->from($this->db->quoteName('#__joomcck_drafts'));

        $this->db->setQuery(
            $this->db->createQuery()
                ->update($this->db->quoteName(self::TABLE))
                ->set($this->db->quoteName('draft_id') . ' = 0')
                ->where($this->db->quoteName('draft_id') . ' > 0')
                ->where($this->db->quoteName('draft_id') . ' NOT IN (' . $drafts . ')')
        )->execute();
    }

    /**
     * Gives files to a record and takes others out of it. Rows are changed by their id only: two people saving
     * different records never wait for each other.
     *
     * @param int[] $new
     * @param int[] $gone
     * @param int   $commentId The comment of this record they came with; the field is 0 then
     *
     * @return bool False when somebody else was faster with one of the files
     */
    public function attach(int $recordId, int $fieldId, array $new, array $gone, int $commentId = 0): bool
    {
        if ($gone !== []) {
            $this->db->setQuery(
                $this->db->createQuery()
                    ->update($this->db->quoteName(self::TABLE))
                    ->set($this->db->quoteName('state') . ' = ' . FileState::Removed->value)
                    ->where($this->db->quoteName('id') . ' IN (' . implode(',', array_map('intval', $gone)) . ')')
            )->execute();
        }

        if ($new === []) {
            return true;
        }

        $this->db->setQuery(
            $this->db->createQuery()
                ->update($this->db->quoteName(self::TABLE))
                ->set($this->db->quoteName('state') . ' = ' . FileState::Attached->value)
                ->set($this->db->quoteName('record_id') . ' = ' . $recordId)
                ->set($this->db->quoteName('field_id') . ' = ' . $fieldId)
                ->set($this->db->quoteName('comment_id') . ' = ' . $commentId)
                ->set($this->db->quoteName('draft_id') . ' = 0')
                ->set($this->db->quoteName('guest') . " = ''")
                ->set($this->db->quoteName('address') . " = ''")
                ->where($this->db->quoteName('id') . ' IN (' . implode(',', array_map('intval', $new)) . ')')
                ->where($this->db->quoteName('state') . ' IN (' . FileState::Ready->value . ',' . FileState::Imported->value . ')')
        )->execute();

        return $this->db->getAffectedRows() === \count($new);
    }

    public function countDownload(int $id): void
    {
        $this->db->setQuery(
            $this->db->createQuery()
                ->update($this->db->quoteName(self::TABLE))
                ->set($this->db->quoteName('hits') . ' = ' . $this->db->quoteName('hits') . ' + 1')
                ->where($this->db->quoteName('id') . ' = ' . $id)
        )->execute();
    }

    /** Deletes the file and its row. The row goes last: what could not be deleted is tried again later. */
    public function delete(StoredFile $file): void
    {
        $path = $this->pathOf($file);

        if ($file->path !== '' && is_file($path) && !@unlink($path)) {
            return;
        }

        $this->db->setQuery(
            $this->db->createQuery()->delete($this->db->quoteName(self::TABLE))->where($this->db->quoteName('id') . ' = ' . $file->id)
        )->execute();
    }

    /** @return array<int, StoredFile> What nobody needs any more: removed files, and uploads that were never saved; 0 for all */
    public function leftovers(int $most = 50): array
    {
        $old = $this->db->quote(Factory::getDate('-' . self::HOURS . ' hours')->toSql());

        return $this->select(
            $this->db->quoteName('state') . ' = ' . FileState::Removed->value
            . ' OR (' . $this->db->quoteName('state') . ' IN (' . FileState::Uploading->value . ',' . FileState::Ready->value . ')'
            . ' AND ' . $this->db->quoteName('created') . ' < ' . $old . ' AND ' . $this->db->quoteName('draft_id') . ' = 0)',
            $most
        );
    }

    /** After an upgrade: files of version 6 that no record uses can go. @param int[] $exceptFields */
    public function dropImported(array $exceptFields): void
    {
        $this->db->setQuery(
            $this->db->createQuery()
                ->update($this->db->quoteName(self::TABLE))
                ->set($this->db->quoteName('state') . ' = ' . FileState::Removed->value)
                ->where($this->db->quoteName('state') . ' = ' . FileState::Imported->value)
                ->where($this->db->quoteName('field_id') . ' NOT IN (' . implode(',', array_map('intval', $exceptFields) ?: [0]) . ')')
        )->execute();
    }

    /** Before an upgrade is taken back: files that people added to its records since then go with them. */
    public function dropAdded(string $records): void
    {
        $this->db->setQuery(
            $this->db->createQuery()
                ->update($this->db->quoteName(self::TABLE))
                ->set($this->db->quoteName('state') . ' = ' . FileState::Removed->value)
                ->set($this->db->quoteName('record_id') . ' = 0')
                ->where($this->db->quoteName('path') . ' NOT LIKE ' . $this->db->quote(self::IMPORTS . '/%'))
                ->where($this->db->quoteName('record_id') . ' IN (' . $records . ')')
        )->execute();
    }

    /** Everything an upgrade brought here. Its rows are gone already. */
    public function forgetImports(): void
    {
        Folders::delete($this->folder() . '/' . self::IMPORTS);
    }

    /** A name nobody can guess, made from something only this site knows. */
    public function sign(string $text): string
    {
        return substr(hash_hmac('sha256', 'joomcck:' . $text, (string) Factory::getApplication()->get('secret')), 0, 40);
    }

    /** Makes a folder that web servers do not serve. Nginx has no such file: there the random names protect it. */
    public static function close(string $folder): void
    {
        if (is_file($folder . '/.htaccess')) {
            return;
        }

        if (!Folders::create($folder)) {
            throw new \RuntimeException('The folder for uploaded files could not be made: ' . $folder);
        }

        file_put_contents($folder . '/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
        file_put_contents($folder . '/web.config', '<?xml version="1.0"?><configuration><system.webServer><security><authorization>'
            . '<remove users="*" roles="" verbs="" /><add accessType="Deny" users="*" /></authorization></security></system.webServer></configuration>');
        file_put_contents($folder . '/index.html', '<!DOCTYPE html><title></title>');
    }

    /** @param int[] $ids */
    private function ofComment(array $ids): string
    {
        // Files of fields have 0 here.
        return $this->db->quoteName('comment_id') . ' > 0 AND ' . $this->db->quoteName('comment_id') . ' IN (' . implode(',', array_map('intval', $ids)) . ')';
    }

    private function newPath(string $subfolder): string
    {
        $subfolder = preg_match('/^[a-z0-9_-]{1,60}$/i', $subfolder) ? $subfolder . '/' : '';
        $folder    = $subfolder . Factory::getDate()->format('Y-m');

        if (!Folders::create($this->folder() . '/' . $folder)) {
            throw new \RuntimeException('The folder for uploaded files can\'t be written to: ' . $folder);
        }

        return $folder . '/' . bin2hex(random_bytes(20));
    }

    private function guest(User $user): string
    {
        return (int) $user->id > 0 ? '' : hash('sha256', $this->sign('guest' . Factory::getApplication()->getSession()->getId()));
    }

    /** Not the address itself: that is personal data, and only "the same as before" matters. */
    private function address(): string
    {
        return Visitor::address();
    }

    /** @return array<int, StoredFile> */
    private function select(string $where, int $most = 0): array
    {
        $rows = $this->db->setQuery(
            $this->db->createQuery()->select('*')->from($this->db->quoteName(self::TABLE))->where($where)->order($this->db->quoteName('id')),
            0,
            $most
        )->loadObjectList('id') ?: [];

        return array_map(StoredFile::fromRow(...), $rows);
    }
}

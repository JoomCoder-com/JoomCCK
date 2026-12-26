<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Files;

use JoomCoder\Component\Joomcck\Administrator\Fields\FileField;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/**
 * Takes in one file, in parts: a large film gets through however little the server takes at once. The caller has
 * checked that this person may fill in the field.
 */
final class Uploader
{
    /** How many files may wait for a record that is not saved yet. Guests have no account, so they get less. */
    private const WAITING       = 300;
    private const WAITING_GUEST = 30;

    private const PART = 5242880;

    public function __construct(private readonly FileStore $store, private readonly Pictures $pictures)
    {
    }

    /** How many bytes to send in one request. */
    public static function partSize(): int
    {
        $limits = array_filter([
            ini_parse_quantity((string) \ini_get('upload_max_filesize')),
            // The other fields of the request need a little room too.
            ini_parse_quantity((string) \ini_get('post_max_size')) - 65536,
        ], static fn (int $limit) => $limit > 0);

        return max(65536, min(self::PART, ...$limits));
    }

    /**
     * @param int    $id     0 for the first part of a file
     * @param int    $offset Where this part belongs
     * @param array  $part   What PHP says about the uploaded part
     *
     * @return array{file: StoredFile, received: int} Complete when the file is ready
     *
     * @throws UploadRefused
     */
    public function receive(FileField $type, FieldDefinition $field, string $name, int $size, int $id, int $offset, array $part, User $user): array
    {
        $sent = (string) ($part['tmp_name'] ?? '');

        if ((int) ($part['error'] ?? 1) !== 0 || !is_uploaded_file($sent)) {
            throw new UploadRefused(Text::_('COM_JOOMCCK_FILE_NOT_ARRIVED'));
        }

        $file     = $id > 0 ? $this->running($id, $field, $user) : $this->start($type, $field, $name, $size, $user);
        $received = $this->append($file, $sent, $id > 0 ? $offset : 0);

        if ($received < $file->size) {
            return ['file' => $file, 'received' => $received];
        }

        try {
            return ['file' => $this->store->finish($file, $this->inspect($file, $type, $field)), 'received' => $received];
        } catch (UploadRefused $refused) {
            $this->store->delete($file);

            throw $refused;
        }
    }

    private function start(FileField $type, FieldDefinition $field, string $name, int $size, User $user): StoredFile
    {
        $name    = self::cleanName($name);
        $endings = $type->endings($field);
        $most    = $type->mostBytes($field);

        if (!\in_array(FileTypes::of($name), $endings, true)) {
            throw new UploadRefused(Text::sprintf('COM_JOOMCCK_FILE_ENDING', implode(', ', $endings)));
        }

        if ($size < 1) {
            throw new UploadRefused(Text::_('COM_JOOMCCK_FILE_EMPTY'));
        }

        if ($size > $most) {
            throw new UploadRefused(Text::sprintf('COM_JOOMCCK_FILE_TOO_LARGE', FileTypes::sizeText($most)));
        }

        if ($this->store->waiting($user) >= ((int) $user->id > 0 ? self::WAITING : self::WAITING_GUEST)) {
            throw new UploadRefused(Text::_('COM_JOOMCCK_FILE_TOO_MANY_WAITING'));
        }

        return $this->store->begin($field->id, $name, $size, (string) $field->params->get('folder', ''), $user);
    }

    private function running(int $id, FieldDefinition $field, User $user): StoredFile
    {
        $file = $this->store->find($id);

        if ($file?->state !== FileState::Uploading || $file->fieldId !== $field->id || !$this->store->isOwner($file, $user)) {
            throw new UploadRefused(Text::_('COM_JOOMCCK_FILE_NOT_ARRIVED'));
        }

        return $file;
    }

    /** @return int How much of the file is here now. When it is not what the browser thinks, it goes on from there. */
    private function append(StoredFile $file, string $sent, int $offset): int
    {
        $target = @fopen($this->store->pathOf($file), 'ab');
        $source = @fopen($sent, 'rb');

        if ($target === false || $source === false || !flock($target, LOCK_EX)) {
            throw new UploadRefused(Text::_('COM_JOOMCCK_FILE_NOT_ARRIVED'));
        }

        $here = (int) fstat($target)['size'];

        if ($here === $offset) {
            // One byte more than announced is enough to know that something is wrong.
            stream_copy_to_stream($source, $target, $file->size - $here + 1);
            fflush($target);
            $here = (int) fstat($target)['size'];
        }

        flock($target, LOCK_UN);
        fclose($target);
        fclose($source);

        if ($here > $file->size) {
            $this->store->delete($file);

            throw new UploadRefused(Text::_('COM_JOOMCCK_FILE_NOT_ARRIVED'));
        }

        return $here;
    }

    /** @return array<string, mixed> The columns that are known now */
    private function inspect(StoredFile $file, FileField $type, FieldDefinition $field): array
    {
        $path = $this->store->pathOf($file);
        $info = [];

        // The endings were checked before; here it is about what is inside.
        $isSafe = InputFilter::isSafeFile(
            ['name' => $file->name, 'type' => '', 'tmp_name' => $path, 'error' => 0, 'size' => $file->size],
            ['forbidden_extensions' => [], 'fobidden_ext_in_content' => false, 'shorttag_in_content' => false]
        );

        if (!FileTypes::matches($path, $file->ext) || !$isSafe) {
            throw new UploadRefused(Text::sprintf('COM_JOOMCCK_FILE_CONTENT', $file->ext));
        }

        if ($type->kind() === FileTypes::AUDIO) {
            $tags = AudioTags::read($path);

            return ['info' => json_encode($tags ? ['tags' => $tags] : [], JSON_UNESCAPED_UNICODE)];
        }

        if ($type->kind() !== FileTypes::PICTURE) {
            return [];
        }

        $found = Pictures::measure($path, $file->ext);

        if ($found === null) {
            throw new UploadRefused(Text::sprintf('COM_JOOMCCK_FILE_CONTENT', $file->ext));
        }

        if (!Pictures::fits($found['width'], $found['height'])) {
            throw new UploadRefused(Text::sprintf('COM_JOOMCCK_FILE_TOO_MANY_PIXELS', $found['width'], $found['height']));
        }

        $largest = $type->largest($field);

        if ($largest !== null && $found['info'] === [] && $largest->of($found['width'], $found['height']) !== [$found['width'], $found['height']]
            && $this->pictures->shrink($path, $file->ext, $largest)) {
            clearstatcache(true, $path);
            $found = Pictures::measure($path, $file->ext) ?? $found;
        }

        return [
            'width'  => $found['width'],
            'height' => $found['height'],
            'size'   => (int) filesize($path),
            'info'   => json_encode($found['info']),
        ];
    }

    /** The name as people see it, without what could trick them or a computer. */
    public static function cleanName(string $name): string
    {
        $name = basename(strtr(mb_scrub($name, 'UTF-8'), '\\', '/'));
        $name = trim(preg_replace('/[\x00-\x1F\x7F<>:"|?*\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}]+/u', ' ', $name), " .\t");
        $ext  = FileTypes::of($name);

        return rtrim(mb_substr(pathinfo($name, PATHINFO_FILENAME), 0, 170)) . ($ext !== '' ? '.' . $ext : '');
    }
}

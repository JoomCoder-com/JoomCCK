<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Files;

use Joomla\CMS\Image\Image;
use Joomla\Filesystem\Folder;

\defined('_JEXEC') or die;

/**
 * The smaller copies of pictures. They are made when somebody first looks at them. Copies that everybody may see
 * lie in a public folder under a name nobody can guess, so the web server sends them without PHP. All others stay
 * in the closed folder. A copy holds nothing of what a camera writes into a photo, such as the place.
 */
final class Pictures
{
    private const OPEN = '/media/com_joomcck/pictures';

    public function __construct(private readonly FileStore $store)
    {
    }

    /** The name of all copies of an uploaded picture. */
    public function keyOf(int $fileId): string
    {
        return $this->store->sign('picture' . $fileId);
    }

    /** The same for a picture from Joomla's media manager. A replaced picture gets new copies. */
    public function keyOfMedia(string $path): string
    {
        return $this->store->sign('media' . $path . '|' . (int) @filemtime(JPATH_ROOT . '/' . $path));
    }

    /** The path of the public copy below the root of the site, or '' when there is none yet. */
    public function published(string $key, PictureSize $size, int $scale, string $ext): string
    {
        $path = self::OPEN . $this->place($key) . '/' . $size->file($scale, $ext);

        return is_file(JPATH_ROOT . $path) ? $path : '';
    }

    /** The ending of the copies on this server. */
    public static function ending(): string
    {
        return \function_exists('imagewebp') ? 'webp' : 'jpg';
    }

    /**
     * The path of a copy on the disk; made now if there is none. Null when this server can't make it.
     *
     * @param bool $public May everybody see this picture?
     */
    public function copy(string $source, string $key, PictureSize $size, int $scale, string $ext, bool $public): ?string
    {
        $folder = ($public ? JPATH_ROOT . self::OPEN : $this->store->folder() . '/copies') . $this->place($key);
        $target = $folder . '/' . $size->file($scale, $ext);

        if (is_file($target)) {
            return $target;
        }

        if (!is_file($source) || !(is_dir($folder) || Folder::create($folder))) {
            return null;
        }

        foreach (glob($folder . '/' . $size->name . '-*') ?: [] as $old) {
            // Made with other settings.
            if (!str_starts_with(basename($old), substr($size->file(1, ''), 0, -1))) {
                @unlink($old);
            }
        }

        // Two people can look at the same moment: each writes a file of their own, and the last one stays.
        $draft = $target . '.' . bin2hex(random_bytes(4));

        try {
            $done = $ext === self::ending() ? $this->write($source, $draft, $size, $scale) : copy($source, $draft);
        } catch (\Throwable) {
            $done = false;
        }

        if (!$done || !@rename($draft, $target)) {
            @unlink($draft);

            return is_file($target) ? $target : null;
        }

        return $target;
    }

    /** Makes the original itself smaller, for fields that do not keep large pictures. */
    public function shrink(string $path, string $ext, PictureSize $size): bool
    {
        $type = match ($ext) {
            'png'   => IMAGETYPE_PNG,
            'gif'   => IMAGETYPE_GIF,
            'webp'  => IMAGETYPE_WEBP,
            'avif'  => IMAGETYPE_AVIF,
            default => IMAGETYPE_JPEG,
        };

        try {
            return $this->write($path, $path . '.small', $size, 1, $type) && rename($path . '.small', $path);
        } catch (\Throwable) {
            @unlink($path . '.small');

            return false;
        }
    }

    /** @param int[] $fileIds Takes the copies out of the public folder. */
    public function withdraw(array $fileIds): void
    {
        $this->remove(JPATH_ROOT . self::OPEN, $fileIds);
    }

    /** @param int[] $fileIds */
    public function forget(array $fileIds): void
    {
        $this->withdraw($fileIds);
        $this->remove($this->store->folder() . '/copies', $fileIds);
    }

    /** Deletes the copies of all pictures. They are made again when somebody looks at them. */
    public function clear(bool $onlyPublic = false): void
    {
        foreach ($onlyPublic ? [JPATH_ROOT . self::OPEN] : [JPATH_ROOT . self::OPEN, $this->store->folder() . '/copies'] as $folder) {
            if (is_dir($folder)) {
                // Under a new name first: from this moment on nobody finds them, however long deleting takes.
                $old = $folder . '-' . bin2hex(random_bytes(8));
                Folder::delete(@rename($folder, $old) ? $old : $folder);
            }
        }
    }

    /**
     * Width and height as people see them, and if it moves: GD can't resize an animation, so that is shown as it is.
     *
     * @return array{width: int, height: int, info: array<string, bool>}|null
     */
    public static function measure(string $path, string $ext): ?array
    {
        $found = @getimagesize($path);

        if (!$found || $found[0] < 1 || $found[1] < 1) {
            return null;
        }

        [$width, $height] = self::turn($path) % 180 === 0 ? [$found[0], $found[1]] : [$found[1], $found[0]];

        return ['width' => $width, 'height' => $height, 'info' => self::moves($path, $ext) ? ['animated' => true] : []];
    }

    /** Has this server enough memory to make a smaller copy? */
    public static function fits(int $width, int $height): bool
    {
        $limit = ini_parse_quantity((string) \ini_get('memory_limit'));

        if ($limit > 0 && $limit < 536870912) {
            // Many servers allow more for a while.
            @ini_set('memory_limit', '512M');
            $limit = ini_parse_quantity((string) \ini_get('memory_limit'));
        }

        return $limit <= 0 || $width * $height * 5.5 < $limit - memory_get_usage() - 16777216;
    }

    private function write(string $source, string $target, PictureSize $size, int $scale, int $type = 0): bool
    {
        $found = getimagesize($source);

        if (!$found || !self::fits($found[0], $found[1])) {
            return false;
        }

        $image = new Image($source);
        $angle = self::turn($source);

        $lies  = $angle % 180 !== 0;

        [$width, $height] = $lies
            ? array_reverse($size->of($image->getHeight(), $image->getWidth(), $scale))
            : $size->of($image->getWidth(), $image->getHeight(), $scale);

        if ($size->crop) {
            $image->cropResize($width, $height, false);
        } elseif ($width < $image->getWidth() || $height < $image->getHeight()) {
            $image->resize($width, $height, false, Image::SCALE_FILL);
        }

        // Last, when it is small: turning a whole photo needs three times the memory.
        if ($angle !== 0) {
            $image->rotate($angle, -1, false);
        }

        $type = $type ?: (self::ending() === 'webp' ? IMAGETYPE_WEBP : IMAGETYPE_JPEG);
        // PNG counts from 0 (fast) to 9 (small), the others from 0 to 100.
        $done = $image->toFile($target, $type, ['quality' => $type === IMAGETYPE_PNG ? 6 : $size->quality]);
        $image->destroy();

        return $done;
    }

    /** Phones save photos lying on their side, with a note how to turn them. */
    private static function turn(string $path): int
    {
        $notes = \function_exists('exif_read_data') && @exif_imagetype($path) === IMAGETYPE_JPEG ? @exif_read_data($path) : [];

        return [3 => 180, 6 => 270, 8 => 90][(int) ($notes['Orientation'] ?? 0)] ?? 0;
    }

    private static function moves(string $path, string $ext): bool
    {
        if ($ext === 'webp') {
            $head = (string) file_get_contents($path, false, null, 0, 21);

            return substr($head, 12, 4) === 'VP8X' && (\ord($head[20] ?? "\0") & 2) === 2;
        }

        if ($ext !== 'gif') {
            return false;
        }

        // Every frame starts with these bytes.
        return preg_match_all('#\x00\x21\xF9\x04.{4}\x00[\x2C\x21]#s', (string) file_get_contents($path)) > 1;
    }

    private function place(string $key): string
    {
        return '/' . substr($key, 0, 2) . '/' . $key;
    }

    private function remove(string $folder, array $fileIds): void
    {
        foreach ($fileIds as $id) {
            $copies = $folder . $this->place($this->keyOf((int) $id));

            if (is_dir($copies)) {
                Folder::delete($copies);
            }
        }
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Files;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Helper\MediaHelper;
use Joomla\Filesystem\Folder;

\defined('_JEXEC') or die;

/** Pictures in the images folder of this website. They are public files, managed with Joomla's media manager. */
final class MediaPicture
{
    /** The folder all of them are in, below the root of the site. */
    public static function root(): string
    {
        return trim((string) ComponentHelper::getParams('com_media')->get('image_path', 'images'), '/') ?: 'images';
    }

    /**
     * What a record keeps about a picture: its path and size. Only the path when there is no such picture, so the
     * field can say so.
     *
     * @param string $value A path, or what Joomla's media field makes of it
     *
     * @return array<string, mixed>|null Null for an empty value
     */
    public static function row(string $value): ?array
    {
        $path = ltrim(strtr(rawurldecode(trim((string) MediaHelper::getCleanMediaFieldValue($value))), '\\', '/'), '/');

        if ($path === '') {
            return null;
        }

        $ext   = FileTypes::of($path);
        $root  = realpath(JPATH_ROOT . '/' . self::root());
        $file  = realpath(JPATH_ROOT . '/' . $path);
        $found = $root && $file && str_starts_with($file, $root . DIRECTORY_SEPARATOR) && FileTypes::kind($ext) === FileTypes::PICTURE
            ? Pictures::measure($file, $ext) : null;

        return ['media' => $path] + ($found ? ['width' => $found['width'], 'height' => $found['height']] + $found['info'] : []);
    }

    /**
     * The pictures of one folder, for a list to choose from.
     *
     * @param string $folder Below the images folder
     *
     * @return array<string, string> Path => name to show
     */
    public static function inFolder(string $folder, bool $withBelow): array
    {
        $base = self::root();
        $path = $base . ($folder !== '' ? '/' . trim(strtr($folder, '\\', '/'), '/') : '');

        if (!is_dir(JPATH_ROOT . '/' . $path) || preg_match('#(^|/)\.\.?(/|$)#', $path)) {
            return [];
        }

        $found = [];

        foreach (Folder::files(JPATH_ROOT . '/' . $path, '\.(jpe?g|png|gif|webp|avif)$', $withBelow, true) as $file) {
            $name = ltrim(substr(strtr($file, '\\', '/'), \strlen(strtr(JPATH_ROOT, '\\', '/') . '/' . $path)), '/');

            $found[$path . '/' . $name] = $name;
        }

        natcasesort($found);

        return $found;
    }
}

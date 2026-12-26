<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Files;

use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\HTML\HTMLHelper;

\defined('_JEXEC') or die;

/** What JoomCCK knows about file endings: which ones a field can use, and how a file is sent. */
final class FileTypes
{
    public const PICTURE = 'picture';
    public const AUDIO   = 'audio';
    public const VIDEO   = 'video';

    /** Ending => what it is, the type it is sent as, and if browsers can show or play it. */
    private const KNOWN = [
        'jpg'  => [self::PICTURE, 'image/jpeg', true],
        'jpeg' => [self::PICTURE, 'image/jpeg', true],
        'png'  => [self::PICTURE, 'image/png', true],
        'gif'  => [self::PICTURE, 'image/gif', true],
        'webp' => [self::PICTURE, 'image/webp', true],
        'avif' => [self::PICTURE, 'image/avif', true],
        'mp3'  => [self::AUDIO, 'audio/mpeg', true],
        'm4a'  => [self::AUDIO, 'audio/mp4', true],
        'aac'  => [self::AUDIO, 'audio/aac', true],
        'ogg'  => [self::AUDIO, 'audio/ogg', true],
        'oga'  => [self::AUDIO, 'audio/ogg', true],
        'opus' => [self::AUDIO, 'audio/ogg', true],
        'wav'  => [self::AUDIO, 'audio/wav', true],
        'flac' => [self::AUDIO, 'audio/flac', true],
        'weba' => [self::AUDIO, 'audio/webm', true],
        'wma'  => [self::AUDIO, 'audio/x-ms-wma', false],
        'aiff' => [self::AUDIO, 'audio/aiff', false],
        'mp4'  => [self::VIDEO, 'video/mp4', true],
        'm4v'  => [self::VIDEO, 'video/mp4', true],
        'webm' => [self::VIDEO, 'video/webm', true],
        'ogv'  => [self::VIDEO, 'video/ogg', true],
        'mov'  => [self::VIDEO, 'video/quicktime', true],
        'avi'  => [self::VIDEO, 'video/x-msvideo', false],
        'mpeg' => [self::VIDEO, 'video/mpeg', false],
        'mpg'  => [self::VIDEO, 'video/mpeg', false],
        'mkv'  => [self::VIDEO, 'video/x-matroska', false],
        'flv'  => [self::VIDEO, 'video/x-flv', false],
        'wmv'  => [self::VIDEO, 'video/x-ms-wmv', false],
        'pdf'  => ['document', 'application/pdf', true],
        'txt'  => ['document', 'text/plain; charset=utf-8', true],
        'csv'  => ['document', 'text/csv', false],
        'rtf'  => ['document', 'application/rtf', false],
        'doc'  => ['document', 'application/msword', false],
        'docx' => ['document', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', false],
        'xls'  => ['document', 'application/vnd.ms-excel', false],
        'xlsx' => ['document', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', false],
        'ppt'  => ['document', 'application/vnd.ms-powerpoint', false],
        'pptx' => ['document', 'application/vnd.openxmlformats-officedocument.presentationml.presentation', false],
        'odt'  => ['document', 'application/vnd.oasis.opendocument.text', false],
        'ods'  => ['document', 'application/vnd.oasis.opendocument.spreadsheet', false],
        'odp'  => ['document', 'application/vnd.oasis.opendocument.presentation', false],
        'epub' => ['document', 'application/epub+zip', false],
        'zip'  => ['archive', 'application/zip', false],
    ];

    /** Never, whatever the settings say: a browser or a web server could run them. Joomla's own list comes on top. */
    private const NEVER = ['html', 'htm', 'xhtml', 'xht', 'shtml', 'mht', 'mhtml', 'svg', 'svgz', 'xml', 'xsl', 'js', 'mjs', 'htaccess', 'htpasswd', 'ini', 'swf'];

    /**
     * The endings in a setting such as "jpg, png", without the ones that are never allowed.
     *
     * @param string $kind Only endings of this kind; '' for any file
     *
     * @return string[]
     */
    public static function endings(string $setting, string $kind = ''): array
    {
        $found = array_filter(
            array_map(static fn (string $ext) => ltrim($ext, '.*'), preg_split('/[\s,;|]+/', strtolower($setting), -1, PREG_SPLIT_NO_EMPTY)),
            static fn (string $ext) => preg_match('/^[a-z0-9]{1,12}$/', $ext) === 1
                && !\in_array($ext, self::NEVER, true)
                && !\in_array($ext, InputFilter::FORBIDDEN_FILE_EXTENSIONS, true)
                && ($kind === '' || self::kind($ext) === $kind)
        );

        return array_values(array_unique($found));
    }

    public static function of(string $name): string
    {
        return strtolower(pathinfo($name, PATHINFO_EXTENSION));
    }

    public static function kind(string $ext): string
    {
        return self::KNOWN[$ext][0] ?? '';
    }

    /** The type in the answer to the browser. It comes from this list, never from the person who uploaded the file. */
    public static function mime(string $ext): string
    {
        return self::KNOWN[$ext][1] ?? 'application/octet-stream';
    }

    /** A size as people read it: "820 kB", "2.4 MB". */
    public static function sizeText(int $bytes): string
    {
        return (string) HTMLHelper::_('number.bytes', $bytes, 'auto', $bytes < 1048576 || $bytes % 1048576 === 0 ? 0 : 1);
    }

    /** Can a browser show or play it? Anything else is only offered as a download. */
    public static function opens(string $ext): bool
    {
        return self::KNOWN[$ext][2] ?? false;
    }

    /** Does the content look like the ending says? */
    public static function matches(string $path, string $ext): bool
    {
        $found = strtolower((string) (new \finfo(FILEINFO_MIME_TYPE))->file($path));
        $kind  = self::kind($ext);

        if ($kind === self::PICTURE) {
            return $found === self::mime($ext);
        }

        if ($kind === self::AUDIO || $kind === self::VIDEO) {
            // PHP can't name every sound and film, but it always knows text.
            return preg_match('#^(audio|video)/|^application/(ogg|octet-stream|mp4|x-font-gdos|vnd\.rn-realmedia)$#', $found) === 1;
        }

        if ($ext === 'pdf') {
            return $found === 'application/pdf';
        }

        // Something a browser would run, behind another ending.
        return preg_match('#html|svg|x-php|javascript|x-httpd#', $found) !== 1;
    }
}

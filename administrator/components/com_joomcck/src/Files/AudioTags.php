<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Files;

\defined('_JEXEC') or die;

/** Reads artist, album, year, comment and genre from an MP3 file (ID3 version 1, 2.3 and 2.4). */
final class AudioTags
{
    private const FRAMES = ['TPE1' => 'artist', 'TALB' => 'album', 'TYER' => 'year', 'TDRC' => 'year', 'TCON' => 'genre', 'COMM' => 'comment'];

    /** @return array<string, string> Only what is in the file */
    public static function read(string $path): array
    {
        $file = @fopen($path, 'rb');

        if ($file === false) {
            return [];
        }

        $tags = self::version2($file) ?: self::version1($file);
        fclose($file);

        return array_filter(array_map(
            static fn (string $text) => mb_substr(trim(preg_replace('/[\x00-\x1F]+/', ' ', mb_scrub($text, 'UTF-8'))), 0, 190),
            $tags
        ), 'strlen');
    }

    /** @param resource $file */
    private static function version2($file): array
    {
        $head = (string) fread($file, 10);

        if (!str_starts_with($head, 'ID3') || \strlen($head) < 10 || !\in_array($version = \ord($head[3]), [3, 4], true)) {
            return [];
        }

        // The text frames come before the cover picture in most files; half a megabyte is enough for them.
        $data = (string) fread($file, min(self::number(substr($head, 6, 4), true), 524288));
        $tags = [];
        $at   = 0;

        while ($at + 10 < \strlen($data) && preg_match('/^[A-Z0-9]{4}$/', $id = substr($data, $at, 4))) {
            $size = self::number(substr($data, $at + 4, 4), $version === 4);
            $body = substr($data, $at + 10, $size);
            $at  += 10 + $size;

            if (isset(self::FRAMES[$id]) && $body !== '') {
                $text = $id === 'COMM' ? self::comment($body) : self::text($body[0], substr($body, 1));
                $tags[self::FRAMES[$id]] ??= self::FRAMES[$id] === 'year' ? substr(trim($text), 0, 4) : preg_replace('/^\(\d+\)(?=.)/', '', $text);
            }
        }

        return $tags;
    }

    /** @param resource $file */
    private static function version1($file): array
    {
        $data = fseek($file, -128, SEEK_END) === 0 ? (string) fread($file, 128) : '';

        if (\strlen($data) !== 128 || !str_starts_with($data, 'TAG')) {
            return [];
        }

        $part = static fn (int $from, int $length) => mb_convert_encoding(rtrim(explode("\0", substr($data, $from, $length))[0]), 'UTF-8', 'ISO-8859-1');

        return ['artist' => $part(33, 30), 'album' => $part(63, 30), 'year' => $part(93, 4), 'comment' => $part(97, 28)];
    }

    /** Language, a short title, then the comment itself. */
    private static function comment(string $body): string
    {
        $wide = \in_array($body[0], ["\1", "\2"], true);
        $rest = substr($body, 4);
        $end  = 0;

        while ($end < \strlen($rest) && substr($rest, $end, $wide ? 2 : 1) !== ($wide ? "\0\0" : "\0")) {
            $end += $wide ? 2 : 1;
        }

        return self::text($body[0], substr($rest, $end + ($wide ? 2 : 1)));
    }

    private static function text(string $encoding, string $text): string
    {
        $from = match ($encoding) {
            "\1"    => str_starts_with($text, "\xFE\xFF") ? 'UTF-16BE' : 'UTF-16LE',
            "\2"    => 'UTF-16BE',
            "\3"    => 'UTF-8',
            default => 'ISO-8859-1',
        };
        $text = $encoding === "\1" ? preg_replace('/^(\xFF\xFE|\xFE\xFF)/', '', $text) : $text;

        return str_replace("\0", ' ', mb_convert_encoding($text, 'UTF-8', $from));
    }

    /** Four bytes, in some places with only seven bits in use. */
    private static function number(string $bytes, bool $sevenBits): int
    {
        $number = 0;

        foreach (str_split(str_pad($bytes, 4, "\0")) as $byte) {
            $number = ($number << ($sevenBits ? 7 : 8)) | (\ord($byte) & ($sevenBits ? 0x7F : 0xFF));
        }

        return $number;
    }
}

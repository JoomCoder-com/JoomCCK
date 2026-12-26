<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Files;

use Joomla\CMS\Factory;

\defined('_JEXEC') or die;

/** Sends a file to the browser. Players can ask for a part of it, so people can jump to any place. */
final class FileSender
{
    /**
     * @param bool $open    Show it in the browser if that can show it, instead of saving it
     * @param int  $seconds How long this one browser may keep it
     */
    public static function send(string $path, string $name, string $ext, bool $open, int $seconds = 0): void
    {
        $asks  = Factory::getApplication()->getInput()->server;
        $size  = (int) @filesize($path);
        $mark  = '"' . md5($path . '|' . $size . '|' . (int) @filemtime($path)) . '"';
        $open  = $open && FileTypes::opens($ext);
        $ascii = preg_replace('/[^A-Za-z0-9._ -]+/', '_', $name);

        // Other requests of this person can go on meanwhile.
        session_write_close();
        @set_time_limit(0);
        @ini_set('zlib.output_compression', 'Off');

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header_remove('Pragma');
        header_remove('Expires');
        header('Content-Type: ' . FileTypes::mime($ext));
        header('Content-Disposition: ' . ($open ? 'inline' : 'attachment') . '; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($name));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, ' . ($seconds > 0 ? 'max-age=' . $seconds : 'no-cache'));
        header('ETag: ' . $mark);
        header('Accept-Ranges: bytes');
        header('Cross-Origin-Resource-Policy: same-origin');

        // Whatever is in the file, it can't act as a page of this site. PDF viewers don't start with this rule.
        if ($ext !== 'pdf') {
            header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; media-src 'self'; img-src 'self'; sandbox");
        }

        if (trim($asks->getString('HTTP_IF_NONE_MATCH', '')) === $mark) {
            http_response_code(304);

            return;
        }

        [$from, $to] = [0, $size - 1];

        if (preg_match('/^bytes=(\d*)-(\d*)$/', $asks->getString('HTTP_RANGE', ''), $asked) && $asked[1] . $asked[2] !== '') {
            $from = $asked[1] === '' ? max(0, $size - (int) $asked[2]) : (int) $asked[1];
            $to   = $asked[1] === '' || $asked[2] === '' ? $size - 1 : min((int) $asked[2], $size - 1);

            if ($from > $to) {
                http_response_code(416);
                header('Content-Range: bytes */' . $size);

                return;
            }

            http_response_code(206);
            header('Content-Range: bytes ' . $from . '-' . $to . '/' . $size);
        }

        header('Content-Length: ' . ($to - $from + 1));

        if ($asks->getString('REQUEST_METHOD', 'GET') === 'HEAD') {
            return;
        }

        $file = fopen($path, 'rb');
        fseek($file, $from);
        $left = $to - $from + 1;

        while ($left > 0 && !feof($file) && !connection_aborted()) {
            $data  = (string) fread($file, min(262144, $left));
            $left -= \strlen($data);
            echo $data;
            flush();
        }

        fclose($file);
    }
}

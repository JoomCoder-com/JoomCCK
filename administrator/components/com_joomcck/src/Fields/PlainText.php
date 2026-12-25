<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Fields;

\defined('_JEXEC') or die;

/** What HTML or stored data says, as one line of plain text. It is not escaped. */
final class PlainText
{
    public static function fromHtml(string $html): string
    {
        // A space where a block ends, so the last word of one line and the first of the next stay two words.
        $text = strip_tags(preg_replace('#<(br|/p|/div|/li|/h[1-6]|/t[dhr]|/blockquote)\b#i', ' $0', $html) ?? $html);

        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
    }

    /** Every text and number inside a value with several parts. */
    public static function fromData(mixed $data, int $length = 2000): string
    {
        $parts = [];
        $data  = (array) $data;

        array_walk_recursive($data, static function (mixed $part) use (&$parts): void {
            $text = \is_object($part) ? self::fromData((array) $part) : self::fromHtml((string) $part);

            if ($text !== '') {
                $parts[] = $text;
            }
        });

        return mb_substr(implode(', ', array_unique($parts)), 0, $length);
    }
}

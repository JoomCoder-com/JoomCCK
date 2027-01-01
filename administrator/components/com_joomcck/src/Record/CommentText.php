<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

use JoomCoder\Component\Joomcck\Administrator\Fields\PlainText;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Turns what somebody typed into the HTML that is stored. Anybody may write it, so only a few tags are left. */
final class CommentText
{
    public const LENGTH = 20000;

    private const TAGS = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'ul', 'ol', 'li', 'blockquote', 'code', 'pre', 'a'];

    /** @param bool $isRich Does it come from an editor, or is it plain text? */
    public static function toStore(string $typed, bool $isRich): string
    {
        $typed = trim(str_replace(["\r\n", "\r"], "\n", mb_scrub($typed, 'UTF-8')));
        // Without JavaScript the editor is a plain text area.
        $html  = $isRich && strip_tags($typed) !== $typed ? self::clean($typed) : self::fromPlain($typed);

        if (PlainText::fromHtml($html) === '') {
            throw new InvalidRecord(['text' => Text::_('COM_JOOMCCK_ERROR_COMMENT_EMPTY')]);
        }

        if (mb_strlen($isRich ? $html : $typed) > self::LENGTH) {
            throw new InvalidRecord(['text' => Text::sprintf('COM_JOOMCCK_ERROR_COMMENT_LONG', self::LENGTH)]);
        }

        return $html;
    }

    /** For the form without an editor. */
    public static function toPlain(string $html): string
    {
        $text = preg_replace(['#\s*<br\s*/?>\s*#i', '#</(p|div|blockquote|pre|ul|ol|h[1-6])>\s*#i', '#</li>\s*#i'], ["\n", "\n\n", "\n"], $html);

        return trim(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /** The text of a stored comment as people read it, for a search: in a query, without its tags and with the signs that are written as names. */
    public static function sqlPlain(DatabaseInterface $db, string $column): string
    {
        $sql = 'REGEXP_REPLACE(' . $db->quoteName($column) . ", '<[^>]*>', '')";

        // "&" last, or "&amp;lt;" becomes "<".
        foreach (['&quot;' => '"', '&#039;' => "'", '&nbsp;' => ' ', '&lt;' => '<', '&gt;' => '>', '&amp;' => '&'] as $name => $sign) {
            $sql = 'REPLACE(' . $sql . ', ' . $db->quote($name) . ', ' . $db->quote($sign) . ')';
        }

        return $sql;
    }

    /** Text as it was typed: an empty line starts a new paragraph, and addresses are links. */
    public static function fromPlain(string $text): string
    {
        $parts = preg_split('/\n\s*\n/', htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), -1, PREG_SPLIT_NO_EMPTY);

        return implode('', array_map(static fn (string $part) => '<p>' . str_replace("\n", '<br>', self::withLinks(trim($part))) . '</p>', $parts));
    }

    /** @param string $text Escaped already, so a quotation mark or a bracket next to an address is an entity */
    private static function withLinks(string $text): string
    {
        return preg_replace_callback('~\bhttps?://(?:(?!&(?:quot|lt|gt|#0?39);)[^\s<])+~i', static function (array $found): string {
            $url = preg_replace('~(?:&amp;|[.,;:!?)])+$~', '', $found[0]);

            return '<a href="' . $url . '">' . $url . '</a>' . substr($found[0], \strlen($url));
        }, $text);
    }

    /** Leaves only the tags a comment can have. */
    public static function clean(string $html): string
    {
        $html = InputFilter::getInstance(self::TAGS, ['href'], InputFilter::ONLY_ALLOW_DEFINED_TAGS, InputFilter::ONLY_ALLOW_DEFINED_ATTRIBUTES)->clean($html, 'html');

        // Only addresses of web pages and mail; the filter knows the dangerous ones, this list the good ones.
        return preg_replace_callback(
            '#<a\b[^>]*>#i',
            static fn (array $tag) => preg_match('/\shref="((?:https?:\/\/|mailto:)[^"<>\s]+)"/i', $tag[0], $link) ? '<a href="' . $link[1] . '">' : '<a>',
            $html
        );
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Activity;

use Joomla\CMS\Mail\MailTemplate;

\defined('_JEXEC') or die;

/**
 * Joomla's mail template, but what people wrote is always text: also in a list, and in a mail in HTML with the layout of
 * Joomla, where some versions put it in as it is. And words in braces that people wrote are not replaced.
 *
 * Give it what goes into plain text as plain data.
 */
final class MessageMail extends MailTemplate
{
    protected function replaceTags($text, $tags, $isHtml = false)
    {
        // Not every version says that this is the HTML. The only other text with this data is the subject.
        $isHtml = $isHtml || ($tags === $this->data && preg_match('/<[a-z!]/i', (string) $text) === 1);

        return self::filled((string) $text, $tags, $isHtml);
    }

    /** @param array<string, string|array<int, array>> $tags A list has one set of tags for each of its rows */
    private static function filled(string $text, array $tags, bool $isHtml): string
    {
        $lists = array_keys(array_filter($tags, \is_array(...)));
        $words = array_diff(array_keys($tags), $lists);
        $oneOf = static fn (array $names): string => $names === [] ? '(?!)' : implode('|', array_map(static fn (string $name) => preg_quote($name, '~'), $names));

        return preg_replace_callback(
            '~\{(' . $oneOf($lists) . ')\}(.*?)\{/\1\}|\{(' . $oneOf($words) . ')\}~si',
            static fn (array $found): string => match (true) {
                isset($found[3]) && $isHtml => htmlspecialchars((string) $tags[strtoupper($found[3])], ENT_QUOTES, 'UTF-8'),
                isset($found[3])            => (string) $tags[strtoupper($found[3])],
                default                     => implode('', array_map(static fn (array $row) => self::filled($found[2], $row, $isHtml), $tags[strtoupper($found[1])])),
            },
            $text
        );
    }
}

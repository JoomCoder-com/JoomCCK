<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Activity;

\defined('_JEXEC') or die;

/** A message in words, as the person it is for may read it. */
final class ToldMessage
{
    public function __construct(
        public readonly Message $message,
        /** One sentence, without HTML */
        public readonly string $text,
        private readonly string $html,
        /** Where it can be seen; empty when it is not there any more, or not for this person */
        public readonly string $url,
        /** The start of the comment it is about, or '' */
        public readonly string $quote,
        /** Is it about something this person can't see any more? Then the text only says that. */
        public readonly bool $isGone = false
    ) {
    }

    /** The same as the text, as HTML: the title of the record is a link. */
    public function html(): string
    {
        return $this->html;
    }
}

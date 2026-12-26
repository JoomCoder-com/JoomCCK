<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

\defined('_JEXEC') or die;

/** What people think of a record, or of one side of it like "Price". */
final class RatingLine
{
    public function __construct(
        /** Empty when the type has only one rating */
        public readonly string $label,
        /** 0 to 5; 0 is "no result yet" */
        public readonly float $stars,
        public readonly int $votes
    ) {
    }
}

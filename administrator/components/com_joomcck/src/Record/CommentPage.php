<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

\defined('_JEXEC') or die;

/** One page of the comments of a record. */
final class CommentPage
{
    /** @param Comment[] $items The comments of this page, each with its answers */
    public function __construct(
        public readonly array $items,
        /** All comments and answers this person can read, on all pages */
        public readonly int $total,
        public readonly int $page = 1,
        public readonly int $pages = 1
    ) {
    }
}

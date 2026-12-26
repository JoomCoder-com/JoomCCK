<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

\defined('_JEXEC') or die;

/** A tag. The same tag can be on records of every App. */
final class Tag
{
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        /** How often a list was opened with it */
        public readonly int $hits = 0,
        /** On how many records it is, when that was asked for */
        public readonly int $records = 0,
        /** The user who put it on the record it came with */
        public readonly int $addedBy = 0
    ) {
    }

    /** For addresses: the number finds it, the words are for people. */
    public function slug(): string
    {
        return $this->id . '-' . trim(preg_replace('/[^\p{L}\p{N}]+/u', '-', mb_strtolower($this->title)), '-');
    }
}

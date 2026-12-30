<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

\defined('_JEXEC') or die;

/** What somebody filled in and did not save. */
final class Draft
{
    /**
     * @param array<string, mixed> $answers  As the form sends them
     * @param int                  $version  The version of the record it was started from, 0 for a new one
     * @param string               $modified In UTC, as in the database
     */
    public function __construct(
        public readonly int $id,
        public readonly array $answers,
        public readonly int $version,
        public readonly string $modified
    ) {
    }
}

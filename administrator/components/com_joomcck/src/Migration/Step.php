<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Migration;

\defined('_JEXEC') or die;

/** One part of the upgrade. It works in small pieces, so it can stop and go on at any time. */
interface Step
{
    public function total(): int;

    /**
     * Does the next piece, for what comes after this id.
     *
     * @return array{lastId: int, done: int}|null How far it came and how many it did, or null when nothing is left
     */
    public function next(int $lastId): ?array;

    /** Does Joomla allow this work in a transaction? Then a piece and the note how far it came are saved together. */
    public function inTransaction(): bool;
}

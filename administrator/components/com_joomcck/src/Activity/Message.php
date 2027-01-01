<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Activity;

\defined('_JEXEC') or die;

/** What one person is told. It only says what happened: the words come when it is read, in the language of the person. */
final class Message
{
    /** @param array<string, mixed> $more See HappenedEvent */
    public function __construct(
        public readonly int $id,
        public readonly int $userId,
        public readonly int $appId,
        public readonly int $recordId,
        public readonly int $commentId,
        public readonly Happening $what,
        /** Who did it; 0 for a guest */
        public readonly int $byId,
        /** The name of a guest */
        public readonly string $byName,
        /** The title of the record when it happened */
        public readonly string $title,
        public readonly array $more,
        public readonly string $created,
        public readonly bool $isRead
    ) {
    }
}

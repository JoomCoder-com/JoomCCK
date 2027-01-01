<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Activity;

use JoomCoder\Component\Joomcck\Administrator\Record\Comment;
use JoomCoder\Component\Joomcck\Administrator\Record\Record;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use Joomla\CMS\User\User;
use Joomla\Event\Event;

\defined('_JEXEC') or die;

/**
 * Tells plugins that something happened. It is saved already, so nothing can be stopped or changed here, and a mistake in
 * a plugin is only written into the log.
 */
final class HappenedEvent extends Event
{
    public const NAME = 'onJoomcckHappened';

    /** @param array<string, mixed> $more What else there is to know: "stars" of a rating, "vote" for a comment (1 or -1), "tags" (the new ones) */
    public function __construct(
        public readonly Happening $what,
        public readonly AppDefinition $app,
        /** As it is stored now, with everything in it: ask the policy before you show something of it to somebody. */
        public readonly Record $record,
        /** The comment it is about. One that was deleted is here as it was. */
        public readonly ?Comment $comment,
        /** Who did it. A guest has the id 0, and null means that only time passed. */
        public readonly ?User $by,
        public readonly array $more = []
    ) {
        parent::__construct(self::NAME);
    }
}

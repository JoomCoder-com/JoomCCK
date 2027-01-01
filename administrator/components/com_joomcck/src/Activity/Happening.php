<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Activity;

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** Everything that can happen to a record or a comment. Plugins hear of it with the event "onJoomcckHappened". */
enum Happening: string
{
    /** People can read it from now on. Told once, also when it is taken down and published again later. */
    case RecordNew          = 'record.new';
    /** It waits for approval: a new one, or one that was changed by somebody who can't publish. */
    case RecordWaits        = 'record.waits';
    /** Somebody published it. When nobody could read it before, "record.new" is told too. */
    case RecordApproved     = 'record.approved';
    case RecordChanged      = 'record.changed';
    case RecordUnpublished  = 'record.unpublished';
    case RecordArchived     = 'record.archived';
    case RecordDeleted      = 'record.deleted';
    case RecordFeatured     = 'record.featured';
    /** The time it was featured for is over. */
    case RecordFeaturedOver = 'record.featured_over';
    /** The time it was published for is over. */
    case RecordEnded        = 'record.ended';
    case RecordTagged       = 'record.tagged';
    case RecordRated        = 'record.rated';
    case CommentNew         = 'comment.new';
    /** The new comment answers another one. "comment.new" is told too. */
    case CommentAnswered    = 'comment.answered';
    case CommentWaits       = 'comment.waits';
    case CommentApproved    = 'comment.approved';
    case CommentChanged     = 'comment.changed';
    case CommentUnpublished = 'comment.unpublished';
    case CommentDeleted     = 'comment.deleted';
    case CommentRated       = 'comment.rated';

    /** For people who choose what they want to hear. */
    public function title(): string
    {
        return Text::_('COM_JOOMCCK_HAPPENING_' . strtoupper(str_replace('.', '_', $this->value)));
    }

    public function isAboutComment(): bool
    {
        return str_starts_with($this->value, 'comment.');
    }
}

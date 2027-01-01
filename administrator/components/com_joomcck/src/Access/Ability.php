<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Access;

\defined('_JEXEC') or die;

/** Everything a person can be allowed to do. A task without an ability here cannot exist. */
enum Ability: string
{
    case ManageStructure = 'structure.manage';
    case ManageRecords   = 'records.manage';
    case ManageTags      = 'tags.manage';
    case ManageComments  = 'comments.manage';
    case Upgrade         = 'upgrade';
    case ViewApp         = 'app.view';
    case CreateRecord    = 'record.create';
    case EditRecord      = 'record.edit';
    case ChangeState     = 'record.state';
    case DeleteRecord    = 'record.delete';
    case TagRecord       = 'record.tag';
    case RateRecord      = 'record.rate';
    case ReadComments    = 'comment.read';
    case WriteComment    = 'comment.write';
    case ModerateComment = 'comment.moderate';
    case CloseComments   = 'comment.close';
    case Moderate        = 'app.moderate';
}

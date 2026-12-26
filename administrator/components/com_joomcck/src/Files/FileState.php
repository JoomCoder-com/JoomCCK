<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Files;

\defined('_JEXEC') or die;

/** Where a file is in its life. Only an attached file belongs to a record and can be seen by other people. */
enum FileState: int
{
    /** The last part has not arrived yet. */
    case Uploading = 0;
    /** Checked and complete, waiting for its record to be saved. */
    case Ready = 1;
    case Attached = 2;
    /** Copied from JoomCCK 6; the record comes later. */
    case Imported = 3;
    /** Taken out of its record. It leaves the disk as soon as that change is saved. */
    case Removed = -1;
}

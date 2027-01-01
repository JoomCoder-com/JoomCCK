<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** How many comments a record in a list has. */
/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['ui' => $ui, 'record' => $record] = $displayData;

if (!$ui->showsCommentCount($record)) {
    return;
}
?>
<a class="jcck-comment-count" href="<?php echo $this->escape($ui->url($record)); ?>#comments"><?php echo Text::plural('COM_JOOMCCK_N_COMMENTS', $record->comments); ?></a>

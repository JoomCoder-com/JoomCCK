<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;

/**
 * A button that does something with the messages: "task" says what, "id" with which one, or 0 for all. "about" is for
 * people who only hear the page: many buttons with the same word say nothing to them.
 */
/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['page' => $page, 'task' => $task, 'id' => $id, 'text' => $text] = $displayData;
$about = $displayData['about'] ?? '';
?>
<form class="jcck-message-action" action="<?php echo $this->escape($page->url($page->shown)); ?>" method="post">
    <button type="submit" class="jcck-button"<?php echo $about === '' ? '' : ' aria-label="' . $this->escape($text . ': ' . $about) . '"'; ?>><?php echo $this->escape($text); ?></button>
    <input type="hidden" name="option" value="com_joomcck">
    <input type="hidden" name="task" value="message.<?php echo $this->escape($task); ?>">
    <input type="hidden" name="id" value="<?php echo (int) $id; ?>">
    <input type="hidden" name="show" value="<?php echo $this->escape($page->shown); ?>">
    <input type="hidden" name="start" value="<?php echo (int) $page->start; ?>">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>

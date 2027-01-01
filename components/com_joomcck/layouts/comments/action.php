<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use JoomCoder\Component\Joomcck\Site\Helper\RouteHelper;
use Joomla\CMS\HTML\HTMLHelper;

/**
 * A button that does something with the comments: "task" says what, and "values" are sent with it. "text" is what the
 * button says, "class" how it looks. "pressed" is for one that stays on or off, and "ask" for a question before it is done.
 */
/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['ui' => $ui, 'record' => $record, 'task' => $task, 'values' => $values, 'text' => $text] = $displayData;
$ask     = $displayData['ask'] ?? '';
$class   = $displayData['class'] ?? 'jcck-comment-tool';
$pressed = $displayData['pressed'] ?? null;
$number  = $displayData['number'] ?? null;
// Where people are again after the part around it was made once more.
$key     = implode('-', [$task, (int) ($values['comment'] ?? 0), (int) ($values['value'] ?? 0)]);
?>
<form action="<?php echo $this->escape($ui->url($record)); ?>" method="post" data-jcck-send="<?php echo $this->escape(RouteHelper::task('comment.' . $task)); ?>">
    <?php if ($ask !== '') : ?>
        <p><?php echo $this->escape($ask); ?></p>
    <?php endif; ?>
    <button type="submit" data-jcck-key="<?php echo $this->escape($key); ?>" class="<?php echo $this->escape($class); ?>"<?php echo $pressed === null ? '' : ' aria-pressed="' . ($pressed ? 'true' : 'false') . '"'; ?>><span><?php echo $this->escape($text); ?></span><?php echo $number === null ? '' : ' ' . (int) $number; ?></button>
    <input type="hidden" name="task" value="comment.<?php echo $this->escape($task); ?>">
    <input type="hidden" name="id" value="<?php echo (int) $record->id; ?>">
    <?php foreach ($values as $name => $value) : ?>
        <input type="hidden" name="<?php echo $this->escape($name); ?>" value="<?php echo (int) $value; ?>">
    <?php endforeach; ?>
    <?php echo HTMLHelper::_('form.token'); ?>
</form>

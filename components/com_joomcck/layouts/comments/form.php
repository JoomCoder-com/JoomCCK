<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/**
 * The form of a comment: below all of them, or at the one that is answered or changed ("at"). A script draws it like
 * every other form; what is in <noscript> is for people without one.
 */
/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['ui' => $ui, 'record' => $record, 'at' => $at] = $displayData;
$comments = $ui->comments($record);
$page     = $comments->form($at);

if ($page === null) {
    return;
}

$isEdit = isset($page->send['edit']);
?>
<form class="jcck-form jcck-comment-form" id="jcck-comment-form" action="<?php echo $this->escape($ui->url($record)); ?>" method="post" style="--jcck-comment-height: <?php echo (int) $comments->height(); ?>px" data-jcck-comment<?php echo $isEdit ? ' data-jcck-edits' : ''; ?>>
    <h3 class="jcck-comment-form-title"><?php echo Text::_($isEdit ? 'COM_JOOMCCK_COMMENT_CHANGE' : ($at === null ? 'COM_JOOMCCK_COMMENT_WRITE' : 'COM_JOOMCCK_COMMENT_ANSWER')); ?></h3>
    <jcck-errors></jcck-errors>
    <noscript>
        <?php echo $ui->render('form.plain', ['form' => $page->form, 'name' => 'comment']); ?>
        <p class="jcck-actions">
            <button type="submit" class="jcck-button jcck-button-primary"><?php echo Text::_($isEdit ? 'JSAVE' : 'COM_JOOMCCK_COMMENT_SEND'); ?></button>
            <?php if ($at !== null) : ?>
                <a class="jcck-button" href="<?php echo $this->escape($comments->url($at)); ?>"><?php echo Text::_('JCANCEL'); ?></a>
            <?php endif; ?>
        </p>
        <input type="hidden" name="task" value="comment.save">
        <?php foreach ($page->send as $name => $value) : ?>
            <input type="hidden" name="<?php echo $this->escape($name); ?>" value="<?php echo (int) $value; ?>">
        <?php endforeach; ?>
        <?php echo HTMLHelper::_('form.token'); ?>
    </noscript>
    <?php echo $page->data(); ?>
</form>

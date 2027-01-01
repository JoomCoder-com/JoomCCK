<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use JoomCoder\Component\Joomcck\Administrator\Record\Comment;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/**
 * One comment with its answers, which use this layout again. The form to answer or change it stands in the element with
 * data-jcck-at; the text is hidden while it is changed.
 */
/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['ui' => $ui, 'record' => $record, 'comment' => $comment] = $displayData;
$comments = $ui->comments($record);
$name     = $comments->name($comment);
$isHidden = $comment->state === Comment::HIDDEN;
$action   = ['record' => $record, 'values' => ['comment' => $comment->id]];
?>
<li class="jcck-comment<?php echo $isHidden ? ' jcck-comment-hidden' : ''; ?>" id="comment-<?php echo (int) $comment->id; ?>">
    <?php if ($comment->isGone()) : ?>
        <p class="jcck-comment-gone"><?php echo Text::_('COM_JOOMCCK_COMMENT_GONE'); ?></p>
    <?php else : ?>
        <article class="jcck-comment-body" aria-label="<?php echo $this->escape(Text::sprintf('COM_JOOMCCK_COMMENT_BY', $name)); ?>">
            <?php if ($comments->shows('avatar')) : ?>
                <span class="jcck-avatar" aria-hidden="true" style="--jcck-hue: <?php echo $this->escape($comments->hue($comment)); ?>"><?php echo $this->escape(mb_strtoupper(mb_substr($name, 0, 1))); ?></span>
            <?php endif; ?>
            <header class="jcck-comment-head">
                <?php if ($comments->shows('name')) : ?>
                    <strong class="jcck-comment-name"><?php echo $this->escape($name); ?></strong>
                <?php endif; ?>
                <?php if ($comments->isByAuthor($comment)) : ?>
                    <span class="jcck-badge"><?php echo Text::_('JAUTHOR'); ?></span>
                <?php endif; ?>
                <?php if ($isHidden) : ?>
                    <span class="jcck-badge jcck-badge-warning"><?php echo Text::_('COM_JOOMCCK_COMMENT_IS_HIDDEN'); ?></span>
                <?php endif; ?>
                <?php if ($comment->isPrivate) : ?>
                    <span class="jcck-badge"><?php echo Text::_('COM_JOOMCCK_COMMENT_IS_PRIVATE'); ?></span>
                <?php endif; ?>
                <?php if ($comments->shows('date')) : ?>
                    <a class="jcck-comment-date" href="<?php echo $this->escape($comments->url($comment)); ?>" rel="nofollow"><time datetime="<?php echo HTMLHelper::_('date', $comment->created, 'c'); ?>"><?php echo HTMLHelper::_('date', $comment->created, Text::_('DATE_FORMAT_LC2')); ?></time></a>
                <?php endif; ?>
                <?php if ($comment->modified !== null) : ?>
                    <small><?php echo Text::_('COM_JOOMCCK_COMMENT_CHANGED'); ?></small>
                <?php endif; ?>
                <?php if ($comment->email !== '') : ?>
                    <small><?php echo $this->escape($comment->email); ?></small>
                <?php endif; ?>
            </header>
            <div class="jcck-comment-text"><?php echo $comments->html($comment); ?></div>
            <?php echo $ui->render('comments.files', ['record' => $record, 'comment' => $comment]); ?>
            <footer class="jcck-comment-tools">
                <?php foreach ([1 => ['like', $comment->likes], -1 => ['dislike', $comment->dislikes]] as $value => [$word, $number]) : ?>
                    <?php $number = $comments->showsVotes() ? $number : null; ?>
                    <?php if ($comments->canVote($comment)) : ?>
                        <?php echo $ui->render('comments.action', ['task' => 'vote', 'text' => Text::_('COM_JOOMCCK_COMMENT_' . strtoupper($word)), 'values' => $action['values'] + ['value' => $value], 'class' => 'jcck-comment-tool jcck-comment-' . $word, 'pressed' => $comment->ownVote === $value, 'number' => $number] + $action); ?>
                    <?php elseif ($number !== null) : ?>
                        <span class="jcck-comment-votes jcck-comment-<?php echo $this->escape($word); ?>"><span><?php echo Text::_('COM_JOOMCCK_COMMENT_' . strtoupper($word)); ?></span> <?php echo (int) $number; ?></span>
                    <?php endif; ?>
                <?php endforeach; ?>
                <?php if ($comments->canAnswer($comment)) : ?>
                    <a class="jcck-comment-tool" href="<?php echo $this->escape($comments->answerUrl($comment)); ?>" rel="nofollow" data-jcck-open><?php echo Text::_('COM_JOOMCCK_COMMENT_ANSWER'); ?><span class="visually-hidden"> <?php echo $this->escape($name); ?></span></a>
                <?php endif; ?>
                <?php if ($comments->canEdit($comment)) : ?>
                    <a class="jcck-comment-tool" href="<?php echo $this->escape($comments->editUrl($comment)); ?>" rel="nofollow" data-jcck-open><?php echo Text::_('JACTION_EDIT'); ?></a>
                <?php endif; ?>
                <?php if ($comments->canModerate()) : ?>
                    <?php echo $ui->render('comments.action', ['task' => 'state', 'text' => Text::_($isHidden ? 'COM_JOOMCCK_COMMENT_PUBLISH' : 'COM_JOOMCCK_COMMENT_HIDE'), 'values' => $action['values'] + ['publish' => (int) $isHidden]] + $action); ?>
                <?php endif; ?>
                <?php if ($comments->canRemove($comment)) : ?>
                    <details class="jcck-ask">
                        <summary class="jcck-comment-tool"><?php echo Text::_('JACTION_DELETE'); ?></summary>
                        <?php echo $ui->render('comments.action', ['task' => 'remove', 'text' => Text::_('COM_JOOMCCK_COMMENT_REMOVE'), 'class' => 'jcck-button jcck-button-primary', 'ask' => Text::_('COM_JOOMCCK_COMMENT_REMOVE_ASK')] + $action); ?>
                    </details>
                <?php endif; ?>
            </footer>
        </article>
        <div data-jcck-at="<?php echo (int) $comment->id; ?>"><?php echo $ui->render('comments.form', ['record' => $record, 'at' => $comment]); ?></div>
    <?php endif; ?>
    <?php if ($comment->answers !== []) : ?>
        <?php if ($isFolded = $comments->isFolded($comment)) : ?>
            <details class="jcck-comment-fold"><summary><?php echo Text::plural('COM_JOOMCCK_N_ANSWERS', count($comment->answers)); ?></summary>
        <?php endif; ?>
        <ol class="jcck-comment-list">
            <?php foreach ($comment->answers as $answer) : ?>
                <?php echo $ui->render('comments.item', ['record' => $record, 'comment' => $answer]); ?>
            <?php endforeach; ?>
        </ol>
        <?php echo $isFolded ? '</details>' : ''; ?>
    <?php endif; ?>
</li>

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * The comments of a record: the list, its pages, and the form. A part that is marked with data-jcck-part is made again
 * when something changes; without the marks the page loads again instead.
 */
/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['ui' => $ui, 'app' => $app, 'record' => $record] = $displayData;
$comments = $ui->comments($record);

if (!$comments->canRead()) {
    return;
}

$page  = $comments->page();
$login = $comments->loginUrl();

if ($page->total === 0 && !$comments->canWrite() && $login === '' && !$comments->canClose()) {
    return;
}
?>
<section class="com-joomcck jcck-page jcck-comments jcck-app-<?php echo $this->escape($app->alias); ?>" id="comments" data-jcck-comments aria-label="<?php echo $this->escape($comments->title()); ?>">
    <header class="jcck-comments-head" data-jcck-part="head">
        <?php if ($comments->shows('title')) : ?>
            <h2 class="jcck-comments-title"><?php echo $this->escape($comments->title()); ?> <small><?php echo Text::plural('COM_JOOMCCK_N_COMMENTS', $page->total); ?></small></h2>
        <?php endif; ?>
        <?php if ($comments->canClose()) : ?>
            <?php echo $ui->render('comments.action', ['record' => $record, 'task' => 'close', 'values' => ['close' => (int) !$record->commentsClosed], 'text' => Text::_($record->commentsClosed ? 'COM_JOOMCCK_COMMENTS_OPEN' : 'COM_JOOMCCK_COMMENTS_CLOSE')]); ?>
        <?php endif; ?>
    </header>

    <?php if ($comments->isNewestFirst()) : ?>
        <div data-jcck-part="form" data-jcck-at="0"><?php echo $ui->render('comments.form', ['record' => $record, 'at' => null]); ?></div>
    <?php endif; ?>

    <div data-jcck-part="list">
        <?php if ($page->items !== []) : ?>
            <ol class="jcck-comment-list">
                <?php foreach ($page->items as $comment) : ?>
                    <?php echo $ui->render('comments.item', ['record' => $record, 'comment' => $comment]); ?>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>

        <?php if ($page->pages > 1) : ?>
            <nav class="jcck-comment-pages" aria-label="<?php echo Text::_('COM_JOOMCCK_COMMENTS_PAGES'); ?>">
                <?php foreach (range(1, $page->pages) as $number) : ?>
                    <?php if ($number === $page->page) : ?>
                        <span class="jcck-button jcck-button-primary" aria-current="page"><?php echo (int) $number; ?></span>
                    <?php elseif ($number === 1 || $number === $page->pages || abs($number - $page->page) < 3) : ?>
                        <a class="jcck-button" href="<?php echo $this->escape($comments->pageUrl($number)); ?>"><?php echo (int) $number; ?></a>
                    <?php elseif (abs($number - $page->page) === 3) : ?>
                        <span aria-hidden="true">&hellip;</span>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>

        <?php if ($page->items !== [] && $limits = $comments->limits()) : ?>
            <form class="jcck-comment-limit" action="<?php echo $this->escape($ui->url($record)); ?>#comments" method="get">
                <label for="jcck-comments-limit"><?php echo Text::_('COM_JOOMCCK_COMMENTS_PER_PAGE'); ?></label>
                <select class="jcck-control" id="jcck-comments-limit" name="comments_limit">
                    <?php foreach ($limits as $limit) : ?>
                        <option<?php echo $limit === $comments->limit() ? ' selected' : ''; ?>><?php echo (int) $limit; ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="jcck-button"><?php echo Text::_('COM_JOOMCCK_COMMENTS_LIMIT_SHOW'); ?></button>
            </form>
        <?php endif; ?>
    </div>

    <?php if (!$comments->isNewestFirst()) : ?>
        <div data-jcck-part="form" data-jcck-at="0"><?php echo $ui->render('comments.form', ['record' => $record, 'at' => null]); ?></div>
    <?php endif; ?>

    <div data-jcck-part="note">
        <?php if ($record->commentsClosed) : ?>
            <p class="jcck-comments-note"><?php echo Text::_('COM_JOOMCCK_COMMENTS_ARE_CLOSED'); ?></p>
        <?php elseif ($login !== '') : ?>
            <p class="jcck-comments-note"><a href="<?php echo $this->escape($login); ?>"><?php echo Text::_('COM_JOOMCCK_COMMENTS_LOGIN'); ?></a></p>
        <?php endif; ?>
        <?php if ($comments->hasFeed()) : ?>
            <p class="jcck-comments-note"><a href="<?php echo $this->escape($comments->feedUrl()); ?>" type="application/rss+xml"><?php echo Text::_('COM_JOOMCCK_COMMENTS_AS_FEED'); ?></a></p>
        <?php endif; ?>
    </div>
</section>

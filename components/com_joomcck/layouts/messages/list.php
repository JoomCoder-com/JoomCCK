<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/** The messages themselves, the newest first. "html" of a message is finished HTML, and "quote" the start of a comment. */
/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
$page     = $displayData['page'];
$messages = $page->messages();
$pages    = $page->pages();
$isNew    = array_filter($messages, static fn ($told) => !$told->message->isRead) !== [];
$isRead   = array_filter($messages, static fn ($told) => $told->message->isRead) !== [];
?>
<?php if ($messages === []) : ?>
    <p class="jcck-empty"><?php echo Text::_($page->shown === 'new' ? 'COM_JOOMCCK_MESSAGES_NONE_NEW' : 'COM_JOOMCCK_MESSAGES_NONE'); ?></p>
<?php else : ?>
    <div class="jcck-actions">
        <?php if ($isNew) : ?>
            <?php echo $page->render('messages.action', ['task' => 'read', 'id' => 0, 'text' => Text::_('COM_JOOMCCK_MESSAGES_READ_ALL')]); ?>
        <?php endif; ?>
        <?php if ($isRead) : ?>
            <?php echo $page->render('messages.action', ['task' => 'remove', 'id' => 0, 'text' => Text::_('COM_JOOMCCK_MESSAGES_REMOVE_READ')]); ?>
        <?php endif; ?>
    </div>
    <ul class="jcck-message-list">
        <?php foreach ($messages as $told) : ?>
            <li class="jcck-message<?php echo $told->message->isRead ? '' : ' jcck-message-new'; ?>">
                <div class="jcck-message-body">
                    <p>
                        <?php if (!$told->message->isRead) : ?>
                            <span class="jcck-badge"><?php echo Text::_('COM_JOOMCCK_MESSAGE_IS_NEW'); ?></span>
                        <?php endif; ?>
                        <?php echo $told->html; ?>
                    </p>
                    <?php if ($told->quote !== '') : ?>
                        <blockquote class="jcck-message-quote"><?php echo $this->escape($told->quote); ?></blockquote>
                    <?php endif; ?>
                    <p class="jcck-message-date">
                        <?php echo $told->url !== '' ? '<a href="' . $this->escape($told->url) . '">' : ''; ?><time datetime="<?php echo HTMLHelper::_('date', $told->message->created, 'c'); ?>"><?php echo HTMLHelper::_('date', $told->message->created, Text::_('DATE_FORMAT_LC2')); ?></time><?php echo $told->url !== '' ? '</a>' : ''; ?>
                    </p>
                </div>
                <?php echo $page->render('messages.action', ['task' => 'remove', 'id' => $told->message->id, 'text' => Text::_('JACTION_DELETE'), 'about' => $told->text]); ?>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php if ($pages !== '') : ?>
        <nav class="jcck-pagination" aria-label="<?php echo $this->escape(Text::_('JLIB_HTML_PAGINATION')); ?>"><?php echo $pages; ?></nav>
    <?php endif; ?>
<?php endif; ?>

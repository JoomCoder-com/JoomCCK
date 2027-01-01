<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** What a person follows, and what they left out. */
/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
$page     = $displayData['page'];
$followed = $page->followed();
$pages    = $page->pages();
?>
<p class="jcck-lead"><?php echo Text::_($followed === [] ? 'COM_JOOMCCK_FOLLOW_NOTHING' : 'COM_JOOMCCK_FOLLOW_LIST'); ?></p>
<?php if ($followed !== []) : ?>
    <ul class="jcck-message-list">
        <?php foreach ($followed as $one) : ?>
            <?php $title = $one['title'] !== '' ? $one['title'] : Text::_('COM_JOOMCCK_FOLLOW_GONE'); ?>
            <li class="jcck-message">
                <div class="jcck-message-body">
                    <p>
                        <?php if (!$one['isOn']) : ?>
                            <span class="jcck-badge"><?php echo Text::_('COM_JOOMCCK_FOLLOW_NOT'); ?></span>
                        <?php endif; ?>
                        <?php if ($one['url'] !== '') : ?>
                            <a href="<?php echo $this->escape($one['url']); ?>"><?php echo $this->escape($title); ?></a>
                        <?php else : ?>
                            <?php echo $this->escape($title); ?>
                        <?php endif; ?>
                    </p>
                    <p class="jcck-message-date"><?php echo $this->escape(implode(' - ', array_filter([Text::_('COM_JOOMCCK_FOLLOW_IS_' . strtoupper($one['kind'])), $one['app']]))); ?></p>
                </div>
                <?php echo $page->render('messages.action', ['task' => 'forget', 'id' => $one['id'], 'text' => Text::_('COM_JOOMCCK_FOLLOW_REMOVE'), 'about' => $title]); ?>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php if ($pages !== '') : ?>
        <nav class="jcck-pagination" aria-label="<?php echo $this->escape(Text::_('JLIB_HTML_PAGINATION')); ?>"><?php echo $pages; ?></nav>
    <?php endif; ?>
<?php endif; ?>

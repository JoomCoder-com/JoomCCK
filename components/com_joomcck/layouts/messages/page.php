<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * The page "My messages": the messages, what a person follows, and the settings. Each part is a layout of its own.
 *
 * @var \Joomla\CMS\Layout\FileLayout $this
 * @var array{page: \JoomCoder\Component\Joomcck\Site\Helper\MessageViews} $displayData
 */
$page = $displayData['page'];
?>
<div class="com-joomcck jcck-page jcck-messages">
    <h1 class="jcck-title"><?php echo Text::_('COM_JOOMCCK_MY_MESSAGES'); ?></h1>
    <nav class="jcck-tabs" aria-label="<?php echo Text::_('COM_JOOMCCK_MY_MESSAGES'); ?>">
        <?php foreach ($page->tabs() as $name => $title) : ?>
            <a class="jcck-tab" href="<?php echo $this->escape($page->url($name)); ?>"<?php echo $name === $page->shown ? ' aria-current="page"' : ''; ?>><?php echo $this->escape($title); ?></a>
        <?php endforeach; ?>
    </nav>
    <?php echo $page->render(['following' => 'messages.following', 'settings' => 'messages.settings'][$page->shown] ?? 'messages.list'); ?>
</div>

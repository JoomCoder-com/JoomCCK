<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** The page of the link "No more mails" in a mail. Who opens it may not be logged in. */
/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['url' => $url, 'list' => $list, 'isDone' => $isDone] = $displayData;
?>
<div class="com-joomcck jcck-page">
    <h1 class="jcck-title"><?php echo Text::_('COM_JOOMCCK_MESSAGES_STOP'); ?></h1>
    <p class="jcck-lead"><?php echo Text::_($isDone ? 'COM_JOOMCCK_MESSAGES_STOPPED' : 'COM_JOOMCCK_MESSAGES_STOP_ASK'); ?></p>
    <form class="jcck-actions" action="<?php echo $this->escape($url); ?>" method="post">
        <?php if (!$isDone) : ?>
            <button type="submit" class="jcck-button"><?php echo Text::_('COM_JOOMCCK_MESSAGES_STOP_DO'); ?></button>
        <?php endif; ?>
        <a class="jcck-button" href="<?php echo $this->escape($list); ?>"><?php echo Text::_('COM_JOOMCCK_MESSAGES_STOP_BACK'); ?></a>
    </form>
</div>

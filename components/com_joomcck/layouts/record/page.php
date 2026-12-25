<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['ui' => $ui, 'app' => $app, 'record' => $record] = $displayData;
$edit = $ui->editUrl($record);
?>
<article class="com-joomcck jcck-page jcck-record jcck-app-<?php echo $this->escape($app->alias); ?>">
    <p class="jcck-back"><a href="<?php echo $this->escape($ui->url()); ?>">&larr; <?php echo $this->escape($app->title); ?></a></p>
    <header class="jcck-header">
        <h1 class="jcck-title"><?php echo $this->escape($record->title); ?></h1>
        <?php if ($edit !== '') : ?>
            <div class="jcck-actions"><a class="jcck-button" href="<?php echo $this->escape($edit); ?>"><?php echo Text::_('JACTION_EDIT'); ?></a></div>
        <?php endif; ?>
    </header>
    <?php if ($record->state !== 1) : ?>
        <p class="jcck-badge jcck-badge-warning"><?php echo Text::_($record->state === -2 ? 'JTRASHED' : 'COM_JOOMCCK_PENDING'); ?></p>
    <?php endif; ?>
    <?php echo $ui->render('record.fields', ['record' => $record, 'place' => 'record']); ?>
    <p class="jcck-meta">
        <time datetime="<?php echo HTMLHelper::_('date', $record->created, 'c'); ?>"><?php echo HTMLHelper::_('date', $record->created, Text::_('DATE_FORMAT_LC3')); ?></time>
    </p>
</article>

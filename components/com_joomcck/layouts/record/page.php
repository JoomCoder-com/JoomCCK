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
$edit  = $ui->editUrl($record);
$trash = $ui->canTrash($record);
$state = $ui->stateText($record);
$main  = $ui->categoriesOf($record)[0] ?? null;
?>
<article class="com-joomcck jcck-page jcck-record jcck-app-<?php echo $this->escape($app->alias); ?>">
    <p class="jcck-back"><a href="<?php echo $this->escape($main ? $ui->categoryUrl($main) : $ui->url()); ?>">&larr; <?php echo $this->escape($main->title ?? $app->title); ?></a></p>
    <header class="jcck-header">
        <div class="jcck-title-line">
            <h1 class="jcck-title"><?php echo $this->escape($record->title); ?></h1>
            <?php echo $ui->change($record, 'title'); ?>
        </div>
        <?php if ($edit !== '' || $trash || $ui->isKnown()) : ?>
            <div class="jcck-actions">
                <?php if ($edit !== '') : ?>
                    <a class="jcck-button" href="<?php echo $this->escape($edit); ?>"><?php echo Text::_('JACTION_EDIT'); ?></a>
                <?php endif; ?>
                <?php if ($trash) : ?>
                    <details class="jcck-ask">
                        <summary class="jcck-button"><?php echo Text::_('JACTION_DELETE'); ?></summary>
                        <form action="<?php echo $this->escape($ui->url($record)); ?>" method="post">
                            <p><?php echo Text::_('COM_JOOMCCK_TRASH_ASK'); ?></p>
                            <button type="submit" class="jcck-button jcck-button-primary"><?php echo Text::_('COM_JOOMCCK_TRASH'); ?></button>
                            <input type="hidden" name="task" value="record.trash">
                            <input type="hidden" name="id" value="<?php echo (int) $record->id; ?>">
                            <?php echo HTMLHelper::_('form.token'); ?>
                        </form>
                    </details>
                <?php endif; ?>
                <?php echo $ui->follow($record); ?>
                <?php echo $ui->messages(); ?>
            </div>
        <?php endif; ?>
    </header>
    <?php echo $ui->render('record.rating', ['record' => $record, 'place' => 'record']); ?>
    <?php if ($state !== '') : ?>
        <p class="jcck-badge jcck-badge-warning"><?php echo $this->escape($state); ?></p>
    <?php endif; ?>
    <?php echo $ui->render('record.categories', ['record' => $record, 'place' => 'record']); ?>
    <?php echo $ui->render('record.fields', ['record' => $record, 'place' => 'record']); ?>
    <?php echo $ui->render('record.tags', ['record' => $record, 'place' => 'record']); ?>
    <?php if ($kept = $ui->kept($record)) : ?>
        <details class="jcck-kept">
            <summary><?php echo Text::plural('COM_JOOMCCK_N_KEPT_FIELDS', count($kept)); ?></summary>
            <p><?php echo Text::_('COM_JOOMCCK_KEPT_FIELDS_DESC'); ?></p>
            <dl class="jcck-fields">
                <?php foreach ($kept as $label => $text) : ?>
                    <div class="jcck-field"><dt><?php echo $this->escape($label); ?></dt><dd><?php echo $this->escape($text); ?></dd></div>
                <?php endforeach; ?>
            </dl>
        </details>
    <?php endif; ?>
    <div class="jcck-meta">
        <time datetime="<?php echo HTMLHelper::_('date', $record->created, 'c'); ?>"><?php echo HTMLHelper::_('date', $record->created, Text::_('DATE_FORMAT_LC3')); ?></time>
        <?php echo $ui->follow($record, true); ?>
    </div>
</article>
<?php if ($comments = $ui->commentLayout($record)) : ?>
    <?php echo $ui->render($comments, ['record' => $record]); ?>
<?php endif; ?>

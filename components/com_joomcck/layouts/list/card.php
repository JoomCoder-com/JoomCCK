<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['ui' => $ui, 'record' => $record] = $displayData;
$cover = (int) $ui->styleSetting('cover', 1) === 1 ? $ui->coverField($record) : null;
?>
<article class="jcck-card<?php echo $record->featured ? ' jcck-card-featured' : ''; ?>">
    <?php if ($cover !== null) : ?>
        <div class="jcck-card-cover"><?php echo $ui->field($record, $cover, 'cover'); ?></div>
    <?php endif; ?>
    <h2 class="jcck-card-title">
        <a href="<?php echo $this->escape($ui->url($record)); ?>"><?php echo $this->escape($record->title); ?></a>
    </h2>
    <?php echo $ui->change($record, 'title', 'list'); ?>
    <?php if ($ui->stateText($record) !== '') : ?>
        <span class="jcck-badge jcck-badge-warning"><?php echo $this->escape($ui->stateText($record)); ?></span>
    <?php elseif ($record->featured) : ?>
        <span class="jcck-badge"><?php echo Text::_('JFEATURED'); ?></span>
    <?php endif; ?>
    <?php echo $ui->render('record.rating', ['record' => $record, 'place' => 'list']); ?>
    <?php echo $ui->render('record.categories', ['record' => $record, 'place' => 'list']); ?>
    <?php echo $ui->render('record.fields', ['record' => $record, 'place' => 'list', 'without' => $cover]); ?>
    <?php echo $ui->render('record.tags', ['record' => $record, 'place' => 'list']); ?>
    <?php echo $ui->render('comments.count', ['record' => $record]); ?>
</article>

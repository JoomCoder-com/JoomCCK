<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;

/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['ui' => $ui, 'records' => $records] = $displayData;

$ui->addStyle('plg_joomcckapps_events/agenda.css');

$dateField = (string) $ui->styleSetting('date_field', 'day');
$months    = (int) $ui->styleSetting('months', 1) === 1;
$current   = '';
?>
<div class="jcck-agenda">
    <?php foreach ($records as $record) : ?>
        <?php
        // Days are stored without a time zone, so they are shown without converting one.
        $day   = $record->value($dateField)[0] ?? '';
        $month = $day !== '' ? HTMLHelper::_('date', $day, 'F Y', null) : '';
        ?>
        <?php if ($months && $month !== $current) : ?>
            <?php $current = $month; ?>
            <?php if ($month !== '') : ?>
                <h2 class="jcck-agenda-month"><?php echo $this->escape($month); ?></h2>
            <?php endif; ?>
        <?php endif; ?>
        <article class="jcck-agenda-item<?php echo $record->featured ? ' jcck-card-featured' : ''; ?>">
            <?php if ($day !== '') : ?>
                <time class="jcck-agenda-day" datetime="<?php echo $this->escape(substr($day, 0, 10)); ?>">
                    <span><?php echo $this->escape(HTMLHelper::_('date', $day, 'D', null)); ?></span>
                    <strong><?php echo $this->escape(HTMLHelper::_('date', $day, 'j', null)); ?></strong>
                    <span><?php echo $this->escape(HTMLHelper::_('date', $day, 'M', null)); ?></span>
                </time>
            <?php endif; ?>
            <div class="jcck-agenda-text">
                <h3 class="jcck-card-title"><a href="<?php echo $this->escape($ui->url($record)); ?>"><?php echo $this->escape($record->title); ?></a></h3>
                <p class="jcck-agenda-facts">
                    <?php foreach ($ui->fields($record, 'list') as $field) : ?>
                        <?php if ($field->name !== $dateField) : ?>
                            <span class="jcck-agenda-<?php echo $this->escape($field->name); ?>"><span class="visually-hidden"><?php echo $this->escape($field->label); ?>: </span><?php echo $ui->field($record, $field, 'list'); ?></span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </p>
            </div>
        </article>
    <?php endforeach; ?>
</div>

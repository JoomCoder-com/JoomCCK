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
['ui' => $ui, 'records' => $records] = $displayData;

$columns = [];
$rated   = array_filter($records, static fn ($record) => $ui->showsRating($record, 'list')) !== [];
$counted = array_filter($records, $ui->showsCommentCount(...)) !== [];
$tagged  = array_filter($records, static fn ($record) => $ui->tags($record, 'list') !== []) !== [];

foreach ($records as $record) {
    foreach ($ui->fields($record, 'list') as $field) {
        $columns[$field->name] ??= $field->label;
    }
}
?>
<div class="jcck-table-wrap" tabindex="0" role="region" aria-label="<?php echo $this->escape($displayData['app']->title); ?>">
    <table class="jcck-table">
        <thead>
            <tr>
                <th scope="col"><?php echo Text::_('JGLOBAL_TITLE'); ?></th>
                <?php foreach ($columns as $label) : ?>
                    <th scope="col"><?php echo $this->escape($label); ?></th>
                <?php endforeach; ?>
                <?php if ($rated) : ?>
                    <th scope="col"><?php echo Text::_('COM_JOOMCCK_RATING'); ?></th>
                <?php endif; ?>
                <?php if ($counted) : ?>
                    <th scope="col"><?php echo Text::_('COM_JOOMCCK_COMMENTS'); ?></th>
                <?php endif; ?>
                <?php if ($tagged) : ?>
                    <th scope="col"><?php echo Text::_('COM_JOOMCCK_TAGS'); ?></th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($records as $record) : ?>
                <tr>
                    <th scope="row"><a href="<?php echo $this->escape($ui->url($record)); ?>"><?php echo $this->escape($record->title); ?></a><?php echo $ui->change($record, 'title', 'list'); ?></th>
                    <?php foreach ($columns as $name => $label) : ?>
                        <td><?php echo $ui->field($record, $name, 'list'), $ui->change($record, 'fields.' . $name, 'list'); ?></td>
                    <?php endforeach; ?>
                    <?php if ($rated) : ?>
                        <td><?php echo $ui->render('record.rating', ['record' => $record, 'place' => 'list']); ?></td>
                    <?php endif; ?>
                    <?php if ($counted) : ?>
                        <td><?php echo $ui->render('comments.count', ['record' => $record]); ?></td>
                    <?php endif; ?>
                    <?php if ($tagged) : ?>
                        <td><?php echo $ui->render('record.tags', ['record' => $record, 'place' => 'list']); ?></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

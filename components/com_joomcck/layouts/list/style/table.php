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
            </tr>
        </thead>
        <tbody>
            <?php foreach ($records as $record) : ?>
                <tr>
                    <th scope="row"><a href="<?php echo $this->escape($ui->url($record)); ?>"><?php echo $this->escape($record->title); ?></a></th>
                    <?php foreach ($columns as $name => $label) : ?>
                        <td><?php echo $ui->field($record, $name, 'list'); ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

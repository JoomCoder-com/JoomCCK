<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['ui' => $ui, 'record' => $record] = $displayData;
$place  = $displayData['place'] ?? 'record';
$fields = $ui->fields($record, $place);

if ($fields === []) {
    return;
}
?>
<dl class="jcck-fields">
    <?php foreach ($fields as $field) : ?>
        <div class="jcck-field jcck-field-<?php echo $this->escape($field->name); ?>">
            <dt><?php echo $this->escape($field->label); ?></dt>
            <dd><?php echo $ui->field($record, $field, $place); ?></dd>
        </div>
    <?php endforeach; ?>
</dl>

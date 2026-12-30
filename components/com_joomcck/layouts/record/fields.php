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
$place   = $displayData['place'] ?? 'record';
// A field that shows somewhere else already, such as the picture of a card.
$without = $displayData['without'] ?? null;
$fields  = array_filter($ui->fields($record, $place), static fn ($field) => $field->id !== $without?->id);

if ($fields === []) {
    return;
}
?>
<dl class="jcck-fields">
    <?php foreach ($fields as $field) : ?>
        <div class="jcck-field jcck-field-<?php echo $this->escape($field->name); ?>">
            <dt><?php echo $this->escape($field->label), $ui->change($record, 'fields.' . $field->name, $place); ?></dt>
            <dd><?php echo $ui->field($record, $field, $place); ?></dd>
        </div>
    <?php endforeach; ?>
</dl>

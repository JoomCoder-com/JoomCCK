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
['field' => $field, 'kind' => $kind, 'options' => $options, 'value' => $value] = $displayData;

$id   = 'jcck-filter-' . $field->id;
$name = 'filter[' . $field->name . ']';
$one  = is_scalar($value) ? (string) $value : (is_array($value) && is_scalar(reset($value)) ? (string) reset($value) : '');
?>
<div class="jcck-filter jcck-filter-<?php echo $this->escape($kind); ?>">
    <?php if ($kind === 'range') : ?>
        <fieldset>
            <legend><?php echo $this->escape($field->label); ?></legend>
            <?php foreach (['min' => 'COM_JOOMCCK_FROM', 'max' => 'COM_JOOMCCK_TO'] as $end => $label) : ?>
                <input class="form-control" type="<?php echo $displayData['input']['type'] === 'number' ? 'number' : 'date'; ?>" step="any"
                    name="<?php echo $this->escape($name . '[' . $end . ']'); ?>"
                    value="<?php echo $this->escape(is_array($value) && is_scalar($value[$end] ?? null) ? (string) $value[$end] : ''); ?>"
                    placeholder="<?php echo $this->escape(Text::_($label)); ?>"
                    aria-label="<?php echo $this->escape($field->label . ': ' . Text::_($label)); ?>">
            <?php endforeach; ?>
        </fieldset>
    <?php else : ?>
        <label for="<?php echo $this->escape($id); ?>"><?php echo $this->escape($field->label); ?></label>
        <?php if ($kind === 'options') : ?>
            <select class="form-select" id="<?php echo $this->escape($id); ?>" name="<?php echo $this->escape($name); ?>">
                <option value=""><?php echo Text::_('JALL'); ?></option>
                <?php foreach ($options as $key => $label) : ?>
                    <option value="<?php echo $this->escape((string) $key); ?>"<?php echo $one === (string) $key ? ' selected' : ''; ?>><?php echo $this->escape($label); ?></option>
                <?php endforeach; ?>
            </select>
        <?php else : ?>
            <input class="form-control" type="text" id="<?php echo $this->escape($id); ?>" name="<?php echo $this->escape($name); ?>" value="<?php echo $this->escape($one); ?>">
        <?php endif; ?>
    <?php endif; ?>
</div>

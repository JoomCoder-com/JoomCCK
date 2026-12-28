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
['id' => $id, 'name' => $name, 'value' => $value, 'filter' => $filter, 'label' => $label] = $displayData;
?>
<div class="jcck-range">
    <?php foreach (['min' => 'COM_JOOMCCK_FROM', 'max' => 'COM_JOOMCCK_TO'] as $end => $text) : ?>
        <input class="jcck-control" type="<?php echo $this->escape($filter->type); ?>"<?php echo $filter->type === 'number' ? ' step="any" inputmode="decimal"' : ''; ?> id="<?php echo $this->escape($id . '-' . $end); ?>"
            name="<?php echo $this->escape($name . '[' . $end . ']'); ?>" value="<?php echo $this->escape($value[$end] ?? ''); ?>"
            placeholder="<?php echo $this->escape(Text::_($text)); ?>" aria-label="<?php echo $this->escape($label . ': ' . Text::_($text)); ?>">
    <?php endforeach; ?>
</div>

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** A box or button for every choice. The looks "list" and "buttons" put them into their places. */
/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['id' => $id, 'name' => $name, 'choices' => $choices, 'several' => $several, 'filter' => $filter] = $displayData;

$isAny = array_filter(array_column($choices, 'isChosen')) === [];
?>
<?php if (!$several && $filter->path !== 'sort') : ?>
    <label class="jcck-choice"><input type="radio" id="<?php echo $this->escape($id); ?>-any" name="<?php echo $this->escape($name); ?>" value=""<?php echo $isAny ? ' checked' : ''; ?>> <span><?php echo Text::_('COM_JOOMCCK_ANY'); ?></span></label>
<?php endif; ?>
<?php foreach ($choices as $i => $choice) : ?>
    <label class="jcck-choice"<?php echo ($choice['level'] > 0 ? ' style="margin-inline-start: ' . 1.5 * $choice['level'] . 'rem"' : '') . ($choice['isOffered'] ? '' : ' hidden'); ?>>
        <input type="<?php echo $several ? 'checkbox' : 'radio'; ?>" id="<?php echo $this->escape($id . '-' . $i); ?>" name="<?php echo $this->escape($name . ($several ? '[]' : '')); ?>" value="<?php echo $this->escape($choice['word']); ?>"<?php echo ($choice['isChosen'] ? ' checked' : '') . ($choice['isOffered'] ? '' : ' disabled'); ?>>
        <span><?php echo $this->escape($choice['text']); ?></span>
    </label>
<?php endforeach; ?>

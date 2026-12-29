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
['ui' => $ui, 'id' => $id, 'name' => $name, 'choices' => $choices] = $displayData;
?>
<div class="jcck-choices jcck-choices-stars">
    <label class="jcck-choice"><input type="radio" id="<?php echo $this->escape($id); ?>-0" name="<?php echo $this->escape($name); ?>" value=""<?php echo array_filter($choices, static fn ($choice) => $choice['isChosen']) === [] ? ' checked' : ''; ?>> <span><?php echo Text::_('COM_JOOMCCK_ANY'); ?></span></label>
    <?php foreach ($choices as $choice) : ?>
        <label class="jcck-choice"<?php echo $choice['isOffered'] ? '' : ' hidden'; ?>><input type="radio" id="<?php echo $this->escape($id . '-' . $choice['value']); ?>" name="<?php echo $this->escape($name); ?>" value="<?php echo $this->escape($choice['word']); ?>"<?php echo ($choice['isChosen'] ? ' checked' : '') . ($choice['isOffered'] ? '' : ' disabled'); ?>> <span class="jcck-stars-choice"><span aria-hidden="true"><?php echo $ui->stars((float) $choice['value'], ''); ?></span> <span class="jcck-stars-up"><?php echo $this->escape($choice['text']); ?></span></span></label>
    <?php endforeach; ?>
</div>

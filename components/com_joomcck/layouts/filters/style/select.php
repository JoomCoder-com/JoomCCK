<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** A menu. When several can be chosen, a list of check boxes that opens and closes, which is easier than a long box. */
/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['ui' => $ui, 'filter' => $filter, 'id' => $id, 'name' => $name, 'choices' => $choices, 'several' => $several, 'about' => $about] = $displayData;

$chosen = array_column(array_filter($choices, static fn ($choice) => $choice['isChosen']), 'text');
?>
<?php if ($several) : ?>
    <details class="jcck-menu" data-jcck-menu data-any="<?php echo $this->escape(Text::_('COM_JOOMCCK_ANY')); ?>">
        <summary class="jcck-control" aria-labelledby="<?php echo $this->escape($id); ?>-label <?php echo $this->escape($id); ?>-chosen"><span class="jcck-menu-text" id="<?php echo $this->escape($id); ?>-chosen"><?php echo $this->escape(implode(', ', $chosen) ?: Text::_('COM_JOOMCCK_ANY')); ?></span></summary>
        <div class="jcck-menu-box"><?php echo $ui->render('filters.style.list', $displayData); ?></div>
    </details>
<?php else : ?>
    <select class="jcck-control" id="<?php echo $this->escape($id); ?>" name="<?php echo $this->escape($name); ?>"<?php echo $about === '' ? '' : ' aria-describedby="' . $this->escape($about) . '"'; ?>>
        <?php if ($filter->path !== 'sort') : ?>
            <option value=""><?php echo Text::_('COM_JOOMCCK_ANY'); ?></option>
        <?php endif; ?>
        <?php foreach ($choices as $choice) : ?>
            <option value="<?php echo $this->escape($choice['word']); ?>"<?php echo ($choice['isChosen'] ? ' selected' : '') . ($choice['isOffered'] ? '' : ' hidden disabled'); ?>><?php echo str_repeat('&nbsp;&nbsp;&nbsp;', (int) $choice['level']) . $this->escape($choice['text']); ?></option>
        <?php endforeach; ?>
    </select>
<?php endif; ?>

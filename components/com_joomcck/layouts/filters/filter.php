<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

/**
 * One filter with its label. A file filter-<name>.php next to this one is only for that filter, for example
 * filter-city.php for the field "city", or filter-search.php.
 *
 * @var \Joomla\CMS\Layout\FileLayout $this
 * @var array{ui: \JoomCoder\Component\Joomcck\Site\Helper\Ui, input: \JoomCoder\Component\Joomcck\Administrator\Form\Input, filter: \JoomCoder\Component\Joomcck\Administrator\Filter\Filter, id: string, label: string, help: string, control: string} $displayData
 */
['ui' => $ui, 'input' => $input, 'filter' => $filter, 'id' => $id, 'label' => $label, 'help' => $help, 'control' => $control] = $displayData;

// One thing with the id gets the label. Several, such as check boxes, are a group with this name.
$isOne = str_contains($control, ' id="' . $id . '"');
$class = 'jcck-label' . ($input->prop('bare') ? ' jcck-unseen' : '');
?>
<div class="jcck-input jcck-filter jcck-filter-<?php echo $this->escape($filter->kind); ?>"<?php echo $isOne ? '' : ' role="group" aria-labelledby="' . $this->escape($id) . '-label"' . ($help === '' ? '' : ' aria-describedby="' . $this->escape($id) . '-help"'); ?>>
    <?php if ($isOne) : ?>
        <label class="<?php echo $this->escape($class); ?>" for="<?php echo $this->escape($id); ?>"><?php echo $this->escape($label); ?></label>
    <?php else : ?>
        <span class="<?php echo $this->escape($class); ?>" id="<?php echo $this->escape($id); ?>-label"><?php echo $this->escape($label); ?></span>
    <?php endif; ?>
    <div class="jcck-answer">
        <?php if ($help !== '') : ?>
            <p class="jcck-help" id="<?php echo $this->escape($id); ?>-help"><?php echo $this->escape($help); ?></p>
        <?php endif; ?>
        <?php echo $ui->html($control); ?>
    </div>
</div>

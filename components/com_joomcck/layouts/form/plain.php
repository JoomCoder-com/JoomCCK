<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * The questions of a short form as the browser draws them, for people without JavaScript. Rules between questions
 * don't work here: the server checks them.
 */
/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['form' => $form, 'name' => $group] = $displayData;
// Files can be left out.
$needs = array_filter($form->inputs, static fn ($input) => !in_array($input->is, ['text', 'email', 'number', 'textarea', 'editor', 'choice', 'hidden', 'files'], true)) !== [];
?>
<?php if ($needs) : ?>
    <p class="jcck-form-errors"><?php echo Text::_('COM_JOOMCCK_FORM_NEEDS_SCRIPT'); ?></p>
<?php endif; ?>
<?php foreach ($form->inputs as $path => $input) : ?>
    <?php
    $id    = 'plain-' . $input->id();
    $name  = $group . '[' . $path . ']';
    $value = $form->value($path);
    ?>
    <?php if ($input->is === 'choice') : ?>
        <p class="jcck-plain">
            <label for="<?php echo $this->escape($id); ?>"><?php echo $this->escape($input->labelText()); ?></label>
            <select id="<?php echo $this->escape($id); ?>" name="<?php echo $this->escape($name); ?>">
                <?php foreach ($input->choices() ?? [] as $option) : ?>
                    <option value="<?php echo $this->escape($option['value']); ?>"<?php echo (string) $value === (string) $option['value'] ? ' selected' : ''; ?>><?php echo $this->escape($option['text']); ?></option>
                <?php endforeach; ?>
            </select>
            <small><?php echo $this->escape($input->helpText()); ?></small>
        </p>
    <?php elseif (in_array($input->is, ['textarea', 'editor'], true)) : ?>
        <p class="jcck-plain">
            <label for="<?php echo $this->escape($id); ?>"><?php echo $this->escape($input->labelText()); ?></label>
            <textarea id="<?php echo $this->escape($id); ?>" name="<?php echo $this->escape($name); ?>" rows="6"<?php echo $input->isAlwaysRequired() ? ' required' : ''; ?>><?php echo $this->escape((string) $value); ?></textarea>
        </p>
    <?php elseif (in_array($input->is, ['text', 'email', 'number'], true)) : ?>
        <p class="jcck-plain">
            <label for="<?php echo $this->escape($id); ?>"><?php echo $this->escape($input->labelText()); ?></label>
            <input id="<?php echo $this->escape($id); ?>" type="<?php echo $this->escape($input->is); ?>" name="<?php echo $this->escape($name); ?>" value="<?php echo $this->escape((string) $value); ?>"<?php echo $input->isAlwaysRequired() ? ' required' : ''; ?>>
            <small><?php echo $this->escape($input->helpText()); ?></small>
        </p>
    <?php endif; ?>
<?php endforeach; ?>

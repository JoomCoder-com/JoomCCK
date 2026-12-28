<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['id' => $id, 'name' => $name, 'value' => $value, 'filter' => $filter, 'input' => $input, 'about' => $about] = $displayData;
?>
<input class="jcck-control" type="<?php echo $filter->type === 'search' ? 'search' : 'text'; ?>" id="<?php echo $this->escape($id); ?>" name="<?php echo $this->escape($name); ?>" value="<?php echo $this->escape($value); ?>"
    placeholder="<?php echo $this->escape($input->placeholderText()); ?>" maxlength="200"<?php echo $about === '' ? '' : ' aria-describedby="' . $this->escape($about) . '"'; ?>>

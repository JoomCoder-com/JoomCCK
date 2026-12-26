<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

/**
 * Choose tags: from the ones on the page, from all others by typing, and new ones. It is Joomla's own select with
 * a search; without JavaScript it is a plain list.
 *
 * @var \Joomla\CMS\Layout\FileLayout $this
 * @var array $displayData
 */
['id' => $id, 'name' => $name, 'chosen' => $chosen, 'offered' => $offered, 'mayMake' => $mayMake, 'url' => $url] = $displayData;

Text::script('JGLOBAL_SELECT_NO_RESULTS_MATCH');
Text::script('JGLOBAL_SELECT_PRESS_TO_SELECT');
Factory::getApplication()->getDocument()->getWebAssetManager()->usePreset('choicesjs')->useScript('webcomponent.field-fancy-select');
?>
<joomla-field-fancy-select class="jcck-tag-input" remote-search url="<?php echo $this->escape($url); ?>" term-key="like"<?php echo $mayMake ? ' allow-custom' : ''; ?> placeholder="<?php echo $this->escape(Text::_($mayMake ? 'COM_JOOMCCK_TAGS_TYPE' : 'COM_JOOMCCK_TAGS_CHOOSE')); ?>">
    <select class="form-select" id="<?php echo $this->escape($id); ?>" name="<?php echo $this->escape($name); ?>" multiple>
        <?php foreach (array_unique([...$chosen, ...$offered]) as $title) : ?>
            <option value="<?php echo $this->escape($title); ?>"<?php echo in_array($title, $chosen, true) ? ' selected' : ''; ?>><?php echo $this->escape($title); ?></option>
        <?php endforeach; ?>
    </select>
</joomla-field-fancy-select>

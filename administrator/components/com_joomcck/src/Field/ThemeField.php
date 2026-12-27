<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Field;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;

\defined('_JEXEC') or die;

/** The themes of this website, for the options of the component. */
class ThemeField extends ListField
{
    protected $type = 'Theme';

    protected function getOptions()
    {
        $themes = Factory::getApplication()->bootComponent('com_joomcck')->themes()->titles();

        return [...parent::getOptions(), ...array_map(
            static fn (string $name, string $title) => HTMLHelper::_('select.option', $name, $title),
            array_keys($themes),
            array_values($themes)
        )];
    }
}

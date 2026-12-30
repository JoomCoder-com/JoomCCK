<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Extension;

use Joomla\CMS\Factory;

\defined('_JEXEC') or die;

/**
 * The texts of a plugin. Joomla reads the file of a translation, or else the one in the folder of the plugin; this reads
 * both, so that people get English and not the name of a text where a translation is not complete.
 */
trait PluginTexts
{
    public function loadLanguage($extension = '', $basePath = JPATH_ADMINISTRATOR)
    {
        $language = ($this->getApplication() ?: Factory::getApplication())->getLanguage();
        $name     = strtolower($extension ?: 'plg_' . $this->_type . '_' . $this->_name);
        $isOwn    = $language->load($name, JPATH_PLUGINS . '/' . $this->_type . '/' . $this->_name);

        return $language->load($name, $basePath) || $isOwn;
    }
}

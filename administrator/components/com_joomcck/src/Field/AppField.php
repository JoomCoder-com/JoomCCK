<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Field;

use JoomCoder\Component\Joomcck\Administrator\Structure\Sql;
use Joomla\CMS\Form\Field\ListField;

\defined('_JEXEC') or die;

/** Picks an App, for menu items and modules. */
class AppField extends ListField
{
    protected $type = 'App';

    protected function getOptions()
    {
        $db    = $this->getDatabase();
        $query = Sql::query($db)
            ->select($db->quoteName(['id', 'title'], ['value', 'text']))
            ->from($db->quoteName('#__joomcck_apps'))
            ->where($db->quoteName('state') . ' = 1')
            ->order($db->quoteName('title'));

        return array_merge(parent::getOptions(), $db->setQuery($query)->loadObjectList() ?: []);
    }
}

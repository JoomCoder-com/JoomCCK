<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Field;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\GroupedlistField;

\defined('_JEXEC') or die;

/** Picks one category, grouped by App. */
class AppcategoryField extends GroupedlistField
{
    protected $type = 'Appcategory';

    protected function getGroups()
    {
        $structure = Factory::getApplication()->bootComponent('com_joomcck')->structure();
        $db        = $this->getDatabase();
        $groups    = parent::getGroups();
        $apps      = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('id'))
                ->from($db->quoteName('#__joomcck_apps'))
                ->order($db->quoteName('title'))
        )->loadColumn() ?: [];

        foreach ($apps as $appId) {
            $tree = $structure->categories((int) $appId);

            foreach ($tree->all() as $id => $category) {
                $groups[$structure->app((int) $appId)->title][] = (object) [
                    'value' => (string) $id,
                    'text'  => str_repeat('- ', $tree->level($id)) . $category->title,
                ];
            }
        }

        return $groups;
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Field;

use JoomCoder\Component\Joomcck\Administrator\Structure\Arrangement;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\GroupedlistField;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** Picks a set of filters. Every App has the main one; the others are listed below their App. */
class FiltersetField extends GroupedlistField
{
    protected $type = 'Filterset';

    protected function getGroups()
    {
        $structure = Factory::getApplication()->bootComponent('com_joomcck')->structure();
        $db        = $this->getDatabase();
        $query     = $db->createQuery()->select($db->quoteName('id'))->from($db->quoteName('#__joomcck_apps'))->order($db->quoteName('title'));
        $groups    = parent::getGroups();
        $groups[0] = [...($groups[0] ?? []), (object) ['value' => Arrangement::MAIN, 'text' => Text::_('COM_JOOMCCK_FILTER_MAIN_OF_APP')]];

        foreach ($db->setQuery($query)->loadColumn() ?: [] as $appId) {
            foreach ($structure->filterSetsOf((int) $appId) as $set) {
                if (!$set->isMain()) {
                    $groups[$structure->app((int) $appId)->title][] = (object) ['value' => $set->alias, 'text' => $set->title];
                }
            }
        }

        return $groups;
    }
}

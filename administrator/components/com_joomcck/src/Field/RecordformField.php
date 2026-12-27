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

/** Picks one of the forms that are only used through a link or a menu item. */
class RecordformField extends GroupedlistField
{
    protected $type = 'Recordform';

    protected function getGroups()
    {
        $structure = Factory::getApplication()->bootComponent('com_joomcck')->structure();
        $db        = $this->getDatabase();
        $query     = $db->createQuery()->select($db->quoteName('id'))->from($db->quoteName('#__joomcck_types'))->order($db->quoteName('title'));
        $groups    = parent::getGroups();

        foreach ($db->setQuery($query)->loadColumn() ?: [] as $typeId) {
            foreach ($structure->formsOf((int) $typeId) as $form) {
                if ((int) $form->params->get('by_link', 0) === 1) {
                    $groups[$structure->type((int) $typeId)->title][] = (object) ['value' => $form->alias, 'text' => $form->title];
                }
            }
        }

        return $groups;
    }
}

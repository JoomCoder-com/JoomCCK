<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Table;

use JoomCoder\Component\Joomcck\Administrator\Structure\Sql;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;

\defined('_JEXEC') or die;

class AppTable extends Table
{
    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct('#__joomcck_apps', 'id', $db, $dispatcher);
    }

    public function store($updateNulls = false)
    {
        // See saveAsset().
        $this->_trackAssets = false;

        return parent::store($updateNulls);
    }

    /**
     * Gives the App its own permissions. Joomla locks the assets table for that, and MySQL then ends a
     * running transaction, so it is done separately, after everything else is saved. Until then the App
     * has the permissions of the component.
     */
    public function saveAsset(): bool
    {
        $this->_trackAssets = true;

        return parent::store();
    }

    protected function _getAssetName()
    {
        return 'com_joomcck.app.' . (int) $this->id;
    }

    protected function _getAssetTitle()
    {
        return (string) $this->title;
    }

    protected function _getAssetParentId(?Table $table = null, $id = null)
    {
        $db    = \method_exists($this, 'getDatabase') ? $this->getDatabase() : $this->getDbo();
        $query = Sql::query($db)
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__assets'))
            ->where($db->quoteName('name') . ' = ' . $db->quote('com_joomcck'));

        return (int) $db->setQuery($query)->loadResult() ?: parent::_getAssetParentId($table, $id);
    }
}

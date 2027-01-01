<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Table;

use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;

\defined('_JEXEC') or die;

class RecordTable extends Table
{
    /** A date can be taken away. */
    protected $_supportNullValue = true;

    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct('#__joomcck_records', 'id', $db, $dispatcher);
    }

    /** Joomla leaves out what is null. */
    public function bind($src, $ignore = [])
    {
        if (!parent::bind($src, $ignore)) {
            return false;
        }

        foreach (array_keys((array) $src, null, true) as $name) {
            $this->$name = null;
        }

        return true;
    }

    public function store($updateNulls = true)
    {
        return parent::store($updateNulls);
    }
}

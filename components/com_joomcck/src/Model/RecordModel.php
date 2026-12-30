<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Model;

use JoomCoder\Component\Joomcck\Administrator\Record\Preview;
use JoomCoder\Component\Joomcck\Administrator\Record\Record;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

\defined('_JEXEC') or die;

class RecordModel extends BaseDatabaseModel
{
    private ?Preview $preview = null;

    /** Shows a record that is not saved yet, in place of the one in the address. */
    public function showPreview(Preview $preview): void
    {
        $this->preview = $preview;
    }

    public function getPreview(): ?Preview
    {
        return $this->preview;
    }

    public function getRecord(): Record
    {
        if ($this->preview !== null) {
            return $this->preview->record;
        }

        $cms    = Factory::getApplication();
        $record = $cms->bootComponent('com_joomcck')->finder()->find($cms->getInput()->getInt('id', 0), $cms->getIdentity());

        return $record ?? throw new \RuntimeException(Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'), 404);
    }

    public function getAppOf(Record $record): AppDefinition
    {
        return Factory::getApplication()->bootComponent('com_joomcck')->structure()->app($record->appId);
    }
}

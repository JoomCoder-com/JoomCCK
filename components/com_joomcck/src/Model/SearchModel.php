<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Model;

use JoomCoder\Component\Joomcck\Administrator\Structure\Arrangement;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** What one set of filters finds in its App, on a page of its own. */
class SearchModel extends RecordsModel
{
    public function getSet(): Arrangement
    {
        $cms = Factory::getApplication();

        return $cms->bootComponent('com_joomcck')->filterChoice()->named($cms->getInput()->getCmd('set', Arrangement::MAIN), $this->getApp(), $cms->getIdentity())
            ?? throw new \RuntimeException(Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'), 404);
    }

    public function hasList(): bool
    {
        return $this->getChosen()->isNarrowed();
    }
}

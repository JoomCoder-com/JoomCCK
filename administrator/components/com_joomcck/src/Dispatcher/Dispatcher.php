<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Dispatcher;

use Joomla\CMS\Dispatcher\ComponentDispatcher;

\defined('_JEXEC') or die;

/** Like the one of Joomla, but where a translation is not complete, people read English and not the name of a text. */
class Dispatcher extends ComponentDispatcher
{
    protected function loadLanguage()
    {
        $this->app->bootComponent($this->option)->loadTexts($this->app->getLanguage(), [JPATH_ADMINISTRATOR]);
    }
}

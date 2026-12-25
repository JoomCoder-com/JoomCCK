<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\View\Manage;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\View\App\HtmlView as AppView;
use Joomla\CMS\Factory;

\defined('_JEXEC') or die;

/** The management app on the website, for people with "Access Administration Interface" on JoomCCK. */
class HtmlView extends AppView
{
    public function display($tpl = null)
    {
        $app = Factory::getApplication();
        $app->bootComponent('com_joomcck')->policy()->demand($app->getIdentity(), Ability::ManageRecords);
        $this->getDocument()->setMetaData('robots', 'noindex, nofollow');

        parent::display($tpl);
    }
}

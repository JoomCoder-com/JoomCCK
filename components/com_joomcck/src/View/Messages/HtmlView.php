<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\View\Messages;

use JoomCoder\Component\Joomcck\Site\Helper\MessageViews;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** The page "My messages", for who is logged in. */
class HtmlView extends BaseHtmlView
{
    protected ?MessageViews $page = null;

    public function display($tpl = null)
    {
        $cms       = Factory::getApplication();
        $component = $cms->bootComponent('com_joomcck');
        $user      = $cms->getIdentity();
        $shown     = $cms->getInput()->getCmd('show', 'all');

        if ($user->guest) {
            $cms->enqueueMessage(Text::_('COM_JOOMCCK_MESSAGES_LOGIN'));
            $cms->redirect(Route::_('index.php?option=com_users&view=login&return=' . base64_encode(Uri::getInstance()->toString()), false));
        }

        $this->page = new MessageViews(
            $component,
            $user,
            \in_array($shown, ['new', 'following', 'settings'], true) ? $shown : 'all',
            $cms->getInput()->getUint('start', $cms->getInput()->getUint('limitstart', 0))
        );

        $document = $this->getDocument();
        $document->setTitle(Text::_('COM_JOOMCCK_MY_MESSAGES'));
        $document->setMetaData('robots', 'noindex, nofollow');
        $component->themes()->apply($document, null);
        $document->getWebAssetManager()->useScript('com_joomcck.site');

        if (($cms->getMenu()->getActive()?->query['view'] ?? '') !== 'messages') {
            $cms->getPathway()->addItem(Text::_('COM_JOOMCCK_MY_MESSAGES'));
        }

        parent::display($tpl);
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\View\Messages;

use JoomCoder\Component\Joomcck\Administrator\Access\AccessDenied;
use JoomCoder\Component\Joomcck\Administrator\Activity\StopLink;
use JoomCoder\Component\Joomcck\Administrator\Extension\JoomcckComponent;
use JoomCoder\Component\Joomcck\Site\Helper\MessageViews;
use JoomCoder\Component\Joomcck\Site\Helper\RouteHelper;
use Joomla\CMS\Application\CMSApplicationInterface;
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

    /** The page "No more mails", when that is asked for */
    protected string $stopped = '';

    public function display($tpl = null)
    {
        $cms       = Factory::getApplication();
        $component = $cms->bootComponent('com_joomcck');
        $user      = $cms->getIdentity();
        $shown     = $cms->getInput()->getCmd('show', 'all');

        if ($shown === 'stop') {
            $this->stop($cms, $component);
            parent::display($tpl);

            return;
        }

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

        $this->prepare($component, Text::_('COM_JOOMCCK_MY_MESSAGES'));

        if (($cms->getMenu()->getActive()?->query['view'] ?? '') !== 'messages') {
            $cms->getPathway()->addItem(Text::_('COM_JOOMCCK_MY_MESSAGES'));
        }

        parent::display($tpl);
    }

    /** The page of the link in a mail. It works without logging in, for who has the key. */
    private function stop(CMSApplicationInterface $cms, JoomcckComponent $component): void
    {
        $userId = $cms->getInput()->getUint('person', 0);
        $key    = $cms->getInput()->getAlnum('key', '');

        if (!StopLink::fits($userId, $key)) {
            throw new AccessDenied();
        }

        $this->prepare($component, Text::_('COM_JOOMCCK_MESSAGES_STOP'));
        $this->stopped = $component->layouts()->render('messages.stop', [
            'url'    => StopLink::of($userId),
            'list'   => RouteHelper::messages(['show' => 'settings']),
            'isDone' => $cms->getInput()->getBool('done', false),
        ]);
    }

    private function prepare(JoomcckComponent $component, string $title): void
    {
        $document = $this->getDocument();
        $document->setTitle($title);
        $document->setMetaData('robots', 'noindex, nofollow');
        $component->themes()->apply($document, null);
        $document->getWebAssetManager()->useScript('com_joomcck.site');
    }
}

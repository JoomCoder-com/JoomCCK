<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\View\Form;

use JoomCoder\Component\Joomcck\Administrator\Access\AccessDenied;
use JoomCoder\Component\Joomcck\Site\Helper\Ui;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

class HtmlView extends BaseHtmlView
{
    protected Ui $ui;

    protected array $data = [];

    public function display($tpl = null)
    {
        $cms = Factory::getApplication();

        try {
            [$app, $type, $record] = $this->getModel()->getSubject();
        } catch (AccessDenied $error) {
            if (!$cms->getIdentity()->guest) {
                throw $error;
            }

            $cms->enqueueMessage(Text::_('COM_JOOMCCK_LOGIN_TO_SUBMIT'), 'info');
            $cms->redirect(Route::_(
                'index.php?option=com_users&view=login&return=' . base64_encode(Uri::getInstance()->toString()),
                false
            ));

            return;
        }

        $this->ui   = new Ui($cms->bootComponent('com_joomcck'), $app, $cms->getIdentity());
        $this->data = [
            'ui'     => $this->ui,
            'app'    => $app,
            'type'   => $type,
            'record' => $record,
            'form'   => $this->getModel()->getForm(),
        ];

        $document = $this->getDocument();
        $document->setTitle(Text::sprintf($record ? 'COM_JOOMCCK_EDIT_X' : 'COM_JOOMCCK_ADD_X', $record?->title ?? $type->title));
        $document->setMetaData('robots', 'noindex');
        $document->getWebAssetManager()->getRegistry()->addExtensionRegistryFile('com_joomcck');
        $document->getWebAssetManager()->useStyle('com_joomcck.site')->useScript('com_joomcck.site')->useScript('form.validate')->useScript('keepalive');

        parent::display($tpl);
    }
}

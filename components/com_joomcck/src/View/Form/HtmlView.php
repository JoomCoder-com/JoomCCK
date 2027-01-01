<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\View\Form;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Access\AccessDenied;
use JoomCoder\Component\Joomcck\Administrator\Form\FormFrame;
use JoomCoder\Component\Joomcck\Site\Helper\FormPage;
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

        $component  = $cms->bootComponent('com_joomcck');
        $user       = $cms->getIdentity();
        $this->ui   = new Ui($component, $app, $user);
        $frame      = new FormFrame($this->getModel()->getDefinition());
        $after      = array_filter([
            'return'      => $this->getModel()->getDefinition()->params->get('after') === 'back' ? base64_encode(self::from()) : '',
            // For the next new one
            'category_id' => $record === null ? $cms->getInput()->getInt('category_id', 0) : 0,
        ]);
        $form   = $this->getModel()->getForm();
        $drafts = $component->drafts();
        $draft  = $drafts->find($app, $type, $record, $this->getModel()->getDefinition(), $user);
        // A new record goes on by itself. For one that is there already, people say whether they still want their changes.
        $isOpen = $draft !== null && ($record === null || $cms->getInput()->getInt('draft', 0) === 1);

        if ($isOpen) {
            // The version it was started from: when somebody saved the record since then, they are told once more.
            $form->resume($draft->answers + ($record === null ? [] : ['version' => (string) $draft->version]));
        }

        $page = FormPage::ofRecord($component, $user, $app, $type, $record, $form, $this->ui->url($record), $this->getModel()->getWanted(), $after)
            ->withButtons($frame, $component->policy()->can($user, Ability::CreateRecord, $app, $type), $record === null, (bool) $user->guest);

        if ((int) $type->params->get('preview', 1) === 1) {
            $page->offerPreview();
        }

        if ($drafts->areKept($type, $user)) {
            $page->keepDraft($draft, $isOpen, $record);
        }

        $title   = Text::sprintf($record ? 'COM_JOOMCCK_EDIT_X' : 'COM_JOOMCCK_ADD_X', $record?->title ?? $type->title);
        $heading = $frame->heading($title);

        $this->data = [
            'ui'      => $this->ui,
            'app'     => $app,
            'type'    => $type,
            'record'  => $record,
            'page'    => $page,
            'heading' => $heading,
            'note'    => $user->guest ? $frame->textForGuests() : '',
        ];

        $document = $this->getDocument();
        $document->setTitle($heading ?: $title);
        $document->setMetaData('robots', 'noindex');
        $component->themes()->apply($document, $app);
        $document->getWebAssetManager()->useScript('keepalive');

        parent::display($tpl);
    }

    /** The page people came from, when it is one of this website. */
    private static function from(): string
    {
        $from  = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        $login = Uri::getInstance()->toString(['scheme', 'host', 'port']) . Route::_('index.php?option=com_users&view=login', false);

        // After logging in, or after the form was loaded again, that page is no place to go back to.
        return $from !== '' && Uri::isInternal($from) && !\in_array($from, [$login, Uri::getInstance()->toString()], true) ? $from : '';
    }
}

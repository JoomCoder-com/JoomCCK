<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Controller;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Extension\JoomcckComponent;
use JoomCoder\Component\Joomcck\Administrator\Form\DraftSeal;
use JoomCoder\Component\Joomcck\Administrator\Form\FormFrame;
use JoomCoder\Component\Joomcck\Administrator\Form\FormTexts;
use JoomCoder\Component\Joomcck\Administrator\Structure\Arrangement;
use JoomCoder\Component\Joomcck\Site\Helper\Ui;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\CMS\Language\LanguageHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\User\User;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** Draws the form or the set of filters that somebody is building right now, for the preview of the builder. */
class PreviewController extends BaseController
{
    public function form(): void
    {
        [$component, $user, $draft, $form] = $this->open(Arrangement::FORM);

        $structure = $component->structure();
        $type      = $structure->type($form->subjectId);
        $app       = $structure->app((int) $draft['app']);
        $app       = \in_array($type?->id, $app->typeIds ?? [], true) ? $app : null;
        $drawn     = $component->recordForms()->draft($form, $app, $type, $user);
        $scripts   = $component->scripts();
        $frame     = new FormFrame($form);

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'form'    => $drawn,
            'parts'   => (object) $scripts->parts($app),
            'scripts' => (object) $scripts->inputs($app, $drawn->inputs),
            'texts'   => FormTexts::all(true, withPreview: true),
            'buttons' => array_values(array_filter($frame->buttons(), static fn (array $button) => $button['is'] !== 'copy' && ($button['is'] !== 'preview' || (int) $type->params->get('preview', 1) === 1))),
            'place'   => $frame->place(),
            'title'   => $frame->heading(Text::sprintf('COM_JOOMCCK_ADD_X', $type->title)),
            'note'    => $frame->textForGuests(),
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $this->app->close();
    }

    public function filters(): void
    {
        [$component, $user, , $set] = $this->open(Arrangement::FILTERS);
        $app    = $component->structure()->app($set->subjectId);
        $chosen = $component->filters()->everything($app, $user)->chosen([], (string) $app->params->get('sort', 'newest'));

        header('Content-Type: text/html; charset=utf-8');
        echo (new Ui($component, $app, $user))->filterForm($set, $chosen, isDraft: true)?->render() ?? '';
        $this->app->close();
    }

    /**
     * What was sealed for this page. People can be signed in in the backend only, so the seal says who asks. It is good
     * for a few minutes.
     *
     * @return array{JoomcckComponent, User, array, Arrangement}
     */
    private function open(string $kind): array
    {
        $component = $this->app->bootComponent('com_joomcck');
        $sealed    = (new DraftSeal($this->app))->open($this->input->post->getString('draft', ''));
        $draft     = $sealed['draft'] ?? [];

        // The one somebody chose in the builder. Texts of Joomla come from the factory, everything else from the application.
        if (LanguageHelper::exists((string) ($draft['language'] ?? ''))) {
            Factory::$language = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage($draft['language'], (bool) $this->app->get('debug_lang'));
            Factory::$language->load('lib_joomla', JPATH_SITE);
            $this->app->loadLanguage(Factory::$language);
        }

        $component->loadTexts($this->app->getLanguage());

        $user      = $sealed ? Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($sealed['by']) : null;
        $subject   = (int) ($draft['subject'] ?? 0);
        $isThere   = ($kind === Arrangement::FORM ? $component->structure()->type($subject) : $component->structure()->app($subject)) !== null;

        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex');

        // Nobody who lost the right in the meantime.
        if (!$isThere || $draft['kind'] !== $kind || $user === null || (int) $user->id === 0 || $user->block || !$component->policy()->can($user, Ability::ManageStructure)) {
            http_response_code(403);
            $this->app->close();
        }

        ['alias' => $alias, 'layout' => $layout, 'params' => $params] = $draft;

        return [$component, $user, $draft, new Arrangement(
            0,
            $kind,
            $subject,
            '',
            (string) $alias,
            1,
            $layout['blocks'],
            $layout['inputs'],
            $layout['unused'],
            new Registry($params)
        )];
    }
}

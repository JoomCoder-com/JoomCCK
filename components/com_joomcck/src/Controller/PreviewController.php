<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Controller;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Filter\DraftSeal;
use JoomCoder\Component\Joomcck\Administrator\Structure\Arrangement;
use JoomCoder\Component\Joomcck\Site\Helper\Ui;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** Draws a set of filters that somebody is building right now, for the preview of the builder. */
class PreviewController extends BaseController
{
    /** People can be signed in in the backend only, so the seal says who asks. It is good for a few minutes. */
    public function filters(): void
    {
        $component = $this->app->bootComponent('com_joomcck');
        $sealed    = (new DraftSeal($this->app))->open($this->input->post->getString('draft', ''));
        $user      = $sealed ? Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($sealed['by']) : null;
        $app       = $sealed ? $component->structure()->app((int) ($sealed['draft']['app'] ?? 0)) : null;

        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex');

        // Nobody who lost the right in the meantime.
        if ($app === null || $user === null || (int) $user->id === 0 || $user->block || !$component->policy()->can($user, Ability::ManageStructure)) {
            http_response_code(403);
            $this->app->close();
        }

        ['alias' => $alias, 'layout' => $layout, 'params' => $params] = $sealed['draft'];

        $component->loadTexts($this->app->getLanguage());
        $set    = new Arrangement(0, Arrangement::FILTERS, $app->id, '', (string) $alias, 1, $layout['blocks'], $layout['inputs'], $layout['unused'], new Registry($params));
        $chosen = $component->filters()->everything($app, $user)->chosen([], (string) $app->params->get('sort', 'newest'));
        $form   = (new Ui($component, $app, $user))->filterForm($set, $chosen, isDraft: true);

        echo $form?->render() ?? '';
        $this->app->close();
    }
}

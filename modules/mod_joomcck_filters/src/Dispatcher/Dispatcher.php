<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Module\JoomcckFilters\Site\Dispatcher;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Arrangement;
use JoomCoder\Component\Joomcck\Site\Helper\FilterForm;
use JoomCoder\Component\Joomcck\Site\Helper\RouteHelper;
use JoomCoder\Component\Joomcck\Site\Helper\Ui;
use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Document\HtmlDocument;

\defined('_JEXEC') or die;

/** A set of filters anywhere on the website. */
class Dispatcher extends AbstractModuleDispatcher
{
    protected function getLayoutData()
    {
        $data = parent::getLayoutData();
        $form = $this->form((int) $data['params']->get('app_id', 0), (string) $data['params']->get('set', Arrangement::MAIN), (string) $data['params']->get('target', 'app'));

        // Without anything for this person there is no module, also no title.
        return $form === null ? false : $data + ['form' => $form];
    }

    private function form(int $appId, string $alias, string $target): ?FilterForm
    {
        $cms       = $this->app;
        $component = $cms->bootComponent('com_joomcck');
        $user      = $cms->getIdentity();
        $app       = $component->structure()->app($appId);

        if ($app === null || !$cms->getDocument() instanceof HtmlDocument || !$component->policy()->can($user, Ability::ViewApp, $app)) {
            return null;
        }

        $set = $component->filterChoice()->named($alias, $app, $user);

        if ($set === null) {
            return null;
        }

        $cms->getLanguage()->load('com_joomcck', JPATH_SITE . '/components/com_joomcck');
        $cms->getLanguage()->load('com_joomcck', JPATH_SITE);
        $component->themes()->apply($cms->getDocument(), $app);
        $cms->getDocument()->getWebAssetManager()->useScript('com_joomcck.site');

        $model = $this->list($app);

        // On the list of the App it belongs to that list, like the filters there.
        if ($model !== null) {
            $address = $model->getName() === 'search' ? RouteHelper::search($app, $model->getSet()->alias) : '';

            return (new Ui($component, $app, $user, $model->getCategory(), $address))->filterForm($set, $model->getChosen());
        }

        $chosen = $component->filters()->of($app, $user)->chosen([], (string) $app->params->get('sort', 'newest'));

        return (new Ui($component, $app, $user))->filterForm($set, $chosen, $target === 'search' ? RouteHelper::search($app, $set->alias) : '');
    }

    /** What the page lists, when that are records of this App. */
    private function list(AppDefinition $app): ?object
    {
        $input = $this->input;
        $view  = $input->getCmd('view', '');

        if ($input->getCmd('option', '') !== 'com_joomcck' || !\in_array($view, ['records', 'category', 'search'], true)) {
            return null;
        }

        try {
            $model = $this->app->bootComponent('com_joomcck')->getMVCFactory()->createModel(ucfirst($view), 'Site', ['ignore_request' => true]);

            return $model->getApp()->id === $app->id ? $model : null;
        } catch (\RuntimeException) {
            // The page itself says what is wrong.
            return null;
        }
    }
}

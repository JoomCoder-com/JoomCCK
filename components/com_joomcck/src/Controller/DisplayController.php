<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Controller;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Site\Helper\RouteHelper;
use Joomla\CMS\MVC\Controller\BaseController;

\defined('_JEXEC') or die;

class DisplayController extends BaseController
{
    protected $default_view = 'records';

    /** Pages depend on who is looking, so they are never kept in the shared view cache. */
    public function display($cachable = false, $urlparams = [])
    {
        $moved = $this->version6Target();

        if ($moved !== null) {
            $this->app->redirect($moved, 301);
        }

        return parent::display(false, $urlparams);
    }

    /** The new address of a link from version 6, or null. Records keep their number, sections are Apps now. */
    private function version6Target(): ?string
    {
        $input = $this->input;
        $appId = $input->getInt('section_id', 0);

        if ($input->getMethod() !== 'GET' || (!$appId && !$input->getInt('version6', 0))) {
            return null;
        }

        $component = $this->app->bootComponent('com_joomcck');
        $view      = $input->getCmd('view', 'records');

        if (\in_array($view, ['records', 'category'], true)) {
            $category = $component->structure()->category($input->getInt('cat_id', 0) ?: ($view === 'category' ? $input->getInt('id', 0) : 0));
            $app      = $component->structure()->app($category->appId ?? ($input->getInt('app_id', 0) ?: $appId));
            $user     = $this->app->getIdentity();

            // The address of a category holds its name, so one that is closed leads to the App.
            return match (true) {
                $app === null => null,
                $category !== null
                    && $component->policy()->can($user, Ability::ViewApp, $app)
                    && $component->policy()->viewableCategories($user, $app)->get($category->id) !== null => RouteHelper::category($category, $app),
                default => RouteHelper::records($app),
            };
        }

        if ($input->getInt('id', 0) > 0) {
            // Only for people who may see it: the address holds the title.
            $record = $component->finder()->find($input->getInt('id', 0), $this->app->getIdentity());
            $app    = $record ? $component->structure()->app($record->appId) : null;

            return match (true) {
                $app === null       => null,
                $view === 'record'  => RouteHelper::record($record, $app),
                $view === 'form'    => RouteHelper::form($app, $record->typeId, $record->id),
                default             => null,
            };
        }

        $app = $component->structure()->app($input->getInt('app_id', 0) ?: $appId);

        return match (true) {
            $app === null       => null,
            $view === 'form' => RouteHelper::form($app, $input->getInt('type_id', 0)),
            default          => null,
        };
    }
}

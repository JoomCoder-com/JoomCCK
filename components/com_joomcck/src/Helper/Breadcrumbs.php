<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Helper;

use JoomCoder\Component\Joomcck\Administrator\Structure\Category;
use Joomla\CMS\Factory;

\defined('_JEXEC') or die;

/** Adds what is between the menu item and this page to Joomla's breadcrumbs. */
final class Breadcrumbs
{
    /**
     * @param Category|null $category The category of the page, or of the record on it
     * @param string        $title    The title of the record, when the page is a record
     */
    public static function add(Ui $ui, ?Category $category, string $title = ''): void
    {
        $cms   = Factory::getApplication();
        $menu  = $cms->getMenu()->getActive();
        $query = $menu?->component === 'com_joomcck' ? $menu->query : [];
        $trail = $category !== null ? $ui->categories()->trail($category->id) : [];
        $place = ($query['view'] ?? '') === 'category' ? array_search((int) ($query['id'] ?? 0), array_column($trail, 'id'), true) : false;

        // The menu item is in the breadcrumbs already. Without one, nothing there leads to the App yet.
        if ($place !== false) {
            $trail = \array_slice($trail, $place + 1);
        } elseif ((int) ($query['app_id'] ?? 0) !== $ui->app->id) {
            $cms->getPathway()->addItem($ui->app->title, $trail === [] && $title === '' ? '' : RouteHelper::records($ui->app));
        }

        foreach ($trail as $step) {
            $isPage = $title === '' && $step->id === $category->id;
            $cms->getPathway()->addItem($step->title, $isPage ? '' : $ui->categoryUrl($step));
        }

        if ($title !== '') {
            $cms->getPathway()->addItem($title);
        }
    }
}

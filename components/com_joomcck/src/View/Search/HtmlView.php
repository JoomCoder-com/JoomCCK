<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\View\Search;

use JoomCoder\Component\Joomcck\Site\Helper\RouteHelper;
use JoomCoder\Component\Joomcck\Site\View\Records\HtmlView as RecordsView;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** A page with one set of filters and what it finds. */
class HtmlView extends RecordsView
{
    protected function extraData(): array
    {
        $menu = Factory::getApplication()->getMenu()->getActive();

        return [
            'form'  => $this->ui->filterForm($this->getModel()->getSet(), $this->getModel()->getChosen()),
            'title' => $this->isOwnPage($menu) ? $menu->title : $this->title(),
        ];
    }

    protected function address(): string
    {
        return RouteHelper::search($this->getModel()->getApp(), $this->getModel()->getSet()->alias);
    }

    protected function title(): string
    {
        $set = $this->getModel()->getSet();

        return ($set->isMain() || $set->title === '' ? Text::_('COM_JOOMCCK_SEARCH') : $set->text()) . ' - ' . $this->ui->app->title;
    }

    protected function isOwnPage(?object $menu): bool
    {
        return parent::isOwnPage($menu) && ($menu->query['set'] ?? '') === $this->getModel()->getSet()->alias;
    }

    protected function pageParams(): array
    {
        return ['view' => 'search', 'set' => $this->getModel()->getSet()->alias] + parent::pageParams();
    }
}

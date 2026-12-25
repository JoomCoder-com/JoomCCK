<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Service;

use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\Component\Router\RouterView;
use Joomla\CMS\Component\Router\RouterViewConfiguration;
use Joomla\CMS\Component\Router\Rules\MenuRules;
use Joomla\CMS\Component\Router\Rules\NomenuRules;
use Joomla\CMS\Component\Router\Rules\StandardRules;
use Joomla\CMS\Menu\AbstractMenu;

\defined('_JEXEC') or die;

/** /menu/12-my-record: the id finds the record, the words are for people and search engines. */
class Router extends RouterView
{
    public function __construct(SiteApplication $app, AbstractMenu $menu)
    {
        $records = (new RouterViewConfiguration('records'))->setKey('app_id');
        $this->registerView($records);
        $this->registerView((new RouterViewConfiguration('record'))->setKey('id')->setParent($records, 'app_id'));
        $this->registerView(new RouterViewConfiguration('form'));
        $this->registerView(new RouterViewConfiguration('manage'));

        parent::__construct($app, $menu);

        $this->attachRule(new Version6Rule());
        $this->attachRule(new MenuRules($this));
        $this->attachRule(new StandardRules($this));
        $this->attachRule(new NomenuRules($this));
    }

    public function getRecordsSegment($id, $query): array
    {
        return [(int) $id => $id];
    }

    public function getRecordsId($segment, $query): int
    {
        return (int) $segment;
    }

    public function getRecordSegment($id, $query): array
    {
        return [(int) $id => $id];
    }

    public function getRecordId($segment, $query): int
    {
        return (int) $segment;
    }
}

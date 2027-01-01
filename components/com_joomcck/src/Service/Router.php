<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Service;

use JoomCoder\Component\Joomcck\Administrator\Structure\Category;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\Component\Router\RouterView;
use Joomla\CMS\Component\Router\RouterViewConfiguration;
use Joomla\CMS\Component\Router\Rules\MenuRules;
use Joomla\CMS\Component\Router\Rules\NomenuRules;
use Joomla\CMS\Component\Router\Rules\StandardRules;
use Joomla\CMS\Menu\AbstractMenu;

\defined('_JEXEC') or die;

/**
 * /menu/news/tips is a category and /menu/12-my-record a record: the number finds the record, the words are for
 * people and search engines.
 */
class Router extends RouterView
{
    public function __construct(SiteApplication $app, AbstractMenu $menu)
    {
        $records = (new RouterViewConfiguration('records'))->setKey('app_id');
        $this->registerView($records);
        $this->registerView((new RouterViewConfiguration('category'))->setKey('id')->setParent($records, 'app_id'));
        $this->registerView((new RouterViewConfiguration('record'))->setKey('id')->setParent($records, 'app_id'));
        $this->registerView(new RouterViewConfiguration('search'));
        $this->registerView(new RouterViewConfiguration('form'));
        $this->registerView(new RouterViewConfiguration('messages'));
        $this->registerView(new RouterViewConfiguration('manage'));
        $this->registerView(new RouterViewConfiguration('preview'));

        parent::__construct($app, $menu);

        $this->attachRule(new Version6Rule());
        $this->attachRule(new MenuRules($this));
        $this->attachRule(new SearchRule($this));
        $this->attachRule(new AppRule($this));
        $this->attachRule(new StandardRules($this));
        $this->attachRule(new NomenuRules($this));
    }

    /**
     * Where a page belongs, from itself up to its App. Joomla takes the first menu item it finds on the way, so a
     * menu item of a category is used for what is below it.
     */
    public function getPath($query)
    {
        $path  = parent::getPath($query);
        $trail = $this->trail($query);

        if ($trail === []) {
            return $path;
        }

        $chain = [];

        foreach (array_reverse($trail) as $category) {
            $chain[$category->id] = $category->id . ':' . $category->alias;
        }

        // The number of a category is enough: its App is known then.
        return array_intersect_key($path, ['record' => true])
            + ['category' => $chain, 'records' => [$trail[0]->appId => (string) $trail[0]->appId]];
    }

    /** @return Category[] The categories of a "category" or "record" address, from the top down */
    public function trail(array $query): array
    {
        $id = match ($query['view'] ?? '') {
            'category' => (int) ($query['id'] ?? 0),
            'record'   => (int) ($query['category_id'] ?? 0),
            default    => 0,
        };
        $category = $id > 0 ? $this->structure()->category($id) : null;

        return $category === null ? [] : $this->structure()->categories($category->appId)->trail($id);
    }

    public function structure(): StructureRepository
    {
        return $this->app->bootComponent('com_joomcck')->structure();
    }

    public function getRecordsSegment($id, $query): array
    {
        return [(int) $id => $id];
    }

    public function getRecordsId($segment, $query): int
    {
        return (int) $segment;
    }

    public function getCategorySegment($id, $query): array
    {
        return [(int) $id => $id];
    }

    public function getCategoryId($segment, $query): int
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

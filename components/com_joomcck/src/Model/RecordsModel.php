<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Model;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Record\Criteria;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Category;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

\defined('_JEXEC') or die;

class RecordsModel extends BaseDatabaseModel
{
    private ?Criteria $criteria = null;

    public function getApp(): AppDefinition
    {
        $cms = Factory::getApplication();

        return $this->openApp($cms->bootComponent('com_joomcck')->structure()->app($cms->getInput()->getInt('app_id', 0)));
    }

    /** The category of the page; none on the start page of an App. */
    public function getCategory(): ?Category
    {
        return null;
    }

    public function getCriteria(): Criteria
    {
        if ($this->criteria === null) {
            $input    = Factory::getApplication()->getInput();
            $app      = $this->getApp();
            $category = $this->getCategory();
            $search   = (int) $app->params->get('show_search', 1) ? trim($input->getString('q', '')) : '';
            $filters  = $input->get('filter', [], 'array');
            $first    = $category?->setting('featured_first') ?? '';

            $this->criteria = new Criteria(
                search: $search,
                filters: $filters,
                sort: $input->getCmd('sort', '') ?: (string) ($category?->setting('sort') ?: $app->params->get('sort', 'newest')),
                start: max(0, $input->getInt('limitstart', $input->getInt('start', 0))),
                limit: max(1, min(100, (int) $app->params->get('limit', 12))),
                featuredFirst: (bool) ($first !== '' ? $first : $app->params->get('featured_first', 1)),
                categories: $this->scope($app, $category, $search !== '' || self::isUsed($filters))
            );
        }

        return $this->criteria;
    }

    /** @return array{items: \JoomCoder\Component\Joomcck\Administrator\Record\Record[], total: int} */
    public function getResult(): array
    {
        $cms = Factory::getApplication();

        return $cms->bootComponent('com_joomcck')->finder()->search($this->getApp(), $cms->getIdentity(), $this->getCriteria());
    }

    /** Is any filter filled in? */
    public static function isUsed(array $filters): bool
    {
        $used = false;
        array_walk_recursive($filters, static function (mixed $part) use (&$used): void {
            $used = $used || (string) $part !== '';
        });

        return $used;
    }

    /** Does the start page list records before anybody searches? */
    public function hasList(): bool
    {
        $criteria = $this->getCriteria();

        return $this->getCategory() !== null
            || $criteria->search !== ''
            || self::isUsed($criteria->filters)
            || $this->getApp()->params->get('home_records', 'all') !== 'none';
    }

    protected function openApp(?AppDefinition $app): AppDefinition
    {
        $cms = Factory::getApplication();

        if ($app === null || !$cms->bootComponent('com_joomcck')->policy()->can($cms->getIdentity(), Ability::ViewApp, $app)) {
            // The same answer for both, so nobody can find out which Apps exist.
            throw new \RuntimeException(Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'), 404);
        }

        return $app;
    }

    /** @return int[]|null The categories to look in: null for the whole App, [] for records without a category */
    private function scope(AppDefinition $app, ?Category $category, bool $searching): ?array
    {
        if ($category === null) {
            return !$searching && $app->params->get('home_records', 'all') === 'root' ? [] : null;
        }

        if ($searching && $app->params->get('category_search', 'category') === 'app') {
            return null;
        }

        $cms  = Factory::getApplication();
        $mode = $category->setting('records') ?: $app->params->get('category_records', 'below');

        return $mode === 'own'
            ? [$category->id]
            : $cms->bootComponent('com_joomcck')->policy()->viewableCategories($cms->getIdentity(), $app)->below($category->id);
    }
}

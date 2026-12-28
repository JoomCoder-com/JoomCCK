<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Model;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Filter\Chosen;
use JoomCoder\Component\Joomcck\Administrator\Record\Criteria;
use JoomCoder\Component\Joomcck\Administrator\Record\Tag;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Category;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

\defined('_JEXEC') or die;

class RecordsModel extends BaseDatabaseModel
{
    private ?Criteria $criteria = null;

    private ?Chosen $chosen = null;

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

    /** What the address asks for, as far as this person can filter by it. */
    public function getChosen(): Chosen
    {
        if ($this->chosen === null) {
            $cms      = Factory::getApplication();
            $app      = $this->getApp();
            $category = $this->getCategory();
            $within   = $app->params->get('category_search', 'category') === 'app' ? null : $category;
            $sent     = [];

            foreach (['q', 'sort', 'tag', 'category', 'rating', 'filter'] as $name) {
                // Every filter cleans its own part.
                $sent[$name] = $cms->getInput()->get($name, null, 'raw');
            }

            $this->chosen = $cms->bootComponent('com_joomcck')->filters()->of($app, $cms->getIdentity(), $within)
                ->chosen($sent, (string) ($category?->setting('sort') ?: $app->params->get('sort', 'newest')));
        }

        return $this->chosen;
    }

    public function getCriteria(): Criteria
    {
        if ($this->criteria === null) {
            $input    = Factory::getApplication()->getInput();
            $app      = $this->getApp();
            $category = $this->getCategory();
            $chosen   = $this->getChosen();
            $first    = $category?->setting('featured_first') ?? '';

            $this->criteria = new Criteria(
                search: (string) $chosen->get('search'),
                filters: $chosen->fields(),
                sort: $chosen->sort(),
                start: max(0, $input->getInt('limitstart', $input->getInt('start', 0))),
                limit: max(1, min(100, (int) $app->params->get('limit', 12))),
                featuredFirst: (bool) ($first !== '' ? $first : $app->params->get('featured_first', 1)),
                categories: $this->scope($app, $category, $chosen->isNarrowed()),
                tags: array_map('intval', $chosen->get('tag') ?? []),
                anyTag: $chosen->match('tag') === 'any',
                matchAll: $chosen->strict(),
                chosen: array_map('intval', $chosen->get('category') ?? []),
                stars: (int) ($chosen->get('rating')[0] ?? 0)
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

    /** @return Tag[] The tags this list was asked for, as far as this person can see them */
    public function getTags(): array
    {
        $cms = Factory::getApplication();

        return $cms->bootComponent('com_joomcck')->finder()->tags($this->getApp(), $cms->getIdentity(), $this->getCriteria()->tags);
    }

    /** Does the start page list records before anybody searches? */
    public function hasList(): bool
    {
        return $this->getCategory() !== null
            || $this->getChosen()->isNarrowed()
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

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Api;

use JoomCoder\Component\Joomcck\Administrator\Layout\LayoutRenderer;
use JoomCoder\Component\Joomcck\Administrator\Record\RecordFinder;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Category;
use JoomCoder\Component\Joomcck\Administrator\Structure\Names;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** The categories of an App. Every change holds the App first, so two people cannot bend the tree at the same time. */
final class CategoryActions extends Actions
{
    private const MOST_AT_ONCE = 500;

    public function list(array $input, User $user): array
    {
        $app    = $this->app((int) ($input['appId'] ?? 0));
        $tree   = $this->structure()->categories($app->id);
        $counts = $this->container->get(RecordFinder::class)->countByCategory($app, $user);

        return ['title' => $app->title, 'items' => array_values(array_map(static fn (Category $category) => [
            'id'       => $category->id,
            'parentId' => $tree->parentOf($category->id),
            'level'    => $tree->level($category->id),
            'title'    => $category->title,
            'state'    => $category->state,
            'records'  => $counts[$category->id]['own'] ?? 0,
        ], $tree->all()))];
    }

    public function get(array $input, User $user): array
    {
        $id   = (int) ($input['id'] ?? 0);
        $row  = $this->row('Category', $id);
        $app  = $this->app($id > 0 ? (int) $row->app_id : (int) ($input['appId'] ?? 0));
        $data = $id > 0
            ? ['params' => (new Registry($row->params))->toArray()] + $this->columns($row)
            : ['parent_id' => $this->structure()->categories($app->id)->get((int) ($input['parentId'] ?? 0))->id ?? 0];

        return [
            'id'    => $id,
            'appId' => $app->id,
            'title' => (string) $row->title,
            'form'  => $this->schema($this->categoryForm($app, $id, (string) $row->language), $data),
        ];
    }

    public function save(array $input, User $user): array
    {
        $id    = (int) ($input['id'] ?? 0);
        $appId = $id > 0 ? (int) $this->row('Category', $id)->app_id : (int) ($input['appId'] ?? 0);

        return ['id' => $this->transaction(fn (): int => $this->write($this->hold($appId), $id, (array) ($input['values'] ?? []), $user))];
    }

    /** Several at once: one title per line, with a "-" in front for each level it goes down. */
    public function add(array $input, User $user): array
    {
        $lines = \is_string($input['titles'] ?? null) ? preg_split('/\R/u', $input['titles']) : [];
        $lines = array_values(array_filter($lines ?: [], static fn (string $line) => trim($line, "- \t") !== ''));

        if ($lines === [] || \count($lines) > self::MOST_AT_ONCE) {
            throw new ApiError(422, Text::sprintf('COM_JOOMCCK_ERROR_CATEGORY_LINES', self::MOST_AT_ONCE));
        }

        $this->transaction(function () use ($input, $lines, $user): void {
            $app   = $this->hold((int) ($input['appId'] ?? 0));
            $above = [$this->structure()->categories($app->id)->get((int) ($input['parentId'] ?? 0))->id ?? 0];

            foreach ($lines as $line) {
                preg_match('/^[\s-]*/u', $line, $match);
                // Nobody skips a level: a line that is too deep goes below the last one.
                $level             = min(substr_count($match[0], '-'), \count($above) - 1);
                $above             = \array_slice($above, 0, $level + 1);
                $above[$level + 1] = $this->write($app, 0, [
                    'title'     => mb_substr(trim(substr($line, \strlen($match[0]))), 0, 255),
                    'parent_id' => $above[$level],
                    'state'     => 1,
                    'access'    => 1,
                    'params'    => [],
                ], $user);
            }
        });

        return $this->list($input, $user);
    }

    /** Puts a category below another one, in front of a certain neighbour or at the end. */
    public function move(array $input, User $user): array
    {
        $id     = (int) ($input['id'] ?? 0);
        $target = (int) ($input['parentId'] ?? 0);
        $before = (int) ($input['before'] ?? 0);
        $appId  = (int) $this->row('Category', $id)->app_id;

        $this->transaction(function () use ($id, $target, $before, $appId): void {
            $this->hold($appId);
            $tree     = $this->structure()->categories($appId);
            $category = $tree->get($id);

            if ($category === null || ($target !== 0 && $tree->get($target) === null) || \in_array($target, $tree->below($id), true)) {
                throw new \InvalidArgumentException(Text::_('COM_JOOMCCK_ERROR_CATEGORY_MOVE'));
            }

            $order = array_values(array_diff(array_column($tree->children($target), 'id'), [$id]));
            $place = array_search($before, $order, true);
            array_splice($order, $place === false ? \count($order) : $place, 0, [$id]);

            $row = (object) [
                'id'        => $id,
                'parent_id' => $target,
                'alias'     => $this->freeAlias($appId, $target, $category->alias, $category->title, $id),
            ];
            $this->db->updateObject('#__joomcck_categories', $row, 'id');

            foreach ($order as $position => $sibling) {
                $row = (object) ['id' => $sibling, 'ordering' => $position + 1];
                $this->db->updateObject('#__joomcck_categories', $row, 'id');
            }
        });
        $this->structure()->reset();
        $this->withdrawPictures();

        return $this->list(['appId' => $appId], $user);
    }

    public function state(array $input, User $user): array
    {
        $id    = (int) ($input['id'] ?? 0);
        $state = $input['state'] ?? null;
        $appId = (int) $this->row('Category', $id)->app_id;

        if (!\in_array($state, [1, 0, 2, -2], true)) {
            throw new \InvalidArgumentException('Unknown state');
        }

        $row = (object) ['id' => $id, 'state' => $state];
        $this->db->updateObject('#__joomcck_categories', $row, 'id');
        $this->structure()->reset();
        $this->withdrawPictures();

        return $this->list(['appId' => $appId], $user);
    }

    /**
     * For good, and only when it is empty: records that were hidden with their category would become public if the
     * category simply disappeared.
     */
    public function delete(array $input, User $user): array
    {
        $id  = (int) ($input['id'] ?? 0);
        $row = $this->row('Category', $id);

        $this->transaction(function () use ($id, $row): void {
            $this->hold((int) $row->app_id);
            $tree  = $this->structure()->categories((int) $row->app_id);
            $links = $this->db->createQuery()
                ->select('COUNT(*)')
                ->from($this->db->quoteName('#__joomcck_record_categories'))
                ->where($this->db->quoteName('category_id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER);

            if ($tree->get($id)?->state !== -2) {
                throw new \InvalidArgumentException(Text::_('COM_JOOMCCK_ERROR_CATEGORY_TRASH_FIRST'));
            }

            if ($tree->children($id) !== [] || (int) $this->db->setQuery($links)->loadResult() > 0) {
                throw new \InvalidArgumentException(Text::_('COM_JOOMCCK_ERROR_CATEGORY_NOT_EMPTY'));
            }

            $row->delete($id);
        });
        $this->structure()->reset();

        return $this->list(['appId' => (int) $row->app_id], $user);
    }

    /**
     * Writes the categories of a blueprint, for an App that has none yet.
     *
     * @param array[]            $categories Each with its own "children"
     * @param array<string, int> $typeIds    Alias in the file => id here
     *
     * @return array<string, int> Path in the file => id here
     */
    public function build(int $appId, array $categories, array $typeIds, User $user, int $parentId = 0, string $path = ''): array
    {
        $made = [];
        $app  = $parentId === 0 ? $this->hold($appId) : $this->app($appId);

        foreach (array_filter($categories, 'is_array') as $category) {
            $params          = \is_array($category['params'] ?? null) ? $category['params'] : [];
            $params['types'] = array_values(array_intersect_key($typeIds, array_flip(array_filter((array) ($params['types'] ?? []), 'is_string'))));
            // Styles and orders this site does not have are left out, then those of the App count.
            $form   = $this->categoryForm($app, 0);
            $params = array_filter($params, static function (mixed $value, string $name) use ($form): bool {
                $field = $form->getFieldXml($name, 'params');

                return $field && ((string) $field['validate'] !== 'options' || (\is_scalar($value)
                    && \in_array((string) $value, array_map(static fn ($option) => (string) $option['value'], $field->xpath('option')), true)));
            }, ARRAY_FILTER_USE_BOTH);

            $id    = $this->write($app, 0, ['parent_id' => $parentId, 'params' => $params] + $category + ['state' => 1, 'access' => 1], $user);
            $here  = $path . (\is_string($category['alias'] ?? null) ? $category['alias'] : '');
            $made += [$here => $id] + $this->build($appId, (array) ($category['children'] ?? []), $typeIds, $user, $id, $here . '/');
        }

        return $made;
    }

    private function write(AppDefinition $app, int $id, array $values, User $user): int
    {
        $row  = $this->row('Category', $id);
        $data = $this->validated($this->categoryForm($app, $id, (string) $row->language), $values);
        $this->guardLevels($id > 0 ? ['access' => $row->access] : [], $data, $user);

        $parentId      = (int) $data['parent_id'];
        $data['alias'] = $this->freeAlias($app->id, $parentId, (string) ($data['alias'] ?? $row->alias), $data['title'], $id);

        if ($id === 0) {
            $data['app_id'] = $app->id;
        }

        if ($id === 0 || $parentId !== (int) $row->parent_id) {
            $siblings         = $this->structure()->categories($app->id)->children($parentId);
            $data['ordering'] = 1 + (int) $this->db->setQuery(
                $this->db->createQuery()
                    ->select('MAX(' . $this->db->quoteName('ordering') . ')')
                    ->from($this->db->quoteName('#__joomcck_categories'))
                    ->where($this->db->quoteName('id') . ' IN (' . implode(',', array_column($siblings, 'id') ?: [0]) . ')')
            )->loadResult();
        }

        return $this->store($row, $data, $user);
    }

    private function categoryForm(AppDefinition $app, int $id, string $language = '*'): Form
    {
        $form   = $this->form('category');
        $tree   = $this->structure()->categories($app->id);
        $parent = $form->getFieldXml('parent_id');

        foreach (array_diff_key($tree->all(), array_flip($tree->below($id))) as $other => $category) {
            $this->addOption($parent, (string) $other, str_repeat('- ', $tree->level($other)) . $category->title);
        }

        foreach ($app->typeIds as $typeId) {
            $this->addOption($form->getFieldXml('types', 'params'), (string) $typeId, (string) $this->structure()->type($typeId)?->title);
        }

        foreach (['list_layout' => 'list', 'category_layout' => 'categories'] as $name => $kind) {
            foreach ($this->container->get(LayoutRenderer::class)->styles($app, $kind) as $style => $about) {
                $this->addOption($form->getFieldXml($name, 'params'), $style, $about['label']);
            }
        }

        $this->addSorts($form->getFieldXml('sort', 'params'), $app->typeIds);

        // A site in one language has nothing to choose.
        if (!Multilanguage::isEnabled() && \in_array($language, ['', '*'], true)) {
            $form->removeField('language');
        }

        return $form;
    }

    private function app(int $id): AppDefinition
    {
        return $this->structure()->app($id) ?? throw new ApiError(404, Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'));
    }

    /** The App, locked until the end of the transaction, and its tree as it is now. */
    private function hold(int $appId): AppDefinition
    {
        $this->db->setQuery('SELECT ' . $this->db->quoteName('id') . ' FROM ' . $this->db->quoteName('#__joomcck_apps')
            . ' WHERE ' . $this->db->quoteName('id') . ' = ' . $appId . ' FOR UPDATE')->loadResult();
        $this->structure()->reset();

        return $this->app($appId);
    }

    /** Two categories next to each other cannot have the same address. */
    private function freeAlias(int $appId, int $parentId, string $wanted, string $title, int $id): string
    {
        $tree = $this->structure()->categories($appId);

        return Names::alias($wanted, $title, static function (string $alias) use ($tree, $parentId, $id): bool {
            $other = $tree->find($parentId, $alias);

            return $other !== null && $other->id !== $id;
        });
    }
}

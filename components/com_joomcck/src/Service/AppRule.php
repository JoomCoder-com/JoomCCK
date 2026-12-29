<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Service;

use JoomCoder\Component\Joomcck\Administrator\Structure\Category;
use Joomla\CMS\Component\Router\Rules\RulesInterface;

\defined('_JEXEC') or die;

/** The addresses of categories and records below the menu item of their App, or of one of its categories. */
final class AppRule implements RulesInterface
{
    public function __construct(private readonly Router $router)
    {
    }

    /** Without a menu item for its App, Joomla takes the one that is open. That would be the address of something else. */
    public function preprocess(&$query): void
    {
        // The page links of Joomla say "Itemid=0" when there is no menu item.
        if (empty($query['Itemid'])) {
            unset($query['Itemid']);

            return;
        }

        $item = $this->router->menu->getItem($query['Itemid']);

        if (
            $item?->component === 'com_joomcck'
            && \in_array($query['view'] ?? '', ['records', 'category', 'record'], true)
            && $this->start($item, $query) === null
        ) {
            unset($query['Itemid']);
        }
    }

    public function build(&$query, &$segments): void
    {
        $view = $query['view'] ?? '';

        if (!\in_array($view, ['category', 'record'], true)) {
            return;
        }

        $trail = $this->router->trail($query);
        $item  = $this->router->menu->getItem($query['Itemid'] ?? 0);
        // Only for this class: it says where the record is.
        unset($query['category_id']);

        if (!$item || $item->component !== 'com_joomcck' || !isset($query['id'])) {
            return;
        }

        $start = $this->start($item, $query, $trail);

        if ($start === null) {
            return;
        }

        if ($start >= 0) {
            $appId = (int) ($trail[0]->appId ?? $query['app_id'] ?? 0);
            $ids   = array_column($trail, 'id');
            $trail = $start > 0 ? \array_slice($trail, (int) array_search($start, $ids, true) + 1) : $trail;
            array_push($segments, ...$this->segments($view, (string) $query['id'], $appId, $start, $trail));
        }

        unset($query['view'], $query['id'], $query['app_id']);
    }

    /**
     * Where the address goes on below a menu item: 0 for its App, the number of its category, -1 when the menu item
     * is the page itself, or null when it has nothing to do with it.
     *
     * @param Category[]|null $trail
     */
    private function start(object $item, array $query, ?array $trail = null): ?int
    {
        $trail ??= $this->router->trail($query);
        $kind    = $item->query['view'] ?? '';
        $id      = (int) ($item->query['id'] ?? 0);
        $appId   = (int) ($trail[0]->appId ?? $query['app_id'] ?? 0);

        return match (true) {
            $kind === 'records'          => (int) ($item->query['app_id'] ?? 0) === $appId && $appId > 0 ? 0 : null,
            $kind !== 'record' && $kind !== 'category' => null,
            $kind === $query['view'] && $id === (int) ($query['id'] ?? 0) => -1,
            $kind === 'category' && \in_array($id, array_column($trail, 'id'), true) => $id,
            default                      => null,
        };
    }

    /** @param Category[] $trail The categories below the menu item @return string[] */
    private function segments(string $view, string $id, int $appId, int $start, array $trail): array
    {
        if ($view === 'record') {
            $long  = $this->router->structure()->app($appId)?->params->get('record_address', 'short') === 'category';
            $trail = $long ? $trail : [];
            $last  = end($trail) ?: null;

            return [...self::names($trail), $this->recordName($id, $appId, $last->id ?? $start)];
        }

        return self::names($trail);
    }

    public function parse(&$segments, &$vars): void
    {
        $item = $this->router->menu->getActive();
        $kind = $item?->component === 'com_joomcck' ? $item->query['view'] ?? '' : '';

        if ($segments === [] || isset($vars['view']) || !\in_array($kind, ['records', 'category'], true)) {
            return;
        }

        $categoryId = $kind === 'category' ? (int) ($item->query['id'] ?? 0) : 0;
        $appId      = $kind === 'category'
            ? (int) $this->router->structure()->category($categoryId)?->appId
            : (int) ($item->query['app_id'] ?? 0);
        $tree = $this->router->structure()->categories($appId);
        $rest = array_values($segments);

        while ($rest !== [] && ($category = $tree->find($categoryId, $rest[0])) !== null) {
            $categoryId = $category->id;
            array_shift($rest);
        }

        if ($rest === []) {
            $vars = ['view' => 'category', 'id' => $categoryId, 'app_id' => $appId] + $vars;
        } elseif (\count($rest) === 1 && preg_match('/^([1-9]\d*)(-|$)/', $rest[0], $match)) {
            $vars = ['view' => 'record', 'id' => (int) $match[1], 'app_id' => $appId] + $vars;
        } else {
            return;
        }

        $segments = [];
    }

    /** @param Category[] $trail @return string[] */
    private static function names(array $trail): array
    {
        return array_map(static fn (Category $category) => $category->alias, $trail);
    }

    /** "12-my-record", or "12" when a category at the same place has just that name. */
    private function recordName(string $id, int $appId, int $categoryId): string
    {
        $tree  = $this->router->structure()->categories($appId);
        $names = [str_replace(':', '-', $id), (string) (int) $id];

        foreach ($names as $name) {
            if ($tree->find($categoryId, $name) === null) {
                return $name;
            }
        }

        return (int) $id . '-';
    }
}

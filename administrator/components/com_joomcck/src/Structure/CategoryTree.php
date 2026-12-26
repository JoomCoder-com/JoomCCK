<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Structure;

\defined('_JEXEC') or die;

/**
 * The categories of one App. Only the parent and the order are stored, so the tree cannot get out of step. A
 * category whose parent is gone, or that is below itself, is shown at the top instead of disappearing.
 */
final class CategoryTree
{
    /** @var array<int, Category> Depth first: every category comes after its parent. */
    private array $all = [];

    /** @var array<int, int[]> Parent id => ids, in their order */
    private array $children = [];

    /** @var array<int, int> Id => how many levels are above it */
    private array $levels = [];

    /** @param Category[] $categories In the order they have among their neighbours */
    public function __construct(array $categories)
    {
        $byId = $children = [];

        foreach ($categories as $category) {
            $byId[$category->id] = $category;
        }

        foreach ($byId as $id => $category) {
            $children[isset($byId[$category->parentId]) ? $category->parentId : 0][] = $id;
        }

        $this->add($byId, $children, 0, 0);

        foreach (array_keys($byId) as $id) {
            if (!isset($this->all[$id])) {
                $this->children[0][] = $id;
                $this->all[$id]      = $byId[$id];
                $this->levels[$id]   = 0;
                $this->add($byId, $children, $id, 1);
            }
        }
    }

    public function isEmpty(): bool
    {
        return $this->all === [];
    }

    public function get(int $id): ?Category
    {
        return $this->all[$id] ?? null;
    }

    /** @return array<int, Category> Every category, each one after its parent */
    public function all(): array
    {
        return $this->all;
    }

    /** @return Category[] The categories directly below this one, or those at the top */
    public function children(int $id = 0): array
    {
        return array_map(fn (int $child) => $this->all[$child], $this->children[$id] ?? []);
    }

    public function level(int $id): int
    {
        return $this->levels[$id] ?? 0;
    }

    /** The parent as it is in this tree: 0 at the top. */
    public function parentOf(int $id): int
    {
        return $this->level($id) > 0 ? $this->all[$id]->parentId : 0;
    }

    /** @return Category[] From the top down to this category; empty when it is not in the tree */
    public function trail(int $id): array
    {
        $trail = [];

        for ($next = $id; isset($this->all[$next]); $next = $this->parentOf($next)) {
            array_unshift($trail, $this->all[$next]);
        }

        return $trail;
    }

    /** @return int[] This category and everything below it */
    public function below(int $id): array
    {
        if (!isset($this->all[$id])) {
            return [];
        }

        $ids = [$id];

        foreach ($this->children[$id] ?? [] as $child) {
            array_push($ids, ...$this->below($child));
        }

        return $ids;
    }

    /** The category an address means: this alias, directly below that category. */
    public function find(int $parentId, string $alias): ?Category
    {
        foreach ($this->children[$parentId] ?? [] as $id) {
            if ($this->all[$id]->alias === $alias) {
                return $this->all[$id];
            }
        }

        return null;
    }

    /** "news/tips": the aliases from the top. */
    public function path(int $id): string
    {
        return implode('/', array_map(static fn (Category $category) => $category->alias, $this->trail($id)));
    }

    /**
     * A tree with only some of the categories. What is below a category that is left out is left out too.
     *
     * @param callable(Category): bool $keep
     */
    public function only(callable $keep): self
    {
        $kept = [];

        foreach ($this->all as $id => $category) {
            if (($this->levels[$id] === 0 || isset($kept[$category->parentId])) && $keep($category)) {
                $kept[$id] = $category;
            }
        }

        return new self(array_values($kept));
    }

    /** @param array<int, Category> $byId @param array<int, int[]> $children */
    private function add(array $byId, array $children, int $parent, int $level): void
    {
        foreach ($children[$parent] ?? [] as $id) {
            if (isset($this->all[$id])) {
                continue;
            }

            $this->children[$parent][] = $id;
            $this->all[$id]            = $byId[$id];
            $this->levels[$id]         = $level;
            $this->add($byId, $children, $id, $level + 1);
        }
    }
}

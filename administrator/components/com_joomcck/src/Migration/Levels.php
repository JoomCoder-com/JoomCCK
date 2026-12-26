<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Migration;

use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Compares view levels by the user groups in them. */
final class Levels
{
    /** @var array<int, int> Group id => parent id, parents first */
    private array $parents = [];

    /** @var array<int, int[]> Level id => every group whose members are in it */
    private array $groups = [];

    public function __construct(DatabaseInterface $db)
    {
        $query = $db->createQuery()
            ->select($db->quoteName(['id', 'parent_id']))
            ->from($db->quoteName('#__usergroups'))
            ->order($db->quoteName('lft'));
        $this->parents = array_map('intval', $db->setQuery($query)->loadAssocList('id', 'parent_id') ?: []);

        $query = $db->createQuery()->select($db->quoteName(['id', 'rules']))->from($db->quoteName('#__viewlevels'));

        foreach ($db->setQuery($query)->loadAssocList('id', 'rules') ?: [] as $id => $rules) {
            $this->groups[(int) $id] = [];
            $chosen                  = array_map('intval', (array) json_decode((string) $rules, true));

            foreach (array_keys($this->parents) as $group) {
                if (array_intersect([$group, ...$this->ancestors($group)], $chosen) !== []) {
                    $this->groups[(int) $id][] = $group;
                }
            }
        }
    }

    /** @return int[] The groups of a level; nobody for a level that is gone. */
    public function groups(int $level): array
    {
        return $this->groups[$level] ?? [];
    }

    public function exists(int $level): bool
    {
        return isset($this->groups[$level]);
    }

    /** A level that was deleted let nobody in, and must not become somebody else's level later. */
    public function kept(mixed $level, string $item, Notes $notes): int
    {
        $level = max(0, (int) $level);

        if ($level > 0 && !$this->exists($level)) {
            $notes->add('level_gone', $item);

            return 0;
        }

        return $level;
    }

    /** @return array<int, int> Group id => parent id, parents first */
    public function tree(): array
    {
        return $this->parents;
    }

    /** @return int[] */
    public function ancestors(int $group): array
    {
        $ancestors = [];

        while (($group = $this->parents[$group] ?? 0) > 0 && !\in_array($group, $ancestors, true)) {
            $ancestors[] = $group;
        }

        return $ancestors;
    }

    /** The level that lets in only people who are in both; 0 (nobody) when there is no such level. */
    public function strictest(int $first, int $second): int
    {
        $both = array_intersect($this->groups($first), $this->groups($second));

        return match (true) {
            $first === $second                               => $first,
            \count($both) === \count($this->groups($first))  => $first,
            \count($both) === \count($this->groups($second)) => $second,
            default                                          => 0,
        };
    }
}

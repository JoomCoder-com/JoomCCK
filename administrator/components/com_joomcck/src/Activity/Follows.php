<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Activity;

use JoomCoder\Component\Joomcck\Administrator\Access\AccessDenied;
use JoomCoder\Component\Joomcck\Administrator\Access\Policy;
use JoomCoder\Component\Joomcck\Administrator\Record\Record;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Category;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use Joomla\CMS\Factory;
use Joomla\CMS\User\User;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

\defined('_JEXEC') or die;

/**
 * Who follows what. Following an App or a category means everything in it, until somebody leaves out a category or an
 * author: that is stored too, as a row that is muted. Authors follow their own records without a row.
 */
final class Follows
{
    private const TABLE = '#__joomcck_follows';

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly Policy $policy,
        private readonly StructureRepository $structure
    ) {
    }

    /** @param Record|Category|null $what The record for its author too, and null for the App */
    public function can(User $user, AppDefinition $app, FollowKind $kind, Record|Category|null $what = null): bool
    {
        // Nobody follows themselves.
        return $this->policy->canFollow($user, $kind, $app)
            && ($kind !== FollowKind::Author || ($what->createdBy > 0 && $what->createdBy !== (int) $user->id));
    }

    public function has(User $user, AppDefinition $app, FollowKind $kind, Record|Category|null $what = null): bool
    {
        $rows = $this->rows($user, $app, $kind, $what);

        return $rows[$kind->value][self::idOf($kind, $app, $what)] ?? $this->isIncluded($rows, $user, $app, $kind, $what);
    }

    public function set(User $user, AppDefinition $app, FollowKind $kind, Record|Category|null $what, bool $wanted): void
    {
        if (!$this->can($user, $app, $kind, $what)) {
            throw new AccessDenied();
        }

        $id = self::idOf($kind, $app, $what);

        if ($wanted === $this->isIncluded($this->rows($user, $app, $kind, $what), $user, $app, $kind, $what)) {
            $this->db->setQuery(
                $this->db->createQuery()
                    ->delete($this->db->quoteName(self::TABLE))
                    ->where($this->db->quoteName('user_id') . ' = ' . (int) $user->id)
                    ->where($this->db->quoteName('kind') . ' = ' . $this->db->quote($kind->value))
                    ->where($this->db->quoteName('target_id') . ' = ' . $id)
                    ->where($this->db->quoteName('app_id') . ' = ' . $app->id)
            )->execute();

            return;
        }

        $row = [(int) $user->id, $app->id, $this->db->quote($kind->value), $id, (int) !$wanted, $this->db->quote(Factory::getDate()->toSql())];
        // Two clicks at once are one.
        $this->db->setQuery(
            'INSERT INTO ' . $this->db->quoteName(self::TABLE)
            . ' (' . implode(', ', $this->db->quoteName(['user_id', 'app_id', 'kind', 'target_id', 'muted', 'created'])) . ')'
            . ' VALUES (' . implode(', ', $row) . ')'
            . ' ON DUPLICATE KEY UPDATE ' . $this->db->quoteName('muted') . ' = ' . (int) !$wanted
        )->execute();
    }

    /** @return array{total: int, items: object[]} All that one person said, the newest first */
    public function of(User $user, int $start, int $limit): array
    {
        $query = $this->db->createQuery()
            ->from($this->db->quoteName(self::TABLE))
            ->where($this->db->quoteName('user_id') . ' = ' . (int) $user->id);
        $total = (int) $this->db->setQuery((clone $query)->select('COUNT(*)'))->loadResult();

        return ['total' => $total, 'items' => $this->db->setQuery($query->select('*')->order($this->db->quoteName('id') . ' DESC'), max(0, $start), $limit)->loadObjectList() ?: []];
    }

    public function forget(int $userId, int $id): void
    {
        $this->db->setQuery(
            $this->db->createQuery()
                ->delete($this->db->quoteName(self::TABLE))
                ->where($this->db->quoteName('user_id') . ' = ' . $userId)
                ->where($this->db->quoteName('id') . ' = ' . $id)
        )->execute();
    }

    /** @return int[] The people who want to hear of a new record. What they may see is not looked at here. */
    public function ofNew(AppDefinition $app, Record $record): array
    {
        $tree   = $this->structure->categories($app->id);
        $trails = array_map(static fn (int $id) => array_reverse(array_column($tree->trail($id), 'id')), $record->categoryIds);
        $people = [];

        $query = $this->about($app, [
            FollowKind::App->value      => [$app->id],
            FollowKind::Category->value => array_values(array_unique(array_merge(...$trails))),
            FollowKind::Author->value   => array_filter([$record->createdBy]),
        ]);

        foreach ($this->db->setQuery($query)->loadObjectList() ?: [] as $row) {
            $people[(int) $row->user_id][$row->kind][(int) $row->target_id] = !(int) $row->muted;
        }

        return array_keys(array_filter($people, static function (array $rows) use ($app, $record, $trails): bool {
            $author = $rows[FollowKind::Author->value][$record->createdBy] ?? null;
            $all    = $rows[FollowKind::App->value][$app->id] ?? false;

            if ($author !== null) {
                return $author;
            }

            // In two categories it is in the one they follow, too.
            foreach ($trails as $trail) {
                if (self::nearest($rows[FollowKind::Category->value] ?? [], $trail) ?? $all) {
                    return true;
                }
            }

            return $trails === [] && $all;
        }));
    }

    /** @return int[] The people who want to hear what happens to a record, with its author */
    public function ofRecord(AppDefinition $app, Record $record): array
    {
        $rows = $this->db->setQuery($this->about($app, [FollowKind::Record->value => [$record->id]]))->loadObjectList() ?: [];
        $rows = array_map('boolval', array_column($rows, 'muted', 'user_id'));

        return array_keys(array_filter($rows + array_fill_keys(array_filter([$record->createdBy]), false), static fn (bool $isMuted) => !$isMuted));
    }

    /** What the places around it say: everything in an App that is followed is followed too. */
    private function isIncluded(array $rows, User $user, AppDefinition $app, FollowKind $kind, Record|Category|null $what): bool
    {
        $all = $rows[FollowKind::App->value][$app->id] ?? false;

        return match ($kind) {
            FollowKind::App      => false,
            FollowKind::Author   => $all,
            FollowKind::Record   => $what->createdBy > 0 && $what->createdBy === (int) $user->id,
            FollowKind::Category => self::nearest($rows[FollowKind::Category->value] ?? [], $this->above($app, $what)) ?? $all,
        };
    }

    /**
     * @param array<int, bool> $rows  Category id => is it followed?
     * @param int[]            $trail From the bottom to the top
     */
    private static function nearest(array $rows, array $trail): ?bool
    {
        foreach ($trail as $id) {
            if (isset($rows[$id])) {
                return $rows[$id];
            }
        }

        return null;
    }

    /** @return int[] The categories around this one, the nearest first */
    private function above(AppDefinition $app, Category $category): array
    {
        return \array_slice(array_reverse(array_column($this->structure->categories($app->id)->trail($category->id), 'id')), 1);
    }

    /** @return array<string, array<int, bool>> Kind => id => is it followed? What somebody said about this, and about what is around it */
    private function rows(User $user, AppDefinition $app, FollowKind $kind, Record|Category|null $what): array
    {
        $id  = self::idOf($kind, $app, $what);
        $ids = [$kind->value => [$id]] + match ($kind) {
            FollowKind::App, FollowKind::Record => [],
            default                             => [FollowKind::App->value => [$app->id]],
        };

        if ($kind === FollowKind::Category) {
            array_push($ids[$kind->value], ...$this->above($app, $what));
        }

        $found = [];
        $query = $this->about($app, $ids)->where($this->db->quoteName('user_id') . ' = :user')->bind(':user', $user->id, ParameterType::INTEGER);

        foreach ($this->db->setQuery($query)->loadObjectList() ?: [] as $row) {
            $found[$row->kind][(int) $row->target_id] = !(int) $row->muted;
        }

        return $found;
    }

    /**
     * Rows about these things. A kind that can't be followed in this App any more counts for nothing.
     *
     * @param array<string, int[]> $ids Kind => ids
     */
    private function about(AppDefinition $app, array $ids): QueryInterface
    {
        $any = ['1 = 0'];

        foreach ($ids as $kind => $some) {
            if ($some !== [] && FollowKind::from($kind)->isOfferedBy($app)) {
                $any[] = '(' . $this->db->quoteName('kind') . ' = ' . $this->db->quote($kind)
                    . ' AND ' . $this->db->quoteName('target_id') . ' IN (' . implode(',', array_map('intval', $some)) . '))';
            }
        }

        return $this->db->createQuery()
            ->select($this->db->quoteName(['user_id', 'kind', 'target_id', 'muted']))
            ->from($this->db->quoteName(self::TABLE))
            ->where($this->db->quoteName('app_id') . ' = ' . $app->id)
            ->where('(' . implode(' OR ', $any) . ')');
    }

    private static function idOf(FollowKind $kind, AppDefinition $app, Record|Category|null $what): int
    {
        return match ($kind) {
            FollowKind::App    => $app->id,
            FollowKind::Author => $what->createdBy,
            default            => $what->id,
        };
    }
}

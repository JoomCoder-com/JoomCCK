<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Access\Policy;
use JoomCoder\Component\Joomcck\Administrator\Access\Visitor;
use JoomCoder\Component\Joomcck\Administrator\Files\FileStore;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\User\User;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

\defined('_JEXEC') or die;

/**
 * The only way to read comments. Every query gets the rules of the person asking; of a comment that is not for them
 * nothing is left but its place, when it has answers they can read.
 */
final class CommentFinder
{
    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly Policy $policy,
        private readonly StructureRepository $structure,
        private readonly FileStore $files
    ) {
    }

    /**
     * @param int $limit  Comments on a page; their answers do not count
     * @param int $showId Go to the page with this comment
     */
    public function page(AppDefinition $app, Record $record, User $user, int $page, int $limit, int $showId = 0): CommentPage
    {
        if (!$this->policy->can($user, Ability::ReadComments, $app, null, $record)) {
            return new CommentPage([], 0);
        }

        $db    = $this->db;
        $rules = CommentRules::of($this->structure->type($record->typeId));
        $total = (int) $db->setQuery($this->from($record)->select('COUNT(*)')->where($this->shown($app, $record, $user, 'c')))->loadResult();

        if ($total === 0) {
            return new CommentPage([], 0);
        }

        $roots = $this->from($record)
            ->where($db->quoteName('c.root_id') . ' = 0')
            ->where('(' . $this->shown($app, $record, $user, 'c') . ' OR EXISTS (SELECT 1 FROM ' . $db->quoteName('#__joomcck_comments', 'a')
                . ' WHERE ' . $db->quoteName('a.root_id') . ' = ' . $db->quoteName('c.id') . ' AND ' . $this->shown($app, $record, $user, 'a') . '))');
        $newest = $rules->get('sort') === 'newest';
        $limit  = max(1, min(100, $limit));
        $pages  = max(1, (int) ceil((int) $db->setQuery((clone $roots)->select('COUNT(*)'))->loadResult() / $limit));
        $page   = $this->pageWith($showId, clone $roots, $newest, $limit) ?: max(1, min($pages, $page));
        $way    = $newest ? ' DESC' : ' ASC';
        $roots->select($db->quoteName('c.id'))->order($db->quoteName('c.created') . $way . ', ' . $db->quoteName('c.id') . $way);
        $ids    = array_map('intval', $db->setQuery($roots, ($page - 1) * $limit, $limit)->loadColumn());
        $list   = implode(',', $ids ?: [0]);
        $query  = $this->rows($app, $record, $user)
            ->where('(' . $db->quoteName('c.id') . ' IN (' . $list . ') OR ' . $db->quoteName('c.root_id') . ' IN (' . $list . '))')
            ->order($db->quoteName(['c.created', 'c.id']));
        $below  = [];

        foreach ($this->withFiles($db->setQuery($query)->loadObjectList() ?: []) as $row) {
            $below[(int) $row->parent_id][(int) $row->id] = $row;
        }

        $below[0] = array_replace(array_flip($ids), $below[0] ?? []);

        return new CommentPage($this->tree($below, 0, 0, $this->policy->can($user, Ability::Moderate, $app)), $total, $page, $pages);
    }

    /**
     * One comment of this record, without its answers; null when it is not there or not for this person.
     *
     * @param bool $inAnyLanguage Also one that a page in this language leaves out
     */
    public function find(AppDefinition $app, Record $record, int $id, User $user, bool $inAnyLanguage = false): ?Comment
    {
        if ($id < 1 || !$this->policy->can($user, Ability::ReadComments, $app, null, $record)) {
            return null;
        }

        $row = $this->db->setQuery(
            $this->rows($app, $record, $user)
                ->select('EXISTS (SELECT 1 FROM ' . $this->db->quoteName('#__joomcck_comments', 'b') . ' WHERE ' . $this->db->quoteName('b.parent_id') . ' = ' . $this->db->quoteName('c.id') . ') AS ' . $this->db->quoteName('answered'))
                ->where($this->db->quoteName('c.id') . ' = :id')
                ->where($this->shown($app, $record, $user, 'c', $inAnyLanguage))
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadObject();

        return $row ? $this->make($this->withFiles([$row])[0], $this->levelOf($row), [], $this->policy->can($user, Ability::Moderate, $app)) : null;
    }

    /** A comment as it is stored. Only for the server: ask who may read it before anything of it is shown. */
    public function stored(int $id): ?Comment
    {
        $db  = $this->db;
        $row = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('c') . '.*')
                ->select($db->quoteName('u.name', 'account'))
                ->select('1 AS ' . $db->quoteName('shown') . ', 0 AS ' . $db->quoteName('own_vote'))
                ->from($db->quoteName('#__joomcck_comments', 'c'))
                ->join('LEFT', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('c.user_id'))
                ->where($db->quoteName('c.id') . ' = :id')
                ->where($db->quoteName('c.state') . ' <> ' . Comment::GONE)
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadObject();

        return $row ? $this->make($row, 0, [], true) : null;
    }

    /** @return Comment[] For a feed: comments and answers in one list, the newest first. Private ones stay on the page. */
    public function newest(AppDefinition $app, Record $record, User $user, int $limit = 20): array
    {
        if (!$this->policy->can($user, Ability::ReadComments, $app, null, $record)) {
            return [];
        }

        $query = $this->rows($app, $record, $user)
            ->where($this->shown($app, $record, $user, 'c'))
            ->where($this->db->quoteName('c.state') . ' = ' . Comment::PUBLISHED)
            ->where($this->db->quoteName('c.private') . ' = 0')
            ->order($this->db->quoteName('c.created') . ' DESC, ' . $this->db->quoteName('c.id') . ' DESC');

        return array_map(fn (object $row) => $this->make($row, 0, [], false), $this->db->setQuery($query, 0, $limit)->loadObjectList() ?: []);
    }

    /**
     * What a search for records looks into: published comments that are open to everybody who can read the page.
     *
     * @param string $recordId The column with the number of the record
     * @param string $typeId   The column with its content type
     *
     * @return string A condition for the rows of "c", or '' when there are none to look into
     */
    public function searchable(AppDefinition $app, User $user, string $recordId, string $typeId): string
    {
        if ((int) $app->params->get('search_comments', 0) !== 1 || !\in_array($app->params->get('show_comments', 'both'), ['both', 'record'], true)) {
            return '';
        }

        $types = [];

        foreach ($app->typeIds as $id) {
            $rules = CommentRules::of($this->structure->type($id));

            if ($rules->areOn() && ($this->policy->inLevel($user, $rules->int('access')) || $this->policy->can($user, Ability::Moderate, $app))) {
                $types[] = '(' . $typeId . ' = ' . $id . ($rules->get('language') === 'current' ? $this->inLanguage('c') : '') . ')';
            }
        }

        if ($types === []) {
            return '';
        }

        $where = $this->db->quoteName('c.record_id') . ' = ' . $recordId . ' AND (' . implode(' OR ', $types) . ')'
            . ' AND ' . $this->db->quoteName('c.state') . ' = ' . Comment::PUBLISHED . ' AND ' . $this->db->quoteName('c.private') . ' = 0';

        return $user->authorise('core.admin')
            ? $where
            : $where . ' AND ' . $this->db->quoteName('c.access') . ' IN (' . implode(',', $this->policy->levels($user) ?: [0]) . ')';
    }

    /**
     * For the people who look after comments, the newest first.
     *
     * @param int[]    $appIds
     * @param int|null $state Null for all of them
     *
     * @return array{total: int, hidden: int, items: object[]} "hidden": how many of all of them are not published
     */
    public function inApps(array $appIds, ?int $state, string $search, int $start, int $limit): array
    {
        if ($appIds === []) {
            return ['total' => 0, 'hidden' => 0, 'items' => []];
        }

        $db    = $this->db;
        $all   = $db->createQuery()
            ->from($db->quoteName('#__joomcck_comments', 'c'))
            ->join('INNER', $db->quoteName('#__joomcck_records', 'r'), $db->quoteName('r.id') . ' = ' . $db->quoteName('c.record_id'))
            ->where($db->quoteName('r.app_id') . ' IN (' . implode(',', array_map('intval', $appIds)) . ')');
        $query = (clone $all)
            ->join('LEFT', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('c.user_id'))
            ->where($db->quoteName('c.state') . ($state === null ? ' <> ' . Comment::GONE : ' = ' . $state));

        if (trim($search) !== '') {
            $like  = '%' . addcslashes(mb_substr(trim($search), 0, 100), '%_\\') . '%';
            $parts = [];

            $columns = [CommentText::sqlPlain($db, 'c.text'), ...array_map($db->quoteName(...), ['r.title', 'c.name', 'c.email', 'u.name'])];

            foreach ($columns as $place => $column) {
                $parts[] = $column . ' LIKE :like' . $place;
                $query->bind(':like' . $place, $like, ParameterType::STRING);
            }

            $query->where('(' . implode(' OR ', $parts) . ')');
        }

        $total  = (int) $db->setQuery((clone $query)->select('COUNT(*)'))->loadResult();
        $hidden = (int) $db->setQuery($all->select('COUNT(*)')->where($db->quoteName('c.state') . ' = ' . Comment::HIDDEN))->loadResult();
        $query->select($db->quoteName(['c.id', 'c.record_id', 'c.state', 'c.private', 'c.user_id', 'c.name', 'c.email', 'c.text', 'c.created', 'r.title', 'r.app_id']))
            ->select($db->quoteName('u.name', 'account'))
            ->select('1 AS ' . $db->quoteName('shown'))
            ->order($db->quoteName('c.created') . ' DESC, ' . $db->quoteName('c.id') . ' DESC');

        return ['total' => $total, 'hidden' => $hidden, 'items' => $this->withFiles($db->setQuery($query, max(0, $start), $limit)->loadObjectList() ?: [])];
    }

    /** What this person can read of a record, for the rows of $alias. */
    private function shown(AppDefinition $app, Record $record, User $user, string $alias, bool $inAnyLanguage = false): string
    {
        $db    = $this->db;
        $name  = static fn (string $column) => $db->quoteName($alias . '.' . $column);
        $rules = CommentRules::of($this->structure->type($record->typeId));
        $where = $name('state') . ' <> ' . Comment::GONE;

        if (!$this->policy->can($user, Ability::ModerateComment, $app, null, $record)) {
            $open = $name('state') . ' = ' . Comment::PUBLISHED;

            if (!$user->authorise('core.admin')) {
                $open .= ' AND ' . $name('access') . ' IN (' . implode(',', $this->policy->levels($user) ?: [0]) . ')';
            }

            if (!$this->policy->canReadPrivateComments($user, $app, $record)) {
                // A private answer is for the person it answers, and a conversation somebody started in private for that person.
                $open .= ' AND (' . $name('private') . ' = 0' . ($user->guest ? '' : ' OR EXISTS (SELECT 1 FROM ' . $db->quoteName('#__joomcck_comments', 'p')
                    . ' WHERE ' . $db->quoteName('p.user_id') . ' = ' . (int) $user->id . ' AND (' . $db->quoteName('p.id') . ' = ' . $name('parent_id')
                    . ' OR (' . $db->quoteName('p.id') . ' = ' . $name('root_id') . ' AND ' . $db->quoteName('p.private') . ' = 1)))') . ')';
            }

            $where .= ' AND (' . ($user->guest ? $open : '(' . $open . ') OR ' . $name('user_id') . ' = ' . (int) $user->id) . ')';
        }

        if (!$inAnyLanguage && $rules->get('language') === 'current') {
            $where .= $this->inLanguage($alias);
        }

        return '(' . $where . ')';
    }

    /** On a website in several languages: only what was written in the language of the page. */
    private function inLanguage(string $alias): string
    {
        return Multilanguage::isEnabled()
            ? ' AND ' . $this->db->quoteName($alias . '.language') . " IN ('*', " . $this->db->quote(Factory::getApplication()->getLanguage()->getTag()) . ')'
            : '';
    }

    /** @param object[] $rows @return object[] With the files of those this person can read */
    private function withFiles(array $rows): array
    {
        $files = $this->files->ofComments(array_map(static fn (object $row) => (int) $row->id, array_filter($rows, static fn (object $row) => (int) $row->shown === 1)));

        foreach ($rows as $row) {
            $row->files = $files[(int) $row->id] ?? [];
        }

        return $rows;
    }

    private function from(Record $record): QueryInterface
    {
        return $this->db->createQuery()
            ->from($this->db->quoteName('#__joomcck_comments', 'c'))
            ->where($this->db->quoteName('c.record_id') . ' = ' . $record->id);
    }

    /** Whole rows, with the name of the account, the vote of this person, and "shown" for what they can read. */
    private function rows(AppDefinition $app, Record $record, User $user): QueryInterface
    {
        $db = $this->db;

        return $this->from($record)
            ->select($db->quoteName('c') . '.*')
            ->select($db->quoteName(['u.name', 'v.value'], ['account', 'own_vote']))
            ->select($this->shown($app, $record, $user, 'c') . ' AS ' . $db->quoteName('shown'))
            ->join('LEFT', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('c.user_id'))
            ->join('LEFT', $db->quoteName('#__joomcck_comment_votes', 'v'), $db->quoteName('v.comment_id') . ' = ' . $db->quoteName('c.id')
                . ' AND ' . $db->quoteName('v.user_id') . ' = ' . (int) $user->id
                . ' AND ' . $db->quoteName('v.address') . ' = ' . $db->quote((int) $user->id > 0 ? '' : Visitor::address()));
    }

    private function pageWith(int $showId, QueryInterface $roots, bool $newest, int $limit): int
    {
        $db   = $this->db;
        $root = $showId < 1 ? null : $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['r.id', 'r.created']))
                ->from($db->quoteName('#__joomcck_comments', 'c'))
                ->join('INNER', $db->quoteName('#__joomcck_comments', 'r'), $db->quoteName('r.id') . ' = IF(' . $db->quoteName('c.root_id') . ' > 0, ' . $db->quoteName('c.root_id') . ', ' . $db->quoteName('c.id') . ')')
                ->where($db->quoteName('c.id') . ' = ' . $showId)
        )->loadObject();

        // One of another record, or that is not for this person, is on no page.
        if (!$root || !(int) $db->setQuery((clone $roots)->select('COUNT(*)')->where($db->quoteName('c.id') . ' = ' . (int) $root->id))->loadResult()) {
            return 0;
        }

        $before = '(' . $db->quoteName('c.created') . ', ' . $db->quoteName('c.id') . ') ' . ($newest ? '>' : '<') . ' (' . $db->quote($root->created) . ', ' . (int) $root->id . ')';

        return intdiv((int) $db->setQuery($roots->select('COUNT(*)')->where($before))->loadResult(), $limit) + 1;
    }

    /** How many comments are above this one. */
    private function levelOf(object $row): int
    {
        $rootId = (int) $row->root_id;

        if ($rootId === 0) {
            return 0;
        }

        $above = $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName(['id', 'parent_id']))
                ->from($this->db->quoteName('#__joomcck_comments'))
                ->where($this->db->quoteName('root_id') . ' = ' . $rootId)
        )->loadAssocList('id', 'parent_id') ?: [];
        $level = 1;

        for ($id = (int) $row->parent_id; $id !== $rootId && isset($above[$id]) && $level < \count($above); $id = (int) $above[$id]) {
            $level++;
        }

        return $level;
    }

    /**
     * @param array<int, array<int, object|int>> $below Parent id => rows
     *
     * @return Comment[]
     */
    private function tree(array $below, int $parentId, int $level, bool $withEmail): array
    {
        $found = [];

        foreach ($below[$parentId] ?? [] as $id => $row) {
            $answers = \is_object($row) ? $this->tree($below, $id, $level + 1, $withEmail) : [];

            if ($answers !== [] || (\is_object($row) && (int) $row->shown === 1)) {
                $found[] = $this->make($row, $level, $answers, $withEmail);
            }
        }

        return $found;
    }

    /** @param Comment[] $answers */
    private function make(object $row, int $level, array $answers, bool $withEmail): Comment
    {
        $place = [(int) $row->id, (int) $row->record_id, (int) $row->parent_id, (int) $row->root_id];

        if ((int) $row->shown !== 1) {
            return new Comment(...[...$place, Comment::GONE, 0, false, 0, '', '', '', (string) $row->created, null, 0, 0, 0, $level, $answers]);
        }

        return new Comment(...[
            ...$place,
            (int) $row->state,
            (int) $row->access,
            (bool) $row->private,
            (int) $row->user_id,
            (string) ((int) $row->user_id > 0 ? $row->account : $row->name),
            $withEmail ? (string) $row->email : '',
            (string) $row->text,
            (string) $row->created,
            $row->modified,
            (int) $row->likes,
            (int) $row->dislikes,
            (int) $row->own_vote,
            $level,
            $answers,
            (bool) ($row->answered ?? false),
            $row->files ?? [],
        ]);
    }
}

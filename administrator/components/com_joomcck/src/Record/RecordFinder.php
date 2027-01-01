<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Access\Policy;
use JoomCoder\Component\Joomcck\Administrator\Fields\FieldRegistry;
use JoomCoder\Component\Joomcck\Administrator\Fields\ValueFilter;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\User\User;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

\defined('_JEXEC') or die;

/**
 * The only way to read records. Every query gets the visibility rules of the person asking, and only
 * the values of fields they can view are loaded, searched, filtered or sorted by.
 */
final class RecordFinder
{
    /** The most values one filter looks for at once. */
    private const MOST_VALUES = 20;

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly StructureRepository $structure,
        private readonly FieldRegistry $registry,
        private readonly Policy $policy,
        private readonly CommentFinder $comments
    ) {
    }

    /** @return array{items: Record[], total: int} */
    public function search(AppDefinition $app, User $user, Criteria $criteria): array
    {
        if (!$this->policy->can($user, Ability::ViewApp, $app)) {
            return ['items' => [], 'total' => 0];
        }

        $query  = $this->inLanguage($this->visible($app, $user), $app);
        $fields = $this->viewableFields($app, $user);
        $holder = [];

        if ($criteria->states !== null) {
            $states = array_map('intval', $criteria->states);

            // Visitors never see the others. With one state left the database can read a page in order from its index.
            if ((int) $user->id === 0 && !$this->policy->can($user, Ability::ChangeState, $app)) {
                $states = array_intersect($states, [1, 2]);
            }

            $query->where($this->db->quoteName('r.state') . ' IN (' . implode(',', $states ?: [99]) . ')');
        }

        if ($criteria->categories !== null) {
            $query->where($this->inCategories($criteria->categories));
        }

        if ($criteria->chosen !== []) {
            $open = $this->policy->viewableCategories($user, $app);
            $query->where($this->inCategories(array_merge([0], ...array_map($open->below(...), array_values($criteria->chosen)))));
        }

        if ($criteria->tags !== []) {
            $tags = array_values(array_unique(array_map('intval', \array_slice($criteria->tags, 0, self::MOST_VALUES))));
            $query->where($this->db->quoteName('r.type_id') . ' IN (' . $this->taggedTypes($app, $user) . ')');

            foreach ($criteria->anyTag ? [$tags] : array_map(static fn (int $id) => [$id], $tags) as $ids) {
                $query->where('EXISTS (SELECT 1 FROM ' . $this->db->quoteName('#__joomcck_record_tags', 'g')
                    . ' WHERE ' . $this->db->quoteName('g.record_id') . ' = ' . $this->db->quoteName('r.id')
                    . ' AND ' . $this->db->quoteName('g.tag_id') . ' IN (' . implode(',', $ids) . '))');
            }
        }

        if ($criteria->stars > 0) {
            // Kept from 0 to 100, and a star is 20 of them.
            $query->where($this->db->quoteName('r.rating') . ' >= ' . 20 * min(5, $criteria->stars));
        }

        $this->applySearch($query, $criteria->search, $fields, $holder, $this->taggedTypes($app, $user), $this->comments->searchable($app, $user, $this->db->quoteName('r.id'), $this->db->quoteName('r.type_id')));

        foreach (\array_slice($criteria->filters, 0, 30, true) as $names => $value) {
            $this->applyFilter($query, $value, \in_array((string) $names, $criteria->matchAll, true), $holder, array_filter(
                $fields,
                static fn (FieldDefinition $field) => $field->filterable && \in_array($field->name, explode(',', (string) $names), true)
            ));
        }

        $count = clone $query;
        $count->select('COUNT(*)');
        $total = (int) $this->db->setQuery($count)->loadResult();

        if ($total === 0) {
            return ['items' => [], 'total' => 0];
        }

        $query->select($this->db->quoteName('r') . '.*');

        if ($criteria->featuredFirst) {
            $this->endFeatured();
            $query->order($this->db->quoteName('r.featured') . ' DESC');
        }

        $this->applySort($query, $criteria->sort, $fields);

        $rows = $this->db->setQuery($query, max(0, $criteria->start), max(1, min(100, $criteria->limit)))->loadObjectList();

        return ['items' => $this->hydrate($rows ?: [], $fields, $app, $user), 'total' => $total];
    }

    /** One record, or null when it does not exist or this person may not see it. */
    public function find(int $id, User $user): ?Record
    {
        $query = $this->db->createQuery()
            ->select($this->db->quoteName('app_id'))
            ->from($this->db->quoteName('#__joomcck_records'))
            ->where($this->db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $app = $this->structure->app((int) $this->db->setQuery($query)->loadResult());

        if ($app === null || !$this->policy->can($user, Ability::ViewApp, $app)) {
            return null;
        }

        $query = $this->visible($app, $user)
            ->select($this->db->quoteName('r') . '.*')
            ->where($this->db->quoteName('r.id') . ' = :record')
            ->bind(':record', $id, ParameterType::INTEGER);
        $row = $this->db->setQuery($query)->loadObject();

        return $row ? $this->hydrate([$row], $this->viewableFields($app, $user), $app, $user)[0] : null;
    }

    /** A record as it is stored. Only for the server: ask who may see it before anything of it is shown. */
    public function stored(int $id): ?Record
    {
        $query = $this->db->createQuery()
            ->select('*')
            ->from($this->db->quoteName('#__joomcck_records'))
            ->where($this->db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $row = $this->db->setQuery($query)->loadObject();
        $app = $row ? $this->structure->app((int) $row->app_id) : null;

        return $app ? $this->hydrate([$row], $this->structure->fieldsOf((int) $row->type_id), $app, new User())[0] : null;
    }

    /** @return FieldDefinition[] The fields of all the App's types this person can see. */
    public function viewableFields(AppDefinition $app, User $user): array
    {
        $fields = [];

        foreach ($app->typeIds as $typeId) {
            foreach ($this->structure->fieldsOf($typeId) as $field) {
                if ($this->policy->canViewField($user, $field)) {
                    $fields[] = $field;
                }
            }
        }

        return $fields;
    }

    /**
     * The answers of a record that this person may not see, for rules about them. Only for the server: nothing of
     * this may be shown.
     *
     * @return array<string, string[]> By the name of the field
     */
    public function hiddenAnswers(Record $record, User $user): array
    {
        $fields = array_filter(
            $this->structure->fieldsOf($record->typeId),
            fn (FieldDefinition $field) => $field->state === 1 && !$this->policy->canViewField($user, $field)
        );

        return $this->values([$record->id], $fields)[$record->id] ?? [];
    }

    /**
     * How many records this person sees in each category.
     *
     * @return array<int, array{own: int, all: int}> "all" is with the categories below it, each record once
     */
    public function countByCategory(AppDefinition $app, User $user): array
    {
        $db   = $this->db;
        $tree = $this->policy->viewableCategories($user, $app);

        if ($tree->isEmpty() || !$this->policy->can($user, Ability::ViewApp, $app)) {
            return [];
        }

        // Only links to open categories are used here, so the records need no check for one.
        $query = $this->inLanguage($this->visible($app, $user, false), $app)
            ->select($db->quoteName('c.category_id') . ', COUNT(*) AS ' . $db->quoteName('records'))
            ->join('INNER', $db->quoteName('#__joomcck_record_categories', 'c'), $db->quoteName('c.record_id') . ' = ' . $db->quoteName('r.id'))
            ->where($db->quoteName('r.state') . ' IN (0, 1)')
            ->group($db->quoteName('c.category_id'));
        $own    = $db->setQuery($query)->loadAssocList('category_id', 'records') ?: [];
        $counts = array_map(static fn () => ['own' => 0, 'all' => 0], $tree->all());

        foreach ($counts as $id => $count) {
            $counts[$id]['own'] = (int) ($own[$id] ?? 0);

            foreach ($tree->trail($id) as $above) {
                $counts[$above->id]['all'] += $counts[$id]['own'];
            }
        }

        // A record in two categories was counted twice for what is above both.
        $several = '(SELECT DISTINCT ' . $db->quoteName('record_id') . ' FROM ' . $db->quoteName('#__joomcck_record_categories')
            . ' WHERE ' . $db->quoteName('ordering') . ' > 0)';
        $query = $this->inLanguage($this->visible($app, $user, false), $app)
            ->select($db->quoteName(['c.record_id', 'c.category_id']))
            ->join('INNER', $db->quoteName('#__joomcck_record_categories', 'c'), $db->quoteName('c.record_id') . ' = ' . $db->quoteName('r.id'))
            ->join('INNER', $several . ' AS ' . $db->quoteName('m'), $db->quoteName('m.record_id') . ' = ' . $db->quoteName('r.id'))
            ->where($db->quoteName('r.state') . ' IN (0, 1)');
        $met = [];

        foreach ($db->setQuery($query)->loadObjectList() ?: [] as $link) {
            foreach ($tree->trail((int) $link->category_id) as $above) {
                if (isset($met[$link->record_id][$above->id])) {
                    $counts[$above->id]['all']--;
                }

                $met[$link->record_id][$above->id] = true;
            }
        }

        return $counts;
    }

    /**
     * The tags of the records this person sees, the most used first, each with the number of those records.
     *
     * @param int[]|null $ids        Only some of them
     * @param string     $like       Only those with this in their title
     * @param int        $limit      0 for all of them
     * @param bool       $withUnused Also tags that are on no record at all, in no App
     *
     * @return Tag[]
     */
    public function tags(AppDefinition $app, User $user, ?array $ids = null, string $like = '', int $limit = 0, bool $withUnused = false): array
    {
        $db    = $this->db;
        $types = $this->taggedTypes($app, $user);

        if (!$this->policy->can($user, Ability::ViewApp, $app) || $ids === []) {
            return [];
        }

        $used = $this->inLanguage($this->visible($app, $user), $app)
            ->select($db->quoteName('l.tag_id') . ', COUNT(*) AS ' . $db->quoteName('records'))
            ->join('INNER', $db->quoteName('#__joomcck_record_tags', 'l'), $db->quoteName('l.record_id') . ' = ' . $db->quoteName('r.id'))
            ->where($db->quoteName('r.state') . ' IN (0, 1)')
            ->where($db->quoteName('r.type_id') . ' IN (' . $types . ')')
            ->group($db->quoteName('l.tag_id'));
        $query = $db->createQuery()
            ->select($db->quoteName(['t.id', 't.title', 't.hits', 'u.records']))
            ->from($db->quoteName('#__joomcck_tags', 't'))
            ->join('LEFT', '(' . $used . ') AS ' . $db->quoteName('u'), $db->quoteName('u.tag_id') . ' = ' . $db->quoteName('t.id'))
            ->order($db->quoteName('u.records') . ' DESC, ' . $db->quoteName('t.title'));

        $query->where($withUnused
            ? '(' . $db->quoteName('u.records') . ' > 0 OR NOT EXISTS (SELECT 1 FROM ' . $db->quoteName('#__joomcck_record_tags', 'n')
                . ' WHERE ' . $db->quoteName('n.tag_id') . ' = ' . $db->quoteName('t.id') . '))'
            : $db->quoteName('u.records') . ' > 0');

        if ($ids !== null) {
            $query->where($db->quoteName('t.id') . ' IN (' . implode(',', array_map('intval', $ids)) . ')');
        }

        if (trim($like) !== '') {
            $like = '%' . addcslashes(mb_substr(trim($like), 0, TagStore::LENGTH), '%_\\') . '%';
            $query->where($db->quoteName('t.title') . ' LIKE :like')->bind(':like', $like, ParameterType::STRING);
        }

        return array_map(
            static fn (object $row) => new Tag((int) $row->id, (string) $row->title, (int) $row->hits, (int) $row->records),
            $db->setQuery($query, 0, $limit)->loadObjectList() ?: []
        );
    }

    /** The content types of an App whose tags this person can see, for a query. */
    private function taggedTypes(AppDefinition $app, User $user): string
    {
        $ids = array_filter($app->typeIds, function (int $id) use ($user): bool {
            $type = $this->structure->type($id);

            return $type !== null && $this->policy->canViewTags($user, $type);
        });

        return implode(',', $ids ?: [0]);
    }

    /** @param int[] $ids */
    private function inCategories(array $ids, bool $without = false): string
    {
        $db    = $this->db;
        $links = 'EXISTS (SELECT 1 FROM ' . $db->quoteName('#__joomcck_record_categories', 'k')
            . ' WHERE ' . $db->quoteName('k.record_id') . ' = ' . $db->quoteName('r.id');
        $inOne = $links . ' AND ' . $db->quoteName('k.category_id') . ' IN (' . implode(',', array_map('intval', $ids) ?: [0]) . '))';

        return match (true) {
            $without    => '(' . $inOne . ' OR NOT ' . $links . '))',
            $ids === [] => 'NOT ' . $links . ')',
            default     => $inOne,
        };
    }

    /** @param bool $byCategory Leave out records of closed categories. False only for a caller that does this itself. */
    private function visible(AppDefinition $app, User $user, bool $byCategory = true): QueryInterface
    {
        $db    = $this->db;
        $query = $db->createQuery()
            ->from($db->quoteName('#__joomcck_records', 'r'))
            ->where($db->quoteName('r.app_id') . ' = ' . $app->id);

        // Records of a type taken out of the App are not part of it any more.
        $query->where($db->quoteName('r.type_id') . ' IN (' . implode(',', $app->typeIds ?: [0]) . ')');

        if (!$user->authorise('core.admin')) {
            $query->where($db->quoteName('r.access') . ' IN (' . implode(',', $this->policy->levels($user) ?: [0]) . ')');
        }

        if ($this->policy->can($user, Ability::ChangeState, $app)) {
            return $query;
        }

        $now    = $db->quote(Factory::getDate()->toSql());
        $public = $db->quoteName('r.state') . ' IN (1, 2)'
            . ' AND (' . $db->quoteName('r.publish_up') . ' IS NULL OR ' . $db->quoteName('r.publish_up') . ' <= ' . $now . ')'
            . ' AND (' . $db->quoteName('r.publish_down') . ' IS NULL OR ' . $db->quoteName('r.publish_down') . ' > ' . $now . ')';

        // A record is as public as its categories: one of them has to be open. Without a category it always is.
        $open = $byCategory ? $this->policy->viewableCategories($user, $app)->all() : [];

        if ($byCategory && \count($open) < \count($this->structure->categories($app->id)->all())) {
            $public .= ' AND ' . $this->inCategories(array_keys($open), true);
        }

        // Authors also see their own records that wait for approval. Guests have no "own" records.
        $own = (int) $user->id > 0
            ? ' OR (' . $db->quoteName('r.created_by') . ' = ' . (int) $user->id . ' AND ' . $db->quoteName('r.state') . ' IN (0, 1, 2))'
            : '';

        return $query->where('((' . $public . ')' . $own . ')');
    }

    /**
     * On a website in several languages an App can keep them apart: then people see what is in the language of the page,
     * and what is for all of them.
     */
    private function inLanguage(QueryInterface $query, AppDefinition $app): QueryInterface
    {
        $cms = Factory::getApplication();

        return $app->params->get('record_languages') === 'own' && $cms->isClient('site') && Multilanguage::isEnabled()
            ? $query->where($this->db->quoteName('r.language') . ' IN (' . $this->db->quote('*') . ', ' . $this->db->quote($cms->getLanguage()->getTag()) . ')')
            : $query;
    }

    /**
     * Featured is over for these. They are stored like that, so lists in this order can go on using their index. The date
     * stays until somebody is told.
     */
    private function endFeatured(): void
    {
        $over  = $this->db->quoteName('featured_down') . ' <= ' . $this->db->quote(Factory::getDate()->toSql()) . ' AND ' . $this->db->quoteName('featured') . ' = 1';
        $table = $this->db->quoteName('#__joomcck_records');

        if ((int) $this->db->setQuery('SELECT 1 FROM ' . $table . ' WHERE ' . $over . ' LIMIT 1')->loadResult() === 1) {
            $this->db->setQuery('UPDATE ' . $table . ' SET ' . $this->db->quoteName('featured') . ' = 0 WHERE ' . $over)->execute();
        }
    }

    /**
     * A record fits when one of the fields does: two content types can have a field with the same name, and one filter
     * can be about several fields.
     *
     * @param bool              $needsAll Every one of the values, and not just one of them
     * @param FieldDefinition[] $fields
     */
    private function applyFilter(QueryInterface $query, mixed $value, bool $needsAll, array &$holder, array $fields): void
    {
        $asked = $needsAll && \is_array($value) ? array_map(static fn (mixed $one) => [$one], \array_slice(array_values($value), 0, self::MOST_VALUES)) : [$value];

        foreach ($asked as $one) {
            $fits = [];

            foreach ($fields as $field) {
                if (($plugin = $this->registry->get($field->fieldType)) !== null) {
                    $holder[] = $filter = new ValueFilter($this->db, $query, $field, $plugin->storage());
                    $plugin->filter($filter, $one, $field);
                    $fits[] = $filter->condition();
                }
            }

            // A field that can't have this value says nothing, and then it is up to the others.
            if (($fits = array_filter($fits, 'strlen')) !== []) {
                $query->where('(' . implode(' OR ', $fits) . ')');
            }
        }
    }

    /**
     * @param FieldDefinition[] $fields
     * @param string            $comments Which comments are looked into, or ''
     */
    private function applySearch(QueryInterface $query, string $search, array $fields, array &$holder, string $taggedTypes, string $comments): void
    {
        $search = trim($search);

        if ($search === '') {
            return;
        }

        $holder['search'] = '%' . addcslashes(mb_substr($search, 0, 200), '%_\\') . '%';
        $conditions       = [$this->db->quoteName('r.title') . ' LIKE :jccksearch'];
        $query->bind(':jccksearch', $holder['search'], ParameterType::STRING);

        $ids = array_map(
            static fn (FieldDefinition $field) => $field->id,
            // What a field without its type holds is not made for visitors, so they cannot search it either.
            array_filter($fields, fn (FieldDefinition $field) => $field->searchable && $this->registry->get($field->fieldType))
        );

        if ($ids !== []) {
            $conditions[] = 'EXISTS (SELECT 1 FROM ' . $this->db->quoteName('#__joomcck_values', 's')
                . ' WHERE ' . $this->db->quoteName('s.record_id') . ' = ' . $this->db->quoteName('r.id')
                . ' AND ' . $this->db->quoteName('s.field_id') . ' IN (' . implode(',', $ids) . ')'
                . ' AND (' . $this->db->quoteName('s.value_string') . ' LIKE :jccksearch2'
                . ' OR ' . $this->db->quoteName('s.value_text') . ' LIKE :jccksearch3))';
            $query->bind(':jccksearch2', $holder['search'], ParameterType::STRING);
            $query->bind(':jccksearch3', $holder['search'], ParameterType::STRING);
        }

        if ($taggedTypes !== '0') {
            $conditions[] = '(' . $this->db->quoteName('r.type_id') . ' IN (' . $taggedTypes . ') AND ' . $this->db->quoteName('r.id')
                . ' IN (SELECT ' . $this->db->quoteName('l.record_id') . ' FROM ' . $this->db->quoteName('#__joomcck_record_tags', 'l')
                . ' INNER JOIN ' . $this->db->quoteName('#__joomcck_tags', 't') . ' ON ' . $this->db->quoteName('t.id') . ' = ' . $this->db->quoteName('l.tag_id')
                . ' WHERE ' . $this->db->quoteName('t.title') . ' LIKE :jccksearch4))';
            $query->bind(':jccksearch4', $holder['search'], ParameterType::STRING);
        }

        if ($comments !== '') {
            $conditions[] = 'EXISTS (SELECT 1 FROM ' . $this->db->quoteName('#__joomcck_comments', 'c')
                . ' WHERE ' . $comments . ' AND ' . CommentText::sqlPlain($this->db, 'c.text') . ' LIKE :jccksearch5)';
            $query->bind(':jccksearch5', $holder['search'], ParameterType::STRING);
        }

        $query->where('(' . implode(' OR ', $conditions) . ')');
    }

    /** @param FieldDefinition[] $fields */
    private function applySort(QueryInterface $query, string $sort, array $fields): void
    {
        $db = $this->db;

        foreach ($fields as $field) {
            $plugin = $this->registry->get($field->fieldType);

            if (!$plugin || !$field->sortable || !\in_array($sort, [$field->name . '.asc', $field->name . '.desc'], true)) {
                continue;
            }

            $column = $db->quoteName('o.' . $plugin->storage()->comparedBy());

            $query->join(
                'LEFT',
                $db->quoteName('#__joomcck_values', 'o'),
                $db->quoteName('o.record_id') . ' = ' . $db->quoteName('r.id')
                    . ' AND ' . $db->quoteName('o.field_id') . ' = ' . $field->id
                    . ' AND ' . $db->quoteName('o.ordering') . ' = 0'
            );

            // Records without a value come last in both directions.
            $query->order($column . ' IS NULL, ' . $column . (str_ends_with($sort, '.desc') ? ' DESC' : ' ASC'));
            $sort = '';
        }

        if ($sort === 'rating') {
            $query->order($db->quoteName('r.rating') . ' DESC, ' . $db->quoteName('r.votes') . ' DESC');
        }

        if ($sort === 'comments') {
            $query->order($db->quoteName('r.comments') . ' DESC');
        }

        $query->order(match ($sort) {
            'oldest' => $db->quoteName('r.created') . ' ASC',
            'title'  => $db->quoteName('r.title') . ' ASC',
            default  => $db->quoteName('r.created') . ' DESC',
        });
        // Records of the same second too.
        $query->order($db->quoteName('r.id') . ($sort === 'oldest' ? ' ASC' : ' DESC'));
    }

    /**
     * @param object[]          $rows
     * @param FieldDefinition[] $fields
     *
     * @return Record[]
     */
    private function hydrate(array $rows, array $fields, AppDefinition $app, User $user): array
    {
        $ids        = array_map(static fn (object $row) => (int) $row->id, $rows);
        $values     = $this->values($ids, $fields);
        $categories = $this->categoriesOf($ids, $app, $user);
        $tags       = $this->tagsOf($rows, $app, $user);
        $params     = array_combine($ids, array_map(static fn (object $row) => (array) json_decode((string) $row->params, true), $rows));
        $now        = Factory::getDate()->toSql();

        return array_map(static fn (object $row) => new Record(
            (int) $row->id,
            (int) $row->app_id,
            (int) $row->type_id,
            (string) $row->title,
            (string) $row->alias,
            (int) $row->state,
            (bool) $row->featured && ($row->featured_down === null || $row->featured_down > $now),
            (int) $row->access,
            (string) $row->created,
            (int) $row->created_by,
            (string) $row->modified,
            $row->publish_up,
            $row->publish_down,
            (string) $row->metadesc,
            $values[(int) $row->id] ?? [],
            (int) $row->version,
            $categories[(int) $row->id] ?? [],
            $tags[(int) $row->id] ?? [],
            (float) $row->rating / 20,
            (int) $row->votes,
            (string) $row->language,
            (int) $row->featured === 1 ? $row->featured_down : null,
            (string) ($params[(int) $row->id]['robots'] ?? ''),
            (string) ($params[(int) $row->id]['keywords'] ?? ''),
            (int) $row->comments,
            (bool) $row->comments_closed
        ), $rows);
    }

    /**
     * @param object[] $rows
     *
     * @return array<int, Tag[]> Record id => its tags, for the types whose tags this person can see
     */
    private function tagsOf(array $rows, AppDefinition $app, User $user): array
    {
        $types = explode(',', $this->taggedTypes($app, $user));
        $ids   = array_map(
            static fn (object $row) => (int) $row->id,
            array_filter($rows, static fn (object $row) => \in_array((string) $row->type_id, $types, true))
        );

        if ($ids === []) {
            return [];
        }

        $query = $this->db->createQuery()
            ->select($this->db->quoteName(['l.record_id', 'l.created_by', 't.id', 't.title', 't.hits']))
            ->from($this->db->quoteName('#__joomcck_record_tags', 'l'))
            ->join('INNER', $this->db->quoteName('#__joomcck_tags', 't'), $this->db->quoteName('t.id') . ' = ' . $this->db->quoteName('l.tag_id'))
            ->where($this->db->quoteName('l.record_id') . ' IN (' . implode(',', $ids) . ')')
            ->order($this->db->quoteName(['l.ordering', 't.title']));
        $found = [];

        foreach ($this->db->setQuery($query)->loadObjectList() ?: [] as $row) {
            $found[(int) $row->record_id][] = new Tag((int) $row->id, (string) $row->title, (int) $row->hits, addedBy: (int) $row->created_by);
        }

        return $found;
    }

    /**
     * @param int[] $recordIds
     *
     * @return array<int, int[]> Record id => the categories this person can open, the main one first
     */
    private function categoriesOf(array $recordIds, AppDefinition $app, User $user): array
    {
        $open = $this->policy->viewableCategories($user, $app);

        if ($recordIds === [] || $open->isEmpty()) {
            return [];
        }

        $query = $this->db->createQuery()
            ->select($this->db->quoteName(['record_id', 'category_id']))
            ->from($this->db->quoteName('#__joomcck_record_categories'))
            ->where($this->db->quoteName('record_id') . ' IN (' . implode(',', $recordIds) . ')')
            ->order($this->db->quoteName('ordering'));
        $found = [];

        foreach ($this->db->setQuery($query)->loadObjectList() ?: [] as $link) {
            if ($open->get((int) $link->category_id) !== null) {
                $found[(int) $link->record_id][] = (int) $link->category_id;
            }
        }

        return $found;
    }

    /**
     * @param int[]             $recordIds
     * @param FieldDefinition[] $fields
     *
     * @return array<int, array<string, string[]>>
     */
    private function values(array $recordIds, array $fields): array
    {
        $byId = [];

        foreach ($fields as $field) {
            $byId[$field->id] = $field;
        }

        if ($recordIds === [] || $byId === []) {
            return [];
        }

        $query = $this->db->createQuery()
            ->select('*')
            ->from($this->db->quoteName('#__joomcck_values'))
            ->where($this->db->quoteName('record_id') . ' IN (' . implode(',', $recordIds) . ')')
            ->where($this->db->quoteName('field_id') . ' IN (' . implode(',', array_keys($byId)) . ')')
            ->order($this->db->quoteName('ordering'));
        $values = [];

        foreach ($this->db->setQuery($query)->loadObjectList() ?: [] as $row) {
            $number = $row->value_number;

            if ($number !== null && str_contains($number, '.')) {
                $number = rtrim(rtrim($number, '0'), '.');
            }

            $values[(int) $row->record_id][$byId[(int) $row->field_id]->name][] =
                (string) ($row->value_data ?? $row->value_text ?? $row->value_string ?? $number ?? $row->value_date);
        }

        return $values;
    }
}

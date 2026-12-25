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
use JoomCoder\Component\Joomcck\Administrator\Structure\Sql;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use Joomla\CMS\Factory;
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
    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly StructureRepository $structure,
        private readonly FieldRegistry $registry,
        private readonly Policy $policy
    ) {
    }

    /** @return array{items: Record[], total: int} */
    public function search(AppDefinition $app, User $user, Criteria $criteria): array
    {
        if (!$this->policy->can($user, Ability::ViewApp, $app)) {
            return ['items' => [], 'total' => 0];
        }

        $query  = $this->visible($app, $user);
        $fields = $this->viewableFields($app, $user);
        $holder = [];

        if ($criteria->states !== null) {
            $query->where($this->db->quoteName('r.state') . ' IN (' . implode(',', array_map('intval', $criteria->states) ?: [99]) . ')');
        }

        $this->applySearch($query, $criteria->search, $fields, $holder);

        foreach ($fields as $field) {
            $plugin = $this->registry->get($field->fieldType);

            if ($plugin && $field->filterable && isset($criteria->filters[$field->name])) {
                $holder[] = $filter = new ValueFilter($this->db, $query, $field, $plugin->storage());
                $plugin->filter($filter, $criteria->filters[$field->name], $field);
            }
        }

        $count = clone $query;
        $count->select('COUNT(*)');
        $total = (int) $this->db->setQuery($count)->loadResult();

        if ($total === 0) {
            return ['items' => [], 'total' => 0];
        }

        $query->select($this->db->quoteName('r') . '.*');

        if ($criteria->featuredFirst) {
            $query->order($this->db->quoteName('r.featured') . ' DESC');
        }

        $this->applySort($query, $criteria->sort, $fields);

        $rows = $this->db->setQuery($query, max(0, $criteria->start), max(1, min(100, $criteria->limit)))->loadObjectList();

        return ['items' => $this->hydrate($rows ?: [], $fields), 'total' => $total];
    }

    /** One record, or null when it does not exist or this person may not see it. */
    public function find(int $id, User $user): ?Record
    {
        $query = Sql::query($this->db)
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

        return $row ? $this->hydrate([$row], $this->viewableFields($app, $user))[0] : null;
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

    private function visible(AppDefinition $app, User $user): QueryInterface
    {
        $db    = $this->db;
        $query = Sql::query($db)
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

        // Authors also see their own records that wait for approval. Guests have no "own" records.
        $own = (int) $user->id > 0
            ? ' OR (' . $db->quoteName('r.created_by') . ' = ' . (int) $user->id . ' AND ' . $db->quoteName('r.state') . ' IN (0, 1, 2))'
            : '';

        return $query->where('((' . $public . ')' . $own . ')');
    }

    /** @param FieldDefinition[] $fields */
    private function applySearch(QueryInterface $query, string $search, array $fields, array &$holder): void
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

        $query->order(match ($sort) {
            'oldest' => $db->quoteName('r.created') . ' ASC',
            'title'  => $db->quoteName('r.title') . ' ASC',
            default  => $db->quoteName('r.created') . ' DESC',
        });
        $query->order($db->quoteName('r.id') . ' DESC');
    }

    /**
     * @param object[]          $rows
     * @param FieldDefinition[] $fields
     *
     * @return Record[]
     */
    private function hydrate(array $rows, array $fields): array
    {
        $values = $this->values(array_map(static fn (object $row) => (int) $row->id, $rows), $fields);

        return array_map(static fn (object $row) => new Record(
            (int) $row->id,
            (int) $row->app_id,
            (int) $row->type_id,
            (string) $row->title,
            (string) $row->alias,
            (int) $row->state,
            (bool) $row->featured,
            (int) $row->access,
            (string) $row->created,
            (int) $row->created_by,
            (string) $row->modified,
            $row->publish_up,
            $row->publish_down,
            (string) $row->metadesc,
            $values[(int) $row->id] ?? [],
            (int) $row->version
        ), $rows);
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

        $query = Sql::query($this->db)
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

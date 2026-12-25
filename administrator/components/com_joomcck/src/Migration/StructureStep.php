<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Migration;

use JoomCoder\Component\Joomcck\Administrator\Structure\Names;
use JoomCoder\Component\Joomcck\Administrator\Structure\Sql;
use Joomla\CMS\Factory;
use Joomla\CMS\Filter\InputFilter;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * Copies content types, their fields, and sections as Apps, with the same ids. When two settings of version 6
 * do not fit into one, the stricter one wins, so nobody can see or do more than before.
 */
final class StructureStep implements Step
{
    private const STYLES = [
        'default'     => 'cards',
        'blog'        => 'cards',
        'gallery_mod' => 'cards',
        'vertical'    => 'cards',
        'simple_list' => 'rows',
        'title_only'  => 'rows',
    ];

    private const SORTS = ['r.ctime DESC' => 'newest', 'r.ctime ASC' => 'oldest', 'r.title ASC' => 'title'];

    private Levels $levels;

    /** @var array<int, int[]> Type id => fields its Apps leave out of their lists */
    private array $notInLists = [];

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly Version6 $source,
        private readonly FieldConverter $converter,
        private readonly Notes $notes
    ) {
    }

    public function total(): int
    {
        return $this->source->count('types') + $this->source->count('fields') + $this->source->count('sections');
    }

    public function inTransaction(): bool
    {
        return true;
    }

    public function next(int $lastId): ?array
    {
        if ($lastId > 0) {
            return null;
        }

        $this->levels = new Levels($this->db);
        $sections     = $this->source->all('sections');
        $types        = array_column($this->source->all('types'), null, 'id');

        $this->readListTemplates($sections);

        foreach ($types as $type) {
            $this->type($type);
        }

        foreach ($this->source->all('fields') as $field) {
            if (isset($types[(int) $field->type_id])) {
                $this->field($field, $types[(int) $field->type_id]);
            }
        }

        foreach ($sections as $section) {
            $this->app($section, array_keys($types));
        }

        return ['lastId' => 1, 'done' => $this->total()];
    }

    private function type(object $old): void
    {
        $params = Version6::params($old->params);
        $title  = trim((string) $old->name) ?: '#' . $old->id;
        $yes    = static fn (string $path) => (int) ((int) $params->get($path, 1) === 1);

        $this->insert('types', $title, '', [
            'id'          => (int) $old->id,
            'description' => (string) $old->description,
            'state'       => (int) ((int) $old->published === 1),
            'params'      => [
                'submit_access'  => $this->level($params->get('submission.submission', 1), $title),
                'autopublish'    => $yes('submission.autopublish'),
                'edit_own'       => $yes('properties.item_edit'),
                'review_edits'   => 1 - $yes('submission.edit_autopublish'),
                'delete_own'     => $yes('properties.item_delete'),
                'default_access' => $this->level($params->get('submission.access', 1), $title),
            ],
        ], (int) ($old->user_id ?? 0));
    }

    private function field(object $old, object $type): void
    {
        $params  = Version6::params($old->params);
        $own     = Version6::part($params, 'params');
        $core    = Version6::part($params, 'core');
        $label   = trim((string) $old->label) ?: '#' . $old->id;
        $item    = $type->name . ' / ' . $label;
        $found   = $this->converter->find((string) $old->field_type, $own);
        $columns = $found[1] ?? [];
        $view    = $this->level($core->get('field_view_access', 1), $item);

        if (isset($columns['access_view']) && $this->level($columns['access_view'], $item) !== $view) {
            $strictest = $this->levels->strictest($view, $this->level($columns['access_view'], $item));

            if ($strictest === 0) {
                $this->notes->add('levels_differ', $item);
            }

            $view = $strictest;
        }

        if ($found === null) {
            $this->notes->add('field_kept', $item, (string) $old->field_type);
        }

        $names = $this->db->setQuery(
            Sql::query($this->db)
                ->select($this->db->quoteName('name'))
                ->from($this->db->quoteName('#__joomcck_fields'))
                ->where($this->db->quoteName('type_id') . ' = ' . (int) $old->type_id)
        )->loadColumn() ?: [];
        $row = (object) [
            'id'            => (int) $old->id,
            'type_id'       => (int) $old->type_id,
            'name'          => Names::field((string) ($old->alias ?? ''), $label, $names),
            'label'         => $label,
            'description'   => (string) $core->get('description', ''),
            'field_type'    => $found ? $found[0]->type() : FieldConverter::KEPT . $old->field_type,
            'state'         => (int) ((int) $old->published === 1),
            'ordering'      => (int) $old->ordering,
            'required'      => (int) $core->get('required', 0),
            'show_list'     => (int) ((int) $core->get('show_intro', 1) === 1
                && !\in_array((int) $old->id, $this->notInLists[(int) $old->type_id] ?? [], true)),
            'show_record'   => (int) $core->get('show_full', 1),
            'searchable'    => (int) $core->get('searchable', 0),
            'filterable'    => (int) $own->get('filter_enable', 0),
            'sortable'      => (int) $own->get('sortable', 0),
            'access_view'   => $view,
            'access_submit' => $this->level($core->get('field_submit_access', 1), $item),
            'access_edit'   => $this->level($core->get('field_edit_access', 1), $item),
            'params'        => (string) new Registry($found ? $columns['params'] ?? [] : ['version6' => $own->toArray()]),
        ];
        $this->db->insertObject('#__joomcck_fields', $row);
    }

    /** @param int[] $knownTypes */
    private function app(object $old, array $knownTypes): void
    {
        $params = Version6::params($old->params);
        $title  = trim((string) $old->name) ?: '#' . $old->id;
        $style  = $this->listTemplate($params);
        $name   = explode('.', $style)[0];
        $order  = (string) $params->get('general.orderby', 'r.ctime DESC');

        if (!isset(self::STYLES[$name])) {
            $this->notes->add('template', $title, $name);
        }

        if (!isset(self::SORTS[$order])) {
            $this->notes->add('sort', $title, $order);
        }

        if ((int) $params->get('general.status', 1) !== 1) {
            $this->notes->add('offline', $title);
        }

        $this->insert('apps', $title, (string) $old->alias, [
            'id'          => (int) $old->id,
            'description' => InputFilter::getInstance([], [], 1, 1)->clean((string) $old->description, 'html'),
            'state'       => (int) ((int) $old->published === 1 && (int) $params->get('general.status', 1) === 1),
            'access'      => $this->level($old->access, $title),
            'ordering'    => (int) $old->ordering,
            'params'      => [
                'list_layout'    => self::STYLES[$name] ?? 'cards',
                'limit'          => min(100, max(1, (int) $this->source->template('list', $style)->get('tmpl_core.item_limit_default', 20))),
                'sort'           => self::SORTS[$order] ?? 'newest',
                'featured_first' => (int) $params->get('general.featured_first', 0),
                'show_search'    => 1,
            ],
        ]);

        $types = array_map('intval', array_filter((array) $params->get('general.type', []), 'is_scalar'));

        foreach (array_values(array_intersect(array_unique($types), $knownTypes)) as $ordering => $typeId) {
            $row = (object) ['app_id' => (int) $old->id, 'type_id' => $typeId, 'ordering' => $ordering];
            $this->db->insertObject('#__joomcck_app_types', $row);
        }
    }

    private function insert(string $table, string $title, string $alias, array $columns, int $author = 0): void
    {
        $now   = Factory::getDate()->toSql();
        $taken = $this->db->setQuery(
            Sql::query($this->db)->select($this->db->quoteName('alias'))->from($this->db->quoteName('#__joomcck_' . $table))
        )->loadColumn() ?: [];
        $row = (object) ([
            'title'       => $title,
            'alias'       => Names::alias($alias, $title, static fn (string $wanted) => \in_array($wanted, $taken, true)),
            'params'      => json_encode($columns['params'], JSON_THROW_ON_ERROR),
            'created'     => $now,
            'created_by'  => $author,
            'modified'    => $now,
            'modified_by' => $author,
        ] + $columns);
        $this->db->insertObject('#__joomcck_' . $table, $row);
    }

    /** A level that was deleted let nobody in, and must not become somebody else's level later. */
    private function level(mixed $level, string $item): int
    {
        $level = max(0, (int) $level);

        if ($level > 0 && !$this->levels->exists($level)) {
            $this->notes->add('level_gone', $item);

            return 0;
        }

        return $level;
    }

    /** "blog.6b3b7d61a02675caf8f6452078eb3e5e": the template, and the name of its saved settings. */
    private function listTemplate(Registry $section): string
    {
        $chosen = array_values(array_filter((array) $section->get('general.tmpl_list', []), 'is_string'));
        $usual  = (string) $section->get('general.tmpl_list_default', 'default');

        foreach ($chosen as $key) {
            if (explode('.', $key)[0] === $usual) {
                return $key;
            }
        }

        return $chosen[0] ?? $usual;
    }

    /** A field that every App with this type leaves out of its list is not shown in lists. */
    private function readListTemplates(array $sections): void
    {
        $this->notInLists = [];
        $lists            = [];

        foreach ($sections as $section) {
            $params = Version6::params($section->params);
            $hidden = array_map('intval', array_filter(
                (array) $this->source->template('list', $this->listTemplate($params))->get('tmpl_params.field_id_exclude', []),
                'is_scalar'
            ));

            foreach (array_filter((array) $params->get('general.type', []), 'is_scalar') as $typeId) {
                $lists[(int) $typeId][] = $hidden;
            }
        }

        foreach ($lists as $typeId => $hidden) {
            $this->notInLists[$typeId] = array_values(array_intersect(...[...$hidden, $hidden[0]]));
        }
    }
}

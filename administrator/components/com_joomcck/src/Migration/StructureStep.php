<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Migration;

use JoomCoder\Component\Joomcck\Administrator\Files\FileTypes;
use JoomCoder\Component\Joomcck\Administrator\Record\CommentRules;
use JoomCoder\Component\Joomcck\Administrator\Structure\Arrangement;
use JoomCoder\Component\Joomcck\Administrator\Structure\Names;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * Copies content types, their fields, and sections as Apps, with the same ids. When two settings of version 6
 * do not fit into one, the stricter one wins, so nobody can see or do more than before.
 */
final class StructureStep implements Step
{
    public const STYLES = [
        'default'     => 'cards',
        'blog'        => 'cards',
        'gallery_mod' => 'cards',
        'vertical'    => 'cards',
        'simple_list' => 'rows',
        'title_only'  => 'rows',
    ];

    public const SORTS = ['r.ctime DESC' => 'newest', 'r.ctime ASC' => 'oldest', 'r.title ASC' => 'title', 'r.votes_result DESC' => 'rating', 'r.comments DESC' => 'comments'];

    private Levels $levels;

    private FormConverter $forms;

    private MessageConverter $messages;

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

        $this->levels   = new Levels($this->db);
        $this->forms    = new FormConverter($this->source, $this->levels, $this->notes);
        $this->messages = new MessageConverter($this->levels, $this->notes);
        $sections       = $this->source->all('sections');
        $types          = array_column($this->source->all('types'), null, 'id');

        $this->readListTemplates($sections);

        foreach ($types as $type) {
            $this->type($type);
        }

        $fields = array_fill_keys(array_keys($types), []);

        foreach ($this->source->all('fields') as $field) {
            if (isset($types[(int) $field->type_id])) {
                $fields[(int) $field->type_id][(int) $field->id] = ['old' => $field] + $this->field($field, $types[(int) $field->type_id]);
            }
        }

        foreach ($types as $id => $type) {
            $form = $this->forms->form((int) $id, Version6::params($type->params), self::titleOf($type), $fields[$id]);

            if ($form !== null) {
                $this->arrangement(Arrangement::FORM, (int) $id, $form['layout'], $form['params']);
            }
        }

        foreach ($sections as $section) {
            $this->app($section, array_keys($types), array_replace([], ...$fields));
        }

        return ['lastId' => 1, 'done' => $this->total()];
    }

    private function type(object $old): void
    {
        $params = Version6::params($old->params);
        $title  = self::titleOf($old);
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
            ] + $this->categoryRules($params, $title) + $this->tagRules($params, $title) + $this->ratingRules($params, $title)
                + $this->commentRules($params, $title) + $this->forms->rules($params, $title),
        ], (int) ($old->user_id ?? 0));
    }

    private function ratingRules(Registry $type, string $title): array
    {
        // A line can have a look of its own after the name. One line alone was no list for version 6.
        $lines = array_values(array_filter(array_map(
            static fn (string $line) => trim(explode('::', $line)[0]),
            explode("\n", (string) $type->get('properties.rate_multirating_options', ''))
        ), static fn (string $line) => $line !== ''));

        return [
            'rating_access'  => $this->levelOrAuthor($type->get('properties.rate_access', 0), $title),
            'rating_own'     => (int) ((int) $type->get('properties.rate_access_author', 0) === 1),
            'rating_lines'   => (int) $type->get('properties.rate_multirating', 0) === 1 && \count($lines) > 1 ? implode("\n", $lines) : '',
            'rating_mode'    => [2 => 'bayesian', 3 => 'smart'][(int) $type->get('properties.rate_mode', 1)] ?? 'plain',
            'rating_minimum' => min(1000, max(1, (int) $type->get('properties.rate_smart_minimum', 5))),
            'rating_days'    => min(3650, max(1, (int) $type->get('properties.rate_smart_before', 60))),
        ];
    }

    private function commentRules(Registry $type, string $title): array
    {
        $by = (string) $type->get('comments.comments', '');

        if ($by !== 'core') {
            $isNone = \in_array($by, ['', '0', '1'], true);
            $isNone || $this->notes->add('comments_outside', $title, $by);

            return ['comments_by' => $isNone ? 'none' : 'outside'];
        }

        $look  = $this->source->template('comments', (string) $type->get('properties.tmpl_comment', 'default'));
        $level = fn (string $name, int $usual = 0) => $this->level($type->get('comments.' . $name, $usual), $title);
        $yes   = static fn (string $name, int $usual = 1) => (int) ((int) $type->get('comments.' . $name, $usual) === 1);
        $shows = static fn (string $name) => (int) $look->get('tmpl_core.' . $name, 1) === 1;
        $label = trim(html_entity_decode(strip_tags((string) $look->get('tmpl_core.comments_title_lbl', '')), ENT_QUOTES | ENT_HTML5));
        $size  = (float) $type->get('comments.comments_attachment_max', 0);

        return [
            'comments_by'                   => 'comments',
            'comments_access'               => $level('comments_access_view', 1),
            'comments_write_access'         => $level('comments_access_post'),
            // The second one was meant for guests, but it stopped the comments of everybody.
            'comments_approve'              => $yes('comments_approve', 0) || $yes('comments_approve_public', 0) ? 'all' : 'none',
            'comments_edit_own'             => $yes('comments_comment_author_edit'),
            'comments_delete_own'           => $yes('comments_comment_author_delete'),
            'comments_author_moderates'     => $yes('comments_approve_author', 0),
            'comments_author_closes'        => $yes('comments_author_block'),
            'comments_level_access'         => $level('comments_access_access'),
            'comments_private_write_access' => $level('comments_private'),
            'comments_private_access'       => $level('comments_hide_access'),
            'comments_private_author'       => $yes('comments_hide_access_author'),
            'comments_vote_access'          => $level('comments_rate_rate', 1),
            'comments_votes_access'         => $level('comments_rate_view', 1),
            'comments_unpublish_at'         => min(1000, abs((int) $type->get('comments.comments_rate_delete', 0))),
            'comments_title'                => preg_match('/^[A-Z0-9_]*$/', $label) ? '' : mb_substr($label, 0, 100),
            'comments_show'                 => array_values(array_filter(
                ['title', 'name', 'date', 'avatar'],
                static fn (string $part) => $shows(['title' => 'comments_title', 'name' => 'comments_username', 'date' => 'comments_date', 'avatar' => 'comments_author_avatar'][$part])
            )),
            'comments_sort'                 => str_contains(strtoupper((string) $look->get('tmpl_core.comments_sort', '')), 'DESC') ? 'newest' : 'oldest',
            'comments_limit'                => min(100, (int) $look->get('tmpl_core.comments_pagination', 20) ?: 100),
            'comments_limit_choice'         => (int) $shows('comemnts_limit_box'),
            // It counted the comment itself as the first level.
            'comments_depth'                => min(20, max(0, (int) $look->get('tmpl_core.comments_nested', 0) - 1)),
            'comments_editor'               => (int) !\in_array($look->get('tmpl_core.comments_editor', 'tinymce'), ['none', 'codemirror'], true),
            'comments_height'               => min(1000, max(60, (int) $look->get('tmpl_core.textarea_height', 300))),
            'comments_language'             => $yes('comments_lang_mode', 0) ? 'current' : 'all',
            'comments_feed'                 => $yes('comments_rss'),
            'comments_files_access'         => $level('comment_attach'),
            'comments_files_formats'        => implode(', ', FileTypes::endings((string) $type->get('comments.comments_allowed_formats', ''))) ?: CommentRules::DEFAULTS['files_formats'],
            // Bytes in the form of version 6, but some wrote megabytes.
            'comments_files_size'           => $size > 0 ? min(20000, max(0.01, round($size > 20000 ? $size / 1048576 : $size, 2))) : CommentRules::DEFAULTS['files_size'],
            'comments_files_most'           => min(50, max(1, (int) $type->get('comments.comments_max_count', 3))),
            'comments_files_show'           => array_keys(array_filter(['size' => $yes('comments_attachment_size'), 'downloads' => $yes('comments_attachment_hit')])),
        ];
    }

    private function tagRules(Registry $type, string $title): array
    {
        $new = $this->levelOrAuthor($type->get('properties.item_can_add_tag', 2), $title);
        $old = $this->levelOrAuthor($type->get('properties.item_can_attach_tag', 2), $title);

        // One level is left: the stricter of the two, unless one of them was nobody.
        if ($new > 0 && $old > 0 && $new !== $old) {
            $add = $this->levels->strictest($new, $old);
            $this->notes->add('tags_add', $title);
        } else {
            $add = $new === 0 || $old === 0 ? $new ?: $old : min($new, $old);
        }

        return [
            'tags_access'     => $this->level($type->get('properties.item_can_view_tag', 0), $title),
            'tags_add_access' => $add,
            'tags_new'        => (int) ($new !== 0 || $old === 0),
            'tags_max'        => min(200, max(0, (int) $type->get('properties.item_tags_max', 25))),
            'tags_size'       => [1 => 'hits', 2 => 'records'][(int) $type->get('properties.item_tag_relevance', 0)] ?? '',
            'tags_number'     => ['', 'hits', 'records', 'both'][(int) $type->get('properties.item_tag_num', 0)] ?? '',
        ];
    }

    /** Version 6 wrote -1 for "only the author of the record", and so does version 7. */
    private function levelOrAuthor(mixed $level, string $item): int
    {
        return (int) $level === -1 ? -1 : $this->level($level, $item);
    }

    /** Which categories a record of this type can have. */
    private function categoryRules(Registry $type, string $title): array
    {
        $list = array_values(array_filter(array_map('intval', array_filter((array) $type->get('category_limit.category', []), 'is_scalar'))));

        return [
            'category_access'   => $this->level($type->get('submission.allow_category', 1), $title),
            'category_required' => 1 - (int) ((int) $type->get('submission.first_category', 0) === 1),
            'categories_max'    => (int) $type->get('submission.multi_category', 0) === 1 ? min(100, max(0, (int) $type->get('submission.multi_max_num', 3))) : 1,
            'categories_limit'  => $list === [] ? '' : ((int) $type->get('category_limit.allow', 1) === 1 ? 'only' : 'except'),
            'categories_list'   => $list,
            'categories_below'  => (int) ((int) $type->get('category_limit.category_limit_mode', 0) === 1),
            'categories_closed' => (int) ((int) $type->get('category_limit.show_restricted', 0) === 1),
        ];
    }

    /** @return array{name: string, type: ?string} Its name here, and its field type when there is one */
    private function field(object $old, object $type): array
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
            $this->db->createQuery()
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

        return ['name' => $row->name, 'type' => $found ? $row->field_type : null];
    }

    /**
     * @param int[]                                                        $knownTypes
     * @param array<int, array{old: object, name: string, type: ?string}> $fields     Of all types, by number
     */
    private function app(object $old, array $knownTypes, array $fields): void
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
            'description' => Version6::html($old->description),
            'state'       => (int) ((int) $old->published === 1 && (int) $params->get('general.status', 1) === 1),
            'access'      => $this->level($old->access, $title),
            'ordering'    => (int) $old->ordering,
            'params'      => [
                'list_layout'      => self::STYLES[$name] ?? 'cards',
                'limit'            => min(100, max(1, (int) $this->source->template('list', $style)->get('tmpl_core.item_limit_default', 20))),
                'sort'             => self::SORTS[$order] ?? 'newest',
                'featured_first'   => (int) $params->get('general.featured_first', 0),
                'show_rating'      => $this->showsRating($params, $style),
                // A record with comments always had them on its page.
                'show_comments'    => (int) $this->source->template('list', $style)->get('tmpl_core.item_comments_num', 1) === 1 ? 'both' : 'record',
                'search_comments'  => (int) ((int) $params->get('more.search_comments', 0) === 1),
                // Its lists never showed them.
                'show_tags'        => 'record',
                'record_languages' => (int) $params->get('general.lang_mode', 0) === 1 ? 'own' : 'all',
            ] + $this->categoryPages((int) $old->id, $params, $title) + $this->messages->rules($params, $title, $fields),
        ]);

        // The filters are where we put them, and a filter by tag only comes when somebody wants one.
        if ((int) $this->source->template('markup', (string) $params->get('general.tmpl_markup', 'default'))->get('filters.filter_tags', 0) > 0) {
            $blocks = array_map(static fn (string $path) => ['is' => 'input', 'path' => $path], ['search', 'tag', 'sort']);
            $this->arrangement(Arrangement::FILTERS, (int) $old->id, ['blocks' => $blocks, 'inputs' => [], 'unused' => []], []);
        }

        $types = array_map('intval', array_filter((array) $params->get('general.type', []), 'is_scalar'));

        foreach (array_values(array_intersect(array_unique($types), $knownTypes)) as $ordering => $typeId) {
            $row = (object) ['app_id' => (int) $old->id, 'type_id' => $typeId, 'ordering' => $ordering];
            $this->db->insertObject('#__joomcck_app_types', $row);
        }
    }

    /** Version 6 had a switch in the settings of each look. */
    private function showsRating(Registry $section, string $list): string
    {
        $types   = array_map('intval', array_filter((array) $section->get('general.type', []), 'is_scalar'));
        $inList  = (int) $this->source->template('list', $list)->get('tmpl_core.item_rating', 1) === 1;
        $records = array_filter($this->source->all('types'), fn (object $type) => \in_array((int) $type->id, $types, true)
            && (int) $this->source->template('record', (string) Version6::params($type->params)->get('properties.tmpl_article', 'default'))
                ->get('tmpl_core.item_rating', 1) === 1);

        return [['none', 'list'], ['record', 'both']][(int) ($records !== [])][(int) $inList];
    }

    /** What the pages of the categories show, and the overview of the categories. */
    private function categoryPages(int $sectionId, Registry $section, string $title): array
    {
        $index = (string) $section->get('general.tmpl_category', '0');
        $home  = ['none', 'root', 'all'][(int) $section->get('general.section_home_items', 1)] ?? 'all';
        $own   = (string) ComponentHelper::getParams('com_joomcck')->get('sef_category', '0');

        if (!\in_array(explode('.', $index)[0], ['', '0', 'default', 'joomcck', 'toc'], true)) {
            $this->notes->add('index', $title, explode('.', $index)[0]);
        }

        return [
            // Without categories a section always listed everything.
            'home_records'     => \in_array($sectionId, array_map('intval', array_column($this->source->categories(), 'section_id')), true) ? $home : 'all',
            'category_records' => (int) $section->get('general.records_mode', 0) === 1 ? 'below' : 'own',
            'category_search'  => (int) $section->get('general.filter_mode', 0) === 0 ? 'app' : 'category',
            'record_address'   => $own === 'full' ? 'category' : 'short',
            'category_layout'  => \in_array($index, ['', '0'], true) ? 'none' : 'index',
            'category_styles'  => ['index' => $this->overview($this->source->template('cindex', $index))],
        ];
    }

    /** The settings of the category overview, with the defaults of version 6 for what is missing. */
    private function overview(Registry $template): array
    {
        $get = static fn (string $name, string $default) => (string) $template->get('tmpl_params.' . $name, $default);
        $tag = strtolower((string) $template->get('tmpl_core.tag', 'h4'));

        return [
            'scope'   => $get('cat_type', '2') === '1' ? 'below' : 'all',
            'columns' => min(4, max(1, (int) $get('cat_cols', '3'))),
            'levels'  => min(3, max(0, (int) $get('subcat_level', '1'))),
            'limit'   => max(0, (int) $get('subcat_limit', '5')),
            'sort'    => str_starts_with($get('cat_ordering', 'c.lft ASC'), 'c.title') ? 'title' : 'order',
            'counts'  => $get('cat_nums', 'current') === '0' ? 'none' : 'own',
            'text'    => ['0' => 'none', 'full' => 'full'][$get('cat_descr', '0')] ?? 'short',
            'tag'     => \in_array($tag, ['h2', 'h3', 'h4', 'p'], true) ? $tag : 'h4',
            'image'   => (int) $get('cat_img', '0'),
            'boxes'   => (int) $template->get('tmpl_core.well', 1),
            'empty'   => (int) $get('cat_empty', '1'),
            'title'   => (int) $template->get('tmpl_core.show_title', 0),
        ];
    }

    /** The main one of this kind. */
    private function arrangement(string $kind, int $subjectId, array $layout, array $params): void
    {
        $now = Factory::getDate()->toSql();
        $row = (object) [
            'kind'       => $kind,
            'subject_id' => $subjectId,
            'alias'      => Arrangement::MAIN,
            'layout'     => json_encode(['inputs' => (object) $layout['inputs']] + $layout, JSON_THROW_ON_ERROR),
            'params'     => json_encode((object) $params, JSON_THROW_ON_ERROR),
            'created'    => $now,
            'modified'   => $now,
        ];
        $this->db->insertObject('#__joomcck_arrangements', $row);
    }

    private static function titleOf(object $type): string
    {
        return trim((string) $type->name) ?: '#' . $type->id;
    }

    private function insert(string $table, string $title, string $alias, array $columns, int $author = 0): void
    {
        $now   = Factory::getDate()->toSql();
        $taken = $this->db->setQuery(
            $this->db->createQuery()->select($this->db->quoteName('alias'))->from($this->db->quoteName('#__joomcck_' . $table))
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

    private function level(mixed $level, string $item): int
    {
        return $this->levels->kept($level, $item, $this->notes);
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

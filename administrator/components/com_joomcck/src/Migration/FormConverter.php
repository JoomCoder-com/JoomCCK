<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Migration;

use JoomCoder\Component\Joomcck\Administrator\Form\Condition;
use JoomCoder\Component\Joomcck\Administrator\Form\FormFrame;
use JoomCoder\Component\Joomcck\Administrator\Form\Icons;
use JoomCoder\Component\Joomcck\Administrator\Record\TitleRules;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** Makes the main form of a content type from its groups of fields and the settings of its form in version 6. */
final class FormConverter
{
    /** The name version 6 had for a question about publishing => its path now. */
    private const QUESTIONS = [
        'published'  => 'state',
        'access'     => 'access',
        'featured'   => 'featured',
        'ctime'      => 'publish_up',
        'extime'     => 'publish_down',
        'langs'      => 'language',
        'ftime'      => 'featured_down',
        'user_id'    => 'created_by',
    ];

    /** The same for the address of the page and search engines. */
    private const SEARCH = ['alias' => 'alias', 'meta_descr' => 'metadesc', 'meta_key' => 'keywords', 'meta_robots' => 'robots'];

    /** The labels version 6 had, so that only those somebody changed are kept. */
    private const LABELS = [
        'title'     => ['title', 'Title'],
        'category'  => ['categories', 'Category'],
        'tags'      => ['tags', 'Tags'],
        'published' => ['state', 'Published'],
        'access'    => ['access', 'Access'],
        'featured'  => ['featured', 'Is Featured'],
        'ctime'     => ['publish_up', 'Start from'],
        'extime'    => ['publish_down', 'End on'],
        'ftime'     => ['featured_down', 'Featured expire on'],
        'langs'     => ['language', 'Language'],
        'user_id'   => ['created_by', 'Author'],
    ];

    private const BUTTONS = [
        'save'     => ['save', 'Save & Close'],
        'apply'    => ['stay', 'Apply'],
        'savenew'  => ['another', 'Save & New'],
        'savecopy' => ['copy', 'Save as Copy'],
        'close'    => ['cancel', 'Cancel'],
    ];

    private const GUESTS = 'You are not registerd. You will not be able to edit your post later.';

    /** Fields whose answer can stand in a title. */
    private const WITH_TEXT = ['text', 'textarea', 'number', 'select', 'date', 'email', 'boolean'];

    /** A word in the name of an old picture => the icon that says the same. */
    private const ICONS = [
        'address' => 'address-card', 'alarm' => 'clock', 'animal' => 'paw', 'application' => 'laptop', 'balance' => 'scale-balanced', 'balloon' => 'comment',
        'balloons' => 'comments', 'bank' => 'building', 'battery' => 'bolt', 'binocular' => 'magnifying-glass', 'blog' => 'newspaper', 'bookmark' => 'star',
        'burn' => 'fire', 'cake' => 'gift', 'calendar' => 'calendar-days', 'category' => 'folder', 'chair' => 'couch', 'chart' => 'chart-line',
        'clipboard' => 'file-lines', 'color' => 'palette', 'computer' => 'laptop', 'credit' => 'credit-card', 'cup' => 'mug-hot', 'currency' => 'money-bill',
        'cutleries' => 'utensils', 'cutlery' => 'utensils', 'dashboard' => 'chart-pie', 'database' => 'cube', 'desktop' => 'laptop', 'disc' => 'music',
        'document' => 'file-lines', 'edit' => 'pen', 'exclamation' => 'triangle-exclamation', 'feed' => 'newspaper', 'film' => 'video', 'gender' => 'users',
        'graphic' => 'image', 'guitar' => 'music', 'hammer' => 'wrench', 'hand' => 'handshake', 'headphone' => 'music', 'home' => 'house',
        'hourglass' => 'clock', 'information' => 'circle-info', 'language' => 'globe', 'license' => 'file-lines', 'light' => 'lightbulb', 'luggage' => 'briefcase',
        'magnifier' => 'magnifying-glass', 'mail' => 'envelope', 'mails' => 'envelope', 'marker' => 'location-dot', 'medal' => 'trophy', 'megaphone' => 'bell',
        'mobile' => 'mobile-screen', 'money' => 'money-bill', 'moneys' => 'money-bill', 'monitor' => 'laptop', 'network' => 'share-nodes', 'paint' => 'palette',
        'pencil' => 'pen', 'piggy' => 'money-bill', 'pill' => 'stethoscope', 'plate' => 'utensils', 'plug' => 'bolt', 'present' => 'gift', 'price' => 'tag',
        'printer' => 'print', 'property' => 'list', 'puzzle' => 'puzzle-piece', 'question' => 'circle-question', 'ruler' => 'ruler-combined', 'sofa' => 'couch',
        'sport' => 'futbol', 'sticky' => 'file-lines', 'store' => 'cart-shopping', 'target' => 'location-dot', 'thumb' => 'thumbs-up', 'tick' => 'circle-check',
        'traffic' => 'car', 'wallet' => 'credit-card', 'weather' => 'sun', 'webcam' => 'camera', 'weight' => 'weight-hanging', 'zone' => 'clock', 'zones' => 'clock',
    ];

    public function __construct(private readonly Version6 $source, private readonly Levels $levels, private readonly Notes $notes)
    {
    }

    /** What the content type itself says about titles, and about who gets which question. */
    public function rules(Registry $type, string $title): array
    {
        $template = $this->template($type);
        $hasTitle = (int) $type->get('properties.item_title', 1) !== 0;

        return [
            'title_max'       => min(TitleRules::LONGEST, max(0, (int) $type->get('properties.item_title_limit', 0))),
            'title_unique'    => (int) ($hasTitle && (int) $type->get('properties.item_title_unique', 0) === 1),
            'dates_access'    => $this->access($template, ['ctime', 'extime'], $title),
            'language_access' => $this->access($template, ['langs'], $title),
            'address_access'  => $this->access($template, array_keys(self::SEARCH), $title),
        ];
    }

    /**
     * The main form, or null when the usual one is the same.
     *
     * @param array<int, array{old: object, name: string, type: ?string}> $fields The fields of this type, by their number
     *
     * @return array{layout: array, params: array}|null
     */
    public function form(int $typeId, Registry $type, string $title, array $fields): ?array
    {
        $template = $this->template($type);
        $name     = explode('.', $this->key($type))[0];
        $changes  = $this->title($type, $title, $fields);
        uasort($fields, static fn (array $a, array $b) => [(int) $a['old']->ordering, (int) $a['old']->id] <=> [(int) $b['old']->ordering, (int) $b['old']->id]);

        // A pack of version 6 brought a copy of the usual one.
        if (!preg_match('/^default(_pack\w+)?$/', $name)) {
            $this->notes->add('form_template', $title, $name);
        }

        if (trim($template->get('tmpl_params.css', '') . $template->get('tmpl_params.js', '')) !== '') {
            $this->notes->add('form_code', $title);
        }

        $groups = $this->groups($typeId, $fields);

        if ($template->count() === 0 && $groups === []) {
            return $changes === [] ? null : ['layout' => ['blocks' => [], 'inputs' => $changes, 'unused' => []], 'params' => []];
        }

        $asked = array_filter(
            array_merge(array_flip(self::QUESTIONS), array_flip(self::SEARCH)),
            static fn (string $name) => (int) $template->get('tmpl_core.form_show_' . $name, 0) !== 0
        );
        $grouped = array_merge([], ...array_column($groups, 'fields'));
        $main    = [
            ...$this->text($template->get('tmpl_params.tab_main_descr', '')),
            ...self::questions(['title', 'categories', ...self::paths(array_diff_key($fields, array_flip($grouped))), 'tags']),
        ];
        $label = trim(strip_tags((string) $template->get('tmpl_params.tab_main', 'Main')));
        $parts = [[['title' => \in_array($label, ['', 'Main'], true) ? 'COM_JOOMCCK_FORM_FIRST' : mb_substr($label, 0, 255)], $main]];

        foreach ($groups as $group) {
            $parts[] = [$group['props'], [...$group['text'], ...self::questions(self::paths(array_intersect_key($fields, array_flip($group['fields']))))]];
        }

        return [
            'layout' => [
                'blocks' => $this->arranged($parts, [
                    [['title' => 'COM_JOOMCCK_FORM_SEARCHING'], self::questions(array_keys(array_intersect_key($asked, array_flip(self::SEARCH))))],
                    [['title' => 'COM_JOOMCCK_FORM_PUBLISHING'], self::rows(array_keys(array_intersect_key($asked, array_flip(self::QUESTIONS))))],
                ], (int) $template->get('tmpl_params.form_grouping_type', 1)),
                'inputs' => array_merge_recursive($this->labels($template), $changes),
                // Without the settings nobody can say that a question was not wanted.
                'unused' => $template->count() === 0 ? [] : array_values(array_diff([...self::QUESTIONS, ...self::SEARCH], array_keys($asked))),
            ],
            'params' => $template->count() === 0 ? [] : $this->frame($template, $type),
        ];
    }

    private function key(Registry $type): string
    {
        return (string) $type->get('properties.tmpl_articleform', 'default');
    }

    private function template(Registry $type): Registry
    {
        return $this->source->template('form', $this->key($type));
    }

    /** One level for several questions: the strictest of those that were asked at all. */
    private function access(Registry $template, array $names, string $title): int
    {
        $levels = [];

        foreach ($names as $name) {
            $level = (int) $template->get('tmpl_core.form_show_' . $name, 0);

            if ($level > 0) {
                $levels[] = $this->levels->kept($level, $title, $this->notes);
            }
        }

        return array_reduce(array_slice($levels, 1), $this->levels->strictest(...), $levels[0] ?? 0);
    }

    /**
     * @param array<int, array{old: object, name: string, type: ?string}> $fields
     *
     * @return array<int, array{props: array, text: array[], fields: int[]}> The groups with a field in them, in their order
     */
    private function groups(int $typeId, array $fields): array
    {
        $rows = array_filter($this->source->all('fields_group'), static fn (object $group) => (int) $group->type_id === $typeId);
        usort($rows, static fn (object $a, object $b) => [(int) $a->ordering, (int) $a->id] <=> [(int) $b->ordering, (int) $b->id]);
        $groups = [];

        foreach ($rows as $row) {
            $ids = array_keys(array_filter($fields, static fn (array $field) => (int) ($field['old']->group_id ?? 0) === (int) $row->id));

            if ($ids !== []) {
                $icon     = self::icon((string) ($row->icon ?? ''));
                $groups[] = [
                    'props'  => ['title' => mb_substr(trim(strip_tags((string) $row->title)), 0, 255) ?: '#' . $row->id] + ($icon === '' ? [] : ['icon' => $icon]),
                    'text'   => $this->text((string) ($row->description ?? '')),
                    'fields' => $ids,
                ];
            }
        }

        return $groups;
    }

    /** "address-book-blue.png" => "address-card", or '' for a picture that says nothing we have an icon for. */
    private static function icon(string $file): string
    {
        $name = strtolower(pathinfo($file, PATHINFO_FILENAME));

        if (Icons::has($name)) {
            return $name;
        }

        foreach (explode('-', $name) as $word) {
            $icon = self::ICONS[$word] ?? $word;

            if (Icons::has($icon)) {
                return $icon;
            }
        }

        return '';
    }

    /**
     * @param array<int, array{array, array[]}> $parts What the owner arranged: the title and icon, and what is in it
     * @param array<int, array{array, array[]}> $last  What comes behind it
     */
    private function arranged(array $parts, array $last, int $look): array
    {
        $last = array_filter($last, static fn (array $part) => $part[1] !== []);

        // Without groups version 6 only showed their texts.
        if ($look === 0) {
            $parts = [[[], array_merge(...array_column($parts, 1))]];
        }

        $make = static fn (string $is): \Closure => static fn (array $part) => ['is' => $is, 'props' => $part[0], 'blocks' => $part[1]];

        if ($look === 1 || $look === 4) {
            return [['is' => 'tabs', 'props' => [], 'blocks' => array_map($make('page'), [...$parts, ...$last])]];
        }

        if ($look === 2) {
            $folds                     = array_map($make('fold'), [...$parts, ...$last]);
            $folds[0]['props']['open'] = '1';

            return $folds;
        }

        return array_map($make('box'), [...$parts, ...$last]);
    }

    private function text(mixed $html): array
    {
        $html = Version6::html($html);

        return $html === '' ? [] : [['is' => 'text', 'props' => ['html' => $html]]];
    }

    /** @return string[] */
    private static function paths(array $fields): array
    {
        return array_map(static fn (array $field) => 'fields.' . $field['name'], array_values($fields));
    }

    private static function questions(array $paths): array
    {
        return array_map(static fn (string $path) => ['is' => 'input', 'path' => $path], array_values($paths));
    }

    private static function rows(array $paths): array
    {
        return array_map(static fn (array $some) => ['is' => 'row', 'props' => [], 'blocks' => self::questions($some)], array_chunk($paths, 3));
    }

    private function labels(Registry $template): array
    {
        $inputs = [];

        foreach (self::LABELS as $name => [$path, $usual]) {
            if (($label = self::changed($template->get('tmpl_core.form_label_' . $name, $usual), $usual)) !== '') {
                $inputs[$path]['label'] = mb_substr($label, 0, 255);
            }
        }

        return $inputs;
    }

    /** A text without markup, or '' when it is the one version 6 came with. */
    private static function changed(mixed $text, string $usual): string
    {
        $text = trim(html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5));

        return strcasecmp($text, $usual) === 0 ? '' : $text;
    }

    /** The heading, the text for guests and the buttons. */
    private function frame(Registry $template, Registry $type): array
    {
        $heading = self::changed($template->get('tmpl_core.form_heading_text', ''), '');
        $guests  = Version6::html($template->get('tmpl_core.form_public_alert', self::GUESTS));
        $isTold  = (int) $type->get('submission.public_alert', 1) === 1 && (int) $type->get('submission.public_edit', 1) === 0;
        $buttons = [];

        foreach (self::BUTTONS as $name => [$does, $usual]) {
            if ((int) $template->get('tmpl_core.form_show_' . $name . '_button', 1) > 0) {
                $text      = mb_substr(self::changed($template->get('tmpl_core.form_label_' . $name . '_button', $usual), $usual), 0, 60);
                $buttons[] = ['is' => $does, 'text' => $text];
            }
        }

        // Version 7 can show the record before it is saved. That button comes where people look for it, before Cancel.
        $at = array_search('cancel', array_column($buttons, 'is'), true);
        array_splice($buttons, $at === false ? \count($buttons) : $at, 0, [['is' => 'preview', 'text' => '']]);

        return array_filter([
            'heading'       => match (true) {
                (int) $template->get('tmpl_core.form_heading', 1) === 0 => 'none',
                $heading !== ''                                         => 'own',
                default                                                 => '',
            },
            'heading_text'  => mb_substr($heading, 0, 255),
            'guests_text'   => $isTold ? ($guests === self::GUESTS ? 'COM_JOOMCCK_GUESTS_NOTE' : $guests) : '',
            'buttons'       => !FormFrame::canSave($buttons) || $buttons === FormFrame::usual() ? []
                : array_map(static fn (array $button) => ['does' => $button['is'], 'text' => $button['text']], $buttons),
            'buttons_place' => [1 => 'above', 2 => 'below'][(int) $template->get('tmpl_core.form_button_position', 3)] ?? 'both',
        ], static fn (mixed $value) => $value !== '' && $value !== []);
    }

    /**
     * A title nobody types: version 6 made it from a pattern such as "[12] in [15]", or had none.
     *
     * @param array<int, array{old: object, name: string, type: ?string}> $fields
     *
     * @return array<string, array> What is different about the question for the title
     */
    private function title(Registry $type, string $title, array $fields): array
    {
        $mode = (int) $type->get('properties.item_title', 1);

        if ($mode === 1) {
            return [];
        }

        $paths = [];
        $mask  = $mode === 2 ? strtr((string) $type->get('properties.item_title_composite', ''), '{}', '()') : '';
        $text  = (string) preg_replace_callback('/\[(\d+|USER|TIME|RND|DATE)(::[^\]]*)?\]/i', function (array $found) use ($fields, $title, &$paths): string {
            $field   = $fields[(int) $found[1]] ?? null;
            $hasText = $field !== null && \in_array($field['type'], self::WITH_TEXT, true);

            if (!$hasText || isset($found[2])) {
                $this->notes->add('title_mask', $title, $found[0]);
            }

            if (!$hasText) {
                return '';
            }

            $paths[] = 'fields.' . $field['name'];

            return '{fields.' . $field['name'] . '}';
        }, $mask);
        $text = trim((string) preg_replace('/\s+/u', ' ', strip_tags($text)));

        if ($mode !== 2 || ($paths === [] && $text === '')) {
            $this->notes->add('title_none', $title);

            return ['title' => ['lock' => 'hidden', 'fill' => [['value' => $title]]]];
        }

        $fill = [['value' => $text]];

        // A record always has a title: that of the content type, when none of these fields has an answer.
        if ($paths !== []) {
            $filled = array_map(Condition::filled(...), \array_slice(array_values(array_unique($paths)), 0, 20));
            $fill   = [['value' => $text, 'when' => array_shift($filled)->or(...$filled)], ['value' => $title]];
        }

        return ['title' => ['lock' => 'hidden', 'fill' => $fill]];
    }
}

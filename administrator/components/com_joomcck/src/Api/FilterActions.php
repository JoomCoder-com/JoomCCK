<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Api;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldRegistry;
use JoomCoder\Component\Joomcck\Administrator\Filter\DraftSeal;
use JoomCoder\Component\Joomcck\Administrator\Filter\Filter;
use JoomCoder\Component\Joomcck\Administrator\Filter\FilterLayouts;
use JoomCoder\Component\Joomcck\Administrator\Filter\FilterList;
use JoomCoder\Component\Joomcck\Administrator\Filter\Filters;
use JoomCoder\Component\Joomcck\Administrator\Form\FormLayout;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Form\SettingsForm;
use JoomCoder\Component\Joomcck\Administrator\Settings\FilterSettings;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Arrangement;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** The sets of filters of an App, for the builder. */
final class FilterActions extends ArrangementActions
{
    /** @var array<int, FilterList> */
    private array $lists = [];

    /** Everything the builder needs to change a set. */
    public function get(array $input, User $user): array
    {
        $set    = $this->one($input);
        $app    = $this->structure()->app($set->subjectId);
        $inputs = $this->inputs($app, $set->blocks);

        return [
            'subject' => ['id' => $app->id, 'title' => $app->title],
            'apps'    => [['id' => $app->id, 'title' => $app->title, 'alias' => $app->alias]],
            // What one filter can be made for: the fields of one kind.
            'fields'  => array_values(array_map(static fn (Filter $filter) => [
                'name'  => substr($filter->path, 7),
                'label' => $filter->label,
                'kind'  => $filter->kind . '-' . $filter->type,
            ], array_filter($this->filters($app)->all(), static fn (Filter $filter) => $filter->fields !== []))),
        ] + $this->builder($set, $this->describe($app, $inputs, $set->blocks), $inputs);
    }

    /** The set checked and sealed: the website itself draws it, with its template, its language and its own files. */
    public function draw(array $input, User $user): array
    {
        $set  = $this->one($input);
        $read = $this->read($set->subjectId, (array) ($input['layout'] ?? []), true);

        return ['sealed' => (new DraftSeal(Factory::getApplication()))->seal(['app' => $set->subjectId, 'alias' => $set->alias, 'layout' => $read, 'params' => $set->params], (int) $user->id)];
    }

    /** What the builder has to know about one filter for several fields, once somebody asks for it. */
    public function combine(array $input, User $user): array
    {
        $app    = $this->structure()->app($this->subjectId($input));
        $path   = 'fields.' . implode(',', array_filter((array) ($input['fields'] ?? []), 'is_string'));
        $filter = $this->filters($app)->get($path);

        // Every one of them has to be there and of the same kind, or the filter would do less than it says.
        if (FilterList::names($path) === [] || $filter === null || array_diff(FilterList::names($path), array_column($filter->fields, 'name')) !== []) {
            throw new ApiError(422, Text::_('COM_JOOMCCK_ERROR_FILTER_FIELDS'));
        }

        return $this->describe($app, [$path => $filter->input()], [], [$path])[0];
    }

    /**
     * After a field got another name. Another type of the App can have a field with the old one: then both are there,
     * and only what is new has to be put in.
     */
    public function rename(int $typeId, string $from, string $to): void
    {
        foreach ($this->structure()->appsWith($typeId) as $appId) {
            $app = $this->structure()->app($appId);

            foreach ($app->typeIds as $other) {
                if (\in_array($from, array_column($this->structure()->fieldsOf($other), 'name'), true)) {
                    continue 2;
                }
            }

            foreach ($this->structure()->filterSetsOf($appId) as $set) {
                $layout = self::stored($set);

                foreach ($set->id > 0 ? FormLayout::pathsIn($layout) : [] as $path) {
                    $names = str_starts_with($path, 'fields.') ? explode(',', substr($path, 7)) : [];

                    if (\in_array($from, $names, true)) {
                        $layout = FormLayout::renamed($layout, $path, 'fields.' . implode(',', array_map(static fn (string $name) => $name === $from ? $to : $name, $names)));
                    }
                }

                if ($set->id > 0 && $layout !== self::stored($set)) {
                    $this->rewrite($set, $layout);
                }
            }
        }

        $this->structure()->reset();
    }

    /** @return array[] The sets of an App for a file */
    public function export(int $appId): array
    {
        $sets = array_filter($this->structure()->filterSetsOf($appId), static fn (Arrangement $set) => $set->id > 0);

        return array_values(array_map(fn (Arrangement $set) => $this->portable($set, ['category', 'tag']), $sets));
    }

    protected function kind(): string
    {
        return Arrangement::FILTERS;
    }

    protected function subjectId(array $input): int
    {
        return $this->structure()->app((int) ($input['appId'] ?? 0))?->id ?? throw new ApiError(404, Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'));
    }

    protected function questions(int $subjectId): array
    {
        return array_map(static fn (Filter $filter) => $filter->input(), $this->filters($this->structure()->app($subjectId))->all());
    }

    protected function paths(int $subjectId, array $inputs, array $blocks): array
    {
        $app    = $this->structure()->app($subjectId);
        $names  = array_unique(array_merge([], ...array_map(fn (int $typeId) => array_column($this->structure()->fieldsOf($typeId), 'name'), $app->typeIds)));
        $placed = FormLayout::placed($blocks);
        // A field that has no filter just now keeps its place; one nobody put in is only offered when it has one.
        $fields = array_filter(array_map(static fn (string $name) => 'fields.' . $name, $names), static fn (string $path) => isset($inputs[$path]) || \in_array($path, $placed, true));
        $made   = array_filter($placed, static fn (string $path) => ($asked = FilterList::names($path)) !== [] && array_diff($asked, $names) === []);

        return ['search', ...array_values($fields), ...array_values(array_unique($made)), 'category', 'tag', 'rating', 'sort'];
    }

    protected function read(int $subjectId, array $sent, bool $withKeys = false): array
    {
        $blocks = (array) ($sent['blocks'] ?? []);

        return $this->readWith($subjectId, $sent, $this->inputs($this->structure()->app($subjectId), $blocks), $withKeys);
    }

    protected function layout(int $subjectId): FormLayout
    {
        return $this->container->get(FilterLayouts::class)->of($this->structure()->app($subjectId));
    }

    protected function settings(Arrangement $one): SettingsForm
    {
        return new SettingsForm($this->container->get(FilterSettings::class)->form($one), self::values($one));
    }

    protected function start(): array
    {
        return [
            'blocks' => [['is' => 'input', 'path' => 'search']],
            // Nobody sees it on a list before somebody says where.
            'values' => ['params' => ['place' => 'own']],
        ];
    }

    protected function mainTitle(): string
    {
        return Text::_('COM_JOOMCCK_FILTER_MAIN');
    }

    protected function about(Arrangement $one): array
    {
        return ['place' => (string) $one->params->get('place', 'above')];
    }

    private function filters(AppDefinition $app): FilterList
    {
        return $this->lists[$app->id] ??= $this->container->get(Filters::class)->everything($app, Factory::getApplication()->getIdentity());
    }

    /**
     * What can be asked, with the filters for several fields that are in use.
     *
     * @return array<string, Input>
     */
    private function inputs(AppDefinition $app, array $blocks): array
    {
        $inputs = $this->questions($app->id);

        foreach (FormLayout::placed($blocks) as $path) {
            if (!isset($inputs[$path]) && ($filter = $this->filters($app)->get($path)) !== null) {
                $inputs[$path] = $filter->input();
            }
        }

        return $inputs;
    }

    /**
     * @param array<string, Input> $inputs
     * @param string[]|null        $paths  Only these
     *
     * @return array[] What the builder shows of each filter
     */
    private function describe(AppDefinition $app, array $inputs, array $blocks, ?array $paths = null): array
    {
        $registry = $this->container->get(FieldRegistry::class);
        $layout   = $this->layout($app->id);
        $fields   = [];

        foreach ($app->typeIds as $typeId) {
            $fields += array_column($this->structure()->fieldsOf($typeId), null, 'name');
        }

        $named = ['category' => Text::_('COM_JOOMCCK_FILTER_CATEGORY'), 'tag' => Text::_('COM_JOOMCCK_FILTER_TAG'), 'rating' => Text::_('COM_JOOMCCK_FILTER_RATING')];

        return array_map(function (string $path) use ($inputs, $fields, $registry, $layout, $named, $app): array {
            $names = str_starts_with($path, 'fields.') ? explode(',', substr($path, 7)) : [];
            $first = $fields[$names[0] ?? ''] ?? null;
            $kinds = array_unique(array_map(
                static fn (FieldDefinition $field) => $registry->get($field->fieldType)?->title() ?? $field->fieldType,
                array_values(array_intersect_key($fields, array_flip($names)))
            ));
            $label = implode(', ', array_map(static fn (string $name) => isset($fields[$name]) ? Text::_($fields[$name]->label) : $name, $names));

            return $this->question(
                $layout,
                $path,
                $inputs[$path] ?? null,
                $label ?: $named[$path] ?? $path,
                implode(', ', $kinds),
                $this->filters($app)->get($path)?->icon ?? ($first ? $registry->get($first->fieldType)?->icon() : null) ?? 'triangle-exclamation'
            );
        }, $paths ?? $this->paths($app->id, $inputs, $blocks));
    }
}

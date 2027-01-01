<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Api;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldRegistry;
use JoomCoder\Component\Joomcck\Administrator\Form\SettingsForm;
use JoomCoder\Component\Joomcck\Administrator\Layout\LayoutRenderer;
use JoomCoder\Component\Joomcck\Administrator\Packages\AppPackage;
use JoomCoder\Component\Joomcck\Administrator\Packages\PackageRegistry;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Category;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use JoomCoder\Component\Joomcck\Administrator\Theme\ThemeRegistry;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * An App as data (app.json): make one from an installed package or from a file, and write one out.
 * It holds settings only, never records and never code. Everything goes through the same forms and
 * checks as in the admin, so a file can do nothing its owner could not do by hand.
 */
final class BlueprintActions extends Actions
{
    /** The version of the format, in the key "joomcck" of the file. */
    private const FORMAT = 1;

    private const FIELD_FLAGS = ['required', 'state', 'show_list', 'show_record', 'searchable', 'filterable', 'sortable'];

    /** @var array<int, string>|null View level id => title */
    private ?array $levels = null;

    private ?StructureRepository $typed = null;

    /** @var string[] What the person should know about the new App */
    private array $notes = [];

    public function packages(array $input, User $user): array
    {
        return array_values(array_map(static fn (AppPackage $package) => [
            'name'        => $package->name(),
            'title'       => $package->title(),
            'description' => $package->description(),
            'icon'        => $package->icon(),
        ], $this->container->get(PackageRegistry::class)->all()));
    }

    public function create(array $input, User $user): array
    {
        $package = $this->container->get(PackageRegistry::class)->get((string) ($input['package'] ?? ''))
            ?? throw new ApiError(404, Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'));

        return $this->build($package->blueprint(), $package->name(), $user);
    }

    public function import(array $input, User $user): array
    {
        $blueprint = \is_array($input['blueprint'] ?? null) ? $input['blueprint'] : [];
        $package   = \is_string($blueprint['package'] ?? null) ? $blueprint['package'] : '';

        // The name only counts when that package is installed here.
        if ($package !== '' && $this->container->get(PackageRegistry::class)->get($package) === null) {
            $this->notes[] = Text::sprintf('COM_JOOMCCK_IMPORT_NO_PACKAGE', $package);
            $package       = '';
        }

        return $this->build($blueprint, $package, $user);
    }

    public function export(array $input, User $user): array
    {
        $app = $this->typed()->app((int) ($input['id'] ?? 0)) ?? throw new ApiError(404, Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'));

        $types = [];

        foreach ($app->typeIds as $typeId) {
            $type    = $this->typed()->type($typeId);
            $types[] = [
                'title'       => $type->title,
                'alias'       => $type->alias,
                'description' => $type->description,
                'params'      => $this->namedLevels(['categories_list' => $this->paths($app, $type->params)] + $type->params->toArray()),
                'fields'      => array_map(fn (FieldDefinition $field) => $this->namedLevels([
                    'type'        => $field->fieldType,
                    'name'        => $field->name,
                    'label'       => $field->label,
                    'description' => $field->description,
                    'required'    => (int) $field->required,
                    'state'       => $field->state,
                    'show_list'   => (int) $field->showList,
                    'show_record' => (int) $field->showRecord,
                    'searchable'  => (int) $field->searchable,
                    'filterable'  => (int) $field->filterable,
                    'sortable'    => (int) $field->sortable,
                    'access_view' => $field->accessView,
                    'access_submit' => $field->accessSubmit,
                    'access_edit' => $field->accessEdit,
                    'params'      => $field->params->toArray(),
                ]), $this->exportable($typeId)),
                'forms'       => (new FormActions($this->container))->export($typeId, $app->id),
            ];
        }

        return array_filter(['joomcck' => self::FORMAT, 'package' => $app->package]) + [
            'app'        => $this->namedLevels([
                'title'       => $app->title,
                'alias'       => $app->alias,
                'description' => $app->description,
                'access'      => $app->access,
                'params'      => $app->params->toArray(),
            ]),
            'types'      => $types,
            'categories' => $this->categories($app),
            'filters'    => (new FilterActions($this->container))->export($app->id),
        ] + array_filter(['theme' => (new ThemeActions($this->container))->exportFor($app)]);
    }

    /** Every text as somebody typed it, and not as the person reads it who makes the file. */
    private function typed(): StructureRepository
    {
        return $this->typed ??= $this->structure()->plain();
    }

    /** The categories below one of them, each with its own, and without what only exists on this site. */
    private function categories(AppDefinition $app, int $parentId = 0): array
    {
        $children = $this->typed()->categories($app->id)->children($parentId);
        $texts    = $this->typed()->categoryTexts(array_column($children, 'id'));

        return array_map(fn (Category $category) => $this->namedLevels([
            'title'       => $category->title,
            'alias'       => $category->alias,
            'description' => (string) $texts[$category->id]->description,
            'metadesc'    => (string) $texts[$category->id]->metadesc,
            'state'       => $category->state,
            'access'      => $category->access,
            'language'    => $category->language,
            'picture'     => (int) ($category->image !== ''),
            'params'      => ['types' => array_values(array_filter(array_map(
                fn (mixed $id) => $this->typed()->type((int) $id)?->alias,
                (array) $category->setting('types', [])
            )))] + $category->settings(),
            'children'    => $this->categories($app, $category->id),
        ]), $children);
    }

    /** @return string[] The categories a type names, as "news/tips"; those of other Apps are not in the file */
    private function paths(AppDefinition $app, Registry $type): array
    {
        $tree = $this->typed()->categories($app->id);
        $ids  = array_filter(array_map('intval', (array) $type->get('categories_list', [])), static fn (int $id) => $tree->get($id) !== null);

        return array_values(array_map($tree->path(...), $ids));
    }

    /**
     * A field without its type is left out: nobody could use it, and its old settings may hold keys and passwords.
     *
     * @return FieldDefinition[]
     */
    private function exportable(int $typeId): array
    {
        $registry = $this->container->get(FieldRegistry::class);

        return array_values(array_filter(
            $this->typed()->fieldsOf($typeId),
            static fn (FieldDefinition $field) => $registry->get($field->fieldType) !== null
        ));
    }

    private function build(array $blueprint, string $package, User $user): array
    {
        $types = array_filter((array) ($blueprint['types'] ?? []), 'is_array');

        if (($blueprint['joomcck'] ?? null) !== self::FORMAT || !\is_array($blueprint['app'] ?? null) || $types === []) {
            throw new ApiError(422, Text::_('COM_JOOMCCK_IMPORT_NOT_AN_APP'));
        }

        $this->demandFieldTypes($types);

        $notes   = $this->notes;
        $apps    = new AppActions($this->container);
        $created = $this->transaction(function () use ($blueprint, $types, $package, $user, $apps, $notes): array {
            $this->notes = $notes;
            $typeIds = array_map(fn (array $type) => $this->buildType($type, $user), array_values($types));
            $app     = $this->knownStyle($this->withTheme($this->ownLevels($blueprint['app']), $blueprint['theme'] ?? null, $user), $package);
            $created = $apps->write(['values' => ['types' => $typeIds] + $app + ['state' => 1]], $user, $package);
            $this->buildCategories($created['id'], array_filter((array) ($blueprint['categories'] ?? []), 'is_array'), $types, $typeIds, $user);

            foreach (array_filter((array) ($blueprint['filters'] ?? []), 'is_array') as $set) {
                $this->noteGroup((new FilterActions($this->container))->import($created['id'], $set, $user), $set);
            }

            return $created;
        });
        $apps->finish($created['id']);

        return $created + ['notes' => array_values(array_unique($this->notes))];
    }

    /**
     * @param array[] $categories
     * @param array[] $types      As they are in the file
     * @param int[]   $typeIds    The types made from them, in the same order
     */
    private function buildCategories(int $appId, array $categories, array $types, array $typeIds, User $user): void
    {
        $this->structure()->reset();
        $byAlias = [];

        foreach (array_values($types) as $position => $type) {
            if (\is_string($type['alias'] ?? null)) {
                $byAlias[$type['alias']] = $typeIds[$position];
            }
        }

        $made = (new CategoryActions($this->container))->build($appId, $this->knownLevels($categories), $byAlias, $user);

        // The types were made first, so what they say about categories comes now.
        foreach (array_values($types) as $position => $type) {
            $paths = \is_array($type['params'] ?? null) ? (array) ($type['params']['categories_list'] ?? []) : [];
            $ids   = array_values(array_intersect_key($made, array_flip(array_filter($paths, 'is_string'))));

            if ($ids !== []) {
                $params = new Registry($this->structure()->plain()->type($typeIds[$position])->params->toArray());
                $params->set('categories_list', $ids);
                $row = (object) ['id' => $typeIds[$position], 'params' => (string) $params];
                $this->db->updateObject('#__joomcck_types', $row, 'id');
            }
        }

        $this->structure()->reset();
    }

    /** @param array[] $categories @return array[] */
    private function knownLevels(array $categories): array
    {
        return array_map(function (array $category): array {
            if ((int) ($category['picture'] ?? 0) === 1) {
                $this->notes[] = Text::_('COM_JOOMCCK_IMPORT_CATEGORY_PICTURES');
            }

            $children = array_filter((array) ($category['children'] ?? []), 'is_array');

            return ['children' => $this->knownLevels($children)] + $this->ownLevels(array_diff_key($category, ['image' => 0]));
        }, $categories);
    }

    /** The theme somebody made in the editor comes with the App. One this site does not have is left out. */
    private function withTheme(array $app, mixed $sent, User $user): array
    {
        $theme = \is_array($app['params'] ?? null) ? ($app['params']['theme'] ?? '') : '';

        if (\is_array($sent) && $theme !== '' && $theme === ($sent['name'] ?? null)) {
            $app['params']['theme'] = (new ThemeActions($this->container))->importFor($sent, $user);
        } elseif ($theme !== '' && !(\is_string($theme) && $this->container->get(ThemeRegistry::class)->get($theme))) {
            $this->notes[] = Text::sprintf('COM_JOOMCCK_IMPORT_UNKNOWN_THEME', \is_string($theme) ? $theme : '?');
            unset($app['params']['theme']);
        }

        return $app;
    }

    /** A list style of a template or package this site does not have is replaced by the standard one. */
    private function knownStyle(array $app, string $package): array
    {
        $app['params'] = \is_array($app['params'] ?? null) ? $app['params'] : [];
        $preview       = new AppDefinition(0, '', '', '', 1, 1, new Registry(), [], $package);

        foreach (['list_layout' => 'list', 'category_layout' => 'categories'] as $setting => $kind) {
            $style = $app['params'][$setting] ?? null;
            $known = $this->container->get(LayoutRenderer::class)->styles($preview, $kind) + ($kind === 'categories' ? ['none' => []] : []);

            if ($style !== null && !(\is_string($style) && isset($known[$style]))) {
                $this->notes[] = Text::sprintf('COM_JOOMCCK_IMPORT_UNKNOWN_STYLE', \is_string($style) ? $style : '?');
                unset($app['params'][$setting]);
            }
        }

        return $app;
    }

    private function buildType(array $type, User $user): int
    {
        $params = $this->ownLevels(array_diff_key(\is_array($type['params'] ?? null) ? $type['params'] : [], ['categories_list' => 0]), \is_string($type['title'] ?? null) ? $type['title'] : '');
        $typeId = (new TypeActions($this->container))->save([
            'values' => ['state' => $params['state'] ?? 1, 'params' => array_diff_key($params, ['state' => 0])] + $type,
        ], $user)['id'];

        foreach (array_filter((array) ($type['fields'] ?? []), 'is_array') as $field) {
            // What a file leaves out gets the form's own default, also the switches.
            $values = $this->ownLevels($field) + ['params' => []];

            foreach (self::FIELD_FLAGS as $flag) {
                $values[$flag] = (string) (int) ($values[$flag] ?? \in_array($flag, ['state', 'show_list', 'show_record'], true));
            }

            (new FieldActions($this->container))->save([
                'typeId' => $typeId,
                'type'   => $field['type'],
                'values' => $values,
            ], $user);
        }

        foreach (array_filter((array) ($type['forms'] ?? []), 'is_array') as $form) {
            $this->noteGroup((new FormActions($this->container))->import($typeId, $form, $user), $form);
        }

        return $typeId;
    }

    /** @param string|null $group One this site does not have @param array $for The form or set of filters that names it */
    private function noteGroup(?string $group, array $for): void
    {
        if ($group !== null) {
            $this->notes[] = Text::sprintf('COM_JOOMCCK_IMPORT_UNKNOWN_GROUP', $group, \is_string($for['title'] ?? null) ? $for['title'] : '');
        }
    }

    /** Say everything that is missing at once, before anything is made. */
    private function demandFieldTypes(array $types): void
    {
        $registry = $this->container->get(FieldRegistry::class);
        $missing  = [];

        foreach ($types as $type) {
            foreach ((array) ($type['fields'] ?? []) as $field) {
                $name = \is_array($field) && \is_string($field['type'] ?? null) ? $field['type'] : '?';

                if ($registry->get($name) === null) {
                    $missing[$name] = $name;
                }
            }
        }

        if ($missing !== []) {
            throw new ApiError(422, Text::sprintf('COM_JOOMCCK_IMPORT_MISSING_FIELDS', implode(', ', $missing)));
        }
    }

    /** Level numbers differ from site to site, so a file holds their titles. */
    private function namedLevels(array $data): array
    {
        foreach ($data as $name => $value) {
            if ($name === 'params' && \is_array($value)) {
                $data[$name] = $this->namedLevels($value);
            } elseif (is_numeric($value) && SettingsForm::isLevelName((string) $name)) {
                $data[$name] = $this->levels()[(int) $value] ?? '?';
            }
        }

        return $data;
    }

    /**
     * The other way round. What has a level this site does not know stays unpublished until someone looks at it.
     *
     * @param string $title What people know it by, for its settings
     */
    private function ownLevels(array $data, string $title = ''): array
    {
        $title = \is_string($data['label'] ?? null) ? $data['label'] : (\is_string($data['title'] ?? null) ? $data['title'] : $title);

        foreach ($data as $name => $value) {
            if ($name === 'params' && \is_array($value)) {
                $data[$name] = $this->ownLevels($value, $title);

                // Said about its settings, meant for all of it.
                if (($data[$name]['state'] ?? null) === 0) {
                    unset($data[$name]['state']);
                    $data['state'] = 0;
                }
            } elseif ($value !== '' && $value !== null && SettingsForm::isLevelName((string) $name)) {
                $id = array_search($value, $this->levels(), true);

                if ($id === false) {
                    $this->notes[] = Text::sprintf('COM_JOOMCCK_IMPORT_UNKNOWN_LEVEL', \is_scalar($value) ? (string) $value : '?', $title ?: $name);
                    unset($data[$name]);
                    $data['state'] = 0;
                } else {
                    $data[$name] = (string) $id;
                }
            }
        }

        return $data;
    }

    /** @return array<int, string> */
    private function levels(): array
    {
        if ($this->levels === null) {
            $query = $this->db->createQuery()
                ->select($this->db->quoteName(['id', 'title']))
                ->from($this->db->quoteName('#__viewlevels'))
                ->order($this->db->quoteName('id'));
            $this->levels = [0 => 'Nobody', -1 => 'Author'] + array_map('strval', $this->db->setQuery($query)->loadAssocList('id', 'title') ?: []);
        }

        return $this->levels;
    }
}

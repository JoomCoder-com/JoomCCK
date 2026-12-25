<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Api;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldRegistry;
use JoomCoder\Component\Joomcck\Administrator\Layout\LayoutRenderer;
use JoomCoder\Component\Joomcck\Administrator\Packages\AppPackage;
use JoomCoder\Component\Joomcck\Administrator\Packages\PackageRegistry;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Sql;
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

    private const LEVELS = ['access', 'access_view', 'access_submit', 'access_edit', 'submit_access', 'default_access'];

    /** @var array<int, string>|null View level id => title */
    private ?array $levels = null;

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
        $app = $this->structure()->app((int) ($input['id'] ?? 0)) ?? throw new ApiError(404, Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'));

        $types = [];

        foreach ($app->typeIds as $typeId) {
            $type    = $this->structure()->type($typeId);
            $types[] = [
                'title'       => $type->title,
                'alias'       => $type->alias,
                'description' => $type->description,
                'params'      => $this->namedLevels($type->params->toArray()),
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
            ];
        }

        return array_filter(['joomcck' => self::FORMAT, 'package' => $app->package]) + [
            'app'   => $this->namedLevels([
                'title'       => $app->title,
                'alias'       => $app->alias,
                'description' => $app->description,
                'access'      => $app->access,
                'params'      => $app->params->toArray(),
            ]),
            'types' => $types,
        ];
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
            $this->structure()->fieldsOf($typeId),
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
            $app     = $this->knownStyle($this->ownLevels($blueprint['app']), $package);

            return $apps->write(['values' => ['types' => $typeIds] + $app + ['state' => 1]], $user, $package);
        });
        $apps->finish($created['id']);

        return $created + ['notes' => array_values(array_unique($this->notes))];
    }

    /** A list style of a template or package this site does not have is replaced by the standard one. */
    private function knownStyle(array $app, string $package): array
    {
        $app['params'] = \is_array($app['params'] ?? null) ? $app['params'] : [];
        $style         = $app['params']['list_layout'] ?? null;
        $styles        = $this->container->get(LayoutRenderer::class)
            ->styles(new AppDefinition(0, '', '', '', 1, 1, new Registry(), [], $package));

        if ($style !== null && !(\is_string($style) && isset($styles[$style]))) {
            $this->notes[] = Text::sprintf('COM_JOOMCCK_IMPORT_UNKNOWN_STYLE', \is_string($style) ? $style : '?');
            unset($app['params']['list_layout']);
        }

        return $app;
    }

    private function buildType(array $type, User $user): int
    {
        $params = $this->ownLevels(\is_array($type['params'] ?? null) ? $type['params'] : []);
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

        return $typeId;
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
        foreach (self::LEVELS as $name) {
            if (isset($data[$name])) {
                $data[$name] = $this->levels()[(int) $data[$name]] ?? '';
            }
        }

        return $data;
    }

    /** The other way round. What has a level this site does not know stays unpublished until someone looks at it. */
    private function ownLevels(array $data): array
    {
        foreach (self::LEVELS as $name) {
            if (!isset($data[$name])) {
                continue;
            }

            $id = array_search($data[$name], $this->levels(), true);

            if ($id === false) {
                $this->notes[] = Text::sprintf(
                    'COM_JOOMCCK_IMPORT_UNKNOWN_LEVEL',
                    \is_scalar($data[$name]) ? (string) $data[$name] : '?',
                    \is_string($data['label'] ?? null) ? $data['label'] : (\is_string($data['title'] ?? null) ? $data['title'] : $name)
                );
                unset($data[$name]);
                $data['state'] = 0;
            } else {
                $data[$name] = (string) $id;
            }
        }

        return $data;
    }

    /** @return array<int, string> */
    private function levels(): array
    {
        if ($this->levels === null) {
            $query = Sql::query($this->db)
                ->select($this->db->quoteName(['id', 'title']))
                ->from($this->db->quoteName('#__viewlevels'))
                ->order($this->db->quoteName('id'));
            $this->levels = [0 => 'Nobody'] + array_map('strval', $this->db->setQuery($query)->loadAssocList('id', 'title') ?: []);
        }

        return $this->levels;
    }
}

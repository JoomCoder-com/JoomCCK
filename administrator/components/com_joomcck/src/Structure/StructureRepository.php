<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Structure;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** Reads Apps, content types and fields. Each one is read once per request. */
final class StructureRepository
{
    /** @var array<int, AppDefinition|null> */
    private array $apps = [];

    /** @var array<int, TypeDefinition|null> */
    private array $types = [];

    /** @var array<int, FieldDefinition[]> */
    private array $fields = [];

    /** @var array<string, array<int, Arrangement[]>> By kind and subject */
    private array $arrangements = [];

    /** @var array<int, CategoryTree> */
    private array $trees = [];

    /** @var int[]|null */
    private ?array $appIds = null;

    /** The language everything was read in */
    private string $language = '';

    /** @param bool $isPlain With every text as it was typed */
    public function __construct(private readonly DatabaseInterface $db, private readonly bool $isPlain = false)
    {
    }

    /**
     * The same with every text as it was typed, for a file or a change. This one has them as who reads the page gets
     * them: in their language, and what a language text says instead of its name.
     */
    public function plain(): self
    {
        return new self($this->db, true);
    }

    public function app(int $id): ?AppDefinition
    {
        $this->listen();

        if (!\array_key_exists($id, $this->apps)) {
            $row = $this->said($this->row('#__joomcck_apps', $id));

            $this->apps[$id] = $row === null ? null : new AppDefinition(
                (int) $row->id,
                (string) $row->title,
                (string) $row->alias,
                (string) $row->description,
                (int) $row->state,
                (int) $row->access,
                new Registry($row->params),
                $this->typeIds($id),
                (string) $row->package
            );
        }

        return $this->apps[$id];
    }

    /** @return int[] All Apps, whatever their state is */
    public function appIds(): array
    {
        return $this->appIds ??= array_map('intval', $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName('id'))
                ->from($this->db->quoteName('#__joomcck_apps'))
                ->order($this->db->quoteName('title'))
        )->loadColumn() ?: []);
    }

    /** @return int[] The Apps that use a content type */
    public function appsWith(int $typeId): array
    {
        return array_map('intval', $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName('app_id'))
                ->from($this->db->quoteName('#__joomcck_app_types'))
                ->where($this->db->quoteName('type_id') . ' = :id')
                ->order($this->db->quoteName('app_id'))
                ->bind(':id', $typeId, ParameterType::INTEGER)
        )->loadColumn() ?: []);
    }

    public function type(int $id): ?TypeDefinition
    {
        $this->listen();

        if (!\array_key_exists($id, $this->types)) {
            $row = $this->said($this->row('#__joomcck_types', $id));

            $this->types[$id] = $row === null ? null : new TypeDefinition(
                (int) $row->id,
                (string) $row->title,
                (string) $row->alias,
                (string) $row->description,
                (int) $row->state,
                new Registry($row->params)
            );
        }

        return $this->types[$id];
    }

    /** @return TypeDefinition[] The published types of an App, in its order. */
    public function typesOf(AppDefinition $app): array
    {
        $types = array_filter(array_map(fn (int $id) => $this->type($id), $app->typeIds));

        return array_values(array_filter($types, static fn (TypeDefinition $type) => $type->state === 1));
    }

    /** @return FieldDefinition[] Every field of a type, also the unpublished ones. */
    public function fieldsOf(int $typeId): array
    {
        $this->listen();

        if (!isset($this->fields[$typeId])) {
            $query = $this->db->createQuery()
                ->select('*')
                ->from($this->db->quoteName('#__joomcck_fields'))
                ->where($this->db->quoteName('type_id') . ' = :type')
                ->order($this->db->quoteName('ordering') . ', ' . $this->db->quoteName('id'))
                ->bind(':type', $typeId, ParameterType::INTEGER);

            $this->fields[$typeId] = array_map(
                static fn (object $row) => new FieldDefinition(
                    (int) $row->id,
                    (int) $row->type_id,
                    (string) $row->name,
                    (string) $row->label,
                    (string) $row->description,
                    (string) $row->field_type,
                    (int) $row->state,
                    (bool) $row->required,
                    (bool) $row->show_list,
                    (bool) $row->show_record,
                    (bool) $row->searchable,
                    (bool) $row->filterable,
                    (bool) $row->sortable,
                    (int) $row->access_view,
                    (int) $row->access_submit,
                    (int) $row->access_edit,
                    new Registry($row->params)
                ),
                array_map($this->said(...), $this->db->setQuery($query)->loadObjectList() ?: [])
            );
        }

        return $this->fields[$typeId];
    }

    public function field(int $id): ?FieldDefinition
    {
        $query = $this->db->createQuery()
            ->select($this->db->quoteName('type_id'))
            ->from($this->db->quoteName('#__joomcck_fields'))
            ->where($this->db->quoteName('id') . ' = ' . $id);

        foreach ($this->fieldsOf((int) $this->db->setQuery($query)->loadResult()) as $field) {
            if ($field->id === $id) {
                return $field;
            }
        }

        return null;
    }

    /** @return Arrangement[] The forms of a type in their order, also those that are off; the main form comes first */
    public function formsOf(int $typeId): array
    {
        return $this->arrangements(Arrangement::FORM, $typeId);
    }

    public function form(int $typeId, string $alias): ?Arrangement
    {
        return $this->arrangement(Arrangement::FORM, $typeId, $alias);
    }

    /** @return Arrangement[] The same for the sets of filters of an App */
    public function filterSetsOf(int $appId): array
    {
        return $this->arrangements(Arrangement::FILTERS, $appId);
    }

    public function filterSet(int $appId, string $alias): ?Arrangement
    {
        return $this->arrangement(Arrangement::FILTERS, $appId, $alias);
    }

    /** @return Arrangement[] The main one first, also when nobody has changed it */
    public function arrangements(string $kind, int $subjectId): array
    {
        if (!isset($this->arrangements[$kind][$subjectId])) {
            $query = $this->db->createQuery()
                ->select('*')
                ->from($this->db->quoteName('#__joomcck_arrangements'))
                ->where($this->db->quoteName('kind') . ' = :kind')
                ->where($this->db->quoteName('subject_id') . ' = :subject')
                ->order($this->db->quoteName('ordering') . ', ' . $this->db->quoteName('id'))
                ->bind(':kind', $kind)
                ->bind(':subject', $subjectId, ParameterType::INTEGER);
            $found = [Arrangement::MAIN => Arrangement::blank($kind, $subjectId)];

            foreach ($this->db->setQuery($query)->loadObjectList() ?: [] as $row) {
                $layout             = (array) json_decode((string) $row->layout, true);
                $found[$row->alias] = new Arrangement(
                    (int) $row->id,
                    $kind,
                    $subjectId,
                    (string) $row->title,
                    (string) $row->alias,
                    (int) $row->state,
                    (array) ($layout['blocks'] ?? []),
                    (array) ($layout['inputs'] ?? []),
                    (array) ($layout['unused'] ?? []),
                    new Registry($row->params)
                );
            }

            $this->arrangements[$kind][$subjectId] = array_values($found);
        }

        return $this->arrangements[$kind][$subjectId];
    }

    public function arrangement(string $kind, int $subjectId, string $alias): ?Arrangement
    {
        foreach ($this->arrangements($kind, $subjectId) as $one) {
            if ($one->alias === $alias) {
                return $one;
            }
        }

        return null;
    }

    /** Every category of an App, also the unpublished ones. */
    public function categories(int $appId): CategoryTree
    {
        $this->listen();

        if (!isset($this->trees[$appId])) {
            $query = $this->db->createQuery()
                ->select($this->db->quoteName(['id', 'app_id', 'parent_id', 'title', 'alias', 'state', 'access', 'language', 'image', 'params']))
                ->from($this->db->quoteName('#__joomcck_categories'))
                ->where($this->db->quoteName('app_id') . ' = :app')
                ->order($this->db->quoteName('ordering') . ', ' . $this->db->quoteName('id'))
                ->bind(':app', $appId, ParameterType::INTEGER);

            $this->trees[$appId] = new CategoryTree(array_map(static fn (object $row) => new Category(
                (int) $row->id,
                (int) $row->app_id,
                (int) $row->parent_id,
                (string) $row->title,
                (string) $row->alias,
                (int) $row->state,
                (int) $row->access,
                (string) $row->language,
                (string) $row->image,
                (string) $row->params
            ), array_map($this->said(...), $this->db->setQuery($query)->loadObjectList() ?: [])));
        }

        return $this->trees[$appId];
    }

    /** A category when only its number is known. */
    public function category(int $id): ?Category
    {
        $this->listen();

        foreach ($this->trees as $tree) {
            if (($category = $tree->get($id)) !== null) {
                return $category;
            }
        }

        $row = $id > 0 ? $this->row('#__joomcck_categories', $id) : null;

        return $row === null ? null : $this->categories((int) $row->app_id)->get($id);
    }

    /**
     * What a page about categories needs in addition.
     *
     * @param int[] $ids
     *
     * @return array<int, object> Id => row with "description" and "metadesc"
     */
    public function categoryTexts(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return array_map($this->said(...), $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName(['id', 'description', 'metadesc', 'params']))
                ->from($this->db->quoteName('#__joomcck_categories'))
                ->where($this->db->quoteName('id') . ' IN (' . implode(',', array_map('intval', $ids)) . ')')
        )->loadObjectList('id') ?: []);
    }

    /** Forget what was read, after the structure changed. */
    public function reset(): void
    {
        $this->apps = $this->types = $this->fields = $this->arrangements = $this->trees = [];
        $this->appIds = null;
    }

    /** What was read before the language of the page changed says the wrong thing. */
    private function listen(): void
    {
        $language = $this->isPlain ? '' : Translations::reader();

        if ($language !== $this->language) {
            $this->reset();
            $this->language = $language;
        }
    }

    /** A row as who reads it now gets it. */
    private function said(?object $row): ?object
    {
        if ($row === null || $this->isPlain) {
            return $row;
        }

        // An App can have thousands of categories, and most say nothing in other languages.
        if (str_contains((string) $row->params, '"' . Translations::KEY . '"')) {
            $params      = (array) json_decode((string) $row->params, true);
            $row         = (object) Translations::of(['params' => $params, Translations::KEY => $params[Translations::KEY] ?? []] + get_object_vars($row));
            $row->params = json_encode($row->params, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }

        foreach (['title', 'label', 'description', 'metadesc'] as $name) {
            if (isset($row->$name)) {
                $row->$name = Translations::words($row->$name);
            }
        }

        return $row;
    }

    /** @return int[] */
    private function typeIds(int $appId): array
    {
        $query = $this->db->createQuery()
            ->select($this->db->quoteName('type_id'))
            ->from($this->db->quoteName('#__joomcck_app_types'))
            ->where($this->db->quoteName('app_id') . ' = :app')
            ->order($this->db->quoteName('ordering'))
            ->bind(':app', $appId, ParameterType::INTEGER);

        return array_map('intval', $this->db->setQuery($query)->loadColumn() ?: []);
    }

    private function row(string $table, int $id): ?object
    {
        $query = $this->db->createQuery()
            ->select('*')
            ->from($this->db->quoteName($table))
            ->where($this->db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);

        return $this->db->setQuery($query)->loadObject() ?: null;
    }
}

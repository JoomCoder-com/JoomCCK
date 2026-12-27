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

    /** @var array<int, FormDefinition[]> */
    private array $forms = [];

    /** @var array<int, CategoryTree> */
    private array $trees = [];

    /** @var int[]|null */
    private ?array $appIds = null;

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function app(int $id): ?AppDefinition
    {
        if (!\array_key_exists($id, $this->apps)) {
            $row = $this->row('#__joomcck_apps', $id);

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
        if (!\array_key_exists($id, $this->types)) {
            $row = $this->row('#__joomcck_types', $id);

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
                $this->db->setQuery($query)->loadObjectList() ?: []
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

    /** @return FormDefinition[] The forms of a type in their order, also those that are off; the main form comes first */
    public function formsOf(int $typeId): array
    {
        if (!isset($this->forms[$typeId])) {
            $query = $this->db->createQuery()
                ->select('*')
                ->from($this->db->quoteName('#__joomcck_forms'))
                ->where($this->db->quoteName('type_id') . ' = :type')
                ->order($this->db->quoteName('ordering') . ', ' . $this->db->quoteName('id'))
                ->bind(':type', $typeId, ParameterType::INTEGER);
            $forms = [FormDefinition::MAIN => FormDefinition::main($typeId)];

            foreach ($this->db->setQuery($query)->loadObjectList() ?: [] as $row) {
                $layout = (array) json_decode((string) $row->layout, true);
                $forms[$row->alias] = new FormDefinition(
                    (int) $row->id,
                    (int) $row->type_id,
                    (string) $row->title,
                    (string) $row->alias,
                    (int) $row->state,
                    (array) ($layout['blocks'] ?? []),
                    (array) ($layout['inputs'] ?? []),
                    (array) ($layout['unused'] ?? []),
                    new Registry($row->params)
                );
            }

            $this->forms[$typeId] = array_values($forms);
        }

        return $this->forms[$typeId];
    }

    public function form(int $typeId, string $alias): ?FormDefinition
    {
        foreach ($this->formsOf($typeId) as $form) {
            if ($form->alias === $alias) {
                return $form;
            }
        }

        return null;
    }

    /** Every category of an App, also the unpublished ones. */
    public function categories(int $appId): CategoryTree
    {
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
            ), $this->db->setQuery($query)->loadObjectList() ?: []));
        }

        return $this->trees[$appId];
    }

    /** A category when only its number is known. */
    public function category(int $id): ?Category
    {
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

        return $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName(['id', 'description', 'metadesc']))
                ->from($this->db->quoteName('#__joomcck_categories'))
                ->where($this->db->quoteName('id') . ' IN (' . implode(',', array_map('intval', $ids)) . ')')
        )->loadObjectList('id') ?: [];
    }

    /** Forget what was read, after the structure changed. */
    public function reset(): void
    {
        $this->apps = $this->types = $this->fields = $this->forms = $this->trees = [];
        $this->appIds = null;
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

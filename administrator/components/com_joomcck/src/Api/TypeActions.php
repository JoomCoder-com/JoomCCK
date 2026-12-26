<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Api;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldRegistry;
use JoomCoder\Component\Joomcck\Administrator\Record\Ratings;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Form\Form;
use Joomla\CMS\User\User;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

final class TypeActions extends Actions
{
    public function list(array $input, User $user): array
    {
        $db    = $this->db;
        $count = '(SELECT COUNT(*) FROM ' . $db->quoteName('#__joomcck_fields', 'f')
            . ' WHERE ' . $db->quoteName('f.type_id') . ' = ' . $db->quoteName('t.id') . ')';
        $query = $db->createQuery()
            ->select($db->quoteName(['t.id', 't.title', 't.alias', 't.state']))
            ->select($count . ' AS ' . $db->quoteName('fields'))
            ->from($db->quoteName('#__joomcck_types', 't'))
            ->order($db->quoteName('t.title'));

        return array_map(static fn (object $row) => [
            'id'     => (int) $row->id,
            'title'  => $row->title,
            'alias'  => $row->alias,
            'state'  => (int) $row->state,
            'fields' => (int) $row->fields,
        ], $db->setQuery($query)->loadObjectList() ?: []);
    }

    public function get(array $input, User $user): array
    {
        $id   = (int) ($input['id'] ?? 0);
        $row  = $this->row('Type', $id);
        $data = $id > 0 ? ['params' => (new Registry($row->params))->toArray()] + $this->columns($row) : [];

        $registry = $this->container->get(FieldRegistry::class);

        return [
            'id'     => $id,
            'title'  => (string) $row->title,
            'form'   => $this->schema($this->typeForm($id), $data),
            'fields' => $id > 0 ? array_map(static fn (FieldDefinition $field) => [
                'id'       => $field->id,
                'label'    => $field->label,
                'name'     => $field->name,
                'type'     => $field->fieldType,
                'typeName' => $registry->get($field->fieldType)?->title() ?? $field->fieldType,
                'icon'     => $registry->get($field->fieldType)?->icon() ?? 'triangle-exclamation',
                'missing'  => $registry->get($field->fieldType) === null,
                'state'    => $field->state,
                'required' => $field->required,
            ], $this->structure()->fieldsOf($id)) : [],
        ];
    }

    public function save(array $input, User $user): array
    {
        $id   = (int) ($input['id'] ?? 0);
        $row  = $this->row('Type', $id);
        $data = $this->validated($this->typeForm($id), (array) ($input['values'] ?? []));

        $this->guardLevels($id > 0 ? (new Registry($row->params))->toArray() : [], $data['params'] ?? [], $user);
        $data['alias'] = $this->alias('#__joomcck_types', (string) ($data['alias'] ?? $row->alias), $data['title'], $id);

        $before = new Registry($row->params);
        $saved  = $this->store($row, $data, $user);
        $this->container->get(Ratings::class)->settingsChanged($id, $before, $this->structure()->type($saved)->params);

        return ['id' => $saved];
    }

    /** The settings of a type, with the categories of the Apps it is in. */
    private function typeForm(int $id): Form
    {
        $form = $this->form('type');
        $list = $form->getFieldXml('categories_list', 'params');
        $apps = array_map('intval', $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName('app_id'))
                ->from($this->db->quoteName('#__joomcck_app_types'))
                ->where($this->db->quoteName('type_id') . ' = ' . $id)
                ->order($this->db->quoteName('app_id'))
        )->loadColumn() ?: []);

        foreach ($apps as $appId) {
            $tree = $this->structure()->categories($appId);
            $name = \count($apps) > 1 ? $this->structure()->app($appId)?->title . ': ' : '';

            foreach ($tree->all() as $categoryId => $category) {
                $this->addOption($list, (string) $categoryId, $name . str_repeat('- ', $tree->level($categoryId)) . $category->title);
            }
        }

        return $form;
    }
}

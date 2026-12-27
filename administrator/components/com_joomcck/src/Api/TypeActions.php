<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Api;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldRegistry;
use JoomCoder\Component\Joomcck\Administrator\Form\SettingsForm;
use JoomCoder\Component\Joomcck\Administrator\Record\Ratings;
use JoomCoder\Component\Joomcck\Administrator\Settings\TypeSettings;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Table\Table;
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
        $registry = $this->container->get(FieldRegistry::class);

        return [
            'id'     => $id,
            'title'  => (string) $row->title,
            'form'   => $this->settings($id, $row),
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
            'forms'  => $id > 0 ? (new FormActions($this->container))->rows($id) : [],
        ];
    }

    public function save(array $input, User $user): array
    {
        $id   = (int) ($input['id'] ?? 0);
        $row  = $this->row('Type', $id);
        $data = $this->checked($this->settings($id, $row), (array) ($input['values'] ?? []), $user, $id === 0);

        $data['alias'] = $this->alias('#__joomcck_types', (string) ($data['alias'] ?? $row->alias), $data['title'], $id);

        $before = new Registry($row->params);
        $saved  = $this->store($row, $data, $user);
        $this->container->get(Ratings::class)->settingsChanged($id, $before, $this->structure()->type($saved)->params);

        return ['id' => $saved];
    }

    private function settings(int $id, Table $row): SettingsForm
    {
        $stored = $id > 0 ? ['params' => (new Registry($row->params))->toArray()] + $this->columns($row) : [];

        return new SettingsForm($this->container->get(TypeSettings::class)->form($id), $stored);
    }
}

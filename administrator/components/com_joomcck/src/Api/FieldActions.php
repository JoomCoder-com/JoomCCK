<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Api;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldRegistry;
use JoomCoder\Component\Joomcck\Administrator\Fields\FieldType;
use JoomCoder\Component\Joomcck\Administrator\Form\SettingsForm;
use JoomCoder\Component\Joomcck\Administrator\Settings\FieldSettings;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Names;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Table;
use Joomla\CMS\User\User;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

final class FieldActions extends Actions
{
    public function types(array $input, User $user): array
    {
        return array_values(array_map(static fn (FieldType $field) => [
            'type'  => $field->type(),
            'title' => $field->title(),
            'icon'  => $field->icon(),
        ], $this->container->get(FieldRegistry::class)->all()));
    }

    public function get(array $input, User $user): array
    {
        $id   = (int) ($input['id'] ?? 0);
        $row  = $this->row('Field', $id);
        $type = $id > 0 ? (string) $row->field_type : (string) ($input['type'] ?? '');

        return [
            'id'       => $id,
            'type'     => $type,
            'typeName' => $this->plugin($type)->title(),
            'form'     => $this->settings($type, $id, $row),
        ];
    }

    public function save(array $input, User $user): array
    {
        $id     = (int) ($input['id'] ?? 0);
        $row    = $this->row('Field', $id);
        $typeId = $id > 0 ? (int) $row->type_id : (int) ($input['typeId'] ?? 0);
        $type   = $id > 0 ? (string) $row->field_type : (string) ($input['type'] ?? '');

        if ($this->structure()->type($typeId) === null) {
            throw new ApiError(404, Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'));
        }

        $data         = $this->checked($this->settings($type, $id, $row), (array) ($input['values'] ?? []), $user, $id === 0);
        $data['name'] = $this->name($typeId, $id, (string) ($data['name'] ?? $row->name), $data['label']);

        if (isset($data['params'])) {
            $data['params'] = $this->plugin($type)->complete($data['params']);
        }

        if ($id === 0) {
            $data += [
                'params'     => [],
                'type_id'    => $typeId,
                'field_type' => $type,
                'ordering'   => \count($this->structure()->fieldsOf($typeId)) + 1,
            ];
        }

        $before = (string) $row->name;

        return $this->transaction(function () use ($row, $data, $user, $id, $typeId, $before): array {
            $saved = $this->store($row, $data, $user);

            // The forms of the type know a field by its name.
            if ($id > 0 && $before !== $data['name']) {
                (new FormActions($this->container))->rename($typeId, 'fields.' . $before, 'fields.' . $data['name']);
                (new FilterActions($this->container))->rename($typeId, $before, $data['name']);
            }

            return ['id' => $saved];
        });
    }

    public function order(array $input, User $user): array
    {
        $typeId = (int) ($input['typeId'] ?? 0);
        $wanted = array_map('intval', array_filter((array) ($input['ids'] ?? []), 'is_scalar'));
        $known  = array_map(static fn (FieldDefinition $field) => $field->id, $this->structure()->fieldsOf($typeId));

        if ($known === [] || array_diff($known, $wanted) !== [] || \count($wanted) !== \count($known)) {
            throw new ApiError(409, Text::_('COM_JOOMCCK_ERROR_ORDER_CHANGED'));
        }

        foreach ($wanted as $ordering => $id) {
            $this->db->setQuery(
                $this->db->createQuery()
                    ->update($this->db->quoteName('#__joomcck_fields'))
                    ->set($this->db->quoteName('ordering') . ' = ' . ($ordering + 1))
                    ->where($this->db->quoteName('id') . ' = ' . $id)
            )->execute();
        }

        $this->structure()->reset();

        return ['ids' => $wanted];
    }

    private function plugin(string $type): FieldType
    {
        return $this->container->get(FieldRegistry::class)->get($type)
            ?? throw new ApiError(404, Text::_('COM_JOOMCCK_ERROR_FIELD_TYPE'));
    }

    private function settings(string $type, int $id, Table $row): SettingsForm
    {
        $stored = $id > 0 ? ['params' => (new Registry($row->params))->toArray()] + $this->columns($row) : [];

        return new SettingsForm($this->container->get(FieldSettings::class)->form($this->plugin($type)), $stored);
    }

    /** The name used in layouts and URLs: lower case letters, digits and "_", unique in the type. */
    private function name(int $typeId, int $id, string $wanted, string $label): string
    {
        $taken = array_map(
            static fn (FieldDefinition $field) => $field->name,
            array_filter($this->structure()->fieldsOf($typeId), static fn (FieldDefinition $field) => $field->id !== $id)
        );

        return Names::field($wanted, $label, $taken);
    }
}

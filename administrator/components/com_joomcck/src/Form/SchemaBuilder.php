<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Form;

use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * Describes a Joomla form as plain data, so the Vue app can draw it. The XML stays the only source of
 * a setting. A field type Vue does not know is sent as the HTML Joomla makes for it.
 */
final class SchemaBuilder
{
    private const NATIVE = ['text', 'textarea', 'number', 'email', 'url', 'hidden'];

    /** @return array<int, array{name: string, label: string, fields: array}> */
    public function describe(Form $form): array
    {
        $sets = [];

        foreach ($form->getFieldsets() as $set) {
            $fields = array_values(array_map(fn (FormField $field) => $this->field($field), $form->getFieldset($set->name)));

            if ($fields !== []) {
                $sets[] = ['name' => $set->name, 'label' => Text::_($set->label), 'fields' => $fields];
            }
        }

        return $sets;
    }

    private function field(FormField $field): array
    {
        $type = strtolower((string) $field->type);
        $text = [
            'path'        => ($field->group ? $field->group . '.' : '') . $field->fieldname,
            'label'       => Text::_((string) $field->getAttribute('label')),
            'description' => Text::_((string) $field->getAttribute('description')),
            'required'    => (bool) $field->required,
            'multiple'    => (bool) $field->multiple,
            'value'       => $field->value,
        ];

        if ($field instanceof ListField || $type === 'radio') {
            // getOptions() is protected; it is still the one place that knows a field's choices.
            $options = (new \ReflectionMethod($field, 'getOptions'))->invoke($field);

            return $text + [
                'type'    => 'select',
                'toggle'  => $type === 'radio' && \count($options) === 2,
                'options' => array_values(array_map(static fn ($option) => [
                    'value' => (string) ((object) $option)->value,
                    'label' => Text::_((string) ((object) $option)->text),
                ], $options)),
            ];
        }

        if (\in_array($type, self::NATIVE, true)) {
            return $text + ['type' => $type, 'rows' => (int) $field->getAttribute('rows', 3)];
        }

        return $text + ['type' => 'html', 'html' => $field->input];
    }
}

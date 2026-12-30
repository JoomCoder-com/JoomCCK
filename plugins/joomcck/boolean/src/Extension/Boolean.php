<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Joomcck\Boolean\Extension;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldType;
use JoomCoder\Component\Joomcck\Administrator\Fields\ReadsVersion6;
use JoomCoder\Component\Joomcck\Administrator\Fields\Storage;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

final class Boolean extends FieldType implements ReadsVersion6
{
    public function icon(): string
    {
        return 'toggle-on';
    }

    public function storage(): Storage
    {
        return Storage::Number;
    }

    public function settings(): array
    {
        return [
            Input::text('label_yes')->label(Text::_('PLG_JOOMCCK_BOOLEAN_LABEL_YES'))->placeholder(Text::_('JYES'))->max(100)->inLanguages(),
            Input::text('label_no')->label(Text::_('PLG_JOOMCCK_BOOLEAN_LABEL_NO'))->placeholder(Text::_('JNO'))->max(100)->inLanguages(),
        ];
    }

    public function input(FieldDefinition $field): Input
    {
        return Input::yesNo('', ...array_values($this->options($field)));
    }

    public function options(FieldDefinition $field): array
    {
        return [
            '1' => Text::_((string) $field->params->get('label_yes', '') ?: 'JYES'),
            '0' => Text::_((string) $field->params->get('label_no', '') ?: 'JNO'),
        ];
    }

    public function display(array $values, FieldDefinition $field): array
    {
        return array_map(fn (string $value) => $this->options($field)[(int) $value === 1 ? '1' : '0'], $values);
    }

    public function filterKind(FieldDefinition $field): string
    {
        return 'options';
    }

    public function version6Types(): array
    {
        return ['boolean'];
    }

    public function version6Field(string $type, Registry $old): ?array
    {
        $label = static fn (string $name, string $usual) => \in_array($old->get($name, $usual), ['', $usual], true) ? '' : (string) $old->get($name);

        return ['params' => ['label_yes' => $label('true', 'Yes'), 'label_no' => $label('false', 'No')]];
    }

    /** Version 6 stored 1 and -1. */
    public function version6Values(mixed $stored, Registry $old): array
    {
        return [match (\is_scalar($stored) ? (int) $stored : null) {
            1       => '1',
            -1      => '0',
            default => null,
        }];
    }
}

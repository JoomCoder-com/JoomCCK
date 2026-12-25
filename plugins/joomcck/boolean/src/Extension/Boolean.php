<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Joomcck\Boolean\Extension;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldPlugin;
use JoomCoder\Component\Joomcck\Administrator\Fields\Storage;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

final class Boolean extends FieldPlugin
{
    public function icon(): string
    {
        return 'toggle-on';
    }

    public function storage(): Storage
    {
        return Storage::Number;
    }

    public function input(FieldDefinition $field): array
    {
        return ['type' => 'radio', 'layout' => 'joomla.form.field.radio.buttons', 'class' => 'btn-group'];
    }

    public function options(FieldDefinition $field): array
    {
        return ['1' => Text::_('JYES'), '0' => Text::_('JNO')];
    }

    public function validate(array $values, FieldDefinition $field): ?string
    {
        return \in_array($values[0], ['0', '1'], true) ? null : Text::_('JGLOBAL_VALIDATION_FORM_FAILED');
    }

    public function display(array $values, FieldDefinition $field): array
    {
        return array_map(static fn (string $value) => Text::_((int) $value === 1 ? 'JYES' : 'JNO'), $values);
    }

    public function filterKind(FieldDefinition $field): string
    {
        return 'options';
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Joomcck\Number\Extension;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldPlugin;
use JoomCoder\Component\Joomcck\Administrator\Fields\Storage;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

final class Number extends FieldPlugin
{
    public function icon(): string
    {
        return 'hashtag';
    }

    public function storage(): Storage
    {
        return Storage::Number;
    }

    public function input(FieldDefinition $field): array
    {
        return array_filter([
            'type' => 'number',
            'step' => 'any',
            'min'  => (string) $field->params->get('min', ''),
            'max'  => (string) $field->params->get('max', ''),
        ], static fn (string $value) => $value !== '');
    }

    public function normalise(mixed $raw, FieldDefinition $field): array
    {
        return array_map(
            static fn (string $value) => preg_match('/^-?\d+,\d+$/', $value) ? str_replace(',', '.', $value) : $value,
            parent::normalise($raw, $field)
        );
    }

    public function validate(array $values, FieldDefinition $field): ?string
    {
        // Plain decimals only: "1e999" is numeric for PHP, and too big for the column.
        if (!preg_match('/^-?\d{1,15}(\.\d+)?$/', $values[0])) {
            return Text::_('PLG_JOOMCCK_NUMBER_INVALID');
        }

        $min = $field->params->get('min', '');
        $max = $field->params->get('max', '');

        if ((is_numeric($min) && $values[0] < (float) $min) || (is_numeric($max) && $values[0] > (float) $max)) {
            return Text::_('PLG_JOOMCCK_NUMBER_OUT_OF_RANGE');
        }

        return null;
    }

    public function display(array $values, FieldDefinition $field): array
    {
        return array_map(static fn (string $value) => $field->params->get('prefix', '')
            . number_format(
                (float) $value,
                (int) $field->params->get('decimals', 0),
                Text::_('DECIMALS_SEPARATOR'),
                Text::_('THOUSANDS_SEPARATOR')
            )
            . $field->params->get('suffix', ''), $values);
    }

    public function filterKind(FieldDefinition $field): string
    {
        return 'range';
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Joomcck\Number\Extension;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldType;
use JoomCoder\Component\Joomcck\Administrator\Fields\PlainText;
use JoomCoder\Component\Joomcck\Administrator\Fields\ReadsVersion6;
use JoomCoder\Component\Joomcck\Administrator\Fields\Storage;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

final class Number extends FieldType implements ReadsVersion6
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
            // Joomla turns step="any" into no step at all, and the browser then takes whole numbers only.
            'step' => (string) 10 ** -$this->decimals($field),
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

        $decimals = $this->decimals($field);

        if (\strlen(rtrim(explode('.', $values[0])[1] ?? '', '0')) > $decimals) {
            return Text::plural('PLG_JOOMCCK_NUMBER_N_DECIMALS', $decimals);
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
        return array_map(fn (string $value) => $field->params->get('prefix', '')
            . number_format(
                (float) $value,
                $this->decimals($field),
                Text::_('DECIMALS_SEPARATOR'),
                Text::_('THOUSANDS_SEPARATOR')
            )
            . $field->params->get('suffix', ''), $values);
    }

    public function filterKind(FieldDefinition $field): string
    {
        return 'range';
    }

    private function decimals(FieldDefinition $field): int
    {
        return min(6, max(0, (int) $field->params->get('decimals', 0)));
    }

    public function version6Types(): array
    {
        return ['digits'];
    }

    public function version6Field(string $type, Registry $old): ?array
    {
        // "EUR " keeps the space that parts it from the number.
        $beside = static function (string $name) use ($old): string {
            $html = str_replace(['&nbsp;', "\u{A0}"], ' ', (string) $old->get($name, ''));
            $text = PlainText::fromHtml($html);

            return $text === '' ? '' : (preg_match('/^\s/', $html) ? ' ' : '') . $text . (preg_match('/\s$/', $html) ? ' ' : '');
        };

        return ['params' => [
            'min'      => is_numeric($old->get('val_min')) ? (string) $old->get('val_min') : '',
            'max'      => is_numeric($old->get('val_max')) ? (string) $old->get('val_max') : '',
            'decimals' => min(6, max(0, (int) $old->get('decimals_num', 0))),
            'prefix'   => $beside('prepend'),
            'suffix'   => $beside('append'),
        ]];
    }

    public function version6Values(mixed $stored, Registry $old): array
    {
        $text = \is_scalar($stored) ? preg_replace('/[\s\x{00A0}]+/u', '', (string) $stored) : 'none';
        $text = preg_match('/^-?\d+,\d+$/', $text) ? str_replace(',', '.', $text) : $text;

        return [preg_match('/^-?\d{1,15}(\.\d+)?$/', $text) ? $text : null];
    }

    public function accept(Registry $settings, array $records): void
    {
        foreach (array_merge([], ...$records) as $value) {
            $used = \strlen(rtrim(explode('.', $value)[1] ?? '', '0'));
            $settings->set('decimals', min(6, max($used, (int) $settings->get('decimals', 0))));
        }
    }
}

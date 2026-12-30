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
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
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

    public function settings(): array
    {
        return [
            Input::number('min', 6)->label(Text::_('PLG_JOOMCCK_NUMBER_MIN')),
            Input::number('max', 6)->label(Text::_('PLG_JOOMCCK_NUMBER_MAX')),
            Input::number('decimals')->label(Text::_('PLG_JOOMCCK_NUMBER_DECIMALS'))->min(0)->max(6)->default(0),
            Input::text('prefix')->label(Text::_('PLG_JOOMCCK_NUMBER_PREFIX'))->filter('spaces')->max(100)->inLanguages(),
            Input::text('suffix')->label(Text::_('PLG_JOOMCCK_NUMBER_SUFFIX'))->filter('spaces')->max(100)->inLanguages(),
        ];
    }

    public function input(FieldDefinition $field): Input
    {
        $params = $field->params;
        $input  = Input::number('', $this->decimals($field))
            ->with('before', trim((string) $params->get('prefix', '')))
            ->with('after', trim((string) $params->get('suffix', '')));

        foreach (['min', 'max'] as $end) {
            if (is_numeric($params->get($end))) {
                $input->$end((float) $params->get($end));
            }
        }

        return $input;
    }

    public function normalise(mixed $raw, FieldDefinition $field): array
    {
        return array_map(
            static fn (string $value) => preg_match('/^-?\d+,\d+$/', $value) ? str_replace(',', '.', $value) : $value,
            parent::normalise($raw, $field)
        );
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

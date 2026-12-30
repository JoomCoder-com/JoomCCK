<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Joomcck\Select\Extension;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldType;
use JoomCoder\Component\Joomcck\Administrator\Fields\ReadsVersion6;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Translations;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

final class Select extends FieldType implements ReadsVersion6
{
    public function icon(): string
    {
        return 'list';
    }

    public function isMultiple(FieldDefinition $field): bool
    {
        return (int) $field->params->get('multiple', 0) === 1;
    }

    public function settings(): array
    {
        return [
            Input::textarea('options', 8)->label(Text::_('PLG_JOOMCCK_SELECT_OPTIONS'))->help(Text::_('PLG_JOOMCCK_SELECT_OPTIONS_DESC'))->required()
                ->inLanguages('option_texts', Text::_('PLG_JOOMCCK_SELECT_OPTION_TEXTS_DESC')),
            Input::toggle('multiple')->label(Text::_('PLG_JOOMCCK_SELECT_MULTIPLE')),
            Input::menu('look')->label(Text::_('PLG_JOOMCCK_SELECT_LOOK'))->required()->options([
                'auto'    => Text::_('PLG_JOOMCCK_SELECT_LOOK_AUTO'),
                'select'  => Text::_('PLG_JOOMCCK_SELECT_LOOK_MENU'),
                'list'    => Text::_('PLG_JOOMCCK_SELECT_LOOK_LIST'),
                'buttons' => Text::_('PLG_JOOMCCK_SELECT_LOOK_BUTTONS'),
                'search'  => Text::_('PLG_JOOMCCK_SELECT_LOOK_SEARCH'),
            ])->default('auto'),
        ];
    }

    public function input(FieldDefinition $field): Input
    {
        return Input::choice()
            ->options($this->options($field))
            ->multiple($this->isMultiple($field))
            ->look((string) $field->params->get('look', 'auto'));
    }

    /** One choice per line: "value | Label", or only a label. */
    public function options(FieldDefinition $field): array
    {
        $options = self::lines((string) $field->params->get('options', ''));

        // What is stored stays the same in every language, so these only bring other labels.
        return array_map(Translations::words(...), array_replace($options, array_intersect_key(self::lines((string) $field->params->get('option_texts', '')), $options)));
    }

    public function normalise(mixed $raw, FieldDefinition $field): array
    {
        return array_values(array_unique(parent::normalise($raw, $field)));
    }

    public function display(array $values, FieldDefinition $field): array
    {
        $options = $this->options($field);

        return array_map(static fn (string $value) => (string) ($options[$value] ?? $value), $values);
    }

    public function filterKind(FieldDefinition $field): string
    {
        return 'options';
    }

    public function version6Types(): array
    {
        return ['select', 'radio', 'checkbox', 'multiselect', 'listautocomplete'];
    }

    public function version6Field(string $type, Registry $old): ?array
    {
        // Choices that came from an SQL query have a number and a text.
        if ((int) $old->get('sql_source', 0) === 1) {
            return null;
        }

        $lines = array_map(fn (string $line) => $this->version6Choice($line, $old), preg_split('/\R/', (string) $old->get('values', '')));
        $lines = array_values(array_unique(array_filter($lines, 'strlen')));

        $lines = match ((int) $old->get('sort', 0)) {
            2       => $this->sorted($lines),
            3       => array_reverse($this->sorted($lines)),
            default => $lines,
        };

        return ['params' => ['options' => implode("\n", $lines), 'multiple' => (int) !\in_array($type, ['select', 'radio'], true)]];
    }

    public function version6Values(mixed $stored, Registry $old): array
    {
        return array_values(array_unique(array_map(
            fn (mixed $value) => \is_scalar($value) ? $this->version6Choice((string) $value, $old) : null,
            (array) $stored
        )));
    }

    public function accept(Registry $settings, array $records): void
    {
        $field = new FieldDefinition(0, 0, '', '', '', '', 1, false, true, true, false, false, false, 1, 1, 1, $settings);
        $new   = array_diff(array_unique(array_merge([], ...$records)), array_map('strval', array_keys($this->options($field))));

        if ($new !== []) {
            $settings->set('options', ltrim($settings->get('options', '') . "\n" . implode("\n", $new)));
        }

        if (max([0, ...array_map('count', $records)]) > 1) {
            $settings->set('multiple', 1);
        }
    }

    /** @return array<string, string> Value => label */
    private static function lines(string $text): array
    {
        $lines = [];

        foreach (preg_split('/\R/', $text) as $line) {
            $parts = array_map('trim', explode('|', $line, 2));

            if ($parts[0] !== '') {
                $lines[mb_substr($parts[0], 0, 191)] = $parts[1] ?? $parts[0];
            }
        }

        return $lines;
    }

    /** "Red^#f00" had a color behind the text, and "|" now separates a value from its label. */
    private function version6Choice(string $text, Registry $old): string
    {
        $separator = (string) $old->get('color_separator', '^') ?: '^';

        return mb_substr(trim(str_replace('|', '/', explode($separator, $text)[0])), 0, 191);
    }

    /** @param string[] $lines */
    private function sorted(array $lines): array
    {
        natcasesort($lines);

        return $lines;
    }
}

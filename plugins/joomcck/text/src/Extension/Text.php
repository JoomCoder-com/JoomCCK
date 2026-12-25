<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Joomcck\Text\Extension;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldType;
use JoomCoder\Component\Joomcck\Administrator\Fields\ReadsVersion6;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Language\Text as Lang;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

final class Text extends FieldType implements ReadsVersion6
{
    public function icon(): string
    {
        return 'font';
    }

    public function input(FieldDefinition $field): array
    {
        return [
            'type'      => 'text',
            'maxlength' => (string) $this->maxLength($field),
            'hint'      => (string) $field->params->get('placeholder', ''),
        ];
    }

    public function validate(array $values, FieldDefinition $field): ?string
    {
        return mb_strlen($values[0]) > $this->maxLength($field)
            ? Lang::sprintf('PLG_JOOMCCK_TEXT_TOO_LONG', $this->maxLength($field))
            : null;
    }

    public function filterKind(FieldDefinition $field): string
    {
        return 'text';
    }

    private function maxLength(FieldDefinition $field): int
    {
        return (int) $field->params->get('maxlength', 255) ?: 255;
    }

    public function version6Types(): array
    {
        return ['text'];
    }

    public function version6Field(string $type, Registry $old): ?array
    {
        return ['params' => array_filter(['maxlength' => min(10000, (int) $old->get('maxlength', 0))])];
    }

    public function version6Values(mixed $stored, Registry $old): array
    {
        return [\is_scalar($stored) ? trim((string) $stored) : null];
    }

    public function accept(Registry $settings, array $records): void
    {
        $longest = max([0, ...array_map('mb_strlen', array_merge([], ...$records))]);
        $settings->set('maxlength', max($longest, (int) $settings->get('maxlength', 255)));
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Joomcck\Select\Extension;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldPlugin;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

final class Select extends FieldPlugin
{
    public function icon(): string
    {
        return 'list';
    }

    public function isMultiple(FieldDefinition $field): bool
    {
        return (int) $field->params->get('multiple', 0) === 1;
    }

    public function input(FieldDefinition $field): array
    {
        return ['type' => 'list'] + ($this->isMultiple($field) ? ['multiple' => 'true'] : []);
    }

    /** One choice per line: "value | Label", or only a label. */
    public function options(FieldDefinition $field): array
    {
        $options = [];

        foreach (preg_split('/\R/', (string) $field->params->get('options', '')) as $line) {
            $parts = array_map('trim', explode('|', $line, 2));

            if ($parts[0] !== '') {
                $options[mb_substr($parts[0], 0, 191)] = $parts[1] ?? $parts[0];
            }
        }

        return $options;
    }

    public function normalise(mixed $raw, FieldDefinition $field): array
    {
        return array_values(array_unique(parent::normalise($raw, $field)));
    }

    public function validate(array $values, FieldDefinition $field): ?string
    {
        $known = array_map('strval', array_keys($this->options($field)));

        return array_diff($values, $known) === [] ? null : Text::_('PLG_JOOMCCK_SELECT_UNKNOWN');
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
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Joomcck\Text\Extension;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldPlugin;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Language\Text as Lang;

\defined('_JEXEC') or die;

final class Text extends FieldPlugin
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
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Joomcck\Textarea\Extension;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldPlugin;
use JoomCoder\Component\Joomcck\Administrator\Fields\Storage;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

final class Textarea extends FieldPlugin
{
    public function icon(): string
    {
        return 'align-left';
    }

    public function storage(): Storage
    {
        return Storage::Text;
    }

    public function input(FieldDefinition $field): array
    {
        return ['type' => 'textarea', 'rows' => (string) $field->params->get('rows', 5)];
    }

    public function validate(array $values, FieldDefinition $field): ?string
    {
        $limit = (int) $field->params->get('maxlength', 10000) ?: 10000;

        return mb_strlen($values[0]) > $limit ? Text::sprintf('PLG_JOOMCCK_TEXTAREA_TOO_LONG', $limit) : null;
    }

    public function filterKind(FieldDefinition $field): string
    {
        return 'text';
    }
}

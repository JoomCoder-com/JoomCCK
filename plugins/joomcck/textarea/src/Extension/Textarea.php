<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Joomcck\Textarea\Extension;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldType;
use JoomCoder\Component\Joomcck\Administrator\Fields\ReadsVersion6;
use JoomCoder\Component\Joomcck\Administrator\Fields\Storage;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

final class Textarea extends FieldType implements ReadsVersion6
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

    public function version6Types(): array
    {
        return ['textarea'];
    }

    public function version6Field(string $type, Registry $old): ?array
    {
        return ['params' => [
            'format'    => (int) $old->get('allow_html', 2) === 0 ? 'plain' : 'html',
            'excerpt'   => min(10000, max(0, (int) $old->get('intro', 0))),
            'maxlength' => min(1000000, max(0, (int) $old->get('maxlen', 0))) ?: 10000,
        ]];
    }

    public function version6Values(mixed $stored, Registry $old): array
    {
        return [\is_scalar($stored) ? trim((string) $stored) : null];
    }

    public function accept(Registry $settings, array $records): void
    {
        $longest = max([0, ...array_map('mb_strlen', array_merge([], ...$records))]);
        $settings->set('maxlength', max($longest, (int) $settings->get('maxlength', 10000)));
    }
}

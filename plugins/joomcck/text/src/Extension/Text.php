<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Joomcck\Text\Extension;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldType;
use JoomCoder\Component\Joomcck\Administrator\Fields\ReadsVersion6;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Language\Text as Words;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

final class Text extends FieldType implements ReadsVersion6
{
    public function icon(): string
    {
        return 'font';
    }

    public function settings(): array
    {
        return [
            Input::number('maxlength')->label(Words::_('PLG_JOOMCCK_TEXT_MAXLENGTH'))->min(1)->max(10000)->default(255),
            Input::text('placeholder')->label(Words::_('PLG_JOOMCCK_TEXT_PLACEHOLDER'))->inLanguages(),
        ];
    }

    public function input(FieldDefinition $field): Input
    {
        return Input::text()
            ->max((int) $field->params->get('maxlength', 255) ?: 255)
            ->placeholder((string) $field->params->get('placeholder', ''));
    }

    public function filterKind(FieldDefinition $field): string
    {
        return 'text';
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

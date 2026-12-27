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
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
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

    public function settings(): array
    {
        return [
            Input::menu('format')->label(Text::_('PLG_JOOMCCK_TEXTAREA_FORMAT'))->required()
                ->options(['plain' => Text::_('PLG_JOOMCCK_TEXTAREA_PLAIN'), 'html' => Text::_('PLG_JOOMCCK_TEXTAREA_HTML')])->default('plain'),
            Input::number('rows')->label(Text::_('PLG_JOOMCCK_TEXTAREA_ROWS'))->min(2)->max(40)->default(5),
            Input::number('excerpt')->label(Text::_('PLG_JOOMCCK_TEXTAREA_EXCERPT'))->help(Text::_('PLG_JOOMCCK_TEXTAREA_EXCERPT_DESC'))->min(0)->max(10000)->default(200),
            Input::number('maxlength')->label(Text::_('PLG_JOOMCCK_TEXTAREA_MAXLENGTH'))->min(1)->max(1000000)->default(10000),
        ];
    }

    public function input(FieldDefinition $field): Input
    {
        return Input::textarea('', (int) $field->params->get('rows', 5))
            ->max((int) $field->params->get('maxlength', 10000) ?: 10000)
            ->filter($field->params->get('format', 'plain') === 'html' ? 'html' : 'text');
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

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Joomcck\Html\Extension;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldType;
use JoomCoder\Component\Joomcck\Administrator\Fields\PlainText;
use JoomCoder\Component\Joomcck\Administrator\Fields\ReadsVersion6;
use JoomCoder\Component\Joomcck\Administrator\Fields\Storage;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** Text with formatting. What is not allowed is removed when it is saved, on the server. */
final class Html extends FieldType implements ReadsVersion6
{
    public function icon(): string
    {
        return 'file-lines';
    }

    public function fitsInGroup(): bool
    {
        return false;
    }

    public function storage(): Storage
    {
        return Storage::Data;
    }

    public function settings(): array
    {
        return [
            Input::menu('allowed')->label(Text::_('PLG_JOOMCCK_HTML_ALLOWED'))->help(Text::_('PLG_JOOMCCK_HTML_ALLOWED_DESC'))->required()
                ->options(['safe' => Text::_('PLG_JOOMCCK_HTML_SAFE'), 'joomla' => Text::_('PLG_JOOMCCK_HTML_JOOMLA')])->default('safe'),
            Input::number('excerpt')->label(Text::_('PLG_JOOMCCK_HTML_EXCERPT'))->help(Text::_('PLG_JOOMCCK_HTML_EXCERPT_DESC'))->min(0)->max(10000)->default(200),
            Input::number('maxlength')->label(Text::_('PLG_JOOMCCK_HTML_MAXLENGTH'))->min(1)->max(4000000)->default(100000),
            Input::number('height')->label(Text::_('PLG_JOOMCCK_HTML_HEIGHT'))->min(100)->max(2000)->default(300),
            Input::toggle('buttons')->label(Text::_('PLG_JOOMCCK_HTML_BUTTONS'))->help(Text::_('PLG_JOOMCCK_HTML_BUTTONS_DESC')),
            Input::toggle('plugins')->label(Text::_('PLG_JOOMCCK_HTML_PLUGINS'))->help(Text::_('PLG_JOOMCCK_HTML_PLUGINS_DESC')),
        ];
    }

    public function input(FieldDefinition $field): Input
    {
        $limit = (int) $field->params->get('maxlength', 100000) ?: 100000;

        return Input::editor()
            ->with('height', (int) $field->params->get('height', 300))
            ->with('buttons', (int) $field->params->get('buttons', 0) === 1)
            // "joomla" follows the text filters of the user groups, which may allow scripts for trusted people.
            ->filter($field->params->get('allowed', 'safe') === 'joomla' ? 'group-html' : 'html')
            ->rule('max_length', $limit, Text::sprintf('PLG_JOOMCCK_HTML_TOO_LONG', $limit));
    }

    /** An editor sends "<p></p>" for nothing. */
    public function normalise(mixed $raw, FieldDefinition $field): array
    {
        return array_values(array_filter(
            parent::normalise($raw, $field),
            fn (string $value) => $this->plainText($value) !== '' || preg_match('/<(img|video|audio|iframe|table|hr|svg|object|embed)\b/i', $value)
        ));
    }

    public function plainText(string $value): string
    {
        return PlainText::fromHtml($value);
    }

    public function display(array $values, FieldDefinition $field): array
    {
        return array_map($this->plainText(...), $values);
    }

    public function filterKind(FieldDefinition $field): string
    {
        return 'text';
    }

    public function version6Types(): array
    {
        return ['html'];
    }

    public function version6Field(string $type, Registry $old): ?array
    {
        return ['params' => [
            'excerpt' => min(10000, max(0, (int) $old->get('intro', 0))),
            'height'  => min(2000, max(100, (int) $old->get('height', 300) ?: 300)),
            'plugins' => (int) (array_diff(array_filter((array) $old->get('plugins', []), 'is_string'), ['', 'pagebreak']) !== []),
        ]];
    }

    /** Version 6 cleaned the text when it was shown, so what is stored can hold anything. */
    public function version6Values(mixed $stored, Registry $old): array
    {
        $list = static fn (string $name, string $usual) => array_values(array_filter(array_map('trim', explode(',', (string) $old->get($name, $usual)))));
        $seen = InputFilter::getInstance(
            $list('filter_tags', 'iframe, script'),
            $list('filter_attr', 'rel'),
            (int) $old->get('tags_mode', 1),
            (int) $old->get('attr_mode', 1)
        )->clean(\is_scalar($stored) ? (string) $stored : '', 'html');

        return [InputFilter::getInstance([], [], 1, 1)->clean(preg_replace('#<hr\s+id=("|\')system-readmore\1\s*/?>#i', '', $seen), 'html')];
    }

    public function accept(Registry $settings, array $records): void
    {
        $longest = max([0, ...array_map('mb_strlen', array_merge([], ...$records))]);
        $settings->set('maxlength', max($longest, (int) $settings->get('maxlength', 100000)));
    }
}

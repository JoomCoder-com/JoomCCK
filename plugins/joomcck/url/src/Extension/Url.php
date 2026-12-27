<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Joomcck\Url\Extension;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldType;
use JoomCoder\Component\Joomcck\Administrator\Fields\ReadsVersion6;
use JoomCoder\Component\Joomcck\Administrator\Fields\Storage;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** One or several web addresses, each with a text if wanted. Stored as {"url": "...", "label": "..."}. */
final class Url extends FieldType implements ReadsVersion6
{
    public function icon(): string
    {
        return 'link';
    }

    public function storage(): Storage
    {
        return Storage::Data;
    }

    public function isMultiple(FieldDefinition $field): bool
    {
        return $this->max($field) > 1;
    }

    public function settings(): array
    {
        return [
            Input::number('max')->label(Text::_('PLG_JOOMCCK_URL_MAX'))->min(1)->max(50)->default(1),
            Input::toggle('labels')->label(Text::_('PLG_JOOMCCK_URL_LABELS')),
            Input::toggle('new_tab', true)->label(Text::_('PLG_JOOMCCK_URL_NEW_TAB')),
            Input::toggle('nofollow', true)->label(Text::_('PLG_JOOMCCK_URL_NOFOLLOW')),
        ];
    }

    public function input(FieldDefinition $field): Input
    {
        if ($this->isSimple($field)) {
            return Input::link();
        }

        $inputs = [Input::link('url')->label(Text::_('PLG_JOOMCCK_URL_ADDRESS'))->required()];

        if ($this->hasLabels($field)) {
            $inputs[] = Input::text('label')->label(Text::_('PLG_JOOMCCK_URL_LABEL'))->max(190);
        }

        return Input::rows('', ...$inputs)->rule('max_items', $this->max($field), Text::plural('PLG_JOOMCCK_URL_N_TOO_MANY', $this->max($field)));
    }

    public function normalise(mixed $raw, FieldDefinition $field): array
    {
        $values = [];

        foreach (\is_array($raw) ? $raw : [['url' => $raw]] as $row) {
            $url   = \is_array($row) && \is_scalar($row['url'] ?? null) ? trim((string) $row['url']) : '';
            $label = \is_array($row) && \is_scalar($row['label'] ?? null) ? trim((string) $row['label']) : '';

            if ($url !== '') {
                $values[] = $this->pack(array_filter(['url' => $url, 'label' => $label], 'strlen'));
            }
        }

        return $values;
    }

    public function toForm(array $values, FieldDefinition $field): mixed
    {
        $rows = array_map($this->unpack(...), $values);

        return $this->isSimple($field) ? (string) ($rows[0]['url'] ?? '') : $rows;
    }

    public function plainText(string $value): string
    {
        $parts = $this->unpack($value);

        return trim(($parts['label'] ?? '') . ' ' . ($parts['url'] ?? ''));
    }

    /** The text of the link, or its address without the parts nobody reads. */
    public function display(array $values, FieldDefinition $field): array
    {
        return array_map(function (string $value) {
            $parts = $this->unpack($value);

            return (string) ($parts['label'] ?? preg_replace('#^https?://(www\.)?|/$#i', '', $parts['url'] ?? ''));
        }, $values);
    }

    public function filterKind(FieldDefinition $field): string
    {
        return 'text';
    }

    private function max(FieldDefinition $field): int
    {
        return max(1, min(50, (int) $field->params->get('max', 1)));
    }

    private function hasLabels(FieldDefinition $field): bool
    {
        return (int) $field->params->get('labels', 0) === 1;
    }

    private function isSimple(FieldDefinition $field): bool
    {
        return !$this->isMultiple($field) && !$this->hasLabels($field);
    }

    public function version6Types(): array
    {
        return ['url'];
    }

    public function version6Field(string $type, Registry $old): ?array
    {
        return ['params' => [
            'max'     => min(50, max(0, (int) $old->get('limit', 3))) ?: 50,
            'labels'  => (int) $old->get('label', 1),
            'new_tab' => (int) $old->get('open_url', 1),
        ]];
    }

    public function version6Values(mixed $stored, Registry $old): array
    {
        $values = [];

        foreach (\is_array($stored) ? $stored : [['url' => $stored]] as $row) {
            $row = (array) $row;
            $url = \is_scalar($row['url'] ?? null) ? trim((string) $row['url']) : '';
            $url = preg_match('#^[a-z][a-z0-9+.-]*:#i', $url) || $url === '' ? $url : 'http://' . ltrim($url, '/');

            if ($url === '' || preg_match('#^https?://$#i', $url)) {
                continue;
            }

            $label    = \is_scalar($row['label'] ?? null) ? trim((string) $row['label']) : '';
            $values[] = preg_match('#^https?://[^\s"<>]+$#i', $url)
                ? $this->pack(array_filter(['url' => $url, 'label' => mb_substr($label, 0, 190)], 'strlen'))
                : null;
        }

        return $values;
    }

    public function accept(Registry $settings, array $records): void
    {
        $settings->set('max', min(50, max([(int) $settings->get('max', 1), ...array_map('count', $records)])));

        foreach (array_merge([], ...$records) as $value) {
            if (isset($this->unpack($value)['label'])) {
                $settings->set('labels', 1);
            }
        }
    }
}

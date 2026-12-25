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
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** One or several web addresses, each with a text if wanted. Stored as {"url": "...", "label": "..."}. */
final class Url extends FieldType implements ReadsVersion6
{
    private const ROW = '<form>'
        . '<field name="url" type="url" label="PLG_JOOMCCK_URL_ADDRESS" hint="https://" maxlength="2000" />'
        . '<field name="label" type="text" label="PLG_JOOMCCK_URL_LABEL" maxlength="190" />'
        . '</form>';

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

    public function input(FieldDefinition $field): array
    {
        if ($this->isSimple($field)) {
            return ['type' => 'url', 'hint' => 'https://', 'maxlength' => '2000'];
        }

        return [
            'type'       => 'subform',
            'formsource' => $this->hasLabels($field) ? self::ROW : preg_replace('/<field name="label"[^>]*>/', '', self::ROW),
            'layout'     => 'joomla.form.field.subform.repeatable-table',
            'multiple'   => 'true',
            'min'        => '1',
            'max'        => (string) $this->max($field),
            'buttons'    => $this->isMultiple($field) ? 'add,remove,move' : 'none',
        ];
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

    /** Only web addresses: javascript: and data: links run code when someone clicks them. */
    public function validate(array $values, FieldDefinition $field): ?string
    {
        if (\count($values) > $this->max($field)) {
            return Text::plural('PLG_JOOMCCK_URL_N_TOO_MANY', $this->max($field));
        }

        foreach ($values as $value) {
            $url = (string) ($this->unpack($value)['url'] ?? '');

            if (
                filter_var($url, FILTER_VALIDATE_URL) === false
                || !\in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)
            ) {
                return Text::_('PLG_JOOMCCK_URL_INVALID');
            }
        }

        return null;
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

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Joomcck\Date\Extension;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldType;
use JoomCoder\Component\Joomcck\Administrator\Fields\ReadsVersion6;
use JoomCoder\Component\Joomcck\Administrator\Fields\Storage;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** A day is stored as it is. A moment is stored in UTC and shown in the visitor's time zone. */
final class Date extends FieldType implements ReadsVersion6
{
    private const STORED = 'Y-m-d H:i:s';

    public function icon(): string
    {
        return 'calendar';
    }

    public function storage(): Storage
    {
        return Storage::Date;
    }

    public function settings(): array
    {
        return [
            Input::toggle('time')->label(Text::_('PLG_JOOMCCK_DATE_TIME')),
        ];
    }

    public function input(FieldDefinition $field): Input
    {
        return Input::date(withTime: $this->hasTime($field));
    }

    public function normalise(mixed $raw, FieldDefinition $field): array
    {
        return array_map(function (string $value) use ($field) {
            $format = $this->hasTime($field) ? 'Y-m-d\TH:i' : 'Y-m-d';
            $text   = $this->hasTime($field) ? substr($value, 0, 16) : $value;
            $date   = \DateTimeImmutable::createFromFormat('!' . $format, $text, $this->zone($field));

            // The night the clocks go forward has an hour that does not exist.
            return $date && $date->format($format) === $text
                ? $date->setTimezone(new \DateTimeZone('UTC'))->format(self::STORED)
                : 'invalid';
        }, parent::normalise($raw, $field));
    }

    public function validate(array $values, FieldDefinition $field): ?string
    {
        return $values[0] === 'invalid' ? Text::_('PLG_JOOMCCK_DATE_INVALID') : null;
    }

    public function toForm(array $values, FieldDefinition $field): mixed
    {
        if ($values === []) {
            return '';
        }

        return (new \DateTimeImmutable($values[0], new \DateTimeZone('UTC')))
            ->setTimezone($this->zone($field))
            ->format($this->hasTime($field) ? 'Y-m-d\TH:i' : 'Y-m-d');
    }

    public function display(array $values, FieldDefinition $field): array
    {
        return array_map(fn (string $value) => $this->hasTime($field)
            ? HTMLHelper::_('date', $value, Text::_('DATE_FORMAT_LC2'))
            : HTMLHelper::_('date', $value, Text::_('DATE_FORMAT_LC3'), null), $values);
    }

    public function filterKind(FieldDefinition $field): string
    {
        return 'range';
    }

    private function hasTime(FieldDefinition $field): bool
    {
        return (int) $field->params->get('time', 0) === 1;
    }

    private function zone(FieldDefinition $field): \DateTimeZone
    {
        if (!$this->hasTime($field)) {
            return new \DateTimeZone('UTC');
        }

        $app  = $this->getApplication();
        $site = (string) $app->get('offset', 'UTC');

        return new \DateTimeZone((string) ($app->getIdentity()?->getParam('timezone', $site) ?: $site));
    }

    public function version6Types(): array
    {
        return ['datetime'];
    }

    /** One date per record. Periods and lists of dates are not possible yet. */
    public function version6Field(string $type, Registry $old): ?array
    {
        if (preg_match('/range|multiple/', (string) $old->get('template_input', ''))) {
            return null;
        }

        return ['params' => ['time' => (int) $this->version6HasTime($old)]];
    }

    /** Version 6 stored what people typed, in no particular time zone. */
    public function version6Values(mixed $stored, Registry $old): array
    {
        $zone  = $this->version6HasTime($old) ? (string) $this->getApplication()->get('offset', 'UTC') : 'UTC';
        $dates = [];

        foreach (array_values((array) $stored) as $position => $value) {
            $date = null;

            if ($position === 0 && \is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}([ T]\d{2}:\d{2}(:\d{2})?)?$/', trim($value))) {
                $date = date_create_immutable(trim($value), new \DateTimeZone($zone)) ?: null;
            }

            if ($date !== null && !$this->version6HasTime($old)) {
                $date = $date->setTime(0, 0);
            }

            $dates[] = $date?->setTimezone(new \DateTimeZone('UTC'))->format(self::STORED);
        }

        return $dates;
    }

    private function version6HasTime(Registry $old): bool
    {
        $format = (string) $old->get('format', '');

        return stripos($format === '100' ? (string) $old->get('custom', '') : $format, 'h') !== false;
    }
}

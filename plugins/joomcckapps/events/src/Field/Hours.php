<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\JoomcckApps\Events\Field;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldType;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** A start time, and an end time when there is one: "18:30" or "18:30-21:00". */
final class Hours extends FieldType
{
    public function icon(): string
    {
        return 'clock';
    }

    public function settings(): array
    {
        return [
            Input::menu('format')->label(Text::_('PLG_JOOMCCK_EVENTS_HOURS_FORMAT'))->required()->options(['24' => '18:30', '12' => '6:30 pm'])->default('24'),
        ];
    }

    public function input(FieldDefinition $field): Input
    {
        return Input::text()->max(20)->placeholder('18:30 - 21:00');
    }

    /** People write 9.30, 9:30 or 09:30, with any dash. It is stored one way, so it also sorts correctly. */
    public function normalise(mixed $raw, FieldDefinition $field): array
    {
        return array_map(static function (string $value): string {
            $times = preg_split('/\s*[-\x{2013}\x{2014}]\s*/u', $value);

            return implode('-', array_map(
                static fn (string $time) => preg_match('/^(\d{1,2})[:.](\d{2})$/', $time, $match)
                    ? str_pad($match[1], 2, '0', STR_PAD_LEFT) . ':' . $match[2]
                    : $time,
                $times ?: []
            ));
        }, parent::normalise($raw, $field));
    }

    public function validate(array $values, FieldDefinition $field): ?string
    {
        $time = '([01]\d|2[0-3]):[0-5]\d';

        return preg_match('/^' . $time . '(-' . $time . ')?$/', $values[0]) ? null : Text::_('PLG_JOOMCCK_EVENTS_HOURS_INVALID');
    }

    public function display(array $values, FieldDefinition $field): array
    {
        $format = (int) $field->params->get('format', 24) === 12 ? 'g:i a' : 'H:i';

        return array_map(static fn (string $value) => implode(' – ', array_map(
            static fn (string $time) => date($format, strtotime('2000-01-01 ' . $time)),
            explode('-', $value)
        )), $values);
    }
}

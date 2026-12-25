<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldType;
use JoomCoder\Component\Joomcck\Administrator\Fields\Storage;

\defined('_JEXEC') or die;

/** One value as a row of #__joomcck_values: the only place that knows which column holds what. */
final class ValueRow
{
    public static function make(FieldType $type, int $recordId, int $fieldId, int $ordering, string $value): object
    {
        $storage = $type->storage();
        $row     = self::blank($recordId, $fieldId, $ordering);

        if ($storage === Storage::Number || $storage === Storage::Date) {
            $row->{$storage->value} = $value;

            return $row;
        }

        self::text($row, $storage === Storage::Data ? $type->plainText($value) : $value, $storage === Storage::Text);

        if ($storage === Storage::Data) {
            $row->value_data = $value;
        }

        return $row;
    }

    /** A value of a field type that is not installed: the data as it was, and a text to read and search. */
    public static function kept(int $recordId, int $fieldId, string $data, string $text): object
    {
        $row             = self::blank($recordId, $fieldId, 0);
        $row->value_data = $data;
        self::text($row, $text, false);

        return $row;
    }

    private static function blank(int $recordId, int $fieldId, int $ordering): object
    {
        return (object) [
            'record_id'    => $recordId,
            'field_id'     => $fieldId,
            'ordering'     => $ordering,
            'value_string' => null,
            'value_text'   => null,
            'value_number' => null,
            'value_date'   => null,
            'value_data'   => null,
        ];
    }

    private static function text(object $row, string $text, bool $long): void
    {
        $row->value_string = mb_substr($text, 0, 191);

        if ($long || mb_strlen($text) > 191) {
            $row->value_text = $text;
        }
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Migration;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldRegistry;
use JoomCoder\Component\Joomcck\Administrator\Fields\FieldType;
use JoomCoder\Component\Joomcck\Administrator\Fields\PlainText;
use JoomCoder\Component\Joomcck\Administrator\Fields\ReadsVersion6;
use JoomCoder\Component\Joomcck\Administrator\Record\ValueRow;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** Finds the field type that takes over a version 6 field, and turns its values into rows. */
final class FieldConverter
{
    /** A field nobody takes over yet has the type "v6:<old type>", and its old settings in params.version6. */
    public const KEPT = 'v6:';

    public function __construct(private readonly FieldRegistry $registry)
    {
    }

    /** @return array{FieldType&ReadsVersion6, array}|null The type, and what it says about the field */
    public function find(string $oldType, Registry $old): ?array
    {
        foreach ($this->registry->all() as $type) {
            if ($type instanceof ReadsVersion6 && \in_array($oldType, $type->version6Types(), true)) {
                $columns = $type->version6Field($oldType, $old);

                if ($columns !== null) {
                    return [$type, $columns];
                }
            }
        }

        return null;
    }

    /** Null when it is not installed, or knows nothing of version 6. */
    public function type(string $fieldType): ?FieldType
    {
        $type = $this->registry->get($fieldType);

        return $type instanceof ReadsVersion6 ? $type : null;
    }

    /**
     * @return array{string[], int} The values, and how many parts could not be kept
     */
    public function values(ReadsVersion6 $type, mixed $stored, Registry $old): array
    {
        if (self::isEmpty($stored)) {
            return [[], 0];
        }

        $values = array_filter($type->version6Values($stored, $old), static fn (?string $value) => $value !== '');
        $good   = array_values(array_filter($values, 'is_string'));

        return [$good, \count($values) - \count($good)];
    }

    /** @param string[] $values @return object[] */
    public function rows(FieldType $type, int $recordId, int $fieldId, array $values): array
    {
        return array_map(
            static fn (int $ordering, string $value) => ValueRow::make($type, $recordId, $fieldId, $ordering, $value),
            array_keys($values),
            $values
        );
    }

    /** The row of a value that stays as it is until a field type can read it. */
    public function kept(int $recordId, int $fieldId, mixed $stored): object
    {
        return ValueRow::kept(
            $recordId,
            $fieldId,
            json_encode($stored, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
            PlainText::fromData($stored)
        );
    }

    public static function isEmpty(mixed $stored): bool
    {
        if (\is_object($stored)) {
            $stored = (array) $stored;
        }

        return \is_array($stored)
            ? array_filter($stored, static fn (mixed $part) => !self::isEmpty($part)) === []
            : $stored === null || $stored === false || trim((string) $stored) === '';
    }
}

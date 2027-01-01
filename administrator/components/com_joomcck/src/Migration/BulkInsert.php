<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Migration;

use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Saves many rows with few queries. */
final class BulkInsert
{
    /** Rows are saved together up to this many bytes, far below what every MySQL accepts. */
    private const BYTES = 400000;

    /** @param object[] $rows All with the same columns */
    public static function run(DatabaseInterface $db, string $table, array $rows): void
    {
        $lines = [];
        $bytes = 0;

        foreach ($rows as $position => $row) {
            $lines[] = $line = implode(',', array_map(
                static fn (mixed $value) => $value === null ? 'NULL' : (\is_int($value) ? (string) $value : $db->quote((string) $value)),
                (array) $row
            ));
            $bytes += \strlen($line);

            if ($bytes > self::BYTES || $position === array_key_last($rows)) {
                $db->setQuery(
                    $db->createQuery()
                        ->insert($db->quoteName($table))
                        ->columns($db->quoteName(array_keys((array) $row)))
                        ->values($lines)
                )->execute();
                $lines = [];
                $bytes = 0;
            }
        }
    }
}

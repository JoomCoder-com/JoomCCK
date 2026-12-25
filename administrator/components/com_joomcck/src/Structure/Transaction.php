<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Structure;

use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Runs work as one database transaction: all of it is saved, or nothing. Calls inside each other join in. */
final class Transaction
{
    /** Deadlock and lock wait timeout (MySQL), serialization failure (PDO). MySQL asks to try those again. */
    private const TRY_AGAIN = [1213, 1205, 40001];

    private const ATTEMPTS = 4;

    private static int $depth = 0;

    /**
     * @template T
     *
     * @param callable(): T $work May run more than once, so it loads what it changes itself
     *
     * @return T
     */
    public static function run(DatabaseInterface $db, callable $work): mixed
    {
        if (self::$depth > 0) {
            return $work();
        }

        for ($attempt = 1; ; $attempt++) {
            $db->transactionStart();
            self::$depth++;

            try {
                $result = $work();
                $db->transactionCommit();

                return $result;
            } catch (\Throwable $error) {
                $db->transactionRollback();

                if ($attempt >= self::ATTEMPTS || !\in_array((int) $error->getCode(), self::TRY_AGAIN, true)) {
                    throw $error;
                }

                usleep(random_int(10000, 40000) * $attempt);
            } finally {
                self::$depth--;
            }
        }
    }
}

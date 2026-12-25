<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Structure;

use Joomla\CMS\Application\ApplicationHelper;
use Joomla\CMS\Factory;

\defined('_JEXEC') or die;

/** Makes the short names used in addresses and layouts, each one only once. */
final class Names
{
    /**
     * The name of a field: lower case letters, digits and "_".
     *
     * @param string[] $taken
     */
    public static function field(string $wanted, string $label, array $taken): string
    {
        $base = $wanted !== '' ? $wanted : ApplicationHelper::stringURLSafe($label);
        $base = trim(preg_replace('/[^a-z0-9]+/', '_', strtolower($base)), '_');
        $base = rtrim(mb_substr(preg_match('/^[a-z]/', $base) ? $base : 'field_' . $base, 0, 58), '_');

        return self::free($base, '_', static fn (string $name) => \in_array($name, $taken, true));
    }

    /** @param callable(string): bool $taken */
    public static function alias(string $wanted, string $title, callable $taken): string
    {
        $base = mb_substr(ApplicationHelper::stringURLSafe($wanted !== '' ? $wanted : $title), 0, 180);

        return self::free(trim($base, '-') !== '' ? $base : Factory::getDate()->format('YmdHis'), '-', $taken);
    }

    /** @param callable(string): bool $taken */
    private static function free(string $base, string $glue, callable $taken): string
    {
        $name = $base;

        for ($i = 2; $taken($name); $i++) {
            $name = $base . $glue . $i;
        }

        return $name;
    }
}

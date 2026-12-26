<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Access;

use Joomla\CMS\Factory;
use Joomla\Utilities\IpHelper;

\defined('_JEXEC') or die;

/** Tells guests apart without storing their address: only this site can make the same text from it again. */
final class Visitor
{
    public static function address(): string
    {
        return self::sign(IpHelper::getIp());
    }

    public static function sign(string $ip): string
    {
        $bytes = str_contains($ip, ':') && !str_contains($ip, '.') ? @inet_pton($ip) : false;

        // One household or phone has millions of these addresses. The first half is what stays the same.
        return hash_hmac('sha256', 'joomcck:address' . ($bytes ? bin2hex(substr($bytes, 0, 8)) : $ip), (string) Factory::getApplication()->get('secret'));
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Activity;

use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** The link "No more mails" in a mail. It works without logging in, and only for the person who got the mail. */
final class StopLink
{
    public static function of(int $userId): string
    {
        return Uri::root() . 'index.php?option=com_joomcck&task=message.stop&person=' . $userId . '&key=' . self::key($userId);
    }

    public static function fits(int $userId, string $key): bool
    {
        return $userId > 0 && hash_equals(self::key($userId), $key);
    }

    private static function key(int $userId): string
    {
        return hash_hmac('sha256', 'joomcck-stop:' . $userId, (string) Factory::getApplication()->get('secret'));
    }
}

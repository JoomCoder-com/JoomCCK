<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Form;

use Joomla\CMS\Factory;

\defined('_JEXEC') or die;

/** A day and a time. People type it in their own time zone, and it is stored in UTC. */
final class Moment
{
    private const TYPED = 'Y-m-d\TH:i';

    private const STORED = 'Y-m-d H:i:s';

    /** The time zone of this person, or the one of the website. */
    public static function zone(): \DateTimeZone
    {
        $app  = Factory::getApplication();
        $site = (string) $app->get('offset', 'UTC');

        return new \DateTimeZone((string) ($app->getIdentity()?->getParam('timezone', $site) ?: $site));
    }

    /** As it is stored, or null when there is no such moment. */
    public static function stored(string $typed, string $format = self::TYPED, ?\DateTimeZone $zone = null): ?string
    {
        $date = \DateTimeImmutable::createFromFormat('!' . $format, $typed, $zone ?? self::zone());

        // The night the clocks go forward has an hour that does not exist.
        return $date && $date->format($format) === $typed
            ? $date->setTimezone(new \DateTimeZone('UTC'))->format(self::STORED)
            : null;
    }

    /** As people type it. */
    public static function typed(?string $stored, string $format = self::TYPED, ?\DateTimeZone $zone = null): string
    {
        return (string) $stored === '' ? '' : (new \DateTimeImmutable($stored, new \DateTimeZone('UTC')))
            ->setTimezone($zone ?? self::zone())
            ->format($format);
    }
}

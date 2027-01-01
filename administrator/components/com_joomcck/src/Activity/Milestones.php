<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Activity;

use Joomla\CMS\Factory;

\defined('_JEXEC') or die;

/** Works out what a change of a record means for people, and when time itself changes something next. */
final class Milestones
{
    /** Did people hear of the record? Not yet, or yes, or yes and it was changed since but waits for approval. */
    public const UNKNOWN = 0;
    public const KNOWN   = 1;
    public const CHANGED = 2;

    /** What has to be in a row for this. */
    public const COLUMNS = ['state', 'featured', 'announced', 'publish_up', 'publish_down', 'featured_down'];

    /**
     * Also writes into the row what people know of it now, and its next date.
     *
     * @param object      $row      The record as it will be
     * @param object|null $had      As it was, or null for a new one
     * @param bool        $isEdited Were answers changed, and not only the state?
     * @param bool        $waits    Does somebody else have to publish it?
     *
     * @return Happening[]
     */
    public static function reached(object $row, ?object $had, bool $isEdited, bool $waits): array
    {
        $now    = Factory::getDate()->toSql();
        $state  = (int) $row->state;
        $before = $had === null ? null : (int) $had->state;
        $known  = (int) ($had->announced ?? self::UNKNOWN);
        $told   = match (true) {
            $state === 1 && $before !== null && $before !== 1 => [Happening::RecordApproved],
            $state === 1 && $before === 1 && $isEdited        => [Happening::RecordChanged],
            $state === 0 && $waits && $isEdited               => [Happening::RecordWaits],
            $state === 0 && $before === 1                     => [Happening::RecordUnpublished],
            $state === 0 && $isEdited && $before !== null     => [Happening::RecordChanged],
            $state === 2 && $before !== 2                     => [Happening::RecordArchived],
            $state === -2 && $before !== -2                   => [Happening::RecordDeleted],
            default                                           => [],
        };

        if (self::isOpen($row, $now) && $known !== self::KNOWN) {
            // A record that is new for people is not "changed" for them as well.
            $told  = [...array_filter($told, static fn (Happening $one) => $one !== Happening::RecordChanged), $known === self::UNKNOWN ? Happening::RecordNew : Happening::RecordChanged];
            $known = self::KNOWN;
        } elseif ($known === self::KNOWN && $state === 0 && $isEdited) {
            $known = self::CHANGED;
        }

        if ($had !== null && (int) $row->featured === 1 && (int) $had->featured !== 1) {
            $told[] = Happening::RecordFeatured;
        }

        $row->announced = $known;
        $row->next_date = self::next($row, $now);

        return array_values($told);
    }

    /**
     * What happened because its time came. Changes the row in the same way.
     *
     * @param object $row With "next_date", the first moment nobody looked at yet
     *
     * @return Happening[]
     */
    public static function passed(object $row): array
    {
        $now  = Factory::getDate()->toSql();
        $came = static fn (?string $date): bool => $date !== null && $date >= $row->next_date && $date <= $now;
        $told = [];

        if (self::isOpen($row, $now) && (int) $row->announced !== self::KNOWN) {
            $told[]         = (int) $row->announced === self::UNKNOWN ? Happening::RecordNew : Happening::RecordChanged;
            $row->announced = self::KNOWN;
        }

        if ((int) $row->state === 1 && $came($row->publish_down)) {
            $told[] = Happening::RecordEnded;
        }

        if ($came($row->featured_down)) {
            $told[]             = Happening::RecordFeaturedOver;
            $row->featured      = 0;
            $row->featured_down = null;
        }

        $row->next_date = self::next($row, $now);

        return $told;
    }

    private static function isOpen(object $row, string $now): bool
    {
        return (int) $row->state === 1
            && ($row->publish_up === null || $row->publish_up <= $now)
            && ($row->publish_down === null || $row->publish_down > $now);
    }

    private static function next(object $row, string $now): ?string
    {
        $dates = array_filter([$row->publish_up, $row->publish_down, $row->featured_down], static fn (?string $date) => $date !== null && $date > $now);

        return $dates === [] ? null : min($dates);
    }
}

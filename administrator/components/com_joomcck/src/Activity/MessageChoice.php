<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Activity;

\defined('_JEXEC') or die;

/** What one person wants to hear, and how often mails come. */
final class MessageChoice
{
    public const NEVER = 'never';
    /** How often => what has to pass since the last mail; the first one is usual */
    public const SCHEDULES = ['now' => '', 'day' => '-1 day', 'week' => '-7 days', 'month' => '-1 month', 'quarter' => '-3 months', self::NEVER => null];

    /** @param array<int, string[]> $muted App id => what they don't want to hear, as the names of Happening */
    public function __construct(
        public readonly int $userId,
        public readonly string $schedule = 'now',
        /** The language of the mails; empty for the one of the account */
        public readonly string $language = '',
        public readonly array $muted = [],
        /** When the last mail came */
        public readonly ?string $mailed = null
    ) {
    }

    public function wants(Happening $what, int $appId): bool
    {
        return !\in_array($what->value, $this->muted[$appId] ?? [], true);
    }

    public function getsMails(): bool
    {
        return $this->schedule !== self::NEVER;
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Activity;

use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Translations;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** What an App tells people about, and how: the settings "messages" of the App, or what is usual. */
final class MessageRules
{
    public const NOBODY    = 'nobody';
    /** Who wrote the record or the comment it is about */
    public const AUTHOR    = 'author';
    public const FOLLOWERS = 'followers';
    /** Who can publish it */
    public const TEAM      = 'team';

    /** Who can hear of it. The first one is usual. */
    private const READERS = [
        'record.new'          => [self::FOLLOWERS, self::NOBODY],
        'record.waits'        => [self::TEAM, self::NOBODY],
        'record.approved'     => [self::AUTHOR, self::NOBODY],
        'record.changed'      => [self::FOLLOWERS, self::AUTHOR, self::NOBODY],
        'record.unpublished'  => [self::AUTHOR, self::NOBODY],
        'record.archived'     => [self::AUTHOR, self::FOLLOWERS, self::NOBODY],
        'record.deleted'      => [self::AUTHOR, self::NOBODY],
        'record.featured'     => [self::AUTHOR, self::FOLLOWERS, self::NOBODY],
        'record.featured_over' => [self::AUTHOR, self::FOLLOWERS, self::NOBODY],
        'record.ended'        => [self::AUTHOR, self::NOBODY],
        'record.tagged'       => [self::NOBODY, self::AUTHOR, self::FOLLOWERS],
        'record.rated'        => [self::AUTHOR, self::FOLLOWERS, self::NOBODY],
        'comment.new'         => [self::FOLLOWERS, self::AUTHOR, self::NOBODY],
        'comment.answered'    => [self::AUTHOR, self::NOBODY],
        'comment.waits'       => [self::TEAM, self::NOBODY],
        'comment.approved'    => [self::AUTHOR, self::NOBODY],
        'comment.changed'     => [self::NOBODY, self::AUTHOR],
        'comment.unpublished' => [self::AUTHOR, self::NOBODY],
        'comment.deleted'     => [self::AUTHOR, self::NOBODY],
        'comment.rated'       => [self::AUTHOR, self::NOBODY],
    ];

    /** These can come often, so they are only on the website until somebody wants mails about them. */
    private const QUIET = ['record.changed', 'record.tagged', 'record.rated', 'comment.changed', 'comment.rated'];

    private function __construct(private readonly AppDefinition $app)
    {
    }

    public static function of(AppDefinition $app): self
    {
        return new self($app);
    }

    /** @return string[] The first one is usual */
    public static function readersOf(Happening $what): array
    {
        return self::READERS[$what->value];
    }

    public static function isLoud(Happening $what): bool
    {
        return !\in_array($what->value, self::QUIET, true);
    }

    /** What an App says about this is below "params.messages.<key>". */
    public static function key(Happening $what): string
    {
        return str_replace('.', '_', $what->value);
    }

    /** @return string NOBODY, AUTHOR, FOLLOWERS or TEAM */
    public function readers(Happening $what): string
    {
        $chosen = (string) $this->setting($what, 'to', '');

        return \in_array($chosen, self::READERS[$what->value], true) ? $chosen : self::READERS[$what->value][0];
    }

    public function isMailed(Happening $what): bool
    {
        return (int) $this->setting($what, 'mail', (int) self::isLoud($what)) === 1;
    }

    /** The own text of the App, or the usual one, with its words still in it: "{user} answered your comment on {title}" */
    public function text(Happening $what): string
    {
        $own = trim((string) $this->setting($what, 'text', ''));

        return $own !== '' ? Translations::words($own) : Text::_('COM_JOOMCCK_MESSAGE_' . strtoupper(self::key($what)));
    }

    /** Can people leave out what they don't want to hear? */
    public function canChoose(): bool
    {
        return (int) $this->app->params->get('messages.choice', 1) === 1;
    }

    /** @return Happening[] What somebody is told about */
    public function told(): array
    {
        return array_values(array_filter(Happening::cases(), fn (Happening $what) => $this->readers($what) !== self::NOBODY));
    }

    private function setting(Happening $what, string $name, mixed $usual): mixed
    {
        return $this->app->params->get('messages.' . self::key($what) . '.' . $name, $usual);
    }
}

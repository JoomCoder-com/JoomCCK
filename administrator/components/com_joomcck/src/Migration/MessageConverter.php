<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Migration;

use JoomCoder\Component\Joomcck\Administrator\Activity\Happening;
use JoomCoder\Component\Joomcck\Administrator\Activity\MessageRules;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** What people can follow in an App, and what it tells them: the settings "events" of a section. */
final class MessageConverter
{
    /** What happened => its name in version 6, and who heard of it there */
    public const EVENTS = [
        'record.new'          => ['record_new', MessageRules::FOLLOWERS],
        'record.waits'        => ['record_wait_approve', MessageRules::TEAM],
        'record.approved'     => ['record_approved', MessageRules::AUTHOR],
        'record.changed'      => ['record_edited', MessageRules::FOLLOWERS],
        'record.unpublished'  => ['record_unpublished', MessageRules::AUTHOR],
        'record.deleted'      => ['record_deleted', MessageRules::AUTHOR],
        'record.featured'     => ['record_featured', MessageRules::FOLLOWERS],
        'record.featured_over' => ['record_featured_expired', MessageRules::AUTHOR],
        'record.ended'        => ['record_expired', MessageRules::AUTHOR],
        'record.tagged'       => ['record_tagged', MessageRules::FOLLOWERS],
        'record.rated'        => ['record_rated', MessageRules::FOLLOWERS],
        'comment.new'         => ['comment_new', MessageRules::FOLLOWERS],
        'comment.answered'    => ['comment_reply', MessageRules::AUTHOR],
        'comment.approved'    => ['comment_approved', MessageRules::AUTHOR],
        'comment.unpublished' => ['comment_unpublished', MessageRules::AUTHOR],
        'comment.deleted'     => ['comment_deleted', MessageRules::AUTHOR],
        'comment.rated'       => ['comment_rated', MessageRules::AUTHOR],
    ];

    /** What people can follow => its name in version 6 */
    private const KINDS = ['app' => 'section', 'category' => 'category', 'record' => 'record', 'author' => 'user'];

    /** The codes in a text => what they are here */
    private const WORDS = [
        'USER' => '{user}', 'TITLE' => '{title}', 'RECORD' => '{title}', 'SECTION' => '{app}', 'AUTHOR' => '{author}', 'BY' => '{author}', 'RATE' => '{stars}',
    ];

    public function __construct(private readonly Levels $levels, private readonly Notes $notes)
    {
    }

    /**
     * @param array<int, array{old: object, name: string, type: ?string}> $fields Of all content types, by number
     *
     * @return array<string, mixed> Settings of the App
     */
    public function rules(Registry $section, string $title, array $fields): array
    {
        $kinds  = array_filter(array_map(fn (string $kind) => $this->levels->kept($section->get('events.subscribe_' . $kind, 0), $title, $this->notes), self::KINDS));
        $access = array_reduce($kinds, fn (?int $all, int $one) => $all === null ? $one : $this->levels->strictest($all, $one)) ?? 2;

        if (\count(array_unique($kinds)) > 1) {
            $this->notes->add('follow_levels', $title);
        }

        return [
            'follow'        => array_keys($kinds),
            'follow_access' => $access,
            'messages'      => ['choice' => (int) ((int) $section->get('events.user_manage', 1) === 1)] + $this->messages($section, $title, $access, $fields),
        ];
    }

    /** @return array<string, array<string, mixed>> Only what is different from what is usual here */
    private function messages(Registry $section, string $title, int $access, array $fields): array
    {
        $isOn     = static fn (string $kind): bool => (int) $section->get('events.subscribe_' . $kind, 1) !== 0;
        $ofPlaces = $isOn('section') || $isOn('category') || $isOn('user');
        $ofRecord = $isOn('record');
        $messages = [];

        foreach (self::EVENTS as $name => [$old, $readers]) {
            $what  = Happening::from($name);
            $usual = MessageRules::readersOf($what)[0];
            $level = (int) $section->get('events.event.' . $old . '.notif', 2);

            // When nobody could follow a record, its author heard nothing either.
            if ($level === 0 || !(\in_array($what, [Happening::RecordNew, Happening::RecordWaits], true) ? $ofPlaces : $ofRecord)) {
                $messages[MessageRules::key($what)] = ['to' => MessageRules::NOBODY];
                continue;
            }

            // An author always heard of it, but of the others only those in this level.
            if ($readers === MessageRules::FOLLOWERS && $level > 1 && $this->levels->strictest($level, $access) !== $access) {
                $this->notes->add('message_levels', $title, $what->title());
            }

            $messages[MessageRules::key($what)] = array_filter([
                'to'   => $readers === $usual ? null : $readers,
                // There was a mail about everything.
                'mail' => MessageRules::isLoud($what) ? null : 1,
                'text' => $this->text((string) $section->get('events.event.' . $old . '.msg_pers', ''), $old, $title, $fields) ?: null,
            ], static fn (mixed $value) => $value !== null);
        }

        return array_filter($messages);
    }

    /** The own text for a message, or nothing for the usual one. */
    private function text(string $own, string $event, string $title, array $fields): string
    {
        $own = trim($own);

        if (preg_match('/^[A-Z][A-Z0-9_]*$/', $own) === 1) {
            // The text of a language file has the old codes in it.
            $own === 'EVENT_' . strtoupper($event) . '_PERS' || $this->notes->add('message_text', $title, $own);

            return '';
        }

        $text = preg_replace_callback('/\[([^\[\]]*)\]/', function (array $code) use ($fields, $title): string {
            $field = $fields[(int) $code[1]] ?? null;

            if (isset(self::WORDS[$code[1]])) {
                return self::WORDS[$code[1]];
            }

            if (ctype_digit($code[1]) && $field !== null && \in_array($field['type'], FormConverter::WITH_TEXT, true)) {
                return '{fields.' . $field['name'] . '}';
            }

            $this->notes->add('message_text', $title, $code[0]);

            return '';
        }, strtr(html_entity_decode(strip_tags($own), ENT_QUOTES | ENT_HTML5, 'UTF-8'), '{}', '()'));

        return mb_substr(trim((string) preg_replace('/\s+/u', ' ', $text)), 0, 255);
    }
}

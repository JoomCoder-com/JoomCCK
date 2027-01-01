<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Migration;

use JoomCoder\Component\Joomcck\Administrator\Activity\MessageChoice;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/**
 * Copies how often people want mails, in which language, and what they don't want to hear. Taking the upgrade back leaves
 * this where it is: who wants no mails gets none.
 */
final class ChoiceStep implements Step
{
    private const BATCH = 500;

    /** The numbers that version 6 gave to them; 0 was "no mails" */
    private const SCHEDULES = [MessageChoice::NEVER, 'now', 'day', 'week', 'month', 'quarter'];

    public function __construct(private readonly DatabaseInterface $db, private readonly Version6 $source, private readonly Notes $notes)
    {
    }

    public function total(): int
    {
        return $this->source->count('user_options');
    }

    public function inTransaction(): bool
    {
        return true;
    }

    public function next(int $lastId): ?array
    {
        $choices = $this->source->after('user_options', $lastId, self::BATCH);

        if ($choices === []) {
            $this->noteMails();

            return null;
        }

        $people = array_flip($this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName('id'))
                ->from($this->db->quoteName('#__users'))
                ->where($this->db->quoteName('id') . ' IN (' . implode(',', array_map(static fn (object $old) => (int) $old->user_id, $choices)) . ')')
        )->loadColumn() ?: []);
        $rows   = array_map($this->row(...), array_filter($choices, static fn (object $old) => isset($people[(int) $old->user_id])));

        if ($rows !== []) {
            // Some people have several rows, and version 6 used the first one.
            $this->db->setQuery(
                'INSERT IGNORE INTO ' . $this->db->quoteName('#__joomcck_message_choices')
                . ' (' . implode(',', $this->db->quoteName(['user_id', 'schedule', 'language', 'muted', 'mailed'])) . ') VALUES (' . implode('),(', $rows) . ')'
            )->execute();
        }

        return ['lastId' => (int) end($choices)->id, 'done' => \count($choices)];
    }

    /** One row, ready for a query */
    private function row(object $old): string
    {
        $params   = Version6::params($old->params);
        $language = Version6::language($params->get('language'));
        $mailed   = Version6::date($old->lastsend);
        $muted    = [];

        foreach ((array) Version6::part($params, 'notification')->toArray() as $appId => $answers) {
            $names = array_keys(array_filter(
                MessageConverter::EVENTS,
                static fn (array $event) => \is_array($answers) && (string) ($answers[$event[0]] ?? '') === '0'
            ));

            if ((int) $appId > 0 && $names !== []) {
                $muted[(int) $appId] = $names;
            }
        }

        return implode(',', [
            (int) $old->user_id,
            $this->db->quote(self::SCHEDULES[(int) $old->schedule] ?? 'now'),
            $this->db->quote($language === '*' ? '' : $language),
            $this->db->quote(json_encode((object) $muted, JSON_THROW_ON_ERROR)),
            $mailed === null ? 'NULL' : $this->db->quote($mailed),
        ]);
    }

    /** Mails needed a cron job that somebody had to set up. Here they come by themselves, which can be a surprise. */
    private function noteMails(): void
    {
        $isNew = $this->source->has('notifications') && $this->db->setQuery(
            $this->db->createQuery()->select('COUNT(*) > 0 AND MAX(' . $this->db->quoteName('alerted') . ') = 0')->from($this->db->quoteName('#__js_res_notifications'))
        )->loadResult();

        $isNew && $this->notes->add('mails_new');
    }
}

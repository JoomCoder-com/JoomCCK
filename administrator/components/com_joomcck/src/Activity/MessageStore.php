<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Activity;

use JoomCoder\Component\Joomcck\Administrator\Migration\BulkInsert;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

\defined('_JEXEC') or die;

/** The messages people have, and what they want to hear. Everybody only reaches their own: each query asks for the person. */
final class MessageStore
{
    private const TABLE   = '#__joomcck_messages';
    private const CHOICES = '#__joomcck_message_choices';

    /** No mail, a mail that is still to come, and one that was sent */
    public const SILENT = 0;
    public const WAITS  = 1;
    public const SENT   = 2;

    private const MOST_TRIES = 12;

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @param array<int, bool> $people Who is told => do they get a mail?
     * @param object           $about  app_id, record_id, comment_id, by_id, by_name and title
     */
    public function add(Happening $what, array $people, object $about, array $more): void
    {
        if ($people === []) {
            return;
        }

        $now  = Factory::getDate()->toSql();
        $row  = (array) $about + ['event' => $what->value, 'more' => $more === [] ? '' : json_encode($more, JSON_THROW_ON_ERROR), 'created' => $now];
        $rows = [];

        // Ten ratings are one message until somebody reads it, and one mail.
        if (!MessageRules::isLoud($what)) {
            $known = $this->db->setQuery($this->again($what, array_keys($people), $about)->select($this->db->quoteName('id') . ', ' . $this->db->quoteName('user_id')))->loadAssocList('id', 'user_id') ?: [];

            foreach (array_chunk(array_keys($known), 1000) as $ids) {
                $query = $this->db->createQuery()->update($this->db->quoteName(self::TABLE))->where($this->db->quoteName('id') . ' IN (' . implode(',', $ids) . ')');

                foreach (array_intersect_key($row, array_flip(['by_id', 'by_name', 'title', 'more', 'created'])) as $name => $value) {
                    $query->set($this->db->quoteName($name) . ' = ' . $this->db->quote((string) $value));
                }

                $this->db->setQuery($query)->execute();
            }

            $people = array_diff_key($people, array_flip($known));
        }

        foreach ($people as $userId => $getsMail) {
            $rows[] = (object) (['user_id' => (int) $userId, 'mail' => $getsMail ? self::WAITS : self::SILENT] + $row);
        }

        BulkInsert::run($this->db, self::TABLE, $rows);
    }

    // ---- Mails

    /** @return int[] People who have to get a mail now. Who just had one that did not get out is not among them. */
    public function due(int $most): array
    {
        $now   = Factory::getDate()->toSql();
        $often = [$this->db->quoteName('c.user_id') . ' IS NULL', $this->db->quoteName('c.schedule') . ' = ' . $this->db->quote('now')];

        foreach (array_filter(MessageChoice::SCHEDULES) as $name => $interval) {
            $often[] = '(' . $this->db->quoteName('c.schedule') . ' = ' . $this->db->quote($name) . ' AND (' . $this->db->quoteName('c.mailed') . ' IS NULL OR '
                . $this->db->quoteName('c.mailed') . ' <= ' . $this->db->quote(Factory::getDate($interval)->toSql()) . '))';
        }

        $query = $this->db->createQuery()
            ->select('DISTINCT ' . $this->db->quoteName('m.user_id'))
            ->from($this->db->quoteName(self::TABLE, 'm'))
            ->join('INNER', $this->db->quoteName('#__users', 'u'), $this->db->quoteName('u.id') . ' = ' . $this->db->quoteName('m.user_id') . ' AND ' . $this->db->quoteName('u.block') . ' = 0')
            ->join('LEFT', $this->db->quoteName(self::CHOICES, 'c'), $this->db->quoteName('c.user_id') . ' = ' . $this->db->quoteName('m.user_id'))
            ->where($this->db->quoteName('m.mail') . ' = ' . self::WAITS)
            ->where('(' . implode(' OR ', $often) . ')')
            ->where('(' . $this->db->quoteName('c.retry_at') . ' IS NULL OR ' . $this->db->quoteName('c.retry_at') . ' <= ' . $this->db->quote($now) . ')');

        return array_map('intval', $this->db->setQuery($query, 0, $most)->loadColumn() ?: []);
    }

    /** @return array{ids: int[], items: Message[]} All that wait for a mail to this person, and the newest of them, the oldest first */
    public function waiting(int $userId, int $most): array
    {
        $query = $this->of($userId)->where($this->db->quoteName('mail') . ' = ' . self::WAITS)->order($this->db->quoteName(['created', 'id']));
        $ids   = array_map('intval', $this->db->setQuery((clone $query)->select($this->db->quoteName('id')))->loadColumn() ?: []);
        $items = $ids === [] ? [] : $this->db->setQuery($query->select('*')->where($this->db->quoteName('id') . ' IN (' . implode(',', \array_slice($ids, -$most)) . ')'))->loadObjectList();

        return ['ids' => $ids, 'items' => self::messages($items)];
    }

    /** @param int[] $ids @return bool Were they still waiting? */
    public function take(array $ids): bool
    {
        if ($ids === []) {
            return false;
        }

        $this->db->setQuery($this->mark(self::SENT)->where($this->db->quoteName('id') . ' IN (' . implode(',', $ids) . ')')->where($this->db->quoteName('mail') . ' = ' . self::WAITS))->execute();

        return $this->db->getAffectedRows() > 0;
    }

    /** @param int[] $ids */
    public function giveBack(array $ids): void
    {
        $this->db->setQuery($this->mark(self::WAITS)->where($this->db->quoteName('id') . ' IN (' . implode(',', $ids) . ')'))->execute();
    }

    public function sent(int $userId): void
    {
        $now = $this->db->quote(Factory::getDate()->toSql());
        $this->put($userId, ['mailed' => $now, 'failures' => '0', 'retry_at' => 'NULL']);
    }

    /** The next try comes later each time. After some days nobody tries any more, until there is something new. */
    public function failed(int $userId): void
    {
        $failures = $this->db->quoteName('failures');
        $later    = fn (string $count): string => 'DATE_ADD(' . $this->db->quote(Factory::getDate()->toSql()) . ', INTERVAL 10 * ' . $count . ' * ' . $count . ' MINUTE)';
        $this->put($userId, ['failures' => '1', 'retry_at' => $later('1')], ['failures' => $failures . ' + 1', 'retry_at' => $later($failures)]);

        $tries = (int) $this->db->setQuery(
            $this->db->createQuery()->select($failures)->from($this->db->quoteName(self::CHOICES))->where($this->db->quoteName('user_id') . ' = ' . $userId)
        )->loadResult();

        if ($tries >= self::MOST_TRIES) {
            $this->stopWaiting($userId);
            $this->put($userId, ['failures' => '0']);
        }
    }

    /** No mails any more, as the link in each of them says. What people want to hear on the website stays as it is. */
    public function stopMails(int $userId): void
    {
        $this->put($userId, ['schedule' => $this->db->quote(MessageChoice::NEVER)]);
        $this->stopWaiting($userId);
    }

    /** Old messages, and all about people who are gone. */
    public function tidy(): void
    {
        $name = fn (string $column): string => $this->db->quoteName($column);
        $ago  = fn (string $time): string => $this->db->quote(Factory::getDate($time)->toSql());

        $this->db->setQuery(
            $this->db->createQuery()->delete($name(self::TABLE))->where($name('read_at') . ' <= ' . $ago('-90 days') . ' OR ' . $name('created') . ' <= ' . $ago('-1 year'))
        )->execute();
        // The longest time between two mails is three months.
        $this->db->setQuery($this->mark(self::SILENT)->where($name('mail') . ' = ' . self::WAITS)->where($name('created') . ' <= ' . $ago('-100 days')))->execute();

        foreach ([self::TABLE, self::CHOICES, '#__joomcck_follows'] as $table) {
            $this->db->setQuery('DELETE FROM ' . $name($table) . ' WHERE ' . $name('user_id') . ' NOT IN (SELECT ' . $name('id') . ' FROM ' . $name('#__users') . ')')->execute();
        }
    }

    private function mark(int $mail): QueryInterface
    {
        return $this->db->createQuery()->update($this->db->quoteName(self::TABLE))->set($this->db->quoteName('mail') . ' = ' . $mail);
    }

    private function stopWaiting(int $userId): void
    {
        $this->db->setQuery($this->mark(self::SILENT)->where($this->db->quoteName('user_id') . ' = ' . $userId)->where($this->db->quoteName('mail') . ' = ' . self::WAITS))->execute();
    }

    /**
     * Writes into the row of a person, which may not be there yet.
     *
     * @param array<string, string>      $values  As SQL
     * @param array<string, string>|null $changes When a row that is there gets something else
     */
    private function put(int $userId, array $values, ?array $changes = null): void
    {
        $row = ['user_id' => (string) $userId] + $values + ['muted' => "''"];
        $set = array_map(fn (string $name, string $value) => $this->db->quoteName($name) . ' = ' . $value, array_keys($changes ?? $values), $changes ?? $values);

        $this->db->setQuery(
            'INSERT INTO ' . $this->db->quoteName(self::CHOICES) . ' (' . implode(', ', $this->db->quoteName(array_keys($row))) . ')'
            . ' VALUES (' . implode(', ', $row) . ') ON DUPLICATE KEY UPDATE ' . implode(', ', $set)
        )->execute();
    }

    // ---- The page "My messages"

    public function unread(int $userId): int
    {
        return (int) $this->db->setQuery($this->of($userId)->select('COUNT(*)')->where($this->db->quoteName('read_at') . ' IS NULL'))->loadResult();
    }

    /** @return array{total: int, items: Message[]} The newest first */
    public function page(int $userId, bool $onlyNew, int $start, int $limit): array
    {
        $query = $this->of($userId);

        if ($onlyNew) {
            $query->where($this->db->quoteName('read_at') . ' IS NULL');
        }

        $total = (int) $this->db->setQuery((clone $query)->select('COUNT(*)'))->loadResult();
        $query->select('*')->order($this->db->quoteName('created') . ' DESC, ' . $this->db->quoteName('id') . ' DESC');

        return ['total' => $total, 'items' => self::messages($this->db->setQuery($query, max(0, $start), $limit)->loadObjectList() ?: [])];
    }

    /** @param int $id One of them, or 0 for all */
    public function read(int $userId, int $id = 0): void
    {
        $this->markRead($userId, $id === 0 ? '' : $this->db->quoteName('id') . ' = ' . $id);
    }

    /** Somebody looked at the record, so these are not new any more. */
    public function readAbout(int $userId, int $recordId): void
    {
        $this->markRead($userId, $this->db->quoteName('record_id') . ' = ' . $recordId);
    }

    /** @param int $id One of them, or 0 for all that are read */
    public function remove(int $userId, int $id = 0): void
    {
        $query = $this->db->createQuery()
            ->delete($this->db->quoteName(self::TABLE))
            ->where($this->db->quoteName('user_id') . ' = :user')
            ->where($id === 0 ? $this->db->quoteName('read_at') . ' IS NOT NULL' : $this->db->quoteName('id') . ' = ' . $id)
            ->bind(':user', $userId, ParameterType::INTEGER);
        $this->db->setQuery($query)->execute();
    }

    public function choice(int $userId): MessageChoice
    {
        return $this->choices([$userId])[$userId] ?? new MessageChoice($userId);
    }

    /**
     * What people chose. Who never did is not in it.
     *
     * @param int[] $userIds
     *
     * @return array<int, MessageChoice> By person
     */
    public function choices(array $userIds): array
    {
        $found = [];

        foreach (array_chunk(array_map('intval', $userIds), 1000) as $some) {
            $query = $this->db->createQuery()
                ->select('*')
                ->from($this->db->quoteName(self::CHOICES))
                ->where($this->db->quoteName('user_id') . ' IN (' . implode(',', $some) . ')');

            foreach ($this->db->setQuery($query)->loadObjectList() ?: [] as $row) {
                $found[(int) $row->user_id] = new MessageChoice(
                    (int) $row->user_id,
                    (string) $row->schedule,
                    (string) $row->language,
                    array_map(static fn (mixed $names) => (array) $names, (array) json_decode((string) $row->muted, true)),
                    $row->mailed
                );
            }
        }

        return $found;
    }

    /** @return int[] The Apps in which somebody follows, wrote or heard something, or said what they don't want to hear */
    public function appsOf(int $userId): array
    {
        $name = fn (string $column): string => $this->db->quoteName($column);
        $from = [
            $name('app_id') . ' FROM ' . $name('#__joomcck_follows') . ' WHERE ' . $name('user_id'),
            $name('app_id') . ' FROM ' . $name(self::TABLE) . ' WHERE ' . $name('user_id'),
            $name('app_id') . ' FROM ' . $name('#__joomcck_records') . ' WHERE ' . $name('created_by'),
            $name('r.app_id') . ' FROM ' . $this->db->quoteName('#__joomcck_comments', 'c') . ' INNER JOIN ' . $this->db->quoteName('#__joomcck_records', 'r') . ' ON ' . $name('r.id') . ' = ' . $name('c.record_id') . ' WHERE ' . $name('c.user_id'),
        ];
        $ids  = $this->db->setQuery(implode(' UNION ', array_map(static fn (string $one) => "SELECT $one = $userId", $from)))->loadColumn() ?: [];

        return array_values(array_unique([...array_map('intval', $ids), ...array_keys($this->choice($userId)->muted)]));
    }

    public function choose(MessageChoice $choice): void
    {
        $this->put($choice->userId, [
            'schedule' => $this->db->quote($choice->schedule),
            'language' => $this->db->quote($choice->language),
            'muted'    => $this->db->quote(json_encode((object) array_filter($choice->muted), JSON_THROW_ON_ERROR)),
        ]);

        if (!$choice->getsMails()) {
            $this->stopWaiting($choice->userId);
        }
    }

    private function of(int $userId): QueryInterface
    {
        return $this->db->createQuery()
            ->from($this->db->quoteName(self::TABLE))
            ->where($this->db->quoteName('user_id') . ' = ' . $userId);
    }

    /** The same message that nobody read yet. */
    private function again(Happening $what, array $userIds, object $about): QueryInterface
    {
        return $this->db->createQuery()
            ->from($this->db->quoteName(self::TABLE))
            ->where($this->db->quoteName('record_id') . ' = ' . (int) $about->record_id)
            ->where($this->db->quoteName('comment_id') . ' = ' . (int) $about->comment_id)
            ->where($this->db->quoteName('event') . ' = ' . $this->db->quote($what->value))
            ->where($this->db->quoteName('read_at') . ' IS NULL')
            ->where($this->db->quoteName('user_id') . ' IN (' . implode(',', array_map('intval', $userIds)) . ')');
    }

    private function markRead(int $userId, string $which): void
    {
        $query = $this->db->createQuery()
            ->update($this->db->quoteName(self::TABLE))
            ->set($this->db->quoteName('read_at') . ' = ' . $this->db->quote(Factory::getDate()->toSql()))
            // What was read needs no mail.
            ->set($this->db->quoteName('mail') . ' = IF(' . $this->db->quoteName('mail') . ' = ' . self::WAITS . ', ' . self::SILENT . ', ' . $this->db->quoteName('mail') . ')')
            ->where($this->db->quoteName('user_id') . ' = ' . $userId)
            ->where($this->db->quoteName('read_at') . ' IS NULL');

        if ($which !== '') {
            $query->where($which);
        }

        $this->db->setQuery($query)->execute();
    }

    /**
     * @param object[] $rows
     *
     * @return Message[]
     */
    private static function messages(array $rows): array
    {
        return array_map(static fn (object $row) => new Message(
            (int) $row->id,
            (int) $row->user_id,
            (int) $row->app_id,
            (int) $row->record_id,
            (int) $row->comment_id,
            Happening::from($row->event),
            (int) $row->by_id,
            (string) $row->by_name,
            (string) $row->title,
            (array) json_decode((string) $row->more, true),
            (string) $row->created,
            $row->read_at !== null
        ), array_values(array_filter($rows, static fn (object $row) => Happening::tryFrom($row->event) !== null)));
    }
}

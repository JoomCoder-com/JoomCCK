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

    public function choose(MessageChoice $choice): void
    {
        $values = [
            'user_id'  => (string) $choice->userId,
            'schedule' => $this->db->quote($choice->schedule),
            'language' => $this->db->quote($choice->language),
            'muted'    => $this->db->quote(json_encode((object) array_filter($choice->muted), JSON_THROW_ON_ERROR)),
        ];
        $changes = array_map(fn (string $name) => $this->db->quoteName($name) . ' = ' . $values[$name], ['schedule', 'language', 'muted']);

        $this->db->setQuery(
            'INSERT INTO ' . $this->db->quoteName(self::CHOICES) . ' (' . implode(', ', $this->db->quoteName(array_keys($values))) . ')'
            . ' VALUES (' . implode(', ', $values) . ') ON DUPLICATE KEY UPDATE ' . implode(', ', $changes)
        )->execute();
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

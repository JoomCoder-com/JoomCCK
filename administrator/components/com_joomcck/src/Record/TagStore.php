<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

use JoomCoder\Component\Joomcck\Administrator\Structure\Transaction;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** Reads and writes tags and their links to records. Asks for no permission: that is up to the caller. */
final class TagStore
{
    public const LENGTH = 100;

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * What people typed or chose, as clean titles, each one once.
     *
     * @return array<string, string> Word => title
     */
    public static function titles(mixed $input): array
    {
        $titles = [];

        foreach (\is_array($input) ? $input : [$input] as $title) {
            $title = \is_scalar($title) ? self::title((string) $title) : '';

            if ($title !== '') {
                // The space keeps PHP from making a number of "2027".
                $titles[self::word($title) . ' '] ??= $title;
            }
        }

        return $titles;
    }

    public static function title(string $title): string
    {
        $title = mb_check_encoding($title, 'UTF-8') ? $title : '';

        return trim(mb_substr(trim(preg_replace('/[\p{C}\s<>]+/u', ' ', $title)), 0, self::LENGTH));
    }

    /** Two titles with the same word are the same tag. */
    public static function word(string $title): string
    {
        return mb_strtolower($title);
    }

    /**
     * @param string[] $titles
     *
     * @return array<string, Tag> Word and a space => tag, for those that exist
     */
    public function find(array $titles): array
    {
        if ($titles === []) {
            return [];
        }

        $words = array_map(fn (string $title) => $this->db->quote(self::word($title)), array_values($titles));
        $query = $this->db->createQuery()
            ->select($this->db->quoteName(['id', 'title', 'word', 'hits']))
            ->from($this->db->quoteName('#__joomcck_tags'))
            ->where($this->db->quoteName('word') . ' IN (' . implode(',', $words) . ')');
        $found = [];

        foreach ($this->db->setQuery($query)->loadObjectList() ?: [] as $row) {
            $found[$row->word . ' '] = new Tag((int) $row->id, (string) $row->title, (int) $row->hits);
        }

        return $found;
    }

    /** The number of a tag, new or not. Two people can add the same one at the same moment. */
    public function make(string $title, int $userId): int
    {
        $row = [$this->db->quote($title), $this->db->quote(self::word($title)), $this->db->quote(Factory::getDate()->toSql()), $userId];
        $this->db->setQuery(
            'INSERT INTO ' . $this->db->quoteName('#__joomcck_tags')
            . ' (' . implode(',', $this->db->quoteName(['title', 'word', 'created', 'created_by'])) . ') VALUES (' . implode(',', $row) . ')'
            . ' ON DUPLICATE KEY UPDATE ' . $this->db->quoteName('id') . ' = LAST_INSERT_ID(' . $this->db->quoteName('id') . ')'
        )->execute();

        return (int) $this->db->insertid();
    }

    /** @return array<int, int> Tag id => who put it on the record, in order; read in the transaction that changes them */
    public function idsOf(int $recordId): array
    {
        $query = $this->db->createQuery()
            ->select($this->db->quoteName(['tag_id', 'created_by']))
            ->from($this->db->quoteName('#__joomcck_record_tags'))
            ->where($this->db->quoteName('record_id') . ' = ' . $recordId)
            ->order($this->db->quoteName(['ordering', 'tag_id']));

        return array_map('intval', $this->db->setQuery($query)->loadAssocList('tag_id', 'created_by') ?: []);
    }

    /**
     * The record has exactly these tags after it. Who added the ones it had already stays known.
     *
     * @param int[] $ids
     */
    public function put(int $recordId, array $ids, int $userId): void
    {
        $name = $this->db->quoteName('#__joomcck_record_tags');
        $ids  = array_values(array_unique(array_map('intval', $ids)));
        $gone = array_diff(array_keys($this->idsOf($recordId)), $ids);
        $now  = $this->db->quote(Factory::getDate()->toSql());

        if ($gone !== []) {
            $this->db->setQuery(
                $this->db->createQuery()
                    ->delete($name)
                    ->where($this->db->quoteName('record_id') . ' = ' . $recordId)
                    ->where($this->db->quoteName('tag_id') . ' IN (' . implode(',', $gone) . ')')
            )->execute();
        }

        if ($ids !== []) {
            $rows = array_map(static fn (int $id, int $place) => "($recordId,$id,$place,$now,$userId)", $ids, array_keys($ids));
            $this->db->setQuery(
                'INSERT INTO ' . $name . ' (' . implode(',', $this->db->quoteName(['record_id', 'tag_id', 'ordering', 'created', 'created_by'])) . ')'
                . ' VALUES ' . implode(',', $rows)
                . ' ON DUPLICATE KEY UPDATE ' . $this->db->quoteName('ordering') . ' = VALUES(' . $this->db->quoteName('ordering') . ')'
            )->execute();
        }
    }

    /** Somebody opened the list of a tag. */
    public function countHit(int $id): void
    {
        $this->db->setQuery(
            $this->db->createQuery()
                ->update($this->db->quoteName('#__joomcck_tags'))
                ->set($this->db->quoteName('hits') . ' = ' . $this->db->quoteName('hits') . ' + 1')
                ->where($this->db->quoteName('id') . ' = ' . $id)
        )->execute();
    }

    /**
     * For the people who manage tags: all of them, also those of records they cannot see.
     *
     * @return array{items: Tag[], total: int}
     */
    public function page(string $search, string $sort, bool $unused, int $start, int $limit): array
    {
        $db    = $this->db;
        $links = '(SELECT COUNT(*) FROM ' . $db->quoteName('#__joomcck_record_tags', 'l')
            . ' WHERE ' . $db->quoteName('l.tag_id') . ' = ' . $db->quoteName('t.id') . ')';
        $query = $db->createQuery()->select('COUNT(*)')->from($db->quoteName('#__joomcck_tags', 't'));

        if (trim($search) !== '') {
            $like = '%' . addcslashes(mb_substr(trim($search), 0, self::LENGTH), '%_\\') . '%';
            $query->where($db->quoteName('t.title') . ' LIKE :tag')->bind(':tag', $like, ParameterType::STRING);
        }

        if ($unused) {
            $query->where('NOT EXISTS ' . str_replace('COUNT(*)', '1', $links));
        }

        $total = (int) $db->setQuery($query)->loadResult();
        $query->clear('select')
            ->select($db->quoteName(['t.id', 't.title', 't.hits']))
            ->select($links . ' AS ' . $db->quoteName('records'))
            ->order(match ($sort) {
                'records' => $db->quoteName('records') . ' DESC, ',
                'hits'    => $db->quoteName('t.hits') . ' DESC, ',
                'newest'  => $db->quoteName('t.id') . ' DESC, ',
                default   => '',
            } . $db->quoteName('t.title') . ', ' . $db->quoteName('t.id'));

        return [
            'total' => $total,
            'items' => array_map(
                static fn (object $row) => new Tag((int) $row->id, (string) $row->title, (int) $row->hits, (int) $row->records),
                $db->setQuery($query, max(0, $start), $limit)->loadObjectList() ?: []
            ),
        ];
    }

    /** False when another tag has this title. */
    public function rename(int $id, string $title): bool
    {
        $other = $this->find([$title])[self::word($title) . ' '] ?? null;

        if ($other !== null && $other->id !== $id) {
            return false;
        }

        $row = (object) ['id' => $id, 'title' => $title, 'word' => self::word($title)];
        $this->db->updateObject('#__joomcck_tags', $row, 'id');

        return true;
    }

    /**
     * Records with one of these tags have the one that stays after it, and the others are gone.
     *
     * @param int[] $ids
     */
    public function merge(array $ids, int $into): void
    {
        $ids = array_values(array_diff(array_map('intval', $ids), [$into]));

        if ($ids === []) {
            return;
        }

        Transaction::run($this->db, function () use ($ids, $into): void {
            $db    = $this->db;
            $tags  = $db->quoteName('#__joomcck_tags');
            $links = $db->quoteName('#__joomcck_record_tags');
            $list  = implode(',', $ids);
            $count = (int) $db->setQuery(
                $db->createQuery()->select('SUM(' . $db->quoteName('hits') . ')')->from($tags)->where($db->quoteName('id') . ' IN (' . $list . ')')
            )->loadResult();

            // A record that has both already keeps its link to the one that stays.
            $db->setQuery('UPDATE IGNORE ' . $links . ' SET ' . $db->quoteName('tag_id') . ' = ' . $into . ' WHERE ' . $db->quoteName('tag_id') . ' IN (' . $list . ')')->execute();
            $this->delete($ids);
            $db->setQuery('UPDATE ' . $tags . ' SET ' . $db->quoteName('hits') . ' = ' . $db->quoteName('hits') . ' + ' . $count . ' WHERE ' . $db->quoteName('id') . ' = ' . $into)->execute();
        });
    }

    /** @param int[] $ids */
    public function delete(array $ids): void
    {
        $list = implode(',', array_map('intval', $ids) ?: [0]);

        Transaction::run($this->db, function () use ($list): void {
            foreach (['#__joomcck_record_tags' => 'tag_id', '#__joomcck_tags' => 'id'] as $table => $column) {
                $this->db->setQuery(
                    $this->db->createQuery()->delete($this->db->quoteName($table))->where($this->db->quoteName($column) . ' IN (' . $list . ')')
                )->execute();
            }
        });
    }

    public function exists(int $id): bool
    {
        return (int) $this->db->setQuery(
            $this->db->createQuery()->select('COUNT(*)')->from($this->db->quoteName('#__joomcck_tags'))->where($this->db->quoteName('id') . ' = ' . $id)
        )->loadResult() > 0;
    }
}

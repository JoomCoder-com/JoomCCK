<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Migration;

use JoomCoder\Component\Joomcck\Administrator\Access\Visitor;
use JoomCoder\Component\Joomcck\Administrator\Record\Ratings;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * Copies the ratings people gave. The result of a record came with the record: it stays what version 6 showed, until
 * somebody rates it again.
 */
final class VoteStep implements Step
{
    private const BATCH = 1000;

    /** The number version 6 gave to the only line. */
    private const SINGLE = 500;

    /** @var array<int, string[]> Type id => keys of its lines */
    private array $lines = [];

    public function __construct(private readonly DatabaseInterface $db, private readonly Version6 $source)
    {
    }

    public function total(): int
    {
        return $this->source->count('vote');
    }

    public function inTransaction(): bool
    {
        return true;
    }

    public function next(int $lastId): ?array
    {
        $votes = $this->source->after('vote', $lastId, self::BATCH);

        if ($votes === []) {
            return null;
        }

        $types = $this->typesOf(array_map(static fn (object $vote) => (int) $vote->ref_id, array_filter($votes, self::isOfRecord(...))));
        $rows  = [];

        foreach ($votes as $vote) {
            $typeId = self::isOfRecord($vote) ? $types[(int) $vote->ref_id] ?? 0 : 0;
            $line   = $typeId > 0 ? $this->lineOf($typeId, (int) $vote->idx) : null;

            if ($line === null) {
                continue;
            }

            $userId = max(0, (int) $vote->user_id);
            $rows[] = implode(',', [
                (int) $vote->ref_id,
                $this->db->quote($line),
                min(100, max(1, (int) $vote->vote)),
                $userId,
                $this->db->quote($userId > 0 ? '' : Visitor::sign((string) $vote->ip)),
                $this->db->quote(Version6::date($vote->ctime) ?? Factory::getDate()->toSql()),
            ]);
        }

        if ($rows !== []) {
            // Version 6 could store two votes of one person that came at the same moment.
            $this->db->setQuery('INSERT IGNORE INTO ' . $this->db->quoteName('#__joomcck_votes') . ' ('
                . implode(',', $this->db->quoteName(['record_id', 'line', 'value', 'user_id', 'address', 'created'])) . ') VALUES (' . implode('),(', $rows) . ')')->execute();
        }

        return ['lastId' => (int) end($votes)->id, 'done' => \count($votes)];
    }

    private static function isOfRecord(object $vote): bool
    {
        return $vote->ref_type === 'record';
    }

    /**
     * @param int[] $recordIds
     *
     * @return array<int, int> Record id => type id, for the records that came from version 6. It can have votes for
     *                         deleted ones, and that number can be a new record by now.
     */
    private function typesOf(array $recordIds): array
    {
        return $recordIds === [] ? [] : array_map('intval', $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName(['n.id', 'n.type_id']))
                ->from($this->db->quoteName('#__joomcck_records', 'n'))
                ->join('INNER', $this->db->quoteName('#__js_res_record', 'o'), $this->db->quoteName('o.id') . ' = ' . $this->db->quoteName('n.id'))
                ->where($this->db->quoteName('n.id') . ' IN (' . implode(',', array_unique($recordIds)) . ')')
        )->loadAssocList('id', 'type_id') ?: []);
    }

    private function lineOf(int $typeId, int $index): ?string
    {
        if (!isset($this->lines[$typeId])) {
            $params = $this->db->setQuery(
                $this->db->createQuery()
                    ->select($this->db->quoteName('params'))
                    ->from($this->db->quoteName('#__joomcck_types'))
                    ->where($this->db->quoteName('id') . ' = ' . $typeId)
            )->loadResult();
            $this->lines[$typeId] = array_map('strval', array_keys(Ratings::lines(new Registry($params))));
        }

        return $index === self::SINGLE ? '' : $this->lines[$typeId][$index] ?? null;
    }
}

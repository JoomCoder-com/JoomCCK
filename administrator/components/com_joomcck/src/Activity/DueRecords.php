<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Activity;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Records whose time came: one that is public from today on, one whose time is over, and one that is not featured any more. */
final class DueRecords
{
    public function __construct(private readonly DatabaseInterface $db, private readonly Announcer $announcer)
    {
    }

    /** @return bool Is there more to do? */
    public function look(int $end): bool
    {
        do {
            $query = $this->db->createQuery()
                ->select($this->db->quoteName('id'))
                ->from($this->db->quoteName('#__joomcck_records'))
                ->where($this->db->quoteName('next_date') . ' <= ' . $this->db->quote(Factory::getDate()->toSql()))
                ->order($this->db->quoteName('next_date'));
            $ids = array_map('intval', $this->db->setQuery($query, 0, 100)->loadColumn() ?: []);

            foreach ($ids as $id) {
                if (time() >= $end) {
                    return true;
                }

                $this->announcer->tell($this->pass($id), $id, null);
            }
        } while ($ids !== []);

        return false;
    }

    /** @return Happening[] What happened to this one. Whoever asks at the same moment gets nothing. */
    private function pass(int $id): array
    {
        $columns = implode(', ', $this->db->quoteName(['id', 'next_date', ...Milestones::COLUMNS]));
        $this->db->transactionStart();

        try {
            $row = $this->db->setQuery(
                'SELECT ' . $columns . ' FROM ' . $this->db->quoteName('#__joomcck_records') . ' WHERE ' . $this->db->quoteName('id') . ' = ' . $id
                . ' AND ' . $this->db->quoteName('next_date') . ' <= ' . $this->db->quote(Factory::getDate()->toSql()) . ' FOR UPDATE'
            )->loadObject();
            $told = $row ? Milestones::passed($row) : [];

            if ($row) {
                $this->db->updateObject('#__joomcck_records', $row, 'id', true);
            }

            $this->db->transactionCommit();

            return $told;
        } catch (\Throwable $error) {
            $this->db->transactionRollback();

            throw $error;
        }
    }
}

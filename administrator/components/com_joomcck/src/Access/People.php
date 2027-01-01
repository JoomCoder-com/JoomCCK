<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Access;

use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** The people of this website, by name. Who may look for them is up to the caller. */
final class People
{
    private const MOST = 20;

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /** @return array<int, string> Id => name, of those with these letters in one of their names */
    public function find(string $like): array
    {
        $words = '%' . str_replace(' ', '%', $this->db->escape(trim($like), true)) . '%';
        $query = $this->query()
            ->where($this->db->quoteName('block') . ' = 0')
            ->where('(' . $this->db->quoteName('name') . ' LIKE ' . $this->db->quote($words, false)
                . ' OR ' . $this->db->quoteName('username') . ' LIKE ' . $this->db->quote($words, false) . ')')
            ->order($this->db->quoteName(['name', 'id']));

        return array_column(array_map(self::named(...), $this->db->setQuery($query, 0, self::MOST)->loadObjectList() ?: []), 'text', 'id');
    }

    /** The name of one of them, or null when there is nobody with this id. */
    public function name(int $id): ?string
    {
        $query = $this->query()->where($this->db->quoteName('id') . ' = :id')->bind(':id', $id, ParameterType::INTEGER);
        $row   = $id > 0 ? $this->db->setQuery($query)->loadObject() : null;

        return $row === null ? null : self::named($row)['text'];
    }

    /**
     * As everybody may read them, without the user names.
     *
     * @param int[] $ids
     *
     * @return array<int, string> Id => name, of the accounts that are still there
     */
    public function names(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        return $ids === [] ? [] : $this->db->setQuery($this->query()->whereIn($this->db->quoteName('id'), $ids))->loadAssocList('id', 'name');
    }

    private function query(): \Joomla\Database\QueryInterface
    {
        return $this->db->createQuery()->select($this->db->quoteName(['id', 'name', 'username']))->from($this->db->quoteName('#__users'));
    }

    /** Two people can have the same name, never the same user name. */
    private static function named(object $row): array
    {
        return ['id' => (int) $row->id, 'text' => Text::sprintf('COM_JOOMCCK_PERSON', $row->name, $row->username)];
    }
}

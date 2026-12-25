<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Migration;

use JoomCoder\Component\Joomcck\Administrator\Structure\Sql;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** Reads the tables of JoomCCK 6. Nothing here, or anywhere else in version 7, writes to them. */
final class Version6
{
    private const NEEDED = ['sections', 'types', 'fields', 'record'];

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function exists(): bool
    {
        $tables = $this->db->getTableList();

        foreach (self::NEEDED as $name) {
            if (!\in_array($this->db->getPrefix() . 'js_res_' . $name, $tables, true)) {
                return false;
            }
        }

        return true;
    }

    /** @return object[] A whole small table, by id. */
    public function all(string $table): array
    {
        return $this->after($table, 0, 0);
    }

    /** @return object[] The next rows of a table, by id. */
    public function after(string $table, int $id, int $limit): array
    {
        if (!$this->has($table)) {
            return [];
        }

        $query = Sql::query($this->db)
            ->select('*')
            ->from($this->db->quoteName('#__js_res_' . $table))
            ->where($this->db->quoteName('id') . ' > ' . $id)
            ->order($this->db->quoteName('id'));

        return $this->db->setQuery($query, 0, $limit)->loadObjectList() ?: [];
    }

    public function count(string $table): int
    {
        return $this->has($table) ? (int) $this->db->setQuery(
            Sql::query($this->db)->select('COUNT(*)')->from($this->db->quoteName('#__js_res_' . $table))
        )->loadResult() : 0;
    }

    public function has(string $table): bool
    {
        return \in_array($this->db->getPrefix() . 'js_res_' . $table, $this->db->getTableList(), true);
    }

    /** The saved settings of a template, from the files that were set aside before version 7 was installed. */
    public function template(string $kind, string $key): Registry
    {
        $file = JPATH_ADMINISTRATOR . '/components/com_joomcck/version6/configs/default_' . $kind . '_' . $key . '.json';

        return preg_match('/^[\w.-]+$/', $key) && is_file($file) ? self::params(file_get_contents($file)) : new Registry();
    }

    /** Settings are JSON; what cannot be read counts as empty. */
    public static function params(mixed $json): Registry
    {
        return new Registry((array) json_decode((string) $json, true));
    }

    /** One part of the settings, for example "core". */
    public static function part(Registry $params, string $name): Registry
    {
        return new Registry((array) json_decode((string) json_encode($params->get($name, [])), true));
    }

    /** "0000-00-00 00:00:00" meant "no date". */
    public static function date(mixed $date): ?string
    {
        return \is_string($date) && $date !== '' && !str_starts_with($date, '0000') ? $date : null;
    }
}

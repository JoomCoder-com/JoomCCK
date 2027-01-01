<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Migration;

use Joomla\CMS\Filter\InputFilter;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** Reads the tables of JoomCCK 6. Nothing here, or anywhere else in version 7, writes to them. */
final class Version6
{
    private const NEEDED = ['sections', 'types', 'fields', 'record', 'categories', 'record_category'];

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

        $query = $this->db->createQuery()
            ->select('*')
            ->from($this->db->quoteName('#__js_res_' . $table))
            ->where($this->db->quoteName('id') . ' > ' . $id)
            ->order($this->db->quoteName('id'));

        return $this->db->setQuery($query, 0, $limit)->loadObjectList() ?: [];
    }

    public function count(string $table): int
    {
        return $this->has($table) ? (int) $this->db->setQuery(
            $this->db->createQuery()->select('COUNT(*)')->from($this->db->quoteName('#__js_res_' . $table))
        )->loadResult() : 0;
    }

    /** How many comments there are, without the root that their tree needed. */
    public function comments(): int
    {
        return $this->has('comments') ? (int) $this->db->setQuery(
            $this->db->createQuery()
                ->select('COUNT(*)')
                ->from($this->db->quoteName('#__js_res_comments'))
                ->where($this->db->quoteName('record_id') . ' > 0')
        )->loadResult() : 0;
    }

    /** @return object[] The categories in the order of their tree, without the root that version 6 needed */
    public function categories(): array
    {
        return $this->exists() ? $this->db->setQuery(
            $this->db->createQuery()
                ->select('*')
                ->from($this->db->quoteName('#__js_res_categories'))
                ->where($this->db->quoteName('section_id') . ' > 0')
                ->order($this->db->quoteName(['lft', 'id']))
        )->loadObjectList() ?: [] : [];
    }

    /**
     * @param int[] $recordIds
     *
     * @return array<int, object[]> Record id => its links to categories, the first one is the main category
     */
    public function categoriesOf(array $recordIds): array
    {
        $links = $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName(['record_id', 'catid', 'published', 'access']))
                ->from($this->db->quoteName('#__js_res_record_category'))
                ->where($this->db->quoteName('record_id') . ' IN (' . implode(',', array_map('intval', $recordIds) ?: [0]) . ')')
                ->order($this->db->quoteName('id'))
        )->loadObjectList() ?: [];
        $found = [];

        foreach ($links as $link) {
            $found[(int) $link->record_id][] = $link;
        }

        return $found;
    }

    /**
     * @param int[] $ids
     *
     * @return object[] Rows by a number they have
     */
    public function rows(string $table, string $column, array $ids): array
    {
        return $ids !== [] && $this->has($table) ? $this->db->setQuery(
            $this->db->createQuery()
                ->select('*')
                ->from($this->db->quoteName('#__js_res_' . $table))
                ->where($this->db->quoteName($column) . ' IN (' . implode(',', array_map('intval', $ids)) . ')')
                ->order($this->db->quoteName('id'))
        )->loadObjectList() ?: [] : [];
    }

    public function has(string $table): bool
    {
        return \in_array($this->db->getPrefix() . 'js_res_' . $table, $this->db->getTableList(), true);
    }

    /**
     * The saved settings of a template, from the files that were set aside before version 7 was installed: "blog.6b3b7d"
     * has its own, or those everybody has who uses "blog".
     */
    public function template(string $kind, string $key): Registry
    {
        foreach (preg_match('/^[\w.-]+$/', $key) ? array_unique([$key, explode('.', $key)[0]]) : [] as $name) {
            $file = JPATH_ADMINISTRATOR . '/components/com_joomcck/version6/configs/default_' . $kind . '_' . $name . '.json';

            if (is_file($file)) {
                return self::params(file_get_contents($file));
            }
        }

        return new Registry();
    }

    /** A language tag, or "*" for all of them. */
    public static function language(mixed $tag): string
    {
        return preg_match('/^[a-z]{2,3}-[A-Z]{2}$/', (string) $tag) ? (string) $tag : '*';
    }

    /** Settings are JSON; what cannot be read counts as empty. */
    public static function params(mixed $json): Registry
    {
        return new Registry((array) json_decode((string) $json, true));
    }

    /** A text its owner wrote, without what could do harm. Version 6 ran scripts in it: their code is no text either. */
    public static function html(mixed $html): string
    {
        $text = (string) preg_replace('~<(script|style)\b[^>]*>.*?</\1\s*>~is', '', \is_scalar($html) ? (string) $html : '');

        return trim(InputFilter::getInstance([], [], 1, 1)->clean($text, 'html'));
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

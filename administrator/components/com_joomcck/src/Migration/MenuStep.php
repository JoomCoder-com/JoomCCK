<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Migration;

use JoomCoder\Component\Joomcck\Administrator\Structure\Sql;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Points the menu items of the site to the new pages. Their addresses stay the same. */
final class MenuStep implements Step
{
    /** The pages of version 6 that are now part of the management app. */
    private const MANAGE = [
        'cpanel', 'sections', 'section', 'ctypes', 'ctype', 'types', 'type', 'tfields', 'tfield', 'fields', 'field',
        'groups', 'group', 'cats', 'cat', 'categories', 'templates', 'template', 'packs', 'pack', 'tools', 'items',
        'comms', 'comm', 'votes', 'tags', 'auditlog', 'import', 'moderators', 'moderator',
    ];

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly Version6 $source,
        private readonly Notes $notes
    ) {
    }

    public function total(): int
    {
        return (int) $this->db->setQuery($this->items(0)->clear('select')->clear('order')->select('COUNT(*)'))->loadResult();
    }

    public function inTransaction(): bool
    {
        return true;
    }

    public function next(int $lastId): ?array
    {
        $items = $this->db->setQuery($this->items($lastId))->loadObjectList() ?: [];

        if ($items === []) {
            return null;
        }

        $apps = array_map('intval', $this->db->setQuery(
            Sql::query($this->db)->select($this->db->quoteName('id'))->from($this->db->quoteName('#__joomcck_apps'))
        )->loadColumn() ?: []);
        $records = $this->db->setQuery(
            Sql::query($this->db)->select($this->db->quoteName('id'))->from($this->db->quoteName('#__joomcck_records'))
                ->where($this->db->quoteName('id') . ' IN (' . implode(',', array_map(
                    fn (object $item) => (int) ($this->query($item->link)['id'] ?? 0),
                    $items
                )) . ')')
        )->loadColumn() ?: [];

        foreach ($items as $item) {
            $link = $this->link($this->query($item->link), $apps, array_map('intval', $records), $item);

            if ($link !== null) {
                // The old link is in the notes, so the upgrade can be taken back.
                $this->notes->add('menu', $item->title . ' (' . $item->id . ')', $item->link);
                $row = (object) [
                    'id'           => (int) $item->id,
                    'link'         => $link,
                    'component_id' => (int) ComponentHelper::getComponent('com_joomcck')->id,
                ];
                $this->db->updateObject('#__menu', $row, 'id');
            }
        }

        return ['lastId' => (int) end($items)->id, 'done' => \count($items)];
    }

    private function items(int $lastId): \Joomla\Database\QueryInterface
    {
        return Sql::query($this->db)
            ->select($this->db->quoteName(['id', 'title', 'link']))
            ->from($this->db->quoteName('#__menu'))
            ->where($this->db->quoteName('client_id') . ' = 0')
            ->where($this->db->quoteName('type') . ' = ' . $this->db->quote('component'))
            ->where($this->db->quoteName('link') . ' LIKE ' . $this->db->quote('index.php?option=com_joomcck&%'))
            // A link with an app_id is one of version 7 already.
            ->where($this->db->quoteName('link') . ' NOT LIKE ' . $this->db->quote('%app\_id=%'))
            ->where($this->db->quoteName('link') . ' NOT LIKE ' . $this->db->quote('%view=manage%'))
            ->where($this->db->quoteName('id') . ' > ' . $lastId)
            ->order($this->db->quoteName('id'));
    }

    /** @return array<string, mixed> */
    private function query(string $link): array
    {
        parse_str((string) parse_url($link, PHP_URL_QUERY), $query);

        return array_filter($query, 'is_string');
    }

    /** @param int[] $apps @param int[] $records */
    private function link(array $query, array $apps, array $records, object $item): ?string
    {
        $base  = 'index.php?option=com_joomcck&view=';
        $view  = $query['view'] ?? '';
        $appId = (int) ($query['section_id'] ?? 0);

        if (\in_array($view, self::MANAGE, true)) {
            return $base . 'manage';
        }

        if ($view === 'record' && \in_array((int) ($query['id'] ?? 0), $records, true)) {
            return $base . 'record&id=' . (int) $query['id'];
        }

        if (!\in_array($view, ['records', 'form'], true) || !\in_array($appId, $apps, true)) {
            $this->notes->add('menu_left', $item->title . ' (' . $item->id . ')', $item->link);

            return null;
        }

        if ($view === 'form') {
            return $base . 'form&app_id=' . $appId . (isset($query['type_id']) ? '&type_id=' . (int) $query['type_id'] : '');
        }

        if (array_intersect(array_keys($query), ['cat_id', 'ucat_id', 'user_id', 'view_what']) !== []) {
            $this->notes->add('menu_whole_app', $item->title . ' (' . $item->id . ')', $item->link);
        }

        return $base . 'records&app_id=' . $appId;
    }
}

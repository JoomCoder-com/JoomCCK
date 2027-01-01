<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Migration;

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

    /** Pages about messages => which part of the page here */
    private const MESSAGES = ['notifications' => '', 'options' => '&show=settings'];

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

        $queries    = array_map(fn (object $item) => $this->query($item->link), $items);
        $apps       = $this->known('apps', 'sections', array_column($queries, 'section_id'));
        $records    = $this->known('records', 'record', array_column($queries, 'id'));
        // The section has to be right too: that number can be a category somebody made in version 7.
        $categories = array_filter(
            array_column($this->source->categories(), 'section_id', 'id'),
            static fn (mixed $sectionId) => \in_array((int) $sectionId, $apps, true)
        );

        foreach ($items as $item) {
            $link = $this->link($this->query($item->link), $apps, $records, $categories, $item);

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
        return $this->db->createQuery()
            ->select($this->db->quoteName(['id', 'title', 'link']))
            ->from($this->db->quoteName('#__menu'))
            ->where($this->db->quoteName('client_id') . ' = 0')
            ->where($this->db->quoteName('type') . ' = ' . $this->db->quote('component'))
            ->where($this->db->quoteName('link') . ' LIKE ' . $this->db->quote('index.php?option=com_joomcck&%'))
            // A link with an app_id is one of version 7 already.
            ->where($this->db->quoteName('link') . ' NOT LIKE ' . $this->db->quote('%app\_id=%'))
            ->where($this->db->quoteName('link') . ' NOT LIKE ' . $this->db->quote('%view=manage%'))
            ->where($this->db->quoteName('link') . ' NOT LIKE ' . $this->db->quote('%view=category&%'))
            ->where($this->db->quoteName('link') . ' NOT LIKE ' . $this->db->quote('%view=messages%'))
            ->where($this->db->quoteName('id') . ' > ' . $lastId)
            ->order($this->db->quoteName('id'));
    }

    /** @return int[] Those of these ids that were copied */
    private function known(string $table, string $old, array $ids): array
    {
        return array_map('intval', $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName('n.id'))
                ->from($this->db->quoteName('#__joomcck_' . $table, 'n'))
                ->join('INNER', $this->db->quoteName('#__js_res_' . $old, 'o'), $this->db->quoteName('o.id') . ' = ' . $this->db->quoteName('n.id'))
                ->where($this->db->quoteName('n.id') . ' IN (' . implode(',', array_map('intval', $ids) ?: [0]) . ')')
        )->loadColumn() ?: []);
    }

    /** @return array<string, mixed> */
    private function query(string $link): array
    {
        parse_str((string) parse_url($link, PHP_URL_QUERY), $query);

        return array_filter($query, 'is_string');
    }

    /** @param int[] $apps @param int[] $records @param array<int, mixed> $categories Id => section */
    private function link(array $query, array $apps, array $records, array $categories, object $item): ?string
    {
        $base  = 'index.php?option=com_joomcck&view=';
        $view  = $query['view'] ?? '';
        $appId = (int) ($query['section_id'] ?? 0);

        if (\in_array($view, self::MANAGE, true)) {
            return $base . 'manage';
        }

        if (isset(self::MESSAGES[$view])) {
            return $base . 'messages' . self::MESSAGES[$view];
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

        $category = (int) ($query['cat_id'] ?? 0);
        $some     = array_intersect(array_keys(array_filter($query)), ['ucat_id', 'user_id', 'view_what']) !== [];

        if (!$some && (int) ($categories[$category] ?? 0) === $appId) {
            return $base . 'category&id=' . $category;
        }

        if ($some || $category > 0) {
            $this->notes->add('menu_whole_app', $item->title . ' (' . $item->id . ')', $item->link);
        }

        return $base . 'records&app_id=' . $appId;
    }
}

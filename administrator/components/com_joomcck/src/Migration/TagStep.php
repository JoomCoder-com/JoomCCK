<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Migration;

use JoomCoder\Component\Joomcck\Administrator\Record\TagStore;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Copies the tags. Two that only differ in capital letters, or in spaces, become one. */
final class TagStep implements Step
{
    private const BATCH = 1000;

    public function __construct(private readonly DatabaseInterface $db, private readonly Version6 $source)
    {
    }

    public function total(): int
    {
        return $this->source->count('tags');
    }

    public function inTransaction(): bool
    {
        return true;
    }

    public function next(int $lastId): ?array
    {
        $tags = $this->source->after('tags', $lastId, self::BATCH);

        if ($tags === []) {
            return null;
        }

        $titles = array_map(static fn (object $tag) => TagStore::title((string) $tag->tag), array_column($tags, null, 'id'));
        $known  = (new TagStore($this->db))->find($titles);
        $hits   = $this->source->has('tags_history') ? $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName('tag_id') . ', SUM(' . $this->db->quoteName('hits') . ') AS ' . $this->db->quoteName('hits'))
                ->from($this->db->quoteName('#__js_res_tags_history'))
                ->where($this->db->quoteName('tag_id') . ' IN (' . implode(',', array_keys($titles)) . ')')
                ->group($this->db->quoteName('tag_id'))
        )->loadAssocList('tag_id', 'hits') : [];

        $opened = [];

        foreach ($titles as $id => $title) {
            $word          = TagStore::word($title) . ' ';
            $opened[$word] = ($opened[$word] ?? 0) + max(0, (int) ($hits[$id] ?? 0));
        }

        foreach ($tags as $tag) {
            $title = $titles[$tag->id];
            $word  = TagStore::word($title) . ' ';

            if ($title === '' || isset($known[$word])) {
                continue;
            }

            $known[$word] = true;
            $row          = (object) [
                'id'      => (int) $tag->id,
                'title'   => $title,
                'word'    => TagStore::word($title),
                'hits'    => $opened[$word],
                'created' => Version6::date($tag->ctime) ?? Factory::getDate()->toSql(),
            ];
            $this->db->insertObject('#__joomcck_tags', $row);
        }

        return ['lastId' => (int) end($tags)->id, 'done' => \count($tags)];
    }
}

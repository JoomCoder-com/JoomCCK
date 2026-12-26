<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Migration;

use JoomCoder\Component\Joomcck\Administrator\Structure\Names;
use Joomla\CMS\Factory;
use Joomla\CMS\Filter\InputFilter;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** Copies the categories with the same ids. Version 6 had one tree for all sections; now each App has its own. */
final class CategoryStep implements Step
{
    private Levels $levels;

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly Version6 $source,
        private readonly Notes $notes
    ) {
    }

    public function total(): int
    {
        return \count($this->source->categories());
    }

    public function inTransaction(): bool
    {
        return true;
    }

    public function next(int $lastId): ?array
    {
        if ($lastId > 0) {
            return null;
        }

        $this->levels = new Levels($this->db);
        $categories   = array_column($this->source->categories(), null, 'id');
        $apps         = $this->db->setQuery(
            $this->db->createQuery()->select($this->db->quoteName(['id', 'title']))->from($this->db->quoteName('#__joomcck_apps'))
        )->loadAssocList('id', 'title') ?: [];
        $aliases = [];

        foreach ($categories as $category) {
            $appId = (int) $category->section_id;

            if (!isset($apps[$appId])) {
                $this->notes->add('category_no_app', '', '#' . $category->id);
                continue;
            }

            // The old root, and a parent in another section, are nothing to be below of.
            $parent   = $categories[(int) $category->parent_id] ?? null;
            $parentId = $parent && (int) $parent->section_id === $appId ? (int) $parent->id : 0;
            $title    = trim((string) $category->title) ?: '#' . $category->id;
            $taken    = $aliases[$appId][$parentId] ?? [];
            $alias    = Names::alias((string) $category->alias, $title, static fn (string $wanted) => \in_array($wanted, $taken, true));

            $aliases[$appId][$parentId][] = $alias;
            $this->copy($category, $appId, $parentId, $title, $alias, $apps[$appId] . ' / ' . $title);
        }

        return ['lastId' => 1, 'done' => \count($categories)];
    }

    private function copy(object $old, int $appId, int $parentId, string $title, string $alias, string $item): void
    {
        $params = Version6::params($old->params);
        $meta   = Version6::params($old->metadata ?? '');
        $now    = Factory::getDate()->toSql();
        $row    = (object) [
            'id'          => (int) $old->id,
            'app_id'      => $appId,
            'parent_id'   => $parentId,
            'ordering'    => (int) $old->lft,
            'title'       => $title,
            'alias'       => $alias,
            'description' => InputFilter::getInstance([], [], 1, 1)->clean((string) $old->description, 'html'),
            'image'       => $this->image((string) $old->image, $item),
            'state'       => \in_array((int) $old->published, [1, 2, -2], true) ? (int) $old->published : 0,
            'access'      => $this->levels->kept($old->access, $item, $this->notes),
            'language'    => Version6::language($old->language ?? ''),
            'metadesc'    => mb_substr(trim((string) ($old->metadesc ?? '')), 0, 320),
            'params'      => (string) new Registry(array_filter([
                'submission'      => (int) $params->get('submission', 1),
                'inherit_access'  => (int) $params->get('access_level', 0),
                'types'           => array_values(array_filter(array_map('intval', array_filter((array) $params->get('posttype', []), 'is_scalar')))),
                'sort'            => $this->sort((string) $params->get('orderby', ''), $item),
                'records'         => ['0' => 'own', '1' => 'below'][(string) $params->get('records_mode', '')] ?? '',
                'featured_first'  => (string) $params->get('featured_first', ''),
                'list_layout'     => $this->listLayout($params),
                'category_layout' => match ((string) $params->get('tmpl_category', '')) {
                    ''      => '',
                    '0'     => 'none',
                    default => 'index',
                },
                'meta_keywords'   => trim((string) ($old->metakey ?? '')),
                'meta_author'     => trim((string) $meta->get('author', '')),
                'meta_robots'     => trim((string) $meta->get('robots', '')),
            ], static fn (mixed $value) => $value !== '' && $value !== [])),
            'created'     => Version6::date($old->created_time ?? null) ?? $now,
            'created_by'  => max(0, (int) ($old->created_user_id ?? 0)),
            'modified'    => Version6::date($old->modified_time ?? null) ?? Version6::date($old->created_time ?? null) ?? $now,
            'modified_by' => max(0, (int) ($old->modified_user_id ?? 0)),
        ];
        $this->db->insertObject('#__joomcck_categories', $row);
    }

    /** A file of this site or a web address; anything else is no picture. */
    private function image(string $image, string $item): string
    {
        $file = explode('#', trim($image))[0];

        if ($file === '' || preg_match('~^(https?://[^\s"<>]+|[^:"<>]+)$~i', $file)) {
            return $file === '' ? '' : mb_substr(trim($image), 0, 1024);
        }

        $this->notes->add('category_picture', $item, $image);

        return '';
    }

    private function sort(string $order, string $item): string
    {
        if ($order !== '' && !isset(StructureStep::SORTS[$order])) {
            $this->notes->add('category_sort', $item, $order);
        }

        return StructureStep::SORTS[$order] ?? '';
    }

    private function listLayout(Registry $params): string
    {
        $chosen = array_values(array_filter((array) $params->get('tmpl_list', []), static fn (mixed $key) => \is_string($key) && $key !== ''));

        return $chosen === [] ? '' : StructureStep::STYLES[explode('.', $chosen[0])[0]] ?? 'cards';
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Migration;

use JoomCoder\Component\Joomcck\Administrator\Activity\FollowKind;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Copies what people follow, and what they left out of it. Each old table is one piece. */
final class FollowStep implements Step
{
    private const TABLES = ['subscribe', 'subscribe_cat', 'subscribe_user'];

    public function __construct(private readonly DatabaseInterface $db, private readonly Version6 $source, private readonly Notes $notes)
    {
    }

    public function total(): int
    {
        return array_sum(array_map($this->source->count(...), self::TABLES));
    }

    public function inTransaction(): bool
    {
        return true;
    }

    public function next(int $lastId): ?array
    {
        $table = self::TABLES[$lastId] ?? null;

        if ($table === null) {
            $this->noteAutomatic();

            return null;
        }

        if ($this->source->has($table)) {
            match ($table) {
                'subscribe'      => $this->copyAppsAndRecords(),
                'subscribe_cat'  => $this->copyCategories(),
                'subscribe_user' => $this->copyAuthors(),
            };
        }

        return ['lastId' => $lastId + 1, 'done' => $this->source->count($table)];
    }

    private function copyAppsAndRecords(): void
    {
        $this->copy(FollowKind::App, 'subscribe', 'a.id', 'a.id', "f.type = 'section'", $this->app('f.ref_id'));
        // Authors hear of their own records anyway.
        $this->copy(
            FollowKind::Record,
            'subscribe',
            'r.app_id',
            'r.id',
            "f.type = 'record' AND r.created_by <> f.user_id",
            'INNER JOIN #__joomcck_records AS r ON r.id = f.ref_id INNER JOIN #__js_res_record AS o ON o.id = r.id'
        );
    }

    private function copyCategories(): void
    {
        $this->copy(
            FollowKind::Category,
            'subscribe_cat',
            'c.app_id',
            'c.id',
            '1 = 1',
            'INNER JOIN #__joomcck_categories AS c ON c.id = f.cat_id AND c.app_id = f.section_id INNER JOIN #__js_res_categories AS o ON o.id = c.id',
            'COALESCE(f.exclude, 0) = 1'
        );
    }

    private function copyAuthors(): void
    {
        $this->copy(
            FollowKind::Author,
            'subscribe_user',
            'a.id',
            'f.u_id',
            'f.u_id <> f.user_id',
            $this->app('f.section_id') . ' INNER JOIN #__users AS w ON w.id = f.u_id',
            'COALESCE(f.exclude, 0) = 1'
        );
    }

    /**
     * Only people and things that are still there. What somebody said in version 7 already stays.
     *
     * @param string $app    SQL for the number of the App
     * @param string $target SQL for the number of what is followed
     * @param string $places SQL that joins it
     * @param string $muted  SQL: did somebody leave it out?
     */
    private function copy(FollowKind $kind, string $table, string $app, string $target, string $where, string $places, string $muted = '0'): void
    {
        $now = $this->db->quote(Factory::getDate()->toSql());

        $this->db->setQuery(
            'INSERT IGNORE INTO #__joomcck_follows (user_id, app_id, kind, target_id, muted, created)'
            . " SELECT f.user_id, $app, " . $this->db->quote($kind->value) . ", $target, $muted, IF(f.ctime > '1971-01-01 00:00:00', f.ctime, $now)"
            . " FROM #__js_res_$table AS f INNER JOIN #__users AS u ON u.id = f.user_id $places WHERE $where ORDER BY f.id"
        )->execute();
    }

    /** An App that came from version 6. */
    private function app(string $id): string
    {
        return "INNER JOIN #__joomcck_apps AS a ON a.id = $id INNER JOIN #__js_res_sections AS o ON o.id = a.id";
    }

    /** Some people followed each new record of a section without a click. */
    private function noteAutomatic(): void
    {
        if (!$this->source->has('user_options_autofollow')) {
            return;
        }

        $apps = $this->db->setQuery(
            'SELECT a.title, COUNT(DISTINCT f.user_id) AS people FROM #__js_res_user_options_autofollow AS f'
            . ' INNER JOIN #__users AS u ON u.id = f.user_id ' . $this->app('f.section_id') . ' GROUP BY a.id, a.title'
        )->loadObjectList() ?: [];

        foreach ($apps as $app) {
            $this->notes->add('follow_automatic', $app->title, $app->people);
        }
    }
}

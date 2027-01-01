<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Access\AccessDenied;
use JoomCoder\Component\Joomcck\Administrator\Access\Policy;
use JoomCoder\Component\Joomcck\Administrator\Access\Visitor;
use JoomCoder\Component\Joomcck\Administrator\Activity\Announcer;
use JoomCoder\Component\Joomcck\Administrator\Activity\Happening;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use JoomCoder\Component\Joomcck\Administrator\Structure\Transaction;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * Stars for records. Every rating is kept (10 to 100, half a star is 10); the result of a record is worked out here
 * and stored with it, so lists can show it and sort by it.
 */
final class Ratings
{
    public const STARS = 5;

    /** Settings that change the results of all records. */
    private const RULES = ['rating_lines', 'rating_mode', 'rating_minimum', 'rating_days'];

    /** How many records one person can rate in ten minutes. */
    private const FAST = 30;

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly Policy $policy,
        private readonly StructureRepository $structure,
        private readonly Announcer $announcer
    ) {
    }

    /**
     * What gets stars: lines like "Price" and "Service", or only the record itself (one line without a name).
     * Ratings belong to the words of a line and not to its place, so the lines can be sorted.
     *
     * @return array<string, string> Key => label
     */
    public static function lines(Registry $settings): array
    {
        $lines = [];

        foreach (explode("\n", (string) $settings->get('rating_lines', '')) as $label) {
            $label = mb_substr(trim((string) preg_replace('/\s+/u', ' ', $label)), 0, 60);

            if ($label !== '') {
                $lines[self::key($label)] ??= $label;
            }
        }

        // "Price | Preis": in another language only the words change.
        foreach (explode("\n", (string) $settings->get('rating_line_texts', '')) as $line) {
            [$label, $text] = array_map('trim', explode('|', $line, 2)) + ['', ''];
            $key            = self::key((string) preg_replace('/\s+/u', ' ', $label));

            if ($text !== '' && isset($lines[$key])) {
                $lines[$key] = $text;
            }
        }

        return \array_slice($lines ?: ['' => ''], 0, 20, true);
    }

    /** @param array<int|string, mixed> $stars The stars of each line by its place, 0 for none */
    public function rate(AppDefinition $app, Record $record, array $stars, User $user): void
    {
        $this->policy->demand($user, Ability::RateRecord, $app, null, $record);

        $settings = $this->structure->type($record->typeId)->params;
        $values   = [];

        foreach (array_keys(self::lines($settings)) as $place => $key) {
            $value = $stars[$place] ?? 0;
            $value = is_numeric($value) ? (float) $value * 20 : -1;

            if ($value < 0 || $value > 100 || fmod($value, 10) !== 0.0) {
                throw new InvalidRecord([Text::_('COM_JOOMCCK_ERROR_RATING')]);
            }

            if ($value > 0) {
                $values[(string) $key] = (int) $value;
            }
        }

        if ($values === []) {
            throw new InvalidRecord([Text::_('COM_JOOMCCK_ERROR_RATING')]);
        }

        Transaction::run($this->db, function () use ($app, $record, $settings, $values, $user): void {
            $this->lock($record->id);

            if ($this->own($record, $user) !== []) {
                // People behind one address can't change what another one of them said.
                if ((int) $user->id === 0) {
                    throw new InvalidRecord([Text::_('COM_JOOMCCK_ERROR_RATED')]);
                }

                $this->forget($record->id, $user, array_keys(self::lines($settings)));
            } elseif ($this->recent($user) >= self::FAST) {
                throw new InvalidRecord([Text::_('COM_JOOMCCK_ERROR_RATING_FAST')]);
            }

            foreach ($values as $line => $value) {
                $row = (object) [
                    'record_id' => $record->id,
                    'line'      => (string) $line,
                    'value'     => $value,
                    'user_id'   => (int) $user->id,
                    'address'   => self::address($user),
                    'created'   => Factory::getDate()->toSql(),
                ];
                $this->db->insertObject('#__joomcck_votes', $row);
            }

            $this->refresh([$record->id], $app->id, $record->typeId, $settings);
        });
        $this->announcer->tell([Happening::RecordRated], $record->id, $user, more: ['stars' => array_sum($values) / \count($values) / 20]);
    }

    /** People with an account can take their rating back. */
    public function withdraw(AppDefinition $app, Record $record, User $user): void
    {
        $this->policy->demand($user, Ability::RateRecord, $app, null, $record);

        if ((int) $user->id === 0) {
            throw new AccessDenied();
        }

        Transaction::run($this->db, function () use ($app, $record, $user): void {
            $this->lock($record->id);
            $this->forget($record->id, $user);
            $this->refresh([$record->id], $app->id, $record->typeId, $this->structure->type($record->typeId)->params);
        });
    }

    /** @return array<string, float> Line => the stars this person gave; empty when they did not rate */
    public function own(Record $record, User $user): array
    {
        $query = $this->db->createQuery()
            ->select($this->db->quoteName(['v.line', 'v.value']))
            ->from($this->db->quoteName('#__joomcck_votes', 'v'))
            ->where($this->db->quoteName('v.record_id') . ' = ' . $record->id)
            ->where($this->inLines(array_keys(self::lines($this->structure->type($record->typeId)->params))));

        return array_map(
            static fn (mixed $value) => (int) $value / 20,
            $this->db->setQuery($this->by($query, $user))->loadAssocList('line', 'value') ?: []
        );
    }

    /** @return RatingLine[] The results of each line */
    public function of(Record $record): array
    {
        $settings = $this->structure->type($record->typeId)->params;
        $labels   = self::lines($settings);
        $results  = $this->results([$record->id], $record->appId, $record->typeId, $settings)[$record->id] ?? [];

        return array_values(array_map(
            static fn (string $label, int|string $key) => new RatingLine($label, ($results[$key][0] ?? 0) / 20, $results[$key][1] ?? 0),
            $labels,
            array_keys($labels)
        ));
    }

    /** Works out everything again when the rules of a type changed. */
    public function settingsChanged(int $typeId, Registry $before, Registry $now): void
    {
        $rules = static fn (Registry $settings) => array_map(static fn (string $name) => (string) $settings->get($name, ''), self::RULES);

        if ($typeId === 0 || $rules($before) === $rules($now)) {
            return;
        }

        $old = array_map('strval', array_keys(self::lines($before)));
        $new = array_map('strval', array_keys(self::lines($now)));

        // Another word at the same place is a new name for the same line. A line that is gone keeps its ratings,
        // in case it comes back.
        foreach (\count($old) === \count($new) ? $new : [] as $place => $key) {
            if (!\in_array($key, $old, true) && !\in_array($old[$place], $new, true)) {
                $this->rename($typeId, $old[$place], $key);
            }
        }

        $query = $this->db->createQuery()
            ->select('DISTINCT ' . $this->db->quoteName('r.app_id') . ', ' . $this->db->quoteName('r.id'))
            ->from($this->db->quoteName('#__joomcck_votes', 'v'))
            ->join('INNER', $this->db->quoteName('#__joomcck_records', 'r'), $this->db->quoteName('r.id') . ' = ' . $this->db->quoteName('v.record_id'))
            ->where($this->db->quoteName('r.type_id') . ' = ' . $typeId);
        $apps = [];

        foreach ($this->db->setQuery($query)->loadObjectList() ?: [] as $row) {
            $apps[(int) $row->app_id][] = (int) $row->id;
        }

        foreach ($apps as $appId => $ids) {
            foreach (array_chunk($ids, 500) as $some) {
                $this->refresh($some, $appId, $typeId, $now);
            }
        }
    }

    /**
     * For the people who look after ratings, the newest first.
     *
     * @param int[] $appIds
     *
     * @return array{total: int, items: object[]}
     */
    public function page(array $appIds, string $search, int $start, int $limit): array
    {
        if ($appIds === []) {
            return ['total' => 0, 'items' => []];
        }

        $db    = $this->db;
        $query = $db->createQuery()
            ->from($db->quoteName('#__joomcck_votes', 'v'))
            ->join('INNER', $db->quoteName('#__joomcck_records', 'r'), $db->quoteName('r.id') . ' = ' . $db->quoteName('v.record_id'))
            ->join('LEFT', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('v.user_id'))
            ->where($db->quoteName('r.app_id') . ' IN (' . implode(',', array_map('intval', $appIds)) . ')');

        if (trim($search) !== '') {
            $like = '%' . addcslashes(mb_substr(trim($search), 0, 100), '%_\\') . '%';
            $query->where('(' . $db->quoteName('r.title') . ' LIKE :title OR ' . $db->quoteName('u.name') . ' LIKE :name)')
                ->bind(':title', $like, ParameterType::STRING)
                ->bind(':name', $like, ParameterType::STRING);
        }

        $total = (int) $db->setQuery((clone $query)->select('COUNT(*)'))->loadResult();
        $query->select($db->quoteName(['v.id', 'v.record_id', 'v.line', 'v.value', 'v.user_id', 'v.created', 'r.title', 'r.app_id', 'r.type_id', 'u.name']))
            ->order($db->quoteName('v.created') . ' DESC, ' . $db->quoteName('v.id') . ' DESC');

        return ['total' => $total, 'items' => $db->setQuery($query, max(0, $start), $limit)->loadObjectList() ?: []];
    }

    /**
     * Deletes ratings, but only of these Apps.
     *
     * @param int[] $ids
     * @param int[] $appIds
     */
    public function delete(array $ids, array $appIds): void
    {
        if ($ids === [] || $appIds === []) {
            return;
        }

        $list  = implode(',', array_map('intval', $ids));
        $query = $this->db->createQuery()
            ->select($this->db->quoteName(['v.id', 'v.record_id', 'r.app_id', 'r.type_id']))
            ->from($this->db->quoteName('#__joomcck_votes', 'v'))
            ->join('INNER', $this->db->quoteName('#__joomcck_records', 'r'), $this->db->quoteName('r.id') . ' = ' . $this->db->quoteName('v.record_id'))
            ->where($this->db->quoteName('v.id') . ' IN (' . $list . ')')
            ->where($this->db->quoteName('r.app_id') . ' IN (' . implode(',', array_map('intval', $appIds)) . ')')
            ->order($this->db->quoteName('v.record_id'));

        foreach ($this->db->setQuery($query)->loadObjectList() ?: [] as $row) {
            Transaction::run($this->db, function () use ($row): void {
                $this->lock((int) $row->record_id);
                $this->db->setQuery(
                    $this->db->createQuery()->delete($this->db->quoteName('#__joomcck_votes'))->where($this->db->quoteName('id') . ' = ' . (int) $row->id)
                )->execute();
                $this->refresh([(int) $row->record_id], (int) $row->app_id, (int) $row->type_id, $this->structure->type((int) $row->type_id)->params);
            });
        }
    }

    public static function key(string $label): string
    {
        return mb_strtolower($label);
    }

    /** @param int[] $recordIds All of one App and one type */
    private function refresh(array $recordIds, int $appId, int $typeId, Registry $settings): void
    {
        $results = $this->results($recordIds, $appId, $typeId, $settings);
        $people  = $this->people($recordIds, array_keys(self::lines($settings)));

        foreach ($recordIds as $id) {
            $lines = array_column($results[$id] ?? [], 0);
            $row   = (object) [
                'id'     => $id,
                'rating' => $lines === [] ? 0 : round(array_sum($lines) / \count($lines), 2),
                'votes'  => $people[$id] ?? 0,
            ];
            $this->db->updateObject('#__joomcck_records', $row, 'id');
        }
    }

    /**
     * @param int[] $recordIds
     *
     * @return array<int, array<string, array{float, int}>> Record id => line => result (0 to 100) and number of ratings
     */
    private function results(array $recordIds, int $appId, int $typeId, Registry $settings): array
    {
        $db    = $this->db;
        $mode  = (string) $settings->get('rating_mode', 'plain');
        $since = Factory::getDate('-' . max(1, (int) $settings->get('rating_days', 60)) . ' days')->toSql();
        $line  = $this->inLines(array_keys(self::lines($settings)));
        $query = $db->createQuery()
            ->select($db->quoteName(['v.record_id', 'v.line']) + [2 => 'COUNT(*) AS ' . $db->quoteName('number'), 3 => 'AVG(' . $db->quoteName('v.value') . ') AS ' . $db->quoteName('average')])
            ->from($db->quoteName('#__joomcck_votes', 'v'))
            ->where($db->quoteName('v.record_id') . ' IN (' . implode(',', array_map('intval', $recordIds)) . ')')
            ->where($line)
            ->group($db->quoteName(['v.record_id', 'v.line']));

        if ($mode === 'smart') {
            $query->where($db->quoteName('v.created') . ' >= ' . $db->quote($since));
        }

        $rows    = $db->setQuery($query)->loadObjectList() ?: [];
        $typical = $mode === 'bayesian' && $rows !== [] ? $this->typical($appId, $typeId, $line) : [];
        $results = [];

        foreach ($rows as $row) {
            [$number, $average] = [(int) $row->number, (float) $row->average];

            $results[(int) $row->record_id][(string) $row->line] = [match ($mode) {
                // A few votes count little: the result starts at what is usual in this App and moves from there.
                'bayesian' => ($typical[$row->line][0] * $typical[$row->line][1] + $number * $average) / ($typical[$row->line][0] + $number),
                // Nothing before there are enough, and only what people thought lately.
                'smart'    => $number >= (int) $settings->get('rating_minimum', 5) ? $average : 0.0,
                default    => $average,
            }, $number];
        }

        return $results;
    }

    /** @return array<string, array{float, float}> Line => usual number of ratings and usual rating in this App */
    private function typical(int $appId, int $typeId, string $lines): array
    {
        $db    = $this->db;
        $query = $db->createQuery()
            ->select($db->quoteName('v.line') . ', COUNT(*) / COUNT(DISTINCT ' . $db->quoteName('v.record_id') . ') AS ' . $db->quoteName('number')
                . ', AVG(' . $db->quoteName('v.value') . ') AS ' . $db->quoteName('average'))
            ->from($db->quoteName('#__joomcck_votes', 'v'))
            ->join('INNER', $db->quoteName('#__joomcck_records', 'r'), $db->quoteName('r.id') . ' = ' . $db->quoteName('v.record_id'))
            ->where($db->quoteName('r.app_id') . ' = ' . $appId)
            ->where($db->quoteName('r.type_id') . ' = ' . $typeId)
            ->where($lines)
            ->group($db->quoteName('v.line'));

        return array_map(
            static fn (object $row) => [(float) $row->number, (float) $row->average],
            $db->setQuery($query)->loadObjectList('line') ?: []
        );
    }

    /** @return array<int, int> Record id => how many people rated it, however many lines each of them filled in */
    private function people(array $recordIds, array $keys): array
    {
        $db    = $this->db;
        $query = $db->createQuery()
            ->select($db->quoteName('v.record_id') . ', COUNT(DISTINCT ' . $db->quoteName('v.user_id') . ', ' . $db->quoteName('v.address') . ') AS ' . $db->quoteName('number'))
            ->from($db->quoteName('#__joomcck_votes', 'v'))
            ->where($db->quoteName('v.record_id') . ' IN (' . implode(',', array_map('intval', $recordIds)) . ')')
            ->where($this->inLines($keys))
            ->group($db->quoteName('v.record_id'));

        return array_map('intval', $db->setQuery($query)->loadAssocList('record_id', 'number') ?: []);
    }

    private function inLines(array $keys): string
    {
        return $this->db->quoteName('v.line') . ' IN (' . implode(',', array_map(fn (int|string $key) => $this->db->quote((string) $key), $keys)) . ')';
    }

    private function rename(int $typeId, string $from, string $to): void
    {
        $db    = $this->db;
        $query = $db->createQuery()
            ->update($db->quoteName('#__joomcck_votes', 'v'))
            ->join('INNER', $db->quoteName('#__joomcck_records', 'r'), $db->quoteName('r.id') . ' = ' . $db->quoteName('v.record_id'))
            ->set($db->quoteName('v.line') . ' = ' . $db->quote($to))
            ->where($db->quoteName('r.type_id') . ' = ' . $typeId)
            ->where($db->quoteName('v.line') . ' = ' . $db->quote($from));
        // Ratings from a time when this line had that name already stay as they are.
        $db->setQuery(preg_replace('/^\s*UPDATE/', 'UPDATE IGNORE', (string) $query, 1))->execute();
    }

    /** @param array|null $lines Null for all of them, also those the type does not have any more */
    private function forget(int $recordId, User $user, ?array $lines = null): void
    {
        $query = $this->db->createQuery()
            ->delete($this->db->quoteName('#__joomcck_votes'))
            ->where($this->db->quoteName('record_id') . ' = ' . $recordId);

        if ($lines !== null) {
            $query->where($this->db->quoteName('line') . ' IN (' . implode(',', array_map(fn (int|string $key) => $this->db->quote((string) $key), $lines)) . ')');
        }

        $this->db->setQuery($this->by($query, $user))->execute();
    }

    private function recent(User $user): int
    {
        $query = $this->db->createQuery()
            ->select('COUNT(DISTINCT ' . $this->db->quoteName('record_id') . ')')
            ->from($this->db->quoteName('#__joomcck_votes'))
            ->where($this->db->quoteName('created') . ' > ' . $this->db->quote(Factory::getDate('-10 minutes')->toSql()));

        return (int) $this->db->setQuery($this->by($query, $user))->loadResult();
    }

    private function by(QueryInterface $query, User $user): QueryInterface
    {
        return $query->where($this->db->quoteName('user_id') . ' = ' . (int) $user->id)
            ->where($this->db->quoteName('address') . ' = ' . $this->db->quote(self::address($user)));
    }

    /** Only guests need it: people with an account have their number. */
    private static function address(User $user): string
    {
        return (int) $user->id > 0 ? '' : Visitor::address();
    }

    /** Two people who rate at the same moment wait for each other, so both count. */
    private function lock(int $recordId): void
    {
        $query = $this->db->createQuery()
            ->select($this->db->quoteName('id'))
            ->from($this->db->quoteName('#__joomcck_records'))
            ->where($this->db->quoteName('id') . ' = ' . $recordId);
        $this->db->setQuery($query . ' FOR UPDATE')->loadResult();
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

\defined('_JEXEC') or die;

/** What a list is asked for. Unknown filters and sort orders are ignored by the finder. */
final class Criteria
{
    /**
     * @param array<string, mixed> $filters Field name => value: words, a list of choices, or "min" and "max". One value for
     *                                      several fields is under all their names: "city,region"; one of them has to fit.
     * @param int[]|null           $states  Null for every state, also the trash. Nobody gets states they may not see.
     * @param int[]|null           $categories Only records in one of these. [] for records without a category
     * @param int[]                $tags       Only records that have all of these tags
     * @param bool                 $anyTag     One of the tags is enough
     * @param string[]             $matchAll   The filters where a record needs all of the choices, by name
     * @param int[]                $chosen     And also in one of these categories or below it: what somebody chose on the page
     * @param int                  $stars      Only records with at least so many stars
     */
    public function __construct(
        public readonly string $search = '',
        public readonly array $filters = [],
        public readonly string $sort = 'newest',
        public readonly int $start = 0,
        public readonly int $limit = 20,
        public readonly bool $featuredFirst = false,
        public readonly ?array $states = [1, 0],
        public readonly ?array $categories = null,
        public readonly array $tags = [],
        public readonly bool $anyTag = false,
        public readonly array $matchAll = [],
        public readonly array $chosen = [],
        public readonly int $stars = 0
    ) {
    }

    /** Did somebody search or filter? */
    public function isNarrowed(): bool
    {
        return $this->search !== '' || $this->tags !== [] || $this->chosen !== [] || $this->stars > 0 || $this->filled() > 0;
    }

    /** How many fields are used as a filter. */
    public function filled(): int
    {
        return \count(array_filter($this->filters, static function (mixed $value): bool {
            $used = false;
            $all  = [$value];
            array_walk_recursive($all, static function (mixed $part) use (&$used): void {
                $used = $used || (string) $part !== '';
            });

            return $used;
        }));
    }
}

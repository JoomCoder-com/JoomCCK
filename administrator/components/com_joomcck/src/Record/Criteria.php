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
     * @param array<string, mixed> $filters Field name => value
     * @param int[]|null           $states  Null for every state, also the trash. Nobody gets states they may not see.
     * @param int[]|null           $categories Only records in one of these. [] for records without a category
     */
    public function __construct(
        public readonly string $search = '',
        public readonly array $filters = [],
        public readonly string $sort = 'newest',
        public readonly int $start = 0,
        public readonly int $limit = 20,
        public readonly bool $featuredFirst = false,
        public readonly ?array $states = [1, 0],
        public readonly ?array $categories = null
    ) {
    }
}

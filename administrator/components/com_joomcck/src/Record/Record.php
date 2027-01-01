<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

\defined('_JEXEC') or die;

/** A record as one person may see it: values of fields they can't view are not in it. */
final class Record
{
    /**
     * @param array<string, string[]> $values      Field name => stored values, viewable fields only.
     * @param int[]                   $categoryIds Categories this person can open, the main one first
     * @param Tag[]                   $tags        Empty when this person may not see them
     */
    public function __construct(
        public readonly int $id,
        public readonly int $appId,
        public readonly int $typeId,
        public readonly string $title,
        public readonly string $alias,
        public readonly int $state,
        public readonly bool $featured,
        public readonly int $access,
        public readonly string $created,
        public readonly int $createdBy,
        public readonly string $modified,
        public readonly ?string $publishUp,
        public readonly ?string $publishDown,
        public readonly string $metadesc,
        public readonly array $values = [],
        /** Goes up with every change; the form sends it back so nobody overwrites a newer one. */
        public readonly int $version = 0,
        public readonly array $categoryIds = [],
        public readonly array $tags = [],
        /** The result of the ratings, 0 to 5 */
        public readonly float $stars = 0,
        public readonly int $votes = 0,
        /** The tag of a language, or * for all of them */
        public readonly string $language = '*',
        public readonly ?string $featuredDown = null,
        /** What search engines are told about its page, '' for the same as everywhere */
        public readonly string $robots = '',
        public readonly string $keywords = '',
        /** How many comments are published, without private ones */
        public readonly int $comments = 0,
        /** Nobody can write a comment any more */
        public readonly bool $commentsClosed = false
    ) {
    }

    /** @return string[] */
    public function value(string $field): array
    {
        return $this->values[$field] ?? [];
    }
}

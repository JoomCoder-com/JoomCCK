<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Fields;

use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

\defined('_JEXEC') or die;

/** Safe conditions on the values of one field. Every value is bound. An empty value adds nothing. */
final class ValueFilter
{
    private static int $counter = 0;

    /** @var array<string, mixed> Bound by reference, so they have to live as long as the query. */
    private array $bound = [];

    /** @var string[] */
    private array $conditions = [];

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly QueryInterface $query,
        private readonly FieldDefinition $field,
        private readonly Storage $storage
    ) {
    }

    public function contains(string $text): void
    {
        if (trim($text) === '') {
            return;
        }

        $like = '%' . addcslashes(trim($text), '%_\\') . '%';

        // A long string is kept whole in value_text, next to its first 191 characters.
        $this->exists(
            '(' . $this->column('value_string') . ' LIKE ' . $this->bind($like)
            . ' OR ' . $this->column('value_text') . ' LIKE ' . $this->bind($like) . ')'
        );
    }

    /** @param string[] $values */
    public function isOneOf(array $values): void
    {
        if ($values === []) {
            return;
        }

        $names = array_map(fn (string $value) => $this->bind($value), $values);
        $this->exists($this->column($this->storage->comparedBy()) . ' IN (' . implode(',', $names) . ')');
    }

    public function isBetween(string $min, string $max): void
    {
        $column     = $this->column($this->storage->comparedBy());
        $conditions = [];

        foreach (['>=' => $min, '<=' => $max] as $operator => $limit) {
            if ($this->isLimit($limit)) {
                // "Until the 10th" is until its last second.
                $limit        = $operator === '<=' && $this->storage === Storage::Date && \strlen($limit) === 10 ? $limit . ' 23:59:59' : $limit;
                $conditions[] = $column . ' ' . $operator . ' ' . $this->bind($limit);
            }
        }

        if ($conditions !== []) {
            $this->exists(implode(' AND ', $conditions));
        }
    }

    /** All of it as one condition, or '' when nothing was asked. */
    public function condition(): string
    {
        return implode(' AND ', $this->conditions);
    }

    private function isLimit(string $limit): bool
    {
        return $this->storage === Storage::Date
            ? preg_match('/^\d{4}-\d{2}-\d{2}( \d{2}:\d{2}:\d{2})?$/', $limit) === 1
            : is_numeric($limit);
    }

    private function exists(string $condition): void
    {
        $this->conditions[] =
            'EXISTS (SELECT 1 FROM ' . $this->db->quoteName('#__joomcck_values', 'v')
            . ' WHERE ' . $this->column('record_id') . ' = ' . $this->db->quoteName('r.id')
            . ' AND ' . $this->column('field_id') . ' = ' . $this->field->id
            . ' AND ' . $condition . ')';
    }

    private function column(string $name): string
    {
        return $this->db->quoteName('v.' . $name);
    }

    private function bind(string $value): string
    {
        $name               = ':jcckf' . (++self::$counter);
        $this->bound[$name] = $value;
        $this->query->bind($name, $this->bound[$name], ParameterType::STRING);

        return $name;
    }
}

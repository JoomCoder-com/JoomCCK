<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Filter;

\defined('_JEXEC') or die;

/** Everything one person can narrow the lists of an App by. */
final class FilterList
{
    /** @var array<string, Filter|null> Filters for several fields that somebody asked for */
    private array $made = [];

    /**
     * @param array<string, Filter>             $filters By path, in their usual order
     * @param \Closure(string, string[]): ?Filter $combine One filter for the fields with these names
     */
    public function __construct(private readonly array $filters, private readonly \Closure $combine)
    {
    }

    /** @return array<string, Filter> */
    public function all(): array
    {
        return $this->filters;
    }

    /** The filter at a path, also one for several fields: "fields.city,region". */
    public function get(string $path): ?Filter
    {
        if (!str_contains($path, ',')) {
            return $this->filters[$path] ?? null;
        }

        if (!\array_key_exists($path, $this->made)) {
            $names              = self::names($path);
            $this->made[$path] = $names === [] ? null : ($this->combine)($path, $names);
        }

        return $this->made[$path];
    }

    /** @return string[] The fields of a filter for several, or none when the path is not one */
    public static function names(string $path): array
    {
        return preg_match('/^fields\.([a-z][a-z0-9_]*(?:,[a-z][a-z0-9_]*){1,9})$/', $path, $match) === 1 ? array_unique(explode(',', $match[1])) : [];
    }

    /**
     * What an address asks for. Whatever this person can't filter by is left out.
     *
     * @param array  $sent  Name => value, as in the address
     * @param string $usual The order nobody has to ask for
     */
    public function chosen(array $sent, string $usual = ''): Chosen
    {
        $values = [];
        $modes  = [];
        $fields = \is_array($sent['filter'] ?? null) ? \array_slice($sent['filter'], 0, 30, true) : [];

        foreach ([...array_keys($this->filters), ...array_map(static fn (int|string $name) => 'fields.' . $name, array_keys($fields))] as $path) {
            $filter = isset($values[$path]) ? null : $this->get($path);

            if ($filter === null) {
                continue;
            }

            $raw   = str_starts_with($path, 'fields.') ? $fields[substr($path, 7)] ?? null : $sent[$filter->name()] ?? null;
            $value = $raw === null ? [] : $filter->clean($raw);

            if ($value === [] || $value === '' || ($path === 'sort' && $value === [$usual])) {
                continue;
            }

            $values[$path] = $value;

            if (\is_array($raw) && $filter->isMany && \in_array($raw['match'] ?? '', ['any', 'all'], true) && $raw['match'] !== $filter->match) {
                $modes[$path] = $raw['match'];
            }
        }

        return new Chosen($this, $values, $modes, $usual);
    }
}

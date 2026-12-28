<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Filter;

\defined('_JEXEC') or die;

/** What somebody chose: the values of the filters in use. */
final class Chosen
{
    /**
     * @param array<string, string|array>  $values Path => what Filter::clean() returned
     * @param array<string, 'any'|'all'>   $modes  Where not the usual one counts
     * @param string                       $usual  The order nobody has to ask for
     */
    public function __construct(
        public readonly FilterList $filters,
        private readonly array $values = [],
        private readonly array $modes = [],
        public readonly string $usual = ''
    ) {
    }

    /** Words, a list of values, "min" and "max", or null when nobody uses this filter. */
    public function get(string $path): string|array|null
    {
        return $this->values[$path] ?? null;
    }

    /** The order of the list. */
    public function sort(): string
    {
        return $this->values['sort'][0] ?? $this->usual;
    }

    /** What counts when several are chosen: "any" or "all" */
    public function match(string $path): string
    {
        return $this->modes[$path] ?? $this->filters->get($path)?->match ?? 'any';
    }

    /** @return array<string, string|array> What the fields are asked for, by name */
    public function fields(): array
    {
        $fields = [];

        foreach ($this->values as $path => $value) {
            if (str_starts_with($path, 'fields.')) {
                $fields[substr($path, 7)] = $value;
            }
        }

        return $fields;
    }

    /** The fields that need every one of the chosen values. @return string[] */
    public function strict(): array
    {
        return array_values(array_filter(array_keys($this->fields()), fn (string $name) => $this->match('fields.' . $name) === 'all'));
    }

    /** Did somebody search or filter? The order alone narrows nothing. */
    public function isNarrowed(): bool
    {
        return array_diff_key($this->values, ['sort' => 0]) !== [];
    }

    /** The same without one filter, or without one of its values. */
    public function without(string $path, string $value = ''): self
    {
        $values = $this->values;
        $left   = $value !== '' && \is_array($values[$path] ?? null) ? array_values(array_diff($values[$path], [$value])) : [];

        if ($left === []) {
            unset($values[$path]);
        } else {
            $values[$path] = $left;
        }

        return new self($this->filters, $values, array_intersect_key($this->modes, $values), $this->usual);
    }

    /**
     * What is in use, one line for each value, for people who want to take it back.
     *
     * @return array<int, array{path: string, label: string, text: string, without: Chosen}>
     */
    public function items(): array
    {
        $items = [];

        foreach (array_diff_key($this->values, ['sort' => 0]) as $path => $value) {
            $filter = $this->filters->get($path);

            foreach ($filter->texts($value) as $one => $text) {
                $items[] = ['path' => $path, 'label' => $filter->label, 'text' => $text, 'without' => $this->without($path, $filter->kind === Filter::CHOICE ? (string) $one : '')];
            }
        }

        return $items;
    }

    /**
     * As an address says it.
     *
     * @param string[] $except Filters that say it themselves, by path
     *
     * @return array<string, mixed>
     */
    public function query(array $except = []): array
    {
        $query = [];

        foreach (array_diff_key($this->values, array_flip($except)) as $path => $value) {
            $filter = $this->filters->get($path);
            $said   = $value;

            if ($filter->kind === Filter::CHOICE) {
                $words = array_map($filter->word(...), $value);
                $mode  = \count($words) > 1 ? $this->modes[$path] ?? '' : '';
                $said  = match (true) {
                    $mode !== ''           => $words + ['match' => $mode],
                    $filter->hasNumbers()  => implode(',', $words),
                    \count($words) === 1 => $words[0],
                    default                => $words,
                };
            }

            if (str_starts_with($path, 'fields.')) {
                $query['filter'][substr($path, 7)] = $said;
            } else {
                $query[$filter->name()] = $said;
            }
        }

        return $query;
    }

    /** The same as names and values of hidden inputs. @return array<string, string> */
    public function hidden(array $except = []): array
    {
        return self::flat($this->query($except));
    }

    /** @return array<string, string> */
    private static function flat(array $query, string $in = ''): array
    {
        $flat = [];

        foreach ($query as $name => $value) {
            $name = $in === '' ? (string) $name : $in . '[' . $name . ']';
            $flat += \is_array($value) ? self::flat($value, $name) : [$name => (string) $value];
        }

        return $flat;
    }
}

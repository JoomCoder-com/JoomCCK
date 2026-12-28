<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Form;

\defined('_JEXEC') or die;

/**
 * When something is shown or required, for example Condition::is('kind', 'flat')->and(Condition::filled('price')).
 * It is data, so the browser, the server and the form builder read the same. The other half is in
 * media/com_joomcck/app/src/forms/conditions.ts.
 */
final class Condition implements \JsonSerializable
{
    /** @param array<int, mixed> $rule ["all"|"any", Condition, ...], or [operator, path, values] */
    private function __construct(private readonly array $rule)
    {
    }

    /** The value is one of these; for a field with several values: one of them is. */
    public static function is(string $path, string|int|float|bool ...$values): self
    {
        return new self(['is', $path, array_map(static fn ($value) => \is_bool($value) ? (string) (int) $value : (string) $value, array_values($values))]);
    }

    public static function isNot(string $path, string|int|float|bool ...$values): self
    {
        return new self(['not', ...\array_slice(self::is($path, ...$values)->rule, 1)]);
    }

    public static function filled(string $path): self
    {
        return new self(['filled', $path, []]);
    }

    public static function blank(string $path): self
    {
        return new self(['blank', $path, []]);
    }

    public static function above(string $path, int|float $limit): self
    {
        return new self(['above', $path, [(string) $limit]]);
    }

    public static function below(string $path, int|float $limit): self
    {
        return new self(['below', $path, [(string) $limit]]);
    }

    /**
     * A condition that came as data, or null when it is none.
     *
     * @param mixed    $rule  As jsonSerialize() writes it
     * @param string[] $paths The questions it can be about
     */
    public static function from(mixed $rule, array $paths, int $depth = 4): ?self
    {
        if (!\is_array($rule) || !array_is_list($rule) || $depth === 0) {
            return null;
        }

        $operator = $rule[0] ?? null;

        if ($operator === 'all' || $operator === 'any') {
            $parts = array_map(static fn (mixed $part) => self::from($part, $paths, $depth - 1), \array_slice($rule, 1));

            return $parts === [] || \count($parts) > 20 || \in_array(null, $parts, true) ? null : new self([$operator, ...$parts]);
        }

        [, $path, $values] = $rule + [null, null, []];

        if (!\is_string($path) || !\in_array($path, $paths, true) || !\is_array($values) || \count($values) > 100 || $values !== array_filter($values, 'is_scalar')) {
            return null;
        }

        return match ($operator) {
            'is'              => $values === [] ? null : self::is($path, ...array_values($values)),
            'not'             => $values === [] ? null : self::isNot($path, ...array_values($values)),
            'filled', 'blank' => new self([$operator, $path, []]),
            'above', 'below'  => is_numeric($values[0] ?? null) ? new self([$operator, $path, [(string) $values[0]]]) : null,
            default           => null,
        };
    }

    /** @return string[] The questions a stored rule is about */
    public static function pathsIn(mixed $rule): array
    {
        if (!\is_array($rule)) {
            return [];
        }

        return \in_array($rule[0] ?? '', ['all', 'any'], true)
            ? array_merge([], ...array_map(self::pathsIn(...), \array_slice($rule, 1)))
            : [(string) ($rule[1] ?? '')];
    }

    /** The same rule, as it is stored, after a question got another path. */
    public static function renamed(array $rule, string $from, string $to): array
    {
        if (\in_array($rule[0] ?? '', ['all', 'any'], true)) {
            return array_map(static fn (mixed $part) => \is_array($part) ? self::renamed($part, $from, $to) : $part, $rule);
        }

        return ($rule[1] ?? null) === $from ? [$rule[0], $to] + $rule : $rule;
    }

    /**
     * What is left of it when some answers are certain, because nobody is asked for them here.
     *
     * @param callable(string): bool  $isAsked
     * @param callable(string): mixed $valueOf The certain answers
     */
    public function settled(callable $isAsked, callable $valueOf): self|bool
    {
        [$operator] = $this->rule;

        if ($operator !== 'all' && $operator !== 'any') {
            return $isAsked($this->rule[1]) ? $this : $this->met($valueOf);
        }

        $open = [];

        foreach (\array_slice($this->rule, 1) as $part) {
            $left = $part->settled($isAsked, $valueOf);

            if ($left === ($operator === 'any')) {
                return $left;
            }

            if ($left instanceof self) {
                $open[] = $left;
            }
        }

        return $open === [] ? $operator === 'all' : new self([$operator, ...$open]);
    }

    /** The same about answers one step deeper: "size" becomes "params.size". */
    public function under(string $prefix): self
    {
        [$operator, $path] = $this->rule;

        return new self(\is_string($path)
            ? [$operator, $prefix . '.' . $path, $this->rule[2]]
            : [$operator, ...array_map(static fn (self $part) => $part->under($prefix), \array_slice($this->rule, 1))]);
    }

    public function and(self ...$others): self
    {
        return new self(['all', $this, ...$others]);
    }

    public function or(self ...$others): self
    {
        return new self(['any', $this, ...$others]);
    }

    /** @param callable(string): mixed $valueOf */
    public function met(callable $valueOf): bool
    {
        [$operator] = $this->rule;

        if ($operator === 'all' || $operator === 'any') {
            foreach (\array_slice($this->rule, 1) as $part) {
                if ($part->met($valueOf) === ($operator === 'any')) {
                    return $operator === 'any';
                }
            }

            return $operator === 'all';
        }

        [, $path, $wanted] = $this->rule;

        $values = array_map(
            static fn ($value) => \is_scalar($value) ? (string) $value : json_encode($value),
            array_filter((array) $valueOf($path), static fn ($value) => $value !== '' && $value !== null && $value !== [])
        );
        $first = strtr((string) reset($values), ',', '.');

        return match ($operator) {
            'is'     => array_intersect($values, $wanted) !== [],
            'not'    => array_intersect($values, $wanted) === [],
            'filled' => $values !== [],
            'blank'  => $values === [],
            'above'  => is_numeric($first) && (float) $first > (float) $wanted[0],
            'below'  => is_numeric($first) && (float) $first < (float) $wanted[0],
        };
    }

    public function jsonSerialize(): array
    {
        return $this->rule;
    }
}

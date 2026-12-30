<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Form;

\defined('_JEXEC') or die;

/** What somebody filled in, already cleaned, and what is wrong with it. Paths have points: "fields.city". */
final class Answers
{
    /** @var array<string, string[]> Path => texts; '' for the form as a whole */
    private array $errors = [];

    /** @var array<string, true> Paths of questions that were not shown */
    private array $skipped = [];

    /** @var array<string, true> Paths of questions nobody could answer */
    private array $kept = [];

    /** @param array<string, mixed> $values */
    public function __construct(private array $values = [])
    {
    }

    public function get(string $path, mixed $default = null): mixed
    {
        return self::dig($this->values, $path) ?? $default;
    }

    public function set(string $path, mixed $value): void
    {
        $place = &$this->values;

        foreach (explode('.', $path) as $key) {
            if (!\is_array($place)) {
                $place = [];
            }

            $place = &$place[$key];
        }

        $place = $value;
    }

    public function drop(string $path): void
    {
        $keys  = explode('.', $path);
        $last  = array_pop($keys);
        $place = &$this->values;

        foreach ($keys as $key) {
            if (!\is_array($place[$key] ?? null)) {
                return;
            }

            $place = &$place[$key];
        }

        unset($place[$last]);
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return $this->values;
    }

    public function refuse(string $path, string ...$texts): void
    {
        $this->errors[$path] = array_values(array_unique([...($this->errors[$path] ?? []), ...$texts]));
    }

    /** Is something wrong with it, or with one of its parts? */
    public function isRefused(string $path): bool
    {
        foreach (array_keys($this->errors) as $wrong) {
            if ($wrong === $path || str_starts_with((string) $wrong, $path . '.')) {
                return true;
            }
        }

        return false;
    }

    /** A question that was locked: the answer is not from the person, and a record keeps what it has. */
    public function keep(string $path): void
    {
        $this->kept[$path] = true;
    }

    public function isKept(string $path): bool
    {
        return isset($this->kept[$path]);
    }

    public function skip(string $path): void
    {
        $this->skipped[$path] = true;
    }

    public function isSkipped(string $path): bool
    {
        return isset($this->skipped[$path]);
    }

    /** @return array<string, string[]> */
    public function errors(): array
    {
        return $this->errors;
    }

    public static function dig(array $values, string $path): mixed
    {
        foreach (explode('.', $path) as $key) {
            if (!\is_array($values) || !\array_key_exists($key, $values)) {
                return null;
            }

            $values = $values[$key];
        }

        return $values;
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Form;

use JoomCoder\Component\Joomcck\Administrator\Structure\Translations;

\defined('_JEXEC') or die;

/**
 * The questions of one row, for an input people fill in several times. Their paths and the rules between them are
 * about the row. The other half is in media/com_joomcck/app/src/forms/rows.ts.
 */
final class Rows implements \JsonSerializable
{
    /**
     * @param Input[]                $inputs What every row asks
     * @param string                 $by     The question that says which kind of row it is, or ''
     * @param array<string, Input[]> $kinds  By its answer, what is asked in addition
     */
    public function __construct(private readonly array $inputs, private readonly string $by = '', private readonly array $kinds = [])
    {
    }

    /** @param array<string, Input[]> $kinds */
    public function withKinds(string $by, array $kinds): self
    {
        return new self($this->inputs, $by, $kinds);
    }

    /** Each row keeps its texts in other languages itself, so they stay with it when it moves. */
    public function translated(array $languages): self
    {
        $all = static fn (array $inputs): array => array_map(static fn (Input $input) => $input->translated($languages, Translations::KEY), $inputs);

        return new self($all($this->inputs), $this->by, array_map($all, $this->kinds));
    }

    /** What was sent for one row. Answers to questions it does not show are left out. */
    public function clean(array $row): array
    {
        $typed = new Answers();

        foreach ($this->of($row) as $path => $input) {
            $typed->set($path, $input->clean(Answers::dig($row, $path) ?? $input->start()));
        }

        $asked = $this->asked($typed->all());

        foreach ($this->of($row) as $path => $input) {
            if (!isset($asked[$path])) {
                $typed->drop($path);
            }
        }

        $clean = $typed->all();

        if (isset($clean[Translations::KEY])) {
            $clean[Translations::KEY] = Translations::written($clean[Translations::KEY]);
            $clean                    = array_filter($clean, static fn (mixed $value, string $name) => $name !== Translations::KEY || $value !== [], ARRAY_FILTER_USE_BOTH);
        }

        return $clean;
    }

    /** Has nobody written anything in it? What a row starts with does not count. */
    public function isBlank(array $row): bool
    {
        foreach ($this->of($row) as $path => $input) {
            $value = Answers::dig($row, $path);

            if (!Input::isEmpty($value) && $value !== $input->start()) {
                return false;
            }
        }

        return true;
    }

    /** A stored row as the browser has it, with what is new since then. */
    public function known(array $row): array
    {
        return $this->each($row, static fn (Input $input, mixed $value) => $input->known($value ?? $input->start()));
    }

    /** With every answer as the type it stands for. */
    public function typed(array $row): array
    {
        return $this->each($row, static fn (Input $input, mixed $value) => $value === null ? null : $input->typed($value));
    }

    /** @param array<int, array<string, mixed>> $rows As clean() returned them */
    public function check(array $rows, string $path, Answers $answers): void
    {
        foreach ($rows as $i => $row) {
            foreach ($this->asked($row) as $name => $input) {
                $input->check(Answers::dig($row, $name), $path . '.' . $i . '.' . $name, $answers);
            }
        }
    }

    /** @return Input[] Every question a row can have */
    public function all(): array
    {
        return array_merge($this->inputs, ...array_values($this->kinds));
    }

    public function jsonSerialize(): array
    {
        $all = static function (array $inputs): object {
            $described = [];

            foreach ($inputs as $input) {
                foreach ([$input, ...$input->translations()] as $one) {
                    $described[$one->path()] = $one->jsonSerialize() + ($one->start() === null ? [] : ['start' => $one->start()]);
                }
            }

            return (object) $described;
        };

        return ['inputs' => $all($this->inputs)]
            + ($this->by === '' ? [] : ['kinds' => ['by' => $this->by, 'inputs' => (object) array_map($all, $this->kinds)]]);
    }

    /**
     * The questions this row has, whether they show or not.
     *
     * @return array<string, Input> By path
     */
    private function of(array $row): array
    {
        $kind  = Answers::dig($row, $this->by);
        $found = [];

        foreach ($this->inputs as $input) {
            $kind = $kind === null && $input->path() === $this->by ? $input->start() : $kind;
        }

        foreach ([...$this->inputs, ...(\is_scalar($kind) ? $this->kinds[(string) $kind] ?? [] : [])] as $input) {
            foreach ([$input, ...$input->translations()] as $one) {
                $found[$one->path()] = $one;
            }
        }

        return $found;
    }

    /**
     * Those it shows now, with what is required worked out. One that depends on a question that is not shown counts
     * it as not answered.
     *
     * @return array<string, Input> By path
     */
    private function asked(array $row): array
    {
        $all     = $this->of($row);
        $shown   = [];
        $valueOf = static function (string $path) use (&$isShown, $all, $row): mixed {
            return isset($all[$path]) && $isShown($path) ? Answers::dig($row, $path) : null;
        };
        $isShown = static function (string $path) use (&$shown, $all, $valueOf): bool {
            if (!isset($shown[$path])) {
                // Two questions that wait for each other: the first one is shown.
                $shown[$path] = true;
                $shown[$path] = $all[$path]->condition()?->met($valueOf) ?? true;
            }

            return $shown[$path];
        };

        $asked = array_filter($all, $isShown, ARRAY_FILTER_USE_KEY);
        $known = new Answers();

        foreach (array_keys($asked) as $path) {
            $known->set($path, Answers::dig($row, $path));
        }

        return array_map(static fn (Input $input) => $input->settled($input->isRequired($known), null), $asked);
    }

    /** @param callable(Input, mixed): mixed $change */
    private function each(array $row, callable $change): array
    {
        $changed = new Answers();

        foreach ($this->of($row) as $path => $input) {
            if (($value = $change($input, Answers::dig($row, $path))) !== null) {
                $changed->set($path, $value);
            }
        }

        return $changed->all();
    }
}

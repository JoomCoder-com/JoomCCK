<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Form;

\defined('_JEXEC') or die;

/** Questions in their blocks, the values at the start, and the one way to read what comes back. */
final class Form implements \JsonSerializable
{
    /** @var array<string, Input> By path */
    public readonly array $inputs;

    /** @var array<string, Condition[]> Path => its own condition and those of the blocks around it */
    private array $conditions = [];

    private array $values = [];

    /** @var array<string, mixed>|null For something new: by path, what it starts with before anything is filled in */
    private ?array $first = null;

    /** @var array<int, Block|Input> */
    private readonly array $blocks;

    public function __construct(Block|Input ...$blocks)
    {
        $inputs       = [];
        $this->blocks = array_values($blocks);
        $this->collect($this->blocks, [], $inputs);
        $this->inputs = $inputs;
        $this->fill([]);
    }

    /** With one more question for each language where there can be one: see Input::translated(). */
    public function translated(array $languages, string $at): self
    {
        return $languages === [] ? $this : new self(...array_map(static fn (Block|Input $part) => $part->translated($languages, $at), $this->blocks));
    }

    public function input(string $path): ?Input
    {
        return $this->inputs[$path] ?? null;
    }

    /**
     * What it starts with. Only what this form asks for counts, so nothing else gets to the browser.
     *
     * @param array<string, mixed> $values
     */
    public function fill(array $values): self
    {
        $known = new Answers();

        foreach ($this->inputs as $path => $input) {
            if (($value = Answers::dig($values, $path) ?? $input->start()) !== null) {
                $known->set($path, $value);
            }
        }

        $this->values = $known->all();

        return $this;
    }

    /** For something new: fills in what fills itself in, and leaves out what can't be chosen at the start. */
    public function prefill(): self
    {
        $values      = new Answers($this->values);
        $first       = array_map(fn (Input $input) => $values->get($input->path()), $this->inputs);
        $this->first = $first;

        $this->settle(function (string $path, Input $input, callable $valueOf) use ($first): mixed {
            $value   = $input->filled($valueOf, $this->input(...)) ?? $first[$path];
            $offered = $input->offered($valueOf);

            return $offered === null || Input::isEmpty($value) ? $value : (\is_array($value) ? array_values(array_intersect($value, $offered)) : (\in_array($value, $offered, true) ? $value : ''));
        }, $first);

        foreach (array_filter($first, static fn (mixed $value) => $value !== null) as $path => $value) {
            $values->set($path, $value);
        }

        $this->values = $values->all();

        return $this;
    }

    /**
     * What was sent, cleaned but not checked: for a draft. Answers to questions that are not shown now are in it too.
     *
     * @param array<string, mixed> $raw
     *
     * @return array<string, mixed>
     */
    public function typed(array $raw): array
    {
        $typed = new Answers();

        foreach ($this->inputs as $path => $input) {
            if ($input->is !== 'hidden' && $input->is !== 'captcha' && ($value = Answers::dig($raw, $path)) !== null) {
                $typed->set($path, $input->clean($value));
            }
        }

        return $typed->all();
    }

    /**
     * Goes on with what typed() gave. What the form fills in or locks is worked out again when it is saved.
     *
     * @param array<string, mixed> $typed
     */
    public function resume(array $typed): self
    {
        $values = new Answers($this->values);

        foreach (array_keys($this->inputs) as $path) {
            // Anything else is a question that is new since then.
            if (($value = Answers::dig($typed, $path)) !== null) {
                $values->set($path, $value);
            }
        }

        $this->values = $values->all();

        return $this;
    }

    /** @return array<string, mixed> What it holds now */
    public function values(): array
    {
        return $this->values;
    }

    /** A form with this question only, its rules worked out from the answers there are now. Null when it can't be answered. */
    public function alone(string $path): ?self
    {
        $input   = $this->input($path);
        $answers = $this->read($this->values);

        if ($input === null || $answers->isSkipped($path) || $input->isLocked($answers->get(...))) {
            return null;
        }

        return (new self($input->settled($input->isRequired($answers), $this->offered($input, $answers)), Input::hidden('version')))->fill($this->values);
    }

    public function value(string $path): mixed
    {
        return Answers::dig($this->values, $path);
    }

    /**
     * Only what this form asks for, cleaned and checked. The answer to a question that was not shown is left out,
     * whatever was sent.
     *
     * @param array<string, mixed> $raw
     */
    public function read(array $raw): Answers
    {
        $answers = new Answers();
        $typed   = [];
        $kept    = [];

        foreach ($this->inputs as $path => $input) {
            $typed[$path] = $input->clean(Answers::dig($raw, $path));
        }

        $sent = $typed;

        // Whatever the browser sent for a locked question, it is worked out here again.
        $this->settle(function (string $path, Input $input, callable $valueOf) use ($typed, &$kept): mixed {
            unset($kept[$path]);

            if (!$input->isLocked($valueOf)) {
                return $typed[$path];
            }

            $filled = $input->filled($valueOf, $this->input(...));

            if ($filled === null) {
                $kept[$path] = true;
            }

            return $input->clean($filled ?? ($this->first !== null ? $this->first[$path] : $this->value($path)));
        }, $sent, static fn (Input $input) => $input->canLock());

        $shown = [];

        foreach ($this->inputs as $path => $input) {
            if ($this->isShown($path, $sent, $shown)) {
                $answers->set($path, $sent[$path]);
            } else {
                $answers->set($path, $input->clean(null));
                $answers->skip($path);
            }
        }

        foreach ($this->inputs as $path => $input) {
            if ($answers->isSkipped($path)) {
                continue;
            }

            if (isset($kept[$path])) {
                $answers->keep($path);
            } else {
                $input->check($answers->get($path), $path, $answers, $this->offered($input, $answers));
            }
        }

        return $answers;
    }

    public function jsonSerialize(): array
    {
        // The browser fills in and locks too. For that it has to know what the answers were before.
        $first = $this->first === null ? null
            : (object) array_intersect_key($this->first, array_filter($this->inputs, static fn (Input $input) => $input->fillsItself()));

        return ['blocks' => Block::describe($this->blocks), 'inputs' => (object) $this->inputs, 'values' => (object) $this->values]
            + ($first === null ? [] : ['first' => $first]);
    }

    /**
     * Works out answers that depend on each other, until nothing changes any more.
     *
     * @param callable(string, Input, callable): mixed $answer
     * @param array<string, mixed>                     $values By path; changed here
     * @param callable(Input): bool|null               $which
     */
    private function settle(callable $answer, array &$values, ?callable $which = null): void
    {
        $inputs = array_filter($this->inputs, $which ?? static fn (Input $input) => $input->fillsItself());

        // Answers in a circle never come to an end, and the last ones count.
        for ($round = 0, $before = null; $inputs !== [] && $round < 10 && $before !== $values; $round++) {
            $before = $values;

            foreach ($inputs as $path => $input) {
                $shown         = [];
                $values[$path] = $answer($path, $input, fn (string $other) => \array_key_exists($other, $values) && $this->isShown($other, $values, $shown) ? $values[$other] : null);
            }
        }
    }

    /**
     * What can be chosen for an answer. A record from before a rule was made can keep what it has, as long as the
     * answers the rule is about stay the same.
     *
     * @return string[]|null
     */
    private function offered(Input $input, Answers $answers): ?array
    {
        $offered = $input->offered($answers->get(...));

        return $offered === null || $this->first !== null || $offered !== $input->offered($this->value(...))
            ? $offered
            : [...$offered, ...array_map('strval', array_filter((array) $this->value($input->path()), 'is_scalar'))];
    }

    /**
     * A question can depend on one that is itself not shown: that one counts as not answered.
     *
     * @param array<string, mixed> $sent
     * @param array<string, bool>  $known What was found out already
     */
    private function isShown(string $path, array $sent, array &$known): bool
    {
        if (!isset($known[$path])) {
            // Two questions that wait for each other: the first one is shown.
            $known[$path] = true;
            $valueOf      = fn (string $other) => \array_key_exists($other, $sent) && $this->isShown($other, $sent, $known) ? $sent[$other] : null;

            foreach ($this->conditions[$path] as $condition) {
                if (!$condition->met($valueOf)) {
                    $known[$path] = false;
                    break;
                }
            }
        }

        return $known[$path];
    }

    /**
     * @param array<int, Block|Input> $parts
     * @param Condition[]             $around
     * @param array<string, Input>    $inputs
     */
    private function collect(array $parts, array $around, array &$inputs): void
    {
        foreach ($parts as $part) {
            $conditions = array_values(array_filter([...$around, $part->condition()]));

            if ($part instanceof Block) {
                $this->collect($part->children, $conditions, $inputs);
                continue;
            }

            foreach ([$part, ...$part->translations()] as $input) {
                $path = $input->path();

                if ($path === '' || isset($inputs[$path])) {
                    throw new \LogicException('Every input of a form needs a path of its own: "' . $path . '"');
                }

                $inputs[$path]           = $input;
                $this->conditions[$path] = $conditions;
            }
        }
    }
}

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
        $sent    = [];

        foreach ($this->inputs as $path => $input) {
            $sent[$path] = $input->clean(Answers::dig($raw, $path));
        }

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
            if (!$answers->isSkipped($path)) {
                $input->check($answers->get($path), $path, $answers);
            }
        }

        return $answers;
    }

    public function jsonSerialize(): array
    {
        return ['blocks' => Block::describe($this->blocks), 'inputs' => (object) $this->inputs, 'values' => (object) $this->values];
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

            $path = $part->path();

            if ($path === '' || isset($inputs[$path])) {
                throw new \LogicException('Every input of a form needs a path of its own: "' . $path . '"');
            }

            $inputs[$path]           = $part;
            $this->conditions[$path] = $conditions;
        }
    }
}

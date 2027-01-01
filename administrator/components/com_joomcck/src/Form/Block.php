<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Form;

\defined('_JEXEC') or die;

/** Holds inputs and other blocks together and gives them their place: a box, a row, tabs, a text between them. */
final class Block implements \JsonSerializable
{
    private ?Condition $shown = null;

    private string $key = '';

    private readonly bool $holds;

    /** @var array<int, Block|Input> */
    public readonly array $children;

    /**
     * @param string                       $is       The part of the theme that draws it
     * @param array<string, mixed>         $props
     * @param array<int, Block|Input>|null $children Null for a block that holds nothing, such as a text
     */
    public function __construct(private readonly string $is, private array $props = [], ?array $children = null)
    {
        $this->holds    = $children !== null;
        $this->children = array_values($children ?? []);
    }

    public static function box(string $title, self|Input ...$children): self
    {
        return new self('box', ['title' => $title], $children);
    }

    /**
     * Next to each other where there is room, below each other on a phone. They are equally wide, or as wide as
     * with('widths', '2-1') says.
     */
    public static function row(self|Input ...$children): self
    {
        return new self('row', [], $children);
    }

    /** Several parts below each other, as one place in a row. */
    public static function column(self|Input ...$children): self
    {
        return new self('column', [], $children);
    }

    /** Pages of which one is shown; people go where they like. */
    public static function tabs(self ...$pages): self
    {
        return new self('tabs', [], $pages);
    }

    /**
     * Pages one after the other, each checked before the next one comes. With with('free', true) people go where they
     * like. A form has one of these, and not inside another block.
     */
    public static function steps(self ...$pages): self
    {
        return new self('steps', [], $pages);
    }

    /** One of the tabs or steps. */
    public static function page(string $title, self|Input ...$children): self
    {
        return new self('page', ['title' => $title], $children);
    }

    /** Closed until people open it. */
    public static function fold(string $title, self|Input ...$children): self
    {
        return new self('fold', ['title' => $title], $children);
    }

    public static function text(string $text, string $title = ''): self
    {
        return new self('text', ['title' => $title, 'text' => $text]);
    }

    /** @param string $alt What it shows, for people who don't see it; '' when it only decorates */
    public static function picture(string $address, string $alt = ''): self
    {
        return new self('picture', ['src' => $address, 'alt' => $alt]);
    }

    /** A line between two parts. */
    public static function line(): self
    {
        return new self('line');
    }

    /** Something only this kind of block knows. */
    public function with(string $name, mixed $value): self
    {
        $this->props[$name] = $value;

        return $this;
    }

    public function showWhen(string|Condition $path, string|int|float|bool ...$values): self
    {
        $this->shown = $path instanceof Condition ? $path : ($values === [] ? Condition::filled($path) : Condition::is($path, ...$values));

        return $this;
    }

    /** With one more question for each language where there can be one: see Input::translated(). */
    public function translated(array $languages, string $at): self
    {
        $copy = $this->holds ? new self($this->is, $this->props, array_map(static fn (self|Input $child) => $child->translated($languages, $at), $this->children)) : $this;

        if ($copy !== $this) {
            $copy->shown = $this->shown;
            $copy->key   = $this->key;
        }

        return $copy;
    }

    /** Which one it is, for the form builder. */
    public function named(string $key): self
    {
        $this->key = $key;

        return $this;
    }

    /** The part that draws it, for example "box" */
    public function kind(): string
    {
        return $this->is;
    }

    /** @return array<string, mixed> */
    public function props(): array
    {
        return $this->props;
    }

    public function key(): string
    {
        return $this->key;
    }

    public function condition(): ?Condition
    {
        return $this->shown;
    }

    /**
     * The same parts one step deeper: "size" becomes "params.size", also where something depends on it.
     *
     * @param array<int, self|Input> $parts
     *
     * @return array<int, self|Input>
     */
    public static function under(string $prefix, array $parts): array
    {
        return array_map(static function (self|Input $part) use ($prefix): self|Input {
            if ($part instanceof Input) {
                return $part->under($prefix);
            }

            $block        = new self($part->is, $part->props, $part->holds ? self::under($prefix, $part->children) : null);
            $block->shown = $part->shown?->under($prefix);

            return $block;
        }, array_values($parts));
    }

    /**
     * Only the inputs, for a place where nothing holds them together. What a block depends on goes over to them.
     *
     * @param array<int, self|Input> $parts
     *
     * @return Input[]
     */
    public static function flat(array $parts): array
    {
        return array_merge([], ...array_map(static function (self|Input $part): array {
            if ($part instanceof Input) {
                return [$part];
            }

            return array_map(static fn (Input $input) => $part->shown === null ? $input
                : (clone $input)->showWhen($input->condition()?->and($part->shown) ?? $part->shown), self::flat($part->children));
        }, array_values($parts)));
    }

    /**
     * An input is only named: the form holds all of them in one list.
     *
     * @param array<int, Block|Input> $parts
     */
    public static function describe(array $parts): array
    {
        return array_map(static fn (self|Input $part) => $part instanceof Input ? ['is' => 'input', 'path' => $part->path()] : $part, $parts);
    }

    public function jsonSerialize(): array
    {
        return array_filter([
            'is'     => $this->is,
            'props'  => $this->props,
            'when'   => $this->shown,
            'key'    => $this->key,
        ]) + ($this->holds ? ['blocks' => self::describe($this->children)] : []);
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Form;

\defined('_JEXEC') or die;

/** Holds inputs and other blocks together and gives them their place: a box, a row, a text between them. */
final class Block implements \JsonSerializable
{
    private ?Condition $shown = null;

    /**
     * @param string                $is       The part of the theme that draws it
     * @param array<string, mixed>  $props
     * @param array<int, Block|Input> $children
     */
    public function __construct(private readonly string $is, private readonly array $props = [], public readonly array $children = [])
    {
    }

    public static function box(string $title, self|Input ...$children): self
    {
        return new self('box', ['title' => $title], array_values($children));
    }

    /** Next to each other where there is room, below each other on a phone. */
    public static function row(self|Input ...$children): self
    {
        return new self('row', [], array_values($children));
    }

    public static function text(string $text, string $title = ''): self
    {
        return new self('text', ['title' => $title, 'text' => $text]);
    }

    public function showWhen(string|Condition $path, string|int|float|bool ...$values): self
    {
        $this->shown = $path instanceof Condition ? $path : ($values === [] ? Condition::filled($path) : Condition::is($path, ...$values));

        return $this;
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

            $block        = new self($part->is, $part->props, self::under($prefix, $part->children));
            $block->shown = $part->shown?->under($prefix);

            return $block;
        }, array_values($parts));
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
            'blocks' => self::describe($this->children),
        ]);
    }
}

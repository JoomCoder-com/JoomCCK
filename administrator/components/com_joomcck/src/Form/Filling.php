<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Form;

\defined('_JEXEC') or die;

/**
 * What a question is filled in with by itself: one of its choices, or a text that can hold other answers, such as
 * "Concert in {fields.city}". The other half is in media/com_joomcck/app/src/forms/answers.ts.
 */
final class Filling implements \JsonSerializable
{
    private const REFERENCE = '/\{([a-z][a-z0-9_]*(?:\.[a-z0-9_]+)*)\}/';

    /**
     * @param string|string[]                    $choices The choices, when it is no text
     * @param array<int, string|array{string}>|null $parts   A text in pieces: words, or the path of an answer in a list
     * @param bool                               $isSecret Does it hold an answer this person may not see?
     */
    private function __construct(private readonly string|array $choices, private readonly ?array $parts, private readonly bool $isSecret = false)
    {
    }

    /** @param string|string[] $values */
    public static function choices(string|array $values): self
    {
        return new self(\is_array($values) ? array_values(array_map('strval', $values)) : $values, null);
    }

    public static function text(string $text): self
    {
        $parts = [];

        foreach (preg_split(self::REFERENCE, $text, -1, PREG_SPLIT_DELIM_CAPTURE) as $i => $piece) {
            if ($piece !== '') {
                $parts[] = $i % 2 === 1 ? [$piece] : $piece;
            }
        }

        return new self('', $parts);
    }

    /** @return string[] The questions a text takes answers from */
    public static function pathsIn(string $text): array
    {
        preg_match_all(self::REFERENCE, $text, $found);

        return array_values(array_unique($found[1]));
    }

    /** @param callable(string): string $answer By the path of the question */
    public static function replaced(string $text, callable $answer): string
    {
        return preg_replace_callback(self::REFERENCE, static fn (array $found) => $answer($found[1]), $text) ?? $text;
    }

    public static function renamed(string $text, string $from, string $to): string
    {
        return str_replace('{' . $from . '}', '{' . $to . '}', $text);
    }

    /**
     * With the answers in it that are certain, because nobody is asked for them here.
     *
     * @param callable(string): bool                $isAsked
     * @param callable(string): array{string, bool} $textOf  The text, and whether it is a secret for this person
     */
    public function settled(callable $isAsked, callable $textOf): self
    {
        if ($this->parts === null) {
            return $this;
        }

        $isSecret = false;
        $parts    = [];

        foreach ($this->parts as $part) {
            if (\is_array($part) && $part[0] !== '' && !$isAsked($part[0])) {
                [$text, $isHidden] = $textOf($part[0]);
                $isSecret          = $isSecret || $isHidden;
                // Still a piece of its own: without any answer the whole text is empty.
                $part = ['', $text];
            }

            $parts[] = $part;
        }

        return new self('', $parts, $isSecret);
    }

    public function under(string $prefix): self
    {
        return $this->parts === null ? $this : new self('', array_map(
            static fn (string|array $part) => \is_array($part) ? [$prefix . '.' . $part[0]] + $part : $part,
            $this->parts
        ), $this->isSecret);
    }

    /**
     * @param callable(string): mixed  $valueOf
     * @param callable(string): ?Input $inputOf
     *
     * @return string|string[]
     */
    public function valueFor(Input $target, callable $valueOf, callable $inputOf): string|array
    {
        if ($this->parts === null) {
            return $target->isMultiple() ? (array) $this->choices : (string) (\is_array($this->choices) ? ($this->choices[0] ?? '') : $this->choices);
        }

        $text     = '';
        $answers  = 0;
        $answered = 0;

        foreach ($this->parts as $part) {
            if (\is_array($part)) {
                $words = $part[1] ?? $inputOf($part[0])?->textOf($valueOf($part[0]), $target->takesText()) ?? '';
                $answers++;
                $answered += $words !== '' ? 1 : 0;
                $text     .= $words;
            } else {
                $text .= $part;
            }
        }

        return $answers > 0 && $answered === 0 ? '' : $target->fitting(trim(preg_replace('/ {2,}/', ' ', $text)));
    }

    public function jsonSerialize(): array
    {
        // The browser gets no secrets: it shows what the record has, and the server fills in the rest.
        if ($this->isSecret) {
            return ['secret' => true];
        }

        return $this->parts === null ? ['value' => $this->choices] : ['parts' => $this->parts];
    }
}

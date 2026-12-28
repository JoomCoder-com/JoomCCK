<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Filter;

use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Factory;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** One thing people can narrow a list by, for example a field, the category, or the words they look for. */
final class Filter
{
    /** Words, some of the choices, or from - to */
    public const TEXT   = 'text';
    public const CHOICE = 'choice';
    public const RANGE  = 'range';

    /** The most choices a list can be narrowed by at once. */
    public const MOST = 20;

    /** What each is called in an address. The others are fields: filter[city]. */
    private const NAMES = ['search' => 'q', 'sort' => 'sort', 'category' => 'category', 'tag' => 'tag', 'rating' => 'rating'];

    /** @var array<string, array>|null All choices by their value, once somebody needed them */
    private ?array $choices = null;

    /** @var array<string, ?array> Single choices that were looked up */
    private array $found = [];

    /**
     * @param string            $path     "search", "sort", "category", "tag", "rating", "fields.city", or one filter for
     *                                    several fields: "fields.city,region"
     * @param string            $type     The type of the input on the page: text, search, number or date
     * @param FieldDefinition[] $fields   What it looks in; a record fits when one of them does
     * @param bool              $isMany   Can a record have several of the choices? Then "all of them" means something.
     * @param bool              $isSingle Nobody can choose several, for example of the orders
     * @param string            $match    What counts when somebody chose several and nobody said it: "any" or "all"
     * @param (\Closure(string[]|null): array<int, array{value: string, text: string}>)|null $find The choices, or only
     *                                    those with these values. With "word" one is written another way in an address
     */
    public function __construct(
        public readonly string $path,
        public readonly string $kind,
        public readonly string $label,
        public readonly string $icon = 'filter',
        public readonly string $type = 'text',
        public readonly array $fields = [],
        public readonly bool $isMany = false,
        public readonly bool $isSingle = false,
        public readonly string $match = 'any',
        private readonly ?\Closure $find = null
    ) {
    }

    /** Its name in an address and in a form. */
    public function name(): string
    {
        return self::NAMES[$this->path] ?? 'filter[' . substr($this->path, 7) . ']';
    }

    /** Is it about the number of a tag or category, which are looked up and not known by heart? */
    public function hasNumbers(): bool
    {
        return $this->path === 'tag' || $this->path === 'category';
    }

    /** Everything that can be chosen, in its order. @return array<int, array> */
    public function choices(): array
    {
        $this->choices ??= $this->find === null ? [] : array_column(($this->find)(null), null, 'value');

        return array_values($this->choices);
    }

    /** The choice with this value, or null when there is none for this person. */
    public function choice(string $value): ?array
    {
        if ($this->choices !== null || $this->find === null) {
            return $this->choices[$value] ?? null;
        }

        if (!\array_key_exists($value, $this->found)) {
            $this->found += array_column(($this->find)([$value]), null, 'value') + [$value => null];
        }

        return $this->found[$value];
    }

    /** What a choice is called in an address: "12-new" for the tag 12. */
    public function word(string $value): string
    {
        return $this->choice($value)['word'] ?? $value;
    }

    /**
     * What an address or a form says, as it is used: words, a list of values, or "min" and "max". Empty for nothing.
     */
    public function clean(mixed $raw): string|array
    {
        return match ($this->kind) {
            self::TEXT  => $this->words(\is_array($raw) ? reset($raw) : $raw),
            self::RANGE => \is_array($raw) ? array_filter(['min' => $this->end($raw['min'] ?? ''), 'max' => $this->end($raw['max'] ?? '')], 'strlen') : [],
            default     => $this->values($raw),
        };
    }

    /** What is chosen, for people. @param string|array $value What clean() returned @return array<string, string> Value => text */
    public function texts(string|array $value): array
    {
        if ($this->kind === self::TEXT) {
            return $value === '' ? [] : [$value => $value];
        }

        if ($this->kind === self::CHOICE) {
            return array_combine($value, array_map(fn (string $one) => (string) ($this->choice($one)['text'] ?? $one), $value));
        }

        $show = fn (string $end): string => $this->type === 'date' ? Factory::getDate($end)->format(Text::_('DATE_FORMAT_LC4')) : $end;

        return match (true) {
            $value === []                         => [],
            isset($value['min'], $value['max']) => ['' => $show($value['min']) . ' – ' . $show($value['max'])],
            isset($value['min'])                  => ['' => Text::sprintf('COM_JOOMCCK_FROM_X', $show($value['min']))],
            default                               => ['' => Text::sprintf('COM_JOOMCCK_UP_TO_X', $show($value['max']))],
        };
    }

    /** The same as a question, for the builder and for rules. */
    public function input(): Input
    {
        $input = match ($this->kind) {
            self::TEXT   => Input::text($this->path),
            self::RANGE  => Input::make('range', $this->path),
            self::CHOICE => Input::choice($this->path)->multiple()->options($this->choices()),
        };

        return $input->label($this->label)
            ->with('kind', $this->kind)
            ->with('match', $this->match)
            ->with('many', $this->isMany)
            ->with('single', $this->isSingle);
    }

    private function words(mixed $raw): string
    {
        return \is_scalar($raw) ? mb_substr(trim((string) InputFilter::getInstance()->clean(mb_scrub((string) $raw, 'UTF-8'), 'string')), 0, 200) : '';
    }

    private function end(mixed $raw): string
    {
        $end = \is_scalar($raw) ? trim((string) $raw) : '';

        if ($this->type !== 'date') {
            $end = strtr($end, ',', '.');

            return is_numeric($end) ? $end : '';
        }

        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $end, $part) === 1 && checkdate((int) $part[2], (int) $part[3], (int) $part[1]) ? $end : '';
    }

    /** @return string[] */
    private function values(mixed $raw): array
    {
        $sent = array_map('strval', array_filter(\is_array($raw) ? array_diff_key($raw, ['match' => 0]) : [$raw], 'is_scalar'));

        if ($this->hasNumbers()) {
            // "12-new,7" is the tags 12 and 7. What is not there finds nothing, so it stays.
            $sent = array_map(static fn (string $one) => (string) (int) $one, explode(',', implode(',', $sent)));
            $sent = array_filter($sent, static fn (string $id) => (int) $id > 0);
        } else {
            $sent = array_filter($sent, fn (string $one) => $one !== '' && $this->choice($one) !== null);
        }

        return \array_slice(array_values(array_unique($sent)), 0, $this->isSingle ? 1 : self::MOST);
    }
}

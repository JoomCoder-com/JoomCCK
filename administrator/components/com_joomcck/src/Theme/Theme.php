<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Theme;

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * A look: a folder with a theme.json, and if it needs them a theme.css and own parts of forms. Or one that somebody
 * made in the editor, which is only the content of a theme.json.
 */
final class Theme
{
    /** Whatever is in a theme, it can only be a value: nothing that ends the rule, starts a comment or loads a file. */
    private const VALUE = '~^(?!.*(url|image|expression|element)\s*\()(?!.*(/\*|\*/))[#a-zA-Z0-9(),.%\s+*/_-]{1,300}$~i';

    /** Marks a value that only counts while the colours follow the site template */
    private const FOLLOW = '@';

    /**
     * @param string                             $file   Its theme.json, or '' for one from the editor
     * @param Theme|null                         $parent The theme it is based on
     * @param array<string, array{string, string}> $values Name => value in light and dark; '' is like the theme below
     */
    private function __construct(
        public readonly string $name,
        public readonly string $title,
        public readonly string $file,
        public readonly ?self $parent,
        private readonly array $values
    ) {
    }

    /** @param callable(string): ?Theme $find Gives the theme this one is based on */
    public static function read(string $file, callable $find): self
    {
        $name = basename(\dirname($file));

        return self::make($name, (array) json_decode((string) file_get_contents($file), true), $find, $file);
    }

    /**
     * @param array                      $data What is in a theme.json
     * @param callable(string): ?Theme $find Gives the theme this one is based on
     */
    public static function make(string $name, array $data, callable $find, string $file = ''): self
    {
        return new self(
            $name,
            Text::_(\is_string($data['name'] ?? null) ? strip_tags($data['name']) : ucfirst($name)),
            $file,
            $name === ThemeRegistry::STANDARD ? null : $find((string) ($data['based_on'] ?? ThemeRegistry::STANDARD)),
            self::values($data['colors'] ?? []) + self::values(array_filter((array) ($data['sizes'] ?? []), 'is_scalar')) + self::values($data['follow'] ?? [], self::FOLLOW)
        );
    }

    /** The content of a theme.json, without what can't be in one. @return array{colors: array, sizes: array, follow: array} */
    public static function known(array $data): array
    {
        $values = static fn (string $part): array => array_filter(self::values($data[$part] ?? []), static fn (array $pair) => implode('', $pair) !== '');

        return [
            'colors' => $values('colors'),
            'sizes'  => array_map(static fn (array $pair) => $pair[0], $values('sizes')),
            'follow' => $values('follow'),
        ];
    }

    /** The folder with its other files, or ''. */
    public function folder(): string
    {
        return $this->file === '' ? '' : \dirname($this->file);
    }

    /** @return Theme[] This one first, then the one it is based on, and so on */
    public function chain(): array
    {
        return [$this, ...($this->parent?->chain() ?? [])];
    }

    /**
     * The CSS variables: what this theme says, over what the ones below it say.
     *
     * @param bool $follows Do the colours follow the site template?
     *
     * @return array<string, array{string, string}>
     */
    public function variables(bool $follows): array
    {
        $values = $this->parent?->variables($follows) ?? [];

        foreach ($this->values as $name => $value) {
            if ($name[0] !== self::FOLLOW || $follows) {
                $name = ltrim($name, self::FOLLOW);
                $base = $values[$name] ?? $value;

                $values[$name] = [$value[0] !== '' ? $value[0] : $base[0], $value[1] !== '' ? $value[1] : $base[1]];
            }
        }

        return array_filter($values, static fn (array $pair) => $pair[0] !== '' && $pair[1] !== '');
    }

    /** @return array<string, array{string, string}> */
    private static function values(mixed $data, string $prefix = ''): array
    {
        $values = [];

        foreach (\is_array($data) ? $data : [] as $name => $value) {
            $pair = array_values((array) $value);
            $pair = [$pair[0] ?? '', $pair[1] ?? $pair[0] ?? ''];

            if (preg_match('/^[a-z][a-z0-9-]*$/', (string) $name) && array_filter($pair, static fn (mixed $one) => $one === '' || $one === null || self::isValue($one)) === $pair) {
                $values[$prefix . $name] = array_map('strval', $pair);
            }
        }

        return $values;
    }

    public static function isValue(mixed $value): bool
    {
        if (!\is_scalar($value) || preg_match(self::VALUE, (string) $value) !== 1) {
            return false;
        }

        // A bracket that stays open would take the rest of the page's styles with it.
        $open = 0;

        foreach (str_split((string) $value) as $letter) {
            $open += ['(' => 1, ')' => -1][$letter] ?? 0;

            if ($open < 0) {
                return false;
            }
        }

        return $open === 0;
    }
}

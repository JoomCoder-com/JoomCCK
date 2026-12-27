<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Theme;

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** A look: a folder with a theme.json, and if it needs them a theme.css and own parts of forms. */
final class Theme
{
    /** Whatever is in a theme, it can only be a value: nothing that ends the rule or loads a file. */
    private const VALUE = '~^(?!.*(url|image|expression|element)\s*\()[#a-zA-Z0-9(),.%\s+*/_-]{1,300}$~i';

    /** Marks a value that only counts while the colours follow the site template */
    private const FOLLOW = '@';

    /**
     * @param string                             $file   Its theme.json
     * @param Theme|null                         $parent The theme it is based on
     * @param array<string, array{string, string}> $values Name => value in light and dark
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
        $data = (array) json_decode((string) file_get_contents($file), true);

        return new self(
            $name,
            Text::_(\is_string($data['name'] ?? null) ? strip_tags($data['name']) : ucfirst($name)),
            $file,
            $name === ThemeRegistry::STANDARD ? null : $find((string) ($data['based_on'] ?? ThemeRegistry::STANDARD)),
            self::values($data['colors'] ?? []) + self::values(array_filter((array) ($data['sizes'] ?? []), 'is_scalar')) + self::values($data['follow'] ?? [], self::FOLLOW)
        );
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
            if ($name[0] !== self::FOLLOW) {
                $values[$name] = $value;
            } elseif ($follows) {
                $values[substr($name, 1)] = $value;
            }
        }

        return $values;
    }

    /** @return array<string, array{string, string}> */
    private static function values(mixed $data, string $prefix = ''): array
    {
        $values = [];

        foreach (\is_array($data) ? $data : [] as $name => $value) {
            $pair = array_values((array) $value);
            $pair = [$pair[0] ?? '', $pair[1] ?? $pair[0] ?? ''];

            if (preg_match('/^[a-z][a-z0-9-]*$/', (string) $name) && array_filter($pair, self::isValue(...)) === $pair) {
                $values[$prefix . $name] = array_map('strval', $pair);
            }
        }

        return $values;
    }

    private static function isValue(mixed $value): bool
    {
        return \is_scalar($value) && preg_match(self::VALUE, (string) $value) === 1;
    }
}

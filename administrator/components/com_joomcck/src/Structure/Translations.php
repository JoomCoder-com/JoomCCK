<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Structure;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\LanguageHelper;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * Texts people typed, in the other languages of the website. They are kept next to what they stand for, at the same
 * place below "languages": {"label": "City", "languages": {"de-DE": {"label": "Stadt"}}}. Where one is missing, people
 * read the text without a language.
 */
final class Translations
{
    public const KEY = 'languages';

    /** The language of who reads this. */
    public static function reader(): string
    {
        return Factory::getApplication()->getLanguage()->getTag();
    }

    /**
     * What this says to who reads it now.
     *
     * @param array<string, mixed> $texts
     */
    public static function of(array $texts): array
    {
        $own = $texts[self::KEY][self::reader()] ?? null;

        return self::inRows(\is_array($own) ? self::over($texts, $own) : $texts);
    }

    /** A row keeps its texts in other languages itself. */
    private static function inRows(array $texts): array
    {
        return array_map(static fn (mixed $one) => match (true) {
            !\is_array($one)     => $one,
            array_is_list($one) => array_map(static fn (mixed $row) => \is_array($row) ? self::of($row) : $row, $one),
            default             => self::inRows($one),
        }, $texts);
    }

    /** A text somebody typed; the name of a language text becomes that text. */
    public static function words(string $text): string
    {
        return preg_match('/^(J[A-Z]{2,}|[A-Z][A-Z0-9]*(_[A-Z0-9]+)+)$/', $text) === 1 ? Text::_($text) : $text;
    }

    /**
     * What a text can be written in, besides the language of the website.
     *
     * @param array<string, mixed> $texts By language, what there is already: it stays, also in a language this website
     *                                    does not have
     *
     * @return array<string, string> Tag => name
     */
    public static function languages(array $texts = []): array
    {
        $names  = array_map(static fn (object $language) => (string) $language->title, LanguageHelper::getContentLanguages(orderField: 'ordering'));
        $others = array_diff_key($names, [ComponentHelper::getParams('com_languages')->get('site', 'en-GB') => '']);
        $kept   = array_filter(array_map('strval', array_keys($texts)), static fn (string $tag) => preg_match('/^[a-z]{2,3}-[A-Za-z0-9]{2,8}$/', $tag) === 1);

        return $others + array_combine($kept, array_map(static fn (string $tag) => $names[$tag] ?? $tag, $kept));
    }

    /** Everything there is in other languages, also inside of it: tag => texts. */
    public static function in(array $values): array
    {
        $found = (array) ($values[self::KEY] ?? []);

        foreach (array_filter(array_diff_key($values, [self::KEY => '']), 'is_array') as $one) {
            $found += self::in($one);
        }

        return $found;
    }

    /** Without the languages nobody wrote anything in. */
    public static function written(array $texts): array
    {
        $texts = array_map(static fn (mixed $text) => \is_array($text) ? self::written($text) : $text, $texts);

        return array_filter($texts, static fn (mixed $text) => $text !== '' && $text !== null && $text !== []);
    }

    private static function over(array $texts, array $own): array
    {
        foreach (self::written($own) as $name => $text) {
            $texts[$name] = \is_array($text) && !array_is_list($text) ? self::over((array) ($texts[$name] ?? []), $text) : $text;
        }

        return $texts;
    }
}

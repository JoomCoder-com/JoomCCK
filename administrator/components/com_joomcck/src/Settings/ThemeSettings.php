<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Settings;

use JoomCoder\Component\Joomcck\Administrator\Form\Block;
use JoomCoder\Component\Joomcck\Administrator\Form\Form;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Theme\ColorRule;
use JoomCoder\Component\Joomcck\Administrator\Theme\Theme;
use JoomCoder\Component\Joomcck\Administrator\Theme\ThemeRegistry;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** What can be changed in the theme editor. An empty answer means: like the theme it is based on. */
final class ThemeSettings
{
    private const COLORS = [
        'MAIN'   => ['accent', 'accent-text', 'text', 'muted'],
        'BACK'   => ['page', 'surface', 'border'],
        'FIELDS' => ['field', 'field-text', 'field-border', 'focus'],
        'SAID'   => ['danger'],
    ];

    /** Smallest, largest and step, in rem */
    private const SLIDERS = [
        'radius'       => [0, 2, 0.125],
        'spacing'      => [0.5, 3, 0.125],
        'gap'          => [0.5, 3, 0.125],
        'form-width'   => [30, 90, 2],
        'field-height' => [2.25, 4, 0.125],
        'field-radius' => [0, 2, 0.125],
    ];

    private const CHOICES = [
        'box-shadow'         => ['none' => 'NONE', '0 1px 3px rgb(0 0 0 / 18%)' => 'SMALL', '0 1px 2px rgb(0 0 0 / 8%), 0 8px 24px rgb(0 0 0 / 12%)' => 'LARGE'],
        'field-columns'      => ['minmax(0, 1fr)' => 'ABOVE', 'minmax(8rem, 13rem) minmax(0, 1fr)' => 'BESIDE'],
        'label-weight'       => ['400' => 'NORMAL', '500' => 'MEDIUM', '600' => 'HALF_BOLD', '700' => 'BOLD'],
        'field-border-width' => ['1px' => 'THIN', '2px' => 'THICK', '0 0 2px' => 'BELOW', '0' => 'NONE'],
        'field-padding'      => ['0.375rem 0.625rem' => 'TIGHT', '0.625rem 0.75rem' => 'USUAL', '0.75rem 1rem' => 'ROOMY', '0.5rem 0' => 'NO_SIDES'],
        'field-shadow'       => ['none' => 'NONE', 'inset 0 1px 2px rgb(0 0 0 / 16%)' => 'INSIDE', '0 1px 2px rgb(0 0 0 / 16%)' => 'SMALL'],
    ];

    public function __construct(private readonly ThemeRegistry $themes)
    {
    }

    /** @param array $stored What is in the theme now: its colours and sizes */
    public function form(string $name, array $stored): Form
    {
        $colors = [Input::choice('scheme')->look('buttons')->label(Text::_('COM_JOOMCCK_THEME_SCHEME'))->help(Text::_('COM_JOOMCCK_THEME_SCHEME_DESC'))->required()
            ->options(['light' => Text::_('COM_JOOMCCK_THEME_LIGHT'), 'dark' => Text::_('COM_JOOMCCK_THEME_DARK')])->default('light')];

        foreach (self::COLORS as $group => $names) {
            foreach ($names as $color) {
                foreach (['light', 'dark'] as $scheme) {
                    $colors[] = Input::make('color', 'colors.' . $color . '.' . $scheme)
                        ->label(Text::_('COM_JOOMCCK_THEME_' . self::key($color)))
                        ->help(\in_array($color, ['page', 'text'], true) ? Text::_('COM_JOOMCCK_THEME_PAGE_DESC') : '')
                        ->with('name', $color)->with('scheme', $scheme)->max(300)->rule(new ColorRule())->showWhen('scheme', $scheme);
                }
            }

            $group === 'SAID' || $colors[] = Block::line();
        }

        return new Form(
            Block::box(
                Text::_('COM_JOOMCCK_TAB_GENERAL'),
                Input::text('title')->label(Text::_('JGLOBAL_TITLE'))->required()->max(255),
                Input::menu('based_on')->label(Text::_('COM_JOOMCCK_THEME_BASED_ON'))->help(Text::_('COM_JOOMCCK_THEME_BASED_ON_DESC'))->required()->options($this->bases($name))->default(ThemeRegistry::STANDARD)
            ),
            Block::box(Text::_('COM_JOOMCCK_THEME_COLORS'), ...$colors),
            Block::box(Text::_('COM_JOOMCCK_THEME_BOXES'), ...array_map(fn (string $size) => $this->size($size, $stored), ['radius', 'spacing', 'gap', 'form-width', 'box-shadow'])),
            Block::box(
                Text::_('COM_JOOMCCK_THEME_INPUTS'),
                ...array_map(fn (string $size) => $this->size($size, $stored), ['field-columns', 'label-weight', 'field-height', 'field-radius', 'field-border-width', 'field-padding', 'field-shadow'])
            )
        );
    }

    /** @return string[] Every colour that can be changed */
    public static function colors(): array
    {
        return array_merge(...array_values(self::COLORS));
    }

    /** @return string[] Every size that can be changed */
    public static function sizes(): array
    {
        return [...array_keys(self::SLIDERS), ...array_keys(self::CHOICES)];
    }

    /** What a theme can be based on: every other one that is not based on it itself. @return array<string, string> */
    private function bases(string $name): array
    {
        return array_filter(
            $this->themes->titles(),
            fn (string $other) => !\in_array($name, array_map(static fn (Theme $theme) => $theme->name, $this->themes->get($other)?->chain() ?? []), true),
            ARRAY_FILTER_USE_KEY
        );
    }

    private function size(string $size, array $stored): Input
    {
        $path  = 'sizes.' . $size;
        $label = Text::_('COM_JOOMCCK_THEME_' . self::key($size));

        if (isset(self::SLIDERS[$size])) {
            [$min, $max, $step] = self::SLIDERS[$size];

            return Input::make('slider', $path)->label($label)->with('name', $size)->with('min', $min)->with('max', $max)->with('step', $step)->with('unit', 'rem')
                ->rule('pattern', '^(0|\d{1,3}(\.\d{1,4})?(rem|em|px))$', Text::_('COM_JOOMCCK_RULE_SIZE'));
        }

        $options = ['' => Text::_('COM_JOOMCCK_THEME_LIKE_BASE')] + array_map(static fn (string $text) => Text::_('COM_JOOMCCK_THEME_IS_' . $text), self::CHOICES[$size]);
        $own     = (string) ($stored['sizes'][$size] ?? '');

        // From a file somebody wrote.
        return Input::menu($path)->label($label)->options($options + ($own === '' ? [] : [$own => Text::sprintf('COM_JOOMCCK_THEME_IS_OWN', $own)]))->default('');
    }

    private static function key(string $name): string
    {
        return strtoupper(strtr($name, '-', '_'));
    }
}

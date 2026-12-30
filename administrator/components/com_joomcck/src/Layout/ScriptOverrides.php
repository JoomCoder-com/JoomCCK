<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Layout;

use JoomCoder\Component\Joomcck\Administrator\Form\BlockKind;
use JoomCoder\Component\Joomcck\Administrator\Form\BlockKinds;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Theme\ThemeRegistry;

\defined('_JEXEC') or die;

/**
 * Finds the scripts that draw an input or another part of a form in place of ours. They lie where layouts lie: in
 * the folder of the App, in the site template, in the App package, and last in the theme.
 */
final class ScriptOverrides
{
    /** The parts of a form that are there without anybody putting them there. */
    private const PARTS = ['field', 'buttons', 'summary', 'draft'];

    public function __construct(
        private readonly LayoutRenderer $layouts,
        private readonly ThemeRegistry $themes,
        private readonly BlockKinds $blocks
    ) {
    }

    /**
     * The script for one input, or ''.
     *
     * @param string $component The name of the input: "text", "choice"
     * @param string $field     The name of the field it belongs to, if it does
     * @param string $type      The type of that field
     */
    public function input(?AppDefinition $app, string $component, string $field = '', string $type = ''): string
    {
        $files = array_map(static fn (string $name) => 'fields/' . $name . '/input.js', array_filter([$field, $type]));

        return $this->find($app, [...$files, 'form/inputs/' . $component . '.js'], 'inputs/' . $component . '.js');
    }

    /** @return array<string, string> Name of the part => address of its script */
    public function parts(?AppDefinition $app): array
    {
        $modules = array_map(static fn (BlockKind $kind) => $kind->module, $this->blocks->all());
        $found   = [];

        foreach (array_fill_keys(self::PARTS, '') + $modules as $part => $module) {
            $found[$part] = $this->find($app, ['form/parts/' . $part . '.js'], 'parts/' . $part . '.js') ?: self::inMedia($module);
        }

        return array_filter($found, 'strlen');
    }

    /** The script an input brings itself, or ''. */
    public static function module(Input $input): string
    {
        return self::inMedia($input->moduleFile());
    }

    private static function inMedia(string $module): string
    {
        $file = JPATH_ROOT . '/media/' . $module;

        return $module === '' ? '' : ThemeRegistry::url($file, is_file($file));
    }

    /** @param string[] $files The first of them that exists in a folder counts */
    private function find(?AppDefinition $app, array $files, string $inTheme): string
    {
        foreach ($this->layouts->scriptFolders($app) as $folder) {
            foreach ($files as $file) {
                if (preg_match('~^[a-z0-9_/-]+\.js$~', $file) && is_file($folder . '/' . $file)) {
                    return ThemeRegistry::url($folder . '/' . $file);
                }
            }
        }

        foreach (preg_match('~^[a-z0-9_/-]+\.js$~', $inTheme) ? $this->themes->of($app)->chain() : [] as $theme) {
            if ($theme->folder() !== '' && is_file($file = $theme->folder() . '/' . $inTheme)) {
                return ThemeRegistry::url($file);
            }
        }

        return '';
    }
}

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
     * The scripts of the inputs that do not use ours.
     *
     * @param Input[] $inputs
     *
     * @return array<string, string> Path => address. The number of a row is a star in it: "fields.people.*.phone"
     */
    public function inputs(?AppDefinition $app, array $inputs, string $before = ''): array
    {
        $found = [];

        foreach ($inputs as $input) {
            $path = $before . $input->path();
            $found += [$path => $this->input($app, $input)] + $this->inputs($app, $input->parts(), $path . '.*.');
        }

        return array_filter($found, 'strlen');
    }

    private function input(?AppDefinition $app, Input $input): string
    {
        $files = array_map(static fn (string $name) => 'fields/' . $name . '/input.js', array_filter($input->origin()));

        return $this->find($app, [...$files, 'form/inputs/' . $input->is . '.js'], 'inputs/' . $input->is . '.js') ?: self::inMedia($input->moduleFile());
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

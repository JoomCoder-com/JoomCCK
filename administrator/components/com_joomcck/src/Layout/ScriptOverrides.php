<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Layout;

use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Theme\ThemeRegistry;

\defined('_JEXEC') or die;

/**
 * Finds the scripts that draw an input or another part of a form in place of ours. They lie where layouts lie: in
 * the folder of the App, in the site template, in the App package, and last in the theme.
 */
final class ScriptOverrides
{
    /** The parts around the inputs. */
    private const PARTS = ['field', 'box', 'row', 'text', 'buttons', 'summary'];

    public function __construct(private readonly LayoutRenderer $layouts, private readonly ThemeRegistry $themes)
    {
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
        $found = [];

        foreach (self::PARTS as $part) {
            $found[$part] = $this->find($app, ['form/parts/' . $part . '.js'], 'parts/' . $part . '.js');
        }

        return array_filter($found, 'strlen');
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
            if (is_file($file = \dirname($theme->file) . '/' . $inTheme)) {
                return ThemeRegistry::url($file);
            }
        }

        return '';
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Theme;

use JoomCoder\Component\Joomcck\Administrator\Developer\DevServer;
use JoomCoder\Component\Joomcck\Administrator\Packages\PackageRegistry;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/**
 * The themes of this website: those of the site templates, of App packages, ours, and those from the editor. The first
 * of a name counts.
 */
final class ThemeRegistry
{
    /** All themes are based on this one, so a theme only says what is different. */
    public const STANDARD = 'clean';

    /** Where light and dark come from: the site template, the device of the visitor, or always one of them */
    public const MODES = ['template', 'device', 'light', 'dark'];

    /** @var array<string, Theme|null> */
    private array $themes = [];

    /** @var array<string, object>|null Those from the editor, read when a page needs one */
    private ?array $own = null;

    public function __construct(private readonly PackageRegistry $packages, private readonly DatabaseInterface $db)
    {
    }

    /**
     * Those somebody made in the editor.
     *
     * @return array<string, object{id: int, name: string, title: string, based_on: string, params: string, modified: string}>
     */
    public function own(): array
    {
        if ($this->own === null) {
            $columns   = ['id', 'name', 'title', 'based_on', 'params', 'modified'];
            $query     = $this->db->createQuery()->select($this->db->quoteName($columns))->from($this->db->quoteName('#__joomcck_themes'))->order($this->db->quoteName('title'));
            $this->own = $this->db->setQuery($query)->loadObjectList('name');
        }

        return $this->own;
    }

    public function get(string $name): ?Theme
    {
        return $this->find($name);
    }

    /** A theme that is not saved yet. @param array $data The content of a theme.json */
    public function draft(string $name, array $data): Theme
    {
        return Theme::make($name, $data, fn (string $parent) => $this->find($parent) ?? $this->find(self::STANDARD));
    }

    /** After one was saved or deleted. */
    public function reset(): void
    {
        $this->own    = null;
        $this->themes = [];
    }

    /** @return array<string, string> Name => title */
    public function titles(): array
    {
        $titles = [];

        foreach ($this->folders() as $folder) {
            foreach (glob($folder . '/*/theme.json') ?: [] as $file) {
                $titles[basename(\dirname($file))] ??= '';
            }
        }

        $titles += array_fill_keys(array_keys($this->own()), '');

        foreach (array_keys($titles) as $name) {
            $titles[$name] = $this->find($name)?->title ?? '';
        }

        natcasesort($titles);

        return array_filter($titles, 'strlen');
    }

    /** The theme of an App, or of the website. */
    public function of(?AppDefinition $app): Theme
    {
        return $this->find($this->setting($app, 'theme')) ?? $this->find(self::STANDARD) ?? throw new \RuntimeException('The theme "clean" is missing.', 500);
    }

    /** @return string One of MODES */
    public function modeOf(?AppDefinition $app): string
    {
        $mode = $this->setting($app, 'color_mode');

        return \in_array($mode, self::MODES, true) ? $mode : self::MODES[0];
    }

    /** Puts the look of an App on a page. */
    public function apply(HtmlDocument $document, ?AppDefinition $app): void
    {
        $theme  = $this->of($app);
        $assets = DevServer::register($document->getWebAssetManager());

        // By "data-jcck-theme" the theme editor finds what to replace.
        $assets->useStyle('com_joomcck.site')->addInlineStyle(self::css($theme, $this->modeOf($app)), ['name' => 'com_joomcck.theme'], ['data-jcck-theme' => '']);

        foreach (self::files($theme) as $name => $file) {
            // Joomla adds the folder of the website itself, and leaves out what it does not find.
            $assets->registerAndUseStyle('com_joomcck.theme.' . $name, self::path($file), ['version' => (string) filemtime($file)], ['data-jcck-theme' => ''], ['com_joomcck.site']);
        }
    }

    /** The own CSS of a theme and of those below it, the lowest first. @return array<string, string> Name of the theme => file */
    public static function files(Theme $theme): array
    {
        $files = [];

        foreach (array_reverse($theme->chain()) as $part) {
            if ($part->folder() !== '' && is_file($file = $part->folder() . '/theme.css')) {
                $files[$part->name] = $file;
            }
        }

        return $files;
    }

    /** @param string $mode One of MODES. @param string $scheme For a preview: "light" or "dark", whatever the page would show */
    public static function css(Theme $theme, string $mode, string $scheme = ''): string
    {
        $css = '';

        foreach ($theme->variables($mode === 'template') as $name => [$light, $dark]) {
            $css .= '--jcck-' . $name . ':' . ($light === $dark ? $light : 'light-dark(' . $light . ',' . $dark . ')') . ';';
        }

        // When the colours do not come from the template, the page needs its own background and link colour to be readable.
        $css .= match ($mode) {
            'template' => $scheme === '' ? '' : 'color-scheme:' . $scheme . ';',
            'device'   => 'color-scheme:light dark;',
            default    => 'color-scheme:' . $mode . ';',
        };

        return '.com-joomcck{' . $css . '}'
            . ($mode === 'template' ? '[data-bs-theme="dark"] .com-joomcck,[data-color-scheme="dark"] .com-joomcck{color-scheme:dark}'
                : '.com-joomcck.jcck-page{color:var(--jcck-text);background:var(--jcck-page);padding:var(--jcck-gap);border-radius:var(--jcck-radius)}'
                . '.com-joomcck.jcck-page a:where(:not([class]),.jcck-chosen-clear){color:var(--jcck-accent)}'
                . '.com-joomcck.jcck-page .page-link{color:var(--jcck-accent);background:var(--jcck-surface);border-color:var(--jcck-border)}'
                . '.com-joomcck.jcck-page .active>.page-link{color:var(--jcck-accent-text);background:var(--jcck-accent)}');
    }

    /** The address of a file of this website. */
    public static function url(string $file, bool $withTime = true): string
    {
        return Uri::root(true) . '/' . implode('/', array_map('rawurlencode', explode('/', self::path($file)))) . ($withTime ? '?' . filemtime($file) : '');
    }

    /** Where a file is in the folder of the website. */
    private static function path(string $file): string
    {
        return ltrim(substr(strtr($file, '\\', '/'), \strlen(strtr(JPATH_ROOT, '\\', '/'))), '/');
    }

    private function find(string $name): ?Theme
    {
        if (!\array_key_exists($name, $this->themes)) {
            // Two themes that are based on each other: the second one finds nothing here.
            $this->themes[$name] = null;

            foreach (preg_match('/^[a-z0-9_-]+$/', $name) ? $this->folders() : [] as $folder) {
                if (is_file($file = $folder . '/' . $name . '/theme.json')) {
                    $this->themes[$name] = Theme::read($file, fn (string $parent) => $this->find($parent) ?? $this->find(self::STANDARD));
                    break;
                }
            }

            if ($this->themes[$name] === null && ($row = $this->own()[$name] ?? null) !== null) {
                $this->themes[$name] = $this->draft($name, ['name' => $row->title, 'based_on' => $row->based_on] + (array) json_decode((string) $row->params, true));
            }
        }

        return $this->themes[$name];
    }

    private function setting(?AppDefinition $app, string $name): string
    {
        return (string) ($app?->params->get($name) ?: ComponentHelper::getParams('com_joomcck')->get($name, ''));
    }

    /** @return string[] */
    private function folders(): array
    {
        $cms     = Factory::getApplication();
        $folders = [];

        // On the site only the template of the page counts; in the backend people choose from all of them.
        if ($cms->isClient('site')) {
            $template = $cms->getTemplate(true);

            foreach (array_filter([$template->template, $template->parent ?? '']) as $name) {
                $folders[] = JPATH_ROOT . '/templates/' . $name . '/html/com_joomcck/themes';
            }
        }

        array_push($folders, ...(glob(JPATH_ROOT . '/templates/*/html/com_joomcck/themes', GLOB_ONLYDIR) ?: []));

        foreach (array_keys($this->packages->all()) as $name) {
            $folders[] = JPATH_ROOT . '/media/plg_joomcckapps_' . $name . '/themes';
        }

        $folders[] = JPATH_ROOT . '/media/com_joomcck/themes';

        return array_values(array_unique($folders));
    }
}

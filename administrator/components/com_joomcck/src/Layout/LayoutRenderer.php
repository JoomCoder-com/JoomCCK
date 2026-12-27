<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Layout;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldRegistry;
use JoomCoder\Component\Joomcck\Administrator\Packages\PackageRegistry;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\FileLayout;

\defined('_JEXEC') or die;

/**
 * Finds and renders a layout. The first match wins:
 *  1. templates/<template>/html/com_joomcck/apps/<app alias>/   this App only
 *  2. templates/<template>/html/com_joomcck/layouts/            every App
 *  3. the App package's own layouts
 *  4. components/com_joomcck/layouts/
 *  5. for field layouts: the folder of the field type itself
 */
final class LayoutRenderer
{
    public function __construct(private readonly FieldRegistry $fields, private readonly PackageRegistry $packages)
    {
    }

    /** @param string $id For example "list.card" */
    public function render(string $id, array $data = [], ?AppDefinition $app = null): string
    {
        return $this->layout($id, $app)->render($data);
    }

    /** The first of these layouts that exists. */
    public function renderFirst(array $ids, array $data = [], ?AppDefinition $app = null): string
    {
        foreach ($ids as $id) {
            if ($this->exists($id, $app)) {
                return $this->render($id, $data, $app);
            }
        }

        return '';
    }

    public function exists(string $id, ?AppDefinition $app = null): bool
    {
        if (!$this->isValid($id)) {
            return false;
        }

        $file = str_replace('.', '/', $id) . '.php';

        foreach ($this->folders($app, $id) as $folder) {
            if (is_file($folder . '/' . $file)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The styles of one kind an App can use, for example "list": every file list/style/<name>.php of the core, of its package and of
     * the site templates. The XML next to it holds the name to show and the settings of the style.
     *
     * @return array<string, array{label: string, settings: \SimpleXMLElement|null}>
     */
    public function styles(?AppDefinition $app, string $kind = 'list'): array
    {
        $folders = [JPATH_ROOT . '/components/com_joomcck/layouts'];
        $package = $app ? $this->packages->get($app->package) : null;

        if ($package !== null) {
            $folders[] = $package->layoutFolder();
        }

        array_push($folders, ...(glob(JPATH_ROOT . '/templates/*/html/com_joomcck/layouts', GLOB_ONLYDIR) ?: []));

        if ($this->folderName($app) !== '') {
            array_push($folders, ...(glob(JPATH_ROOT . '/templates/*/html/com_joomcck/apps/' . $app->alias, GLOB_ONLYDIR) ?: []));
        }

        $styles = [];

        foreach ($folders as $folder) {
            foreach (glob($folder . '/' . $kind . '/style/*.php') ?: [] as $file) {
                $name = basename($file, '.php');
                $file = $folder . '/' . $kind . '/style/' . $name . '.xml';
                $xml  = is_file($file) ? simplexml_load_file($file) : false;

                // An override of the PHP alone keeps the name and settings of the original.
                if ($this->isValid($name) && ($xml || !isset($styles[$name]))) {
                    $label         = $xml ? (string) $xml['label'] : '';
                    $styles[$name] = [
                        'label'    => $label !== '' ? Text::_($label) : ucfirst(strtr($name, '_-', '  ')),
                        'settings' => $xml && isset($xml->field) ? $xml : null,
                    ];
                }
            }
        }

        return $styles;
    }

    /** @return string[] Where own scripts of forms can lie; those of an App package are below the media folder */
    public function scriptFolders(?AppDefinition $app): array
    {
        $package = $app ? $this->packages->get($app->package) : null;

        return array_values(array_filter(
            [...$this->templateFolders($app), ...($package ? [JPATH_ROOT . '/media/plg_joomcckapps_' . $package->name() . '/layouts'] : [])],
            'is_dir'
        ));
    }

    private function layout(string $id, ?AppDefinition $app): FileLayout
    {
        if (!$this->isValid($id)) {
            throw new \InvalidArgumentException('Invalid layout name', 500);
        }

        $layout = new FileLayout($id, null, ['component' => 'com_joomcck', 'client' => 0]);
        $layout->setIncludePaths($this->folders($app, $id));

        return $layout;
    }

    private function isValid(string $id): bool
    {
        return preg_match('/^[a-z0-9_-]+(\.[a-z0-9_-]+)*$/', $id) === 1;
    }

    /** The App's alias when it is safe as a folder name, or ''. */
    private function folderName(?AppDefinition $app): string
    {
        return $app && preg_match('/^[\p{L}\p{N}_-]+$/u', $app->alias) ? $app->alias : '';
    }

    /** @return string[] */
    private function folders(?AppDefinition $app, string $id): array
    {
        $folders = $this->templateFolders($app);

        if ($app && ($package = $this->packages->get($app->package)) !== null) {
            $folders[] = $package->layoutFolder();
        }

        $folders[] = JPATH_ROOT . '/components/com_joomcck/layouts';

        if (preg_match('/^fields\.([a-z0-9_-]+)\./', $id, $match) && ($field = $this->fields->get($match[1])) !== null) {
            $folders[] = $field->layoutFolder();
        }

        return array_values(array_filter($folders, 'is_dir'));
    }

    /** @return string[] The folder of the App in the template of this page, and the one for all Apps */
    private function templateFolders(?AppDefinition $app): array
    {
        $cms   = Factory::getApplication();
        $alias = $this->folderName($app);

        if (!$cms->isClient('site')) {
            return [];
        }

        $template = $cms->getTemplate(true);
        $names    = array_filter([$template->template, $template->parent ?? '']);

        return [
            ...array_map(static fn (string $name) => JPATH_THEMES . '/' . $name . '/html/com_joomcck/apps/' . $alias, $alias !== '' ? $names : []),
            ...array_map(static fn (string $name) => JPATH_THEMES . '/' . $name . '/html/com_joomcck/layouts', $names),
        ];
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Layout;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldRegistry;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use Joomla\CMS\Factory;
use Joomla\CMS\Layout\FileLayout;

\defined('_JEXEC') or die;

/**
 * Finds and renders a layout. The first match wins:
 *  1. templates/<template>/html/com_joomcck/apps/<app alias>/   this App only
 *  2. templates/<template>/html/com_joomcck/layouts/            every App
 *  3. the App package's own layouts
 *  4. components/com_joomcck/layouts/
 *  5. the layouts of the field plugins
 */
final class LayoutRenderer
{
    /** @var array<string, string[]> App alias => layout folders of its package */
    private array $packages = [];

    public function __construct(private readonly FieldRegistry $fields)
    {
    }

    public function addPackage(string $appAlias, string $folder): void
    {
        $this->packages[$appAlias][] = $folder;
    }

    /** @param string $id For example "list.cards" */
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

        foreach ($this->folders($app) as $folder) {
            if (is_file($folder . '/' . $file)) {
                return true;
            }
        }

        return false;
    }

    private function layout(string $id, ?AppDefinition $app): FileLayout
    {
        if (!$this->isValid($id)) {
            throw new \InvalidArgumentException('Invalid layout name', 500);
        }

        $layout = new FileLayout($id, null, ['component' => 'com_joomcck', 'client' => 0]);
        $layout->setIncludePaths($this->folders($app));

        return $layout;
    }

    private function isValid(string $id): bool
    {
        return preg_match('/^[a-z0-9_-]+(\.[a-z0-9_-]+)*$/', $id) === 1;
    }

    /** @return string[] */
    private function folders(?AppDefinition $app): array
    {
        $folders = [];
        $alias   = $app && preg_match('/^[\p{L}\p{N}_-]+$/u', $app->alias) ? $app->alias : '';
        $cms     = Factory::getApplication();

        if ($cms->isClient('site')) {
            $template = $cms->getTemplate(true);
            $names    = array_filter([$template->template, $template->parent ?? '']);

            foreach ($alias !== '' ? $names : [] as $name) {
                $folders[] = JPATH_THEMES . '/' . $name . '/html/com_joomcck/apps/' . $alias;
            }

            foreach ($names as $name) {
                $folders[] = JPATH_THEMES . '/' . $name . '/html/com_joomcck/layouts';
            }
        }

        $folders   = array_merge($folders, $this->packages[$alias] ?? []);
        $folders[] = JPATH_ROOT . '/components/com_joomcck/layouts';

        foreach ($this->fields->all() as $field) {
            $folders[] = $field->layoutFolder();
        }

        return array_values(array_filter($folders, 'is_dir'));
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\Database\DatabaseInterface;

return new class () implements InstallerScriptInterface {
    private const JS = JPATH_ROOT . '/media/com_joomcck/js';

    /** @var int[] The JoomCCK plugins that were here before: someone may have switched them off on purpose. */
    private array $known = [];

    public function install(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function update(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function uninstall(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function preflight(string $type, InstallerAdapter $adapter): bool
    {
        if ($type === 'uninstall') {
            return true;
        }

        if (version_compare(JVERSION, '6.0', '<')) {
            Log::add('JoomCCK 7 needs Joomla 6 or later. Update Joomla first: JoomCCK 6 runs on Joomla 6 too.', Log::WARNING, 'jerror');

            return false;
        }

        if ($this->isDevTree()) {
            Log::add('This site runs JoomCCK from its source, so nothing was installed over it.', Log::WARNING, 'jerror');

            return false;
        }

        // Version 6 uses the same component name: installing over it would leave a mix of both. Its tables alone
        // are fine, the upgrade reads them.
        if ($this->hasVersion6()) {
            Log::add(
                'JoomCCK 6 is installed on this site. This development version of JoomCCK 7 cannot be installed over it yet, '
                . 'so nothing was changed. Install it on a test site and copy the tables of JoomCCK 6 (js_res_) there: '
                . 'it can take over their data.',
                Log::WARNING,
                'jerror'
            );

            return false;
        }

        $this->known = array_keys($this->plugins());

        if ($type === 'update') {
            $this->rememberPreviousChunks();
        }

        return true;
    }

    public function postflight(string $type, InstallerAdapter $adapter): bool
    {
        if ($type === 'uninstall') {
            return true;
        }

        $this->enableNewPlugins();
        $this->removeStaleChunks();
        $version = (string) $adapter->getManifest()->version;

        if (str_contains($version, '-')) {
            Factory::getApplication()->enqueueMessage(Text::sprintf('PKG_JOOMCCK_IN_DEVELOPMENT', $version), 'warning');
        }

        return true;
    }

    private function hasVersion6(): bool
    {
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->createQuery()
            ->select($db->quoteName('manifest_cache'))
            ->from($db->quoteName('#__extensions'))
            ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('com_joomcck'));
        $manifest = json_decode((string) $db->setQuery($query)->loadResult(), true);

        return isset($manifest['version']) && (int) $manifest['version'] < 7;
    }

    private function enableNewPlugins(): void
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);

        foreach ($this->plugins() as $id => $plugin) {
            if (!\in_array($id, $this->known, true)) {
                $row = (object) ['extension_id' => $id, 'enabled' => 1];
                $db->updateObject('#__extensions', $row, 'extension_id');
            }
        }
    }

    /** @return array<int, string> The plugins of this package, extension id => element */
    private function plugins(): array
    {
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->createQuery()
            ->select($db->quoteName(['extension_id', 'element']))
            ->from($db->quoteName('#__extensions'))
            ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
            ->where('(' . $db->quoteName('folder') . ' IN (' . $db->quote('joomcck') . ', ' . $db->quote('joomcckapps') . ')'
                . ' OR (' . $db->quoteName('folder') . ' IN (' . $db->quote('console') . ', ' . $db->quote('task') . ') AND ' . $db->quoteName('element') . ' = ' . $db->quote('joomcck') . '))');

        return $db->setQuery($query)->loadAssocList('extension_id', 'element') ?: [];
    }

    /** A tab left open during the update still loads the old chunks: they stay for one more release. */
    private function rememberPreviousChunks(): void
    {
        if ($this->isDevTree() || !is_dir(self::JS)) {
            return;
        }

        $current = json_decode((string) @file_get_contents(self::JS . '/manifest.json'), true);

        if (!\is_array($current) || $current === []) {
            $current = array_map(
                static fn (string $path) => ['file' => 'js/' . basename($path)],
                glob(self::JS . '/*.js') ?: []
            );
        }

        @file_put_contents(self::JS . '/manifest.previous.json', json_encode(array_values($current)));
    }

    private function removeStaleChunks(): void
    {
        $chunks = json_decode((string) @file_get_contents(self::JS . '/manifest.json'), true);

        if ($this->isDevTree() || !\is_array($chunks) || $chunks === []) {
            return;
        }

        $previous = json_decode((string) @file_get_contents(self::JS . '/manifest.previous.json'), true);
        $keep     = ['com_joomcck.app.js' => true, 'com_joomcck.site.js' => true];

        foreach (array_merge(array_values($chunks), \is_array($previous) ? $previous : []) as $chunk) {
            if (\is_array($chunk) && isset($chunk['file'])) {
                $keep[basename((string) $chunk['file'])] = true;
            }
        }

        foreach (array_merge(glob(self::JS . '/*.js') ?: [], glob(self::JS . '/*.js.map') ?: []) as $path) {
            $name = basename($path);

            if (!isset($keep[str_ends_with($name, '.map') ? substr($name, 0, -4) : $name])) {
                @unlink($path);
            }
        }
    }

    private function isDevTree(): bool
    {
        return is_file(JPATH_ROOT . '/media/com_joomcck/app/vite.config.ts');
    }
};

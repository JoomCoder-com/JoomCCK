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
use Joomla\CMS\Log\Log;
use Joomla\Database\DatabaseInterface;

return new class () implements InstallerScriptInterface {
    private const JS = JPATH_ROOT . '/media/com_joomcck/js';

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

        if (version_compare(PHP_VERSION, '8.1', '<') || version_compare(JVERSION, '4.4', '<')) {
            Log::add('JoomCCK 7 needs Joomla 4.4 and PHP 8.1 or later.', Log::WARNING, 'jerror');

            return false;
        }

        // Version 6 uses the same component name: installing over it would break a working site.
        $db = Factory::getContainer()->get(DatabaseInterface::class);

        if (\in_array($db->getPrefix() . 'js_res_sections', $db->getTableList(), true)) {
            Log::add(
                'JoomCCK 6 is installed on this site. This development version of JoomCCK 7 cannot take over its data yet, '
                . 'so nothing was changed. Install it on a clean test site.',
                Log::WARNING,
                'jerror'
            );

            return false;
        }

        if ($type === 'update') {
            $this->rememberPreviousChunks();
        }

        return true;
    }

    public function postflight(string $type, InstallerAdapter $adapter): bool
    {
        if ($type === 'install' || $type === 'discover_install') {
            $db    = Factory::getContainer()->get(DatabaseInterface::class);
            $query = $db->getQuery(true)
                ->update($db->quoteName('#__extensions'))
                ->set($db->quoteName('enabled') . ' = 1')
                ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
                ->where($db->quoteName('folder') . ' = ' . $db->quote('joomcck'));
            $db->setQuery($query)->execute();
        }

        if ($type !== 'uninstall') {
            $this->removeStaleChunks();
        }

        return true;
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
        $keep     = ['com_joomcck.app.js' => true];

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

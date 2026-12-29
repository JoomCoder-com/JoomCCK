<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Developer;

use Joomla\CMS\WebAsset\WebAssetItem;
use Joomla\CMS\WebAsset\WebAssetManager;

\defined('_JEXEC') or die;

/**
 * While "npm run dev" runs in media/com_joomcck/app, a website that runs from the source gets our scripts and styles
 * from there, so a change shows at once. A website with an installed package has no sources: nothing happens there.
 */
final class DevServer
{
    private const SOURCE = JPATH_ROOT . '/media/com_joomcck/app';

    private const SCRIPTS = [
        'com_joomcck.app'  => 'src/main.ts',
        'com_joomcck.site' => 'src/site.ts',
        '@joomcck/vue'     => 'src/forms/vue.ts',
        '@joomcck/forms'   => 'src/forms/entry.ts',
    ];

    private const STYLES = ['com_joomcck.app' => 'src/app.css', 'com_joomcck.site' => 'src/site.css'];

    /** Makes our assets known to a page. */
    public static function register(WebAssetManager $assets): WebAssetManager
    {
        $registry = $assets->getRegistry();
        $registry->addExtensionRegistryFile('com_joomcck');

        if (($url = self::url()) === '') {
            return $assets;
        }

        foreach (self::SCRIPTS as $name => $file) {
            // Asking for it reads the file with the usual addresses first, so that it does not come later.
            $usual = $registry->get('script', $name);

            if (!str_starts_with((string) $usual->getUri(false), $url)) {
                $options = array_diff_key($usual->getOptions(), ['version' => 0]) + ['version' => false];
                $registry->add('script', new WebAssetItem($name, $url . $file, $options, $usual->getAttributes(), $usual->getDependencies()));
            }
        }

        foreach (self::STYLES as $name => $file) {
            $registry->add('style', new WebAssetItem($name, $url . $file, ['version' => false], ['data-vite-dev-id' => $file]));
        }

        $assets->registerAndUseScript('com_joomcck.vite', $url . '@vite/client', ['version' => false], ['type' => 'module']);

        return $assets;
    }

    private static function url(): string
    {
        if (!is_file(self::SOURCE . '/vite.config.ts') || !is_file(self::SOURCE . '/.hot')) {
            return '';
        }

        $url = trim((string) file_get_contents(self::SOURCE . '/.hot'));

        return preg_match('~^http://localhost:\d{2,5}/$~', $url) === 1 ? $url : '';
    }
}

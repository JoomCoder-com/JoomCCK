<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Form;

use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\Captcha\Captcha;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;

\defined('_JEXEC') or die;

/** The captcha plugin of this site, for guests. */
final class SpamCheck
{
    private const SPACE = ['namespace' => 'com_joomcck'];

    /** Does this site have one? */
    public static function isOn(): bool
    {
        return self::plugin() !== '' && PluginHelper::isEnabled('captcha', self::plugin());
    }

    /** What the plugin draws. It adds its scripts to the page. */
    public static function html(string $name, string $id): string
    {
        return self::isOn() ? (string) Captcha::getInstance(self::plugin(), self::SPACE)?->display($name, $id, 'required') : '';
    }

    /** Some plugins take an answer only once, so ask this last. */
    public static function passes(string $answer): bool
    {
        try {
            return (bool) Captcha::getInstance(self::plugin(), self::SPACE)?->checkAnswer($answer);
        } catch (\RuntimeException) {
            // This is how plugins say no.
            return false;
        }
    }

    private static function plugin(): string
    {
        $app    = Factory::getApplication();
        $plugin = $app instanceof SiteApplication ? $app->getParams()->get('captcha', $app->get('captcha')) : $app->get('captcha');

        return (string) $plugin === '0' ? '' : (string) $plugin;
    }
}

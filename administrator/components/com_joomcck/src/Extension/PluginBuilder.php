<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\Event\DispatcherInterface;

\defined('_JEXEC') or die;

/** Makes a plugin object the way each supported Joomla wants it. */
final class PluginBuilder
{
    /**
     * @template T of CMSPlugin
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    public static function make(string $class, string $group, string $element, Container $container): CMSPlugin
    {
        $config = (array) PluginHelper::getPlugin($group, $element);

        // Joomla 4.4 wants the dispatcher first; 5 and later deprecate that.
        $wantsDispatcher = (new \ReflectionMethod(CMSPlugin::class, '__construct'))->getNumberOfRequiredParameters() > 0;
        $dispatcher      = $container->get(DispatcherInterface::class);
        $plugin          = $wantsDispatcher ? new $class($dispatcher, $config) : new $class($config);

        $plugin->setApplication(Factory::getApplication());

        return $plugin;
    }
}

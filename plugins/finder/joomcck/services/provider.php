<?php

/**
 * @package     Joomla.Plugin
 * @subpackage  Finder.Joomcck
 *
 * @copyright   (C) 2023 JoomCoder
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Event\DispatcherInterface;

// Manually load the class until namespace is registered in autoloader
require_once \dirname(__DIR__) . '/src/Extension/Joomcck.php';

use Joomla\Plugin\Finder\Joomcck\Extension\Joomcck;

return new class () implements ServiceProviderInterface {
    /**
     * Registers the service provider with a DI container.
     *
     * @param   Container  $container  The DI container.
     *
     * @return  void
     *
     * @since   5.0.0
     */
    public function register(Container $container)
    {
        $container->set(
            PluginInterface::class,
            function (Container $container) {
                $config = (array) PluginHelper::getPlugin('finder', 'joomcck');

                // Joomla 5 and later take the config alone; Joomla 4 takes the dispatcher first, by reference.
                if (version_compare(JVERSION, '5.0', '>=')) {
                    $plugin = new Joomcck($config);
                } else {
                    $dispatcher = $container->get(DispatcherInterface::class);
                    $plugin     = new Joomcck($dispatcher, $config);
                }

                $plugin->setApplication(Factory::getApplication());
                $plugin->setDatabase($container->get(DatabaseInterface::class));

                return $plugin;
            }
        );
    }
};

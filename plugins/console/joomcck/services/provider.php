<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use JoomCoder\Component\Joomcck\Administrator\Extension\PluginBuilder;
use JoomCoder\Plugin\Console\Joomcck\Extension\Commands;
use Joomla\CMS\Extension\PluginInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(
            PluginInterface::class,
            static fn (Container $container) => PluginBuilder::make(Commands::class, 'console', 'joomcck', $container)
        );
    }
};

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Packages;

use JoomCoder\Component\Joomcck\Administrator\Extension\PluginBuilder;
use Joomla\CMS\Extension\PluginInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

\defined('_JEXEC') or die;

/**
 * The whole services/provider.php of an App package is one line:
 * return new AppPackageProvider('events', 'JoomCoder\Plugin\JoomcckApps\Events');
 */
final class AppPackageProvider implements ServiceProviderInterface
{
    /** @param class-string<AppPackage> $class Your own class, when the package also reacts to events */
    public function __construct(
        private readonly string $element,
        private readonly string $namespace,
        private readonly string $class = AppPackage::class
    ) {
    }

    public function register(Container $container): void
    {
        $container->set(PluginInterface::class, function (Container $container) {
            $package = PluginBuilder::make($this->class, 'joomcckapps', $this->element, $container);
            $package->setNamespace($this->namespace);

            return $package;
        });
    }
}

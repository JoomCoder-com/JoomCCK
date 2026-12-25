<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Fields;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Event\DispatcherInterface;

\defined('_JEXEC') or die;

/**
 * The whole services/provider.php of a field plugin is one line:
 * return new FieldPluginProvider('text', Text::class);
 */
final class FieldPluginProvider implements ServiceProviderInterface
{
    /** @param class-string<FieldPlugin> $class */
    public function __construct(private readonly string $element, private readonly string $class)
    {
    }

    public function register(Container $container): void
    {
        $container->set(PluginInterface::class, function (Container $container) {
            $config = (array) PluginHelper::getPlugin('joomcck', $this->element);

            // Joomla 4.4 wants the dispatcher first; 5 and later deprecate that.
            $wantsDispatcher = (new \ReflectionMethod(CMSPlugin::class, '__construct'))->getNumberOfRequiredParameters() > 0;
            $dispatcher      = $container->get(DispatcherInterface::class);
            $plugin          = $wantsDispatcher ? new $this->class($dispatcher, $config) : new $this->class($config);

            $plugin->setApplication(Factory::getApplication());

            return $plugin;
        });
    }
}

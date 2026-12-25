<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Fields;

use JoomCoder\Component\Joomcck\Administrator\Extension\PluginBuilder;
use Joomla\CMS\Extension\PluginInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

\defined('_JEXEC') or die;

/**
 * The whole services/provider.php of a field plugin is one line:
 * return new FieldPluginProvider('text', Text::class);
 */
final class FieldPluginProvider implements ServiceProviderInterface
{
    /** @param class-string<FieldType> $class */
    public function __construct(private readonly string $element, private readonly string $class)
    {
    }

    public function register(Container $container): void
    {
        $container->set(PluginInterface::class, function (Container $container) {
            $folder = JPATH_PLUGINS . '/joomcck/' . $this->element;
            $plugin = PluginBuilder::make(FieldPlugin::class, 'joomcck', $this->element, $container);
            $plugin->setField(new $this->class($this->element, $folder . '/forms/settings.xml', $folder . '/layouts'));

            return $plugin;
        });
    }
}

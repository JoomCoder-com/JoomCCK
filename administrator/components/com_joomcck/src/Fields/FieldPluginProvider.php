<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Fields;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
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
        $container->set(PluginInterface::class, function () {
            $folder = JPATH_PLUGINS . '/joomcck/' . $this->element;
            $plugin = new FieldPlugin((array) PluginHelper::getPlugin('joomcck', $this->element));
            $plugin->setApplication(Factory::getApplication());
            $plugin->setField(new $this->class($this->element, $folder . '/forms/settings.xml', $folder . '/layouts'));

            return $plugin;
        });
    }
}

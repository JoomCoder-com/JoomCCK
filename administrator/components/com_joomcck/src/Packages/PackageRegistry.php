<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Packages;

use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Event\DispatcherInterface;

\defined('_JEXEC') or die;

/** The App packages installed on this site: the enabled plugins of the "joomcckapps" group. */
final class PackageRegistry
{
    /** @var array<string, AppPackage>|null */
    private ?array $packages = null;

    public function __construct(private readonly DispatcherInterface $dispatcher)
    {
    }

    /** @return array<string, AppPackage> */
    public function all(): array
    {
        if ($this->packages === null) {
            PluginHelper::importPlugin('joomcckapps', null, true, $this->dispatcher);

            $event = new RegisterPackagesEvent();
            $this->dispatcher->dispatch(RegisterPackagesEvent::NAME, $event);

            $this->packages = $event->packages();
            ksort($this->packages);
        }

        return $this->packages;
    }

    /** Null when the package is missing or off: its Apps go on with the core layouts. */
    public function get(string $name): ?AppPackage
    {
        return $this->all()[$name] ?? null;
    }
}

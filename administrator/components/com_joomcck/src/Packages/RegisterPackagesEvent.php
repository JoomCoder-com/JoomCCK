<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Packages;

use Joomla\Event\Event;

\defined('_JEXEC') or die;

final class RegisterPackagesEvent extends Event
{
    public const NAME = 'onJoomcckRegisterPackages';

    /** @var array<string, AppPackage> */
    private array $packages = [];

    public function __construct()
    {
        parent::__construct(self::NAME);
    }

    public function add(AppPackage $package): void
    {
        $this->packages[$package->name()] = $package;
    }

    /** @return array<string, AppPackage> */
    public function packages(): array
    {
        return $this->packages;
    }
}

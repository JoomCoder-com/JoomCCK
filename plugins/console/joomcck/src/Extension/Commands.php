<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Console\Joomcck\Extension;

use JoomCoder\Plugin\Console\Joomcck\Command\CheckCommand;
use JoomCoder\Plugin\Console\Joomcck\Command\MakeAppCommand;
use JoomCoder\Plugin\Console\Joomcck\Command\MakeFieldCommand;
use JoomCoder\Plugin\Console\Joomcck\Command\UpgradeCommand;
use Joomla\Application\ApplicationEvents;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;

\defined('_JEXEC') or die;

/** Adds the JoomCCK commands to Joomla's command line. */
final class Commands extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [ApplicationEvents::BEFORE_EXECUTE => 'addCommands'];
    }

    public function addCommands(): void
    {
        foreach ([MakeAppCommand::class, MakeFieldCommand::class, CheckCommand::class, UpgradeCommand::class] as $command) {
            $this->getApplication()->addCommand(new $command());
        }
    }
}

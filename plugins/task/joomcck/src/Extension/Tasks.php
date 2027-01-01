<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Task\Joomcck\Extension;

use JoomCoder\Component\Joomcck\Administrator\Activity\MessageMailer;
use JoomCoder\Component\Joomcck\Administrator\Activity\Rounds;
use JoomCoder\Component\Joomcck\Administrator\Extension\PluginTexts;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Component\Scheduler\Administrator\Event\ExecuteTaskEvent;
use Joomla\Component\Scheduler\Administrator\Task\Status;
use Joomla\Component\Scheduler\Administrator\Traits\TaskPluginTrait;
use Joomla\Event\SubscriberInterface;

\defined('_JEXEC') or die;

/** Joomla's Scheduled Tasks do here what JoomCCK has to do from time to time. The work itself is in the component. */
final class Tasks extends CMSPlugin implements SubscriberInterface
{
    use PluginTexts;
    use TaskPluginTrait;

    private const TASKS_MAP = [
        Rounds::TASK => ['langConstPrefix' => 'PLG_TASK_JOOMCCK_TELL', 'method' => 'tell'],
    ];

    protected $autoloadLanguage = true;

    public static function getSubscribedEvents(): array
    {
        return ['onTaskOptionsList' => 'advertiseRoutines', 'onExecuteTask' => 'standardRoutineHandler'];
    }

    private function tell(ExecuteTaskEvent $event): int
    {
        $component = $this->getApplication()->bootComponent('com_joomcck');
        $component->loadTexts($this->getApplication()->getLanguage());
        $before = (string) $event->getArgument('subject')->get('last_execution');
        $done   = $component->rounds()->go(!str_starts_with($before, Factory::getDate()->format('Y-m-d')));

        if (!MessageMailer::hasAddress()) {
            $this->logTask(Text::_('PLG_TASK_JOOMCCK_NO_ADDRESS'), 'warning');
        } elseif ($done['sent'] + $done['failed'] > 0) {
            $this->logTask(Text::sprintf('PLG_TASK_JOOMCCK_SENT', $done['sent'], $done['failed']));
        }

        return match (true) {
            $done['isMore']                             => Status::WILL_RESUME,
            $done['failed'] > 0 && $done['sent'] === 0 => Status::KNOCKOUT,
            default                                     => Status::OK,
        };
    }
}

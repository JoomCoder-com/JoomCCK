<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Activity;

use JoomCoder\Component\Joomcck\Administrator\Record\Comment;
use JoomCoder\Component\Joomcck\Administrator\Record\CommentFinder;
use JoomCoder\Component\Joomcck\Administrator\Record\RecordFinder;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\User\User;
use Joomla\Event\DispatcherInterface;

\defined('_JEXEC') or die;

/** Tells what happened, after it is saved for good. Nothing that goes wrong here may look like a mistake of the person. */
final class Announcer
{
    public function __construct(
        private readonly DispatcherInterface $dispatcher,
        private readonly StructureRepository $structure,
        private readonly RecordFinder $records,
        private readonly CommentFinder $comments,
        private readonly Messenger $messenger
    ) {
    }

    /**
     * @param Happening[]          $what
     * @param User|null            $by      Null when only time passed
     * @param Comment|int|null     $comment The one it is about, or its id. One that is gone by now has to come as it was
     * @param array<string, mixed> $more
     */
    public function tell(array $what, int $recordId, ?User $by, Comment|int|null $comment = null, array $more = []): void
    {
        if ($what === []) {
            return;
        }

        try {
            $record  = $this->records->stored($recordId);
            $app     = $record === null ? null : $this->structure->app($record->appId);
            $comment = \is_int($comment) ? $this->comments->stored($comment) : $comment;

            if ($app === null) {
                return;
            }

            PluginHelper::importPlugin('joomcck', null, true, $this->dispatcher);
            PluginHelper::importPlugin('joomcckapps', null, true, $this->dispatcher);
        } catch (\Throwable $error) {
            $this->log($what[0], $recordId, $error);

            return;
        }

        foreach ($what as $one) {
            try {
                $this->dispatcher->dispatch(HappenedEvent::NAME, new HappenedEvent($one, $app, $record, $comment, $by, $more));
            } catch (\Throwable $error) {
                $this->log($one, $recordId, $error);
            }
        }

        try {
            $this->messenger->tell($what, $app, $record, $comment, $by, $more);
        } catch (\Throwable $error) {
            $this->log($what[0], $recordId, $error);
        }
    }

    private function log(Happening $what, int $recordId, \Throwable $error): void
    {
        Log::add($what->value . ' of record ' . $recordId . ': ' . $error->getMessage() . ' in ' . $error->getFile() . ':' . $error->getLine(), Log::ERROR, 'com_joomcck');
    }
}

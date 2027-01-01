<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Files;

use JoomCoder\Component\Joomcck\Administrator\Record\Comment;
use JoomCoder\Component\Joomcck\Administrator\Record\CommentRules;
use JoomCoder\Component\Joomcck\Administrator\Record\InvalidRecord;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** What saving a comment does with its files: which ones may be in it, and when they go. */
final class CommentFiles
{
    public function __construct(private readonly FileStore $store, private readonly RecordFiles $recordFiles)
    {
    }

    /**
     * @param array[]      $rows    What was sent: {"file": 12}
     * @param Comment|null $comment What is changed
     * @param bool         $mayAdd  Otherwise only files that are there can stay
     *
     * @return int[] The files it has from now on
     *
     * @throws InvalidRecord
     */
    public function check(array $rows, ?Comment $comment, CommentRules $rules, bool $mayAdd, User $user): array
    {
        $ids     = array_values(array_unique(array_filter(array_map('intval', array_column($rows, 'file')))));
        $have    = array_keys($comment->files ?? []);
        $new     = array_diff($ids, $have);
        $uploads = UploadRules::ofComments($rules);
        $usable  = array_filter(
            $mayAdd ? $this->store->many($new) : [],
            fn (StoredFile $file) => $file->state === FileState::Ready && $uploads->takes($file) && $this->store->isOwner($file, $user)
        );

        if (array_diff($new, array_keys($usable)) !== []) {
            throw new InvalidRecord([Text::_('COM_JOOMCCK_FILE_GONE')]);
        }

        // What was allowed once can stay.
        $most = max($rules->mostFiles(), \count($have));

        if (\count($ids) > $most) {
            throw new InvalidRecord([Text::plural('COM_JOOMCCK_FILE_N_TOO_MANY', $most)]);
        }

        return $ids;
    }

    /** Inside the transaction that saves the comment. @param int[] $ids From check() */
    public function attach(int $recordId, int $commentId, array $ids): void
    {
        $have = array_keys($this->store->ofComments([$commentId])[$commentId] ?? []);

        if (!$this->store->attach($recordId, 0, array_diff($ids, $have), array_diff($have, $ids), $commentId)) {
            throw new InvalidRecord([Text::_('COM_JOOMCCK_FILE_GONE')]);
        }
    }

    /** Inside the transaction that deletes the comment. */
    public function drop(int $commentId): void
    {
        $this->store->dropOfComment($commentId);
    }

    /** Afterwards: what was taken out leaves the disk. */
    public function tidy(int $recordId): void
    {
        $this->recordFiles->tidy($recordId);
    }
}

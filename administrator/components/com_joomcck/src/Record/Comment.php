<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

use JoomCoder\Component\Joomcck\Administrator\Files\StoredFile;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** A comment as one person may see it, with the answers they may see. */
final class Comment
{
    /** Published, waits for approval or was taken down, or only the place of one that is gone or not for this person. */
    public const PUBLISHED = 1;
    public const HIDDEN    = 0;
    public const GONE      = -1;

    /**
     * @param Comment[]              $answers
     * @param array<int, StoredFile> $files
     */
    public function __construct(
        public readonly int $id,
        public readonly int $recordId,
        public readonly int $parentId,
        public readonly int $rootId,
        public readonly int $state,
        public readonly int $access,
        public readonly bool $isPrivate,
        /** 0 for a guest */
        public readonly int $userId,
        /** Empty when the account of the person is gone */
        public readonly string $name,
        /** Of guests, and only for the people who moderate */
        public readonly string $email,
        /** HTML with few tags, cleaned when it was saved */
        public readonly string $text,
        public readonly string $created,
        public readonly ?string $modified,
        public readonly int $likes = 0,
        public readonly int $dislikes = 0,
        /** What the person who looks thinks of it: 1, -1, or 0 for nothing yet */
        public readonly int $ownVote = 0,
        /** 0 for a comment, 1 for an answer, 2 for an answer to that */
        public readonly int $level = 0,
        public readonly array $answers = [],
        /** Did somebody answer it, also when this person can't read that? Only known of one that was asked for alone */
        public readonly bool $isAnswered = false,
        public readonly array $files = []
    ) {
    }

    /** Only its answers are left, or it is not for this person. */
    public function isGone(): bool
    {
        return $this->state === self::GONE;
    }

    /** Guests share the user id 0, so nothing is theirs. */
    public function isBy(User $user): bool
    {
        return (int) $user->id > 0 && $this->userId === (int) $user->id;
    }

    /** Is this comment here, or one of the answers below it? */
    public function holds(int $id): bool
    {
        return $this->id === $id || array_filter($this->answers, static fn (self $answer) => $answer->holds($id)) !== [];
    }
}

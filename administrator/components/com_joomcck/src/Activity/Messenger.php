<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Activity;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Access\Policy;
use JoomCoder\Component\Joomcck\Administrator\Record\Comment;
use JoomCoder\Component\Joomcck\Administrator\Record\CommentFinder;
use JoomCoder\Component\Joomcck\Administrator\Record\Record;
use JoomCoder\Component\Joomcck\Administrator\Record\RecordFinder;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use Joomla\CMS\Access\Access;
use Joomla\CMS\User\User;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/**
 * Finds the people who are told what happened, and writes their messages. Nobody hears of something they can't see, or of
 * what they did themselves.
 */
final class Messenger
{
    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly Policy $policy,
        private readonly RecordFinder $records,
        private readonly CommentFinder $comments,
        private readonly Follows $follows,
        private readonly MessageStore $store,
        private readonly UserFactoryInterface $users
    ) {
    }

    /**
     * @param Happening[]          $what
     * @param User|null            $by   Null when only time passed
     * @param array<string, mixed> $more
     */
    public function tell(array $what, AppDefinition $app, Record $record, ?Comment $comment, ?User $by, array $more): void
    {
        $rules = MessageRules::of($app);
        // They did it themselves.
        $told  = array_filter([(int) $by?->id]);

        // Who is answered does not need to hear of a new comment as well.
        usort($what, static fn (Happening $a, Happening $b) => ($b === Happening::CommentAnswered) <=> ($a === Happening::CommentAnswered));

        foreach ($what as $one) {
            $people = array_diff($this->readers($one, $rules->readers($one), $app, $record, $comment), $told);
            $people = $this->whoMayHear($one, array_values(array_unique($people)), $app, $record, $comment);

            if ($people === []) {
                continue;
            }

            $isMailed = $rules->isMailed($one);
            $choices  = $this->store->choices($people);
            $gets     = [];

            foreach ($people as $id) {
                if (!$rules->canChoose() || !isset($choices[$id]) || $choices[$id]->wants($one, $app->id)) {
                    $gets[$id] = $isMailed && (!isset($choices[$id]) || $choices[$id]->getsMails());
                }
            }

            [$byId, $byName] = self::doer($one, $record, $comment, $by);
            $this->store->add($one, $gets, (object) [
                'app_id'     => $app->id,
                'record_id'  => $record->id,
                'comment_id' => $comment->id ?? 0,
                'by_id'      => $byId,
                'by_name'    => $byName,
                'title'      => $record->title,
            ], $more);
            array_push($told, ...array_keys($gets));
        }
    }

    /** @return int[] */
    private function readers(Happening $what, string $who, AppDefinition $app, Record $record, ?Comment $comment): array
    {
        return match (true) {
            $who === MessageRules::NOBODY        => [],
            $who === MessageRules::TEAM          => $this->team($app, $record, $what->isAboutComment()),
            // Who wrote it knows.
            $what === Happening::RecordNew       => array_diff($this->follows->ofNew($app, $record), [$record->createdBy]),
            $what === Happening::CommentAnswered => array_diff(array_filter([$this->comments->stored($comment->parentId)->userId ?? 0]), [$comment->userId]),
            $what === Happening::CommentNew      => array_diff($this->near($who, $app, $record), [$comment->userId]),
            $what->isAboutComment()              => array_filter([$comment->userId]),
            default                              => $this->near($who, $app, $record),
        };
    }

    /** @return int[] The author of a record, and with "followers" also who follows it */
    private function near(string $who, AppDefinition $app, Record $record): array
    {
        $people = $this->follows->ofRecord($app, $record);

        return $who === MessageRules::FOLLOWERS ? $people : array_intersect($people, [$record->createdBy]);
    }

    /** @return int[] Who can publish records here, or look after the comments. Some of them may turn out not to: see whoMayHear() */
    private function team(AppDefinition $app, Record $record, bool $isAboutComment): array
    {
        $action = $isAboutComment ? 'joomcck.comments' : 'core.edit.state';
        $groups = array_filter(
            array_map('intval', $this->db->setQuery($this->db->createQuery()->select($this->db->quoteName('id'))->from($this->db->quoteName('#__usergroups')))->loadColumn()),
            static fn (int $id) => Access::checkGroup($id, $action, 'com_joomcck.app.' . $app->id) || Access::checkGroup($id, 'core.admin')
        );
        $people = $groups === [] ? [] : $this->db->setQuery(
            $this->db->createQuery()
                ->select('DISTINCT ' . $this->db->quoteName('user_id'))
                ->from($this->db->quoteName('#__user_usergroup_map'))
                ->where($this->db->quoteName('group_id') . ' IN (' . implode(',', $groups) . ')')
        )->loadColumn();

        return array_map('intval', $isAboutComment ? [...$people, $record->createdBy] : $people);
    }

    /**
     * Those who can see what it is about. People in the same groups see the same, so one of them is asked for all; only
     * what depends on the person itself is asked for each of them.
     *
     * @param int[] $ids
     *
     * @return int[]
     */
    private function whoMayHear(Happening $what, array $ids, AppDefinition $app, Record $record, ?Comment $comment): array
    {
        $found = [];

        foreach ($this->alike($ids) as $people) {
            $authors = array_values(array_intersect($people, [$record->createdBy]));
            $others  = array_values(array_diff($people, $authors));
            $alone   = $comment?->isPrivate ? array_chunk($others, 1) : [$others];

            foreach (array_filter([$authors, ...$alone]) as $some) {
                if ($this->mayHear($this->users->loadUserById($some[0]), $what, $app, $record, $comment)) {
                    array_push($found, ...$some);
                }
            }
        }

        return $found;
    }

    private function mayHear(User $person, Happening $what, AppDefinition $app, Record $record, ?Comment $comment): bool
    {
        $isAuthor = $record->createdBy > 0 && $record->createdBy === (int) $person->id;

        // Authors hear what became of their record, also when it is gone.
        if ($isAuthor && !$what->isAboutComment()) {
            return true;
        }

        $seen = $this->records->find($record->id, $person);

        return $seen !== null && match ($what) {
            Happening::RecordWaits  => $this->policy->can($person, Ability::ChangeState, $app, null, $seen),
            Happening::CommentWaits => $this->policy->can($person, Ability::ModerateComment, $app, null, $seen),
            Happening::CommentNew   => ($isAuthor || $this->policy->mayFollow($person, $app)) && $this->comments->find($app, $seen, $comment->id, $person, true) !== null,
            Happening::CommentAnswered => $this->comments->find($app, $seen, $comment->id, $person, true) !== null,
            // It is their own comment.
            Happening::CommentApproved, Happening::CommentChanged, Happening::CommentUnpublished, Happening::CommentDeleted, Happening::CommentRated => true,
            default => $this->policy->mayFollow($person, $app),
        };
    }

    /**
     * @param int[] $ids
     *
     * @return array<string, int[]> The people who can still log in, by their groups
     */
    private function alike(array $ids): array
    {
        $groups = [];

        foreach (array_chunk($ids, 1000) as $some) {
            $query = $this->db->createQuery()
                ->select($this->db->quoteName(['m.user_id', 'm.group_id']))
                ->from($this->db->quoteName('#__users', 'u'))
                ->join('INNER', $this->db->quoteName('#__user_usergroup_map', 'm'), $this->db->quoteName('m.user_id') . ' = ' . $this->db->quoteName('u.id'))
                ->where($this->db->quoteName('u.block') . ' = 0')
                ->where($this->db->quoteName('u.id') . ' IN (' . implode(',', $some) . ')')
                ->order($this->db->quoteName(['m.user_id', 'm.group_id']));

            foreach ($this->db->setQuery($query)->loadObjectList() ?: [] as $row) {
                $groups[(int) $row->user_id][] = (int) $row->group_id;
            }
        }

        $alike = [];

        foreach ($groups as $id => $some) {
            $alike[implode(',', $some)][] = $id;
        }

        return $alike;
    }

    /** @return array{int, string} Whose name a message says: of something new that is who wrote it, and not who published it */
    private static function doer(Happening $what, Record $record, ?Comment $comment, ?User $by): array
    {
        return match ($what) {
            Happening::RecordNew, Happening::RecordWaits => [$record->createdBy, ''],
            Happening::CommentNew, Happening::CommentAnswered, Happening::CommentWaits => [$comment->userId, $comment->userId > 0 ? '' : $comment->name],
            default => [(int) $by?->id, ''],
        };
    }
}

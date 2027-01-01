<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Access\AccessDenied;
use JoomCoder\Component\Joomcck\Administrator\Access\Policy;
use JoomCoder\Component\Joomcck\Administrator\Access\Visitor;
use JoomCoder\Component\Joomcck\Administrator\Activity\Announcer;
use JoomCoder\Component\Joomcck\Administrator\Activity\FollowKind;
use JoomCoder\Component\Joomcck\Administrator\Activity\Follows;
use JoomCoder\Component\Joomcck\Administrator\Activity\Happening;
use JoomCoder\Component\Joomcck\Administrator\Files\CommentFiles;
use JoomCoder\Component\Joomcck\Administrator\Form\Answers;
use JoomCoder\Component\Joomcck\Administrator\Form\Form;
use JoomCoder\Component\Joomcck\Administrator\Form\SpamCheck;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use JoomCoder\Component\Joomcck\Administrator\Structure\Transaction;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** The only way to write comments. Checks the permission and the form, and keeps the number of comments of a record. */
final class CommentSaver
{
    private const TABLE = '#__joomcck_comments';
    private const VOTES = '#__joomcck_comment_votes';

    /** How many comments one person can write in ten minutes, and how often they can say what they think of one. */
    private const FAST       = 10;
    private const FAST_VOTES = 60;

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly Policy $policy,
        private readonly StructureRepository $structure,
        private readonly CommentFormBuilder $forms,
        private readonly CommentFiles $files,
        private readonly CommentFinder $finder,
        private readonly Follows $follows,
        private readonly Announcer $announcer
    ) {
    }

    /**
     * Writes a comment, or an answer to one.
     *
     * @param array<string, mixed> $input What was sent, as it came
     *
     * @throws InvalidRecord With everything that is wrong, by the path of the input
     *
     * @return array{id: int, state: int}
     */
    public function write(AppDefinition $app, Record $record, ?Comment $parent, array $input, User $user): array
    {
        $this->policy->demand($user, Ability::WriteComment, $app, null, $record);

        $rules     = $this->rules($record);
        $moderates = $this->policy->can($user, Ability::ModerateComment, $app, null, $record);

        if ($parent !== null && ($parent->recordId !== $record->id || $parent->state !== Comment::PUBLISHED || $parent->level >= $rules->int('depth'))) {
            throw new AccessDenied();
        }

        [$data, $text, $files] = $this->checked($this->forms->build($app, $record, $parent, null, $user), $input, $rules, $record, null, $user);

        $guest = $user->guest;
        $row   = (object) ([
            'record_id' => $record->id,
            'parent_id' => $parent->id ?? 0,
            'root_id'   => $parent === null ? 0 : ($parent->rootId ?: $parent->id),
            'state'     => !$moderates && ($rules->get('approve') === 'all' || ($guest && $rules->get('approve') === 'guests')) ? Comment::HIDDEN : Comment::PUBLISHED,
            'user_id'   => (int) $user->id,
            'name'      => $guest ? (string) $data->get('name') : '',
            'email'     => $guest ? (string) $data->get('email') : '',
            'address'   => $guest ? Visitor::address() : '',
            'language'  => Multilanguage::isEnabled() ? Factory::getApplication()->getLanguage()->getTag() : '*',
            'text'      => $text,
            'created'   => Factory::getDate()->toSql(),
        ] + self::readers($data, $parent));

        $row->announced = $row->state;

        Transaction::run($this->db, function () use ($record, $row, $files, $moderates): void {
            $this->lock($record->id);

            if (!$moderates && $this->recent(self::TABLE, $row->user_id, $row->address) >= self::FAST) {
                throw new InvalidRecord([Text::_('COM_JOOMCCK_ERROR_COMMENT_FAST')]);
            }

            if ($this->isTwice($row)) {
                throw new InvalidRecord([Text::_('COM_JOOMCCK_ERROR_COMMENT_TWICE')]);
            }

            unset($row->id);
            $this->db->insertObject(self::TABLE, $row, 'id');
            $this->files->attach($record->id, (int) $row->id, $files ?? []);
            $this->count($record->id);
        });

        if ((int) $data->get('follow', 0) === 1) {
            $this->follows->set($user, $app, FollowKind::Record, $record, true);
        }

        $this->announcer->tell($row->state === Comment::PUBLISHED ? self::news($row->parent_id) : [Happening::CommentWaits], $record->id, $user, (int) $row->id);

        return ['id' => (int) $row->id, 'state' => $row->state];
    }

    /**
     * @param array<string, mixed> $input What was sent, as it came
     *
     * @throws InvalidRecord With everything that is wrong, by the path of the input
     *
     * @return int Its state now: it may wait for approval again
     */
    public function change(AppDefinition $app, Record $record, Comment $comment, array $input, User $user): int
    {
        if ($comment->recordId !== $record->id || !$this->policy->canEditComment($user, $app, $record, $comment)) {
            throw new AccessDenied();
        }

        $rules = $this->rules($record);
        $form  = $this->forms->build($app, $record, null, $comment, $user);

        [$data, $text, $files] = $this->checked($form, $input, $rules, $record, $comment, $user);

        $row = ['id' => $comment->id, 'text' => $text, 'modified' => Factory::getDate()->toSql()];

        foreach (['access', 'private'] as $name) {
            if ($form->input($name) !== null) {
                $row[$name] = (int) $data->get($name);
            }
        }

        // Otherwise anything could be put on the page after the approval.
        if ($comment->state === Comment::PUBLISHED && $rules->get('approve') === 'all' && !$this->policy->can($user, Ability::ModerateComment, $app, null, $record)) {
            $row['state'] = Comment::HIDDEN;
        }

        Transaction::run($this->db, function () use ($record, $comment, $row, $files): void {
            $this->lock($record->id);

            // Somebody answered meanwhile, for the readers there were then.
            if ($this->hasAnswers($comment->id)) {
                unset($row['access'], $row['private']);
            }

            $row = (object) $row;
            $this->db->updateObject(self::TABLE, $row, 'id');

            if ($files !== null) {
                $this->files->attach($record->id, $comment->id, $files);
            }

            $this->count($record->id);
        });
        $this->files->tidy($record->id);
        $this->announcer->tell([isset($row['state']) ? Happening::CommentWaits : Happening::CommentChanged], $record->id, $user, $comment->id);

        return $row['state'] ?? $comment->state;
    }

    public function remove(AppDefinition $app, Record $record, Comment $comment, User $user): void
    {
        if ($comment->recordId !== $record->id || !$this->policy->canRemoveComment($user, $app, $record, $comment)) {
            throw new AccessDenied();
        }

        $this->erase($comment->id, $record->id, $user);
    }

    /** Publishes a comment, or takes it down. */
    public function setState(AppDefinition $app, Record $record, Comment $comment, bool $published, User $user): void
    {
        $this->policy->demand($user, Ability::ModerateComment, $app, null, $record);

        if ($comment->recordId !== $record->id || $comment->isGone()) {
            throw new AccessDenied();
        }

        $this->announcer->tell($this->put($comment->id, $record->id, $published), $record->id, $user, $comment->id);
    }

    /** Nobody can write any more, or they can again. */
    public function close(AppDefinition $app, Record $record, bool $closed, User $user): void
    {
        $this->policy->demand($user, Ability::CloseComments, $app, null, $record);

        $row = (object) ['id' => $record->id, 'comments_closed' => (int) $closed];
        $this->db->updateObject('#__joomcck_records', $row, 'id');
    }

    /** @param int $value 1 for good, -1 for bad. The same again takes it back. */
    public function vote(AppDefinition $app, Record $record, Comment $comment, int $value, User $user): void
    {
        if ($comment->recordId !== $record->id || !$this->policy->canVoteComment($user, $app, $record, $comment)) {
            throw new AccessDenied();
        }

        if (!\in_array($value, [1, -1], true)) {
            throw new \InvalidArgumentException('Unknown vote', 400);
        }

        $address = (int) $user->id > 0 ? '' : Visitor::address();
        $limit   = $this->rules($record)->int('unpublish_at');

        [$isNew, $down] = Transaction::run($this->db, function () use ($record, $comment, $value, $user, $address, $limit): array {
            $this->lock($record->id);

            $mine  = $this->db->quoteName('comment_id') . ' = ' . $comment->id . ' AND ' . $this->person((int) $user->id, $address);
            $query = $this->db->createQuery()->select($this->db->quoteName('value'))->from($this->db->quoteName(self::VOTES))->where($mine);
            $had   = (int) $this->db->setQuery($query)->loadResult();

            // People behind one address can't change what another one of them said.
            if ($had !== 0 && (int) $user->id === 0) {
                throw new InvalidRecord([Text::_('COM_JOOMCCK_ERROR_VOTED')]);
            }

            if ($had === 0 && $this->recent(self::VOTES, (int) $user->id, $address) >= self::FAST_VOTES) {
                throw new InvalidRecord([Text::_('COM_JOOMCCK_ERROR_VOTE_FAST')]);
            }

            $this->db->setQuery($this->db->createQuery()->delete($this->db->quoteName(self::VOTES))->where($mine))->execute();

            if ($had !== $value) {
                $row = (object) ['comment_id' => $comment->id, 'user_id' => (int) $user->id, 'address' => $address, 'value' => $value, 'created' => Factory::getDate()->toSql()];
                $this->db->insertObject(self::VOTES, $row);
            }

            $query = $this->db->createQuery()
                ->select('COALESCE(SUM(' . $this->db->quoteName('value') . ' = 1), 0), COALESCE(SUM(' . $this->db->quoteName('value') . ' = -1), 0)')
                ->from($this->db->quoteName(self::VOTES))
                ->where($this->db->quoteName('comment_id') . ' = ' . $comment->id);
            [$likes, $dislikes] = array_map('intval', $this->db->setQuery($query)->loadRow());
            $row                = (object) ['id' => $comment->id, 'likes' => $likes, 'dislikes' => $dislikes];
            $this->db->updateObject(self::TABLE, $row, 'id');

            return [$had !== $value, $value === -1 && $limit > 0 && $dislikes - $likes >= $limit ? $this->put($comment->id, $record->id, false) : []];
        });

        if ($isNew) {
            $this->announcer->tell([Happening::CommentRated], $record->id, $user, $comment->id, ['vote' => $value]);
        }

        // All who voted did that, and not the last one of them.
        $this->announcer->tell($down, $record->id, null, $comment->id);
    }

    /**
     * For the list of all comments: publishes, takes down or deletes several at once, but only those of these Apps.
     *
     * @param int[]             $ids
     * @param 'publish'|'hide'|'delete' $what
     * @param int[]             $appIds
     */
    public function moderate(array $ids, string $what, array $appIds, User $user): void
    {
        if ($ids === [] || $appIds === []) {
            return;
        }

        $query = $this->db->createQuery()
            ->select($this->db->quoteName(['c.id', 'c.record_id']))
            ->from($this->db->quoteName(self::TABLE, 'c'))
            ->join('INNER', $this->db->quoteName('#__joomcck_records', 'r'), $this->db->quoteName('r.id') . ' = ' . $this->db->quoteName('c.record_id'))
            ->where($this->db->quoteName('c.id') . ' IN (' . implode(',', array_map('intval', $ids)) . ')')
            ->where($this->db->quoteName('c.state') . ' <> ' . Comment::GONE)
            ->where($this->db->quoteName('r.app_id') . ' IN (' . implode(',', array_map('intval', $appIds)) . ')')
            ->order($this->db->quoteName(['c.record_id', 'c.id']));

        foreach ($this->db->setQuery($query)->loadAssocList('id', 'record_id') ?: [] as $id => $recordId) {
            if ($what === 'delete') {
                $this->erase((int) $id, (int) $recordId, $user);
            } else {
                $this->announcer->tell($this->put((int) $id, (int) $recordId, $what === 'publish'), (int) $recordId, $user, (int) $id);
            }
        }
    }

    /** @return Happening[] What people are told about it */
    private function put(int $id, int $recordId, bool $published): array
    {
        return Transaction::run($this->db, function () use ($id, $recordId, $published): array {
            $this->lock($recordId);
            $had = $this->db->setQuery(
                $this->db->createQuery()
                    ->select($this->db->quoteName(['parent_id', 'state', 'announced']))
                    ->from($this->db->quoteName(self::TABLE))
                    ->where($this->db->quoteName('id') . ' = ' . $id)
            )->loadObject();
            $state = $published ? Comment::PUBLISHED : Comment::HIDDEN;

            if ($had === null || (int) $had->state === Comment::GONE || (int) $had->state === $state) {
                return [];
            }

            $row = (object) (['id' => $id, 'state' => $state] + ($published ? ['announced' => 1] : []));
            $this->db->updateObject(self::TABLE, $row, 'id');
            $this->count($recordId);

            return match (true) {
                !$published                  => [Happening::CommentUnpublished],
                (int) $had->announced === 1 => [Happening::CommentApproved],
                default                      => [Happening::CommentApproved, ...self::news((int) $had->parent_id)],
            };
        });
    }

    /** @return Happening[] For a comment people can read for the first time */
    private static function news(int $parentId): array
    {
        return [Happening::CommentNew, ...($parentId > 0 ? [Happening::CommentAnswered] : [])];
    }

    /** Deletes a comment for good. With answers its place stays, but nothing of what it said or who wrote it. */
    private function erase(int $id, int $recordId, User $user): void
    {
        $was = $this->finder->stored($id);
        Transaction::run($this->db, function () use ($id, $recordId): void {
            $this->lock($recordId);
            $this->files->drop($id);
            $this->db->setQuery(
                $this->db->createQuery()->delete($this->db->quoteName(self::VOTES))->where($this->db->quoteName('comment_id') . ' = ' . $id)
            )->execute();

            if ($this->hasAnswers($id)) {
                $row = (object) [
                    'id' => $id, 'state' => Comment::GONE, 'user_id' => 0, 'name' => '', 'email' => '', 'address' => '', 'text' => '', 'likes' => 0, 'dislikes' => 0,
                ];
                $this->db->updateObject(self::TABLE, $row, 'id');
            } else {
                $this->drop($id);
            }

            $this->count($recordId);
        });
        $this->files->tidy($recordId);

        if ($was !== null) {
            $this->announcer->tell([Happening::CommentDeleted], $recordId, $user, $was);
        }
    }

    /** Takes out a comment, and what is above it when that was only a place for its answers. */
    private function drop(int $id): void
    {
        $where = $this->db->quoteName('id') . ' = ' . $id;
        $above = (int) $this->db->setQuery(
            $this->db->createQuery()->select($this->db->quoteName('parent_id'))->from($this->db->quoteName(self::TABLE))->where($where)
        )->loadResult();
        $this->db->setQuery($this->db->createQuery()->delete($this->db->quoteName(self::TABLE))->where($where))->execute();

        $state = $above === 0 ? null : $this->db->setQuery(
            $this->db->createQuery()->select($this->db->quoteName('state'))->from($this->db->quoteName(self::TABLE))->where($this->db->quoteName('id') . ' = ' . $above)
        )->loadResult();

        if ($state !== null && (int) $state === Comment::GONE && !$this->hasAnswers($above)) {
            $this->drop($above);
        }
    }

    private function hasAnswers(int $id): bool
    {
        return (int) $this->db->setQuery(
            $this->db->createQuery()->select('COUNT(*)')->from($this->db->quoteName(self::TABLE))->where($this->db->quoteName('parent_id') . ' = ' . $id)
        )->loadResult() > 0;
    }

    /**
     * An answer is never open to more people than what it answers.
     *
     * @return array{access: int, private: int}
     */
    private static function readers(Answers $data, ?Comment $parent): array
    {
        return [
            'access'  => $parent->access ?? ((int) $data->get('access') ?: 1),
            'private' => (int) (($parent->isPrivate ?? false) || (int) $data->get('private') === 1),
        ];
    }

    /** @return array{Answers, string, ?int[]} The answers, the text as it is stored, and the files; null leaves those as they are */
    private function checked(Form $form, array $input, CommentRules $rules, Record $record, ?Comment $comment, User $user): array
    {
        // A layout of somebody else may not ask this.
        $data  = $form->read($input + ['follow' => '0']);
        $text  = '';
        $files = null;

        try {
            $text = $data->isRefused('text') ? '' : CommentText::toStore((string) $data->get('text'), $rules->isRich());
        } catch (InvalidRecord $error) {
            $data->refuse('text', ...$error->messages);
        }

        try {
            // Without a script nobody is asked for files, and that does not mean to delete them.
            if ($form->input('files') !== null && isset($input['files'])) {
                $files = $this->files->check((array) $data->get('files'), $comment, $rules, $this->policy->canAddCommentFiles($user, $record), $user);
            }
        } catch (InvalidRecord $error) {
            $data->refuse('files', ...$error->messages);
        }

        // Last, because an answer often counts only once.
        if ($data->errors() === [] && $form->input('captcha') !== null && !SpamCheck::passes((string) (\is_scalar($input['captcha'] ?? null) ? $input['captcha'] : ''))) {
            $data->refuse('captcha', Text::_('COM_JOOMCCK_ERROR_CAPTCHA'));
        }

        if ($data->errors() !== []) {
            throw new InvalidRecord($data->errors());
        }

        return [$data, $text, $files];
    }

    private function rules(Record $record): CommentRules
    {
        return CommentRules::of($this->structure->type($record->typeId));
    }

    private function isTwice(object $row): bool
    {
        $query = $this->db->createQuery()
            ->select('COUNT(*)')
            ->from($this->db->quoteName(self::TABLE))
            ->where($this->db->quoteName('record_id') . ' = ' . $row->record_id)
            ->where($this->db->quoteName('parent_id') . ' = ' . $row->parent_id)
            ->where($this->db->quoteName('text') . ' = ' . $this->db->quote($row->text))
            ->where($this->person($row->user_id, $row->address))
            ->where($this->lately());

        return (int) $this->db->setQuery($query)->loadResult() > 0;
    }

    private function recent(string $table, int $userId, string $address): int
    {
        return (int) $this->db->setQuery(
            $this->db->createQuery()->select('COUNT(*)')->from($this->db->quoteName($table))->where($this->person($userId, $address))->where($this->lately())
        )->loadResult();
    }

    private function person(int $userId, string $address): string
    {
        return $this->db->quoteName('user_id') . ' = ' . $userId . ' AND ' . $this->db->quoteName('address') . ' = ' . $this->db->quote($address);
    }

    private function lately(): string
    {
        return $this->db->quoteName('created') . ' > ' . $this->db->quote(Factory::getDate('-10 minutes')->toSql());
    }

    /** Lists show this number, so private comments are not in it. */
    private function count(int $recordId): void
    {
        self::recount($this->db, [$recordId]);
    }

    /** @param int[] $recordIds Their numbers of comments are counted again */
    public static function recount(DatabaseInterface $db, array $recordIds): void
    {
        if ($recordIds === []) {
            return;
        }

        $number = '(SELECT COUNT(*) FROM ' . $db->quoteName(self::TABLE, 'c')
            . ' WHERE ' . $db->quoteName('c.record_id') . ' = ' . $db->quoteName('r.id')
            . ' AND ' . $db->quoteName('c.state') . ' = ' . Comment::PUBLISHED . ' AND ' . $db->quoteName('c.private') . ' = 0)';
        $db->setQuery(
            $db->createQuery()
                ->update($db->quoteName('#__joomcck_records', 'r'))
                ->set($db->quoteName('r.comments') . ' = ' . $number)
                ->where($db->quoteName('r.id') . ' IN (' . implode(',', array_unique(array_map('intval', $recordIds))) . ')')
        )->execute();
    }

    /** Two people who write at the same moment wait for each other, so both count. */
    private function lock(int $recordId): void
    {
        $query = $this->db->createQuery()
            ->select($this->db->quoteName('id'))
            ->from($this->db->quoteName('#__joomcck_records'))
            ->where($this->db->quoteName('id') . ' = ' . $recordId);
        $this->db->setQuery($query . ' FOR UPDATE')->loadResult();
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Helper;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Extension\JoomcckComponent;
use JoomCoder\Component\Joomcck\Administrator\Files\FileTypes;
use JoomCoder\Component\Joomcck\Administrator\Files\StoredFile;
use JoomCoder\Component\Joomcck\Administrator\Record\Comment;
use JoomCoder\Component\Joomcck\Administrator\Record\CommentPage;
use JoomCoder\Component\Joomcck\Administrator\Record\CommentRules;
use JoomCoder\Component\Joomcck\Administrator\Record\Record;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use Joomla\CMS\Factory;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** The comments of one record for the layouts, which get this from $ui->comments($record). */
final class CommentViews
{
    /** Name and email a guest used last, for the rest of the visit. */
    public const GUEST = 'com_joomcck.comment.guest';

    /** How many comments people can choose to see on a page. */
    private const LIMITS = [10, 20, 50, 100];

    private readonly CommentRules $rules;

    private ?CommentPage $page = null;

    /** What is answered or changed right now: that is part of the address, so it also works without a script. */
    private ?Comment $target = null;

    private bool $isEditing = false;

    public function __construct(
        private readonly JoomcckComponent $component,
        private readonly AppDefinition $app,
        private readonly Record $record,
        private readonly User $user
    ) {
        $this->rules = CommentRules::of($component->structure()->type($record->typeId));
        $input       = Factory::getApplication()->getInput();

        foreach (['edit', 'answer'] as $name) {
            $comment = $component->comments()->find($app, $record, $input->getInt($name, 0), $user);

            if ($comment !== null && ($name === 'edit' ? $this->canEdit($comment) : $this->canAnswer($comment))) {
                [$this->target, $this->isEditing] = [$comment, $name === 'edit'];
                break;
            }
        }
    }

    public function canRead(): bool
    {
        return $this->can(Ability::ReadComments);
    }

    public function page(): CommentPage
    {
        $input = Factory::getApplication()->getInput();

        return $this->page ??= $this->component->comments()->page(
            $this->app,
            $this->record,
            $this->user,
            $input->getInt('comments_page', 1),
            $this->limit(),
            $input->getInt('comment', 0) ?: ($this->target->id ?? 0)
        );
    }

    public function limit(): int
    {
        $wanted = Factory::getApplication()->getInput()->getInt('comments_limit', 0);

        return \in_array($wanted, $this->limits(), true) ? $wanted : $this->rules->int('limit');
    }

    /** @return int[] What people can choose, or nothing */
    public function limits(): array
    {
        $limits = $this->rules->int('limit_choice') === 1 ? array_unique([...self::LIMITS, $this->rules->int('limit')]) : [];
        sort($limits);

        return $limits;
    }

    /** @param string $part "title", "name", "date" or "avatar" */
    public function shows(string $part): bool
    {
        return $this->rules->shows($part);
    }

    public function title(): string
    {
        return Text::_(trim((string) $this->rules->get('title')) ?: 'COM_JOOMCCK_COMMENTS');
    }

    public function isNewestFirst(): bool
    {
        return $this->rules->get('sort') === 'newest';
    }

    /** Are answers closed until somebody opens them? Not when the page was opened for one of them. */
    public function isFolded(Comment $comment): bool
    {
        $wanted = Factory::getApplication()->getInput()->getInt('comment', 0) ?: ($this->target->id ?? 0);

        return $this->rules->int('fold') === 1 && ($wanted === $comment->id || !$comment->holds($wanted));
    }

    public function canWrite(): bool
    {
        return $this->can(Ability::WriteComment);
    }

    public function canAnswer(Comment $comment): bool
    {
        return $comment->state === Comment::PUBLISHED && $comment->level < $this->rules->int('depth') && $this->canWrite();
    }

    public function canEdit(Comment $comment): bool
    {
        return $this->component->policy()->canEditComment($this->user, $this->app, $this->record, $comment);
    }

    public function canRemove(Comment $comment): bool
    {
        return $this->component->policy()->canRemoveComment($this->user, $this->app, $this->record, $comment);
    }

    public function canModerate(): bool
    {
        return $this->can(Ability::ModerateComment);
    }

    public function canClose(): bool
    {
        return $this->can(Ability::CloseComments);
    }

    public function canVote(Comment $comment): bool
    {
        return $this->component->policy()->canVoteComment($this->user, $this->app, $this->record, $comment)
            && (!$this->user->guest || $comment->ownVote === 0);
    }

    public function showsVotes(): bool
    {
        return $this->rules->int('vote_access') > 0 && $this->rules->int('votes_access') > 0
            && $this->component->policy()->inLevel($this->user, $this->rules->int('votes_access'));
    }

    /** Can guests write after they log in? Then the page tells them. */
    public function loginUrl(): string
    {
        $level = $this->rules->int('write_access');

        return $this->user->guest && $level > 0 && $this->record->state === 1 && !$this->record->commentsClosed && !$this->canWrite()
            ? Route::_('index.php?option=com_users&view=login&return=' . base64_encode(Uri::getInstance()->toString()), false)
            : '';
    }

    /**
     * The form, if it belongs here: below the comment that is answered or changed, or without one below all of them.
     *
     * @return FormPage|null With "answer" or "edit" in what it sends
     */
    public function form(?Comment $at = null): ?FormPage
    {
        if ($at?->id !== $this->target?->id || !($this->isEditing || $this->canWrite())) {
            return null;
        }

        $cms     = Factory::getApplication();
        $parent  = $this->isEditing ? null : $this->target;
        $comment = $this->isEditing ? $this->target : null;
        $form    = $this->component->commentForms()->build($this->app, $this->record, $parent, $comment, $this->user);
        $key     = self::stateKey($this->record->id, $parent->id ?? 0, $comment->id ?? 0);
        $typed   = $cms->getUserState($key);

        if ($this->user->guest) {
            $form->resume((array) $cms->getUserState(self::GUEST, []));
        }

        // What the person typed before a mistake sent them back.
        if (\is_array($typed)) {
            $form->resume($form->typed($typed));
            $cms->setUserState($key, null);
        }

        $send = ['id' => $this->record->id] + array_filter(['answer' => $parent->id ?? 0, 'edit' => $comment->id ?? 0]);
        $page = new FormPage($this->component, $this->user, $this->app, $form, 'comment.save', $send, $this->target === null ? '' : $this->url($this->target));

        if (($input = $form->input('files')) !== null) {
            $page->offerFiles($input, $comment->files ?? [], ['for' => 'comment']);
        }

        return $page->withButton(Text::_($comment === null ? 'COM_JOOMCCK_COMMENT_SEND' : 'JSAVE'), $this->target !== null);
    }

    /** @return array<int, array{name: string, ext: string, url: string, size: string, downloads: int|null}> The files of a comment, as they are shown */
    public function files(Comment $comment): array
    {
        $shown = (array) $this->rules->get('files_show');

        return array_map(static fn (StoredFile $file) => [
            'name'      => $file->name,
            'ext'       => $file->ext,
            'url'       => RouteHelper::file('open', ['id' => $file->id]),
            'size'      => \in_array('size', $shown, true) ? FileTypes::sizeText($file->size) : '',
            'downloads' => \in_array('downloads', $shown, true) ? $file->hits : null,
        ], $comment->files);
    }

    /** How high the text area is, in pixels. */
    public function height(): int
    {
        return $this->rules->int('height');
    }

    /** What the comment says, as HTML. Links in it get no credit from search engines. */
    public function html(Comment $comment): string
    {
        return str_ireplace('<a ', '<a rel="nofollow ugc" ', InputFilter::getInstance([], [], 1, 1)->clean($comment->text, 'html'));
    }

    public function name(Comment $comment): string
    {
        return $comment->name !== '' ? $comment->name : Text::_($comment->userId > 0 ? 'COM_JOOMCCK_PERSON_GONE' : 'COM_JOOMCCK_GUEST');
    }

    /** A colour for the letter that stands for a person: the same everywhere. */
    public function hue(Comment $comment): int
    {
        return crc32($comment->userId . $this->name($comment)) % 360;
    }

    /** Did the author of the record write it? */
    public function isByAuthor(Comment $comment): bool
    {
        return $comment->userId > 0 && $comment->userId === $this->record->createdBy;
    }

    /** The address of one comment: of the page it is on. */
    public function url(Comment $comment): string
    {
        return RouteHelper::comments($this->record, $this->app, ['comment' => $comment->id], 'comment-' . $comment->id);
    }

    public function answerUrl(Comment $comment): string
    {
        return RouteHelper::comments($this->record, $this->app, ['answer' => $comment->id], 'jcck-comment-form');
    }

    public function editUrl(Comment $comment): string
    {
        return RouteHelper::comments($this->record, $this->app, ['edit' => $comment->id], 'jcck-comment-form');
    }

    public function pageUrl(int $page): string
    {
        return RouteHelper::comments($this->record, $this->app, array_filter(['comments_page' => $page > 1 ? $page : 0])
            + ($this->limit() !== $this->rules->int('limit') ? ['comments_limit' => $this->limit()] : []));
    }

    /** Can people follow the comments in a feed reader? */
    public function hasFeed(): bool
    {
        return $this->rules->int('feed') === 1 && $this->canRead();
    }

    public function feedUrl(): string
    {
        return RouteHelper::commentFeed($this->record, $this->app);
    }

    public static function stateKey(int $recordId, int $parentId, int $commentId): string
    {
        return 'com_joomcck.comment.' . $recordId . '_' . $parentId . '_' . $commentId;
    }

    private function can(Ability $ability): bool
    {
        return $this->component->policy()->can($this->user, $ability, $this->app, null, $this->record);
    }
}

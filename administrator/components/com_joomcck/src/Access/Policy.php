<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Access;

use JoomCoder\Component\Joomcck\Administrator\Activity\FollowKind;
use JoomCoder\Component\Joomcck\Administrator\Fields\FileField;
use JoomCoder\Component\Joomcck\Administrator\Record\Comment;
use JoomCoder\Component\Joomcck\Administrator\Record\CommentRules;
use JoomCoder\Component\Joomcck\Administrator\Record\Record;
use JoomCoder\Component\Joomcck\Administrator\Record\Tag;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Category;
use JoomCoder\Component\Joomcck\Administrator\Structure\CategoryTree;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use JoomCoder\Component\Joomcck\Administrator\Structure\TypeDefinition;
use Joomla\CMS\Factory;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/**
 * The only place that decides who may do what, for the site, the admin app and every later API.
 * Anything it is not sure about is refused.
 */
final class Policy
{
    private const ASSET = 'com_joomcck';

    /** @var \WeakMap<CategoryTree, array<string, CategoryTree>> The open part of a tree, per kind of person */
    private \WeakMap $viewable;

    private ?User $guest = null;

    public function __construct(private readonly StructureRepository $structure)
    {
        $this->viewable = new \WeakMap();
    }

    public function can(
        User $user,
        Ability $ability,
        ?AppDefinition $app = null,
        ?TypeDefinition $type = null,
        ?Record $record = null
    ): bool {
        // It changes the permissions of whole Apps, so it is for Super Users only.
        if ($ability === Ability::Upgrade) {
            return $user->authorise('core.admin');
        }

        if ($ability === Ability::ManageStructure) {
            return $user->authorise('core.manage', self::ASSET) && $user->authorise('joomcck.structure', self::ASSET);
        }

        if ($ability === Ability::ManageRecords) {
            return $user->authorise('core.manage', self::ASSET);
        }

        if ($ability === Ability::ManageTags) {
            return $user->authorise('core.manage', self::ASSET) && $user->authorise('joomcck.tags', self::ASSET);
        }

        if ($ability === Ability::ManageComments) {
            return $user->authorise('core.manage', self::ASSET) && $this->appsFor($user, Ability::Moderate) !== [];
        }

        // Everything else happens inside an App the person can open.
        if ($app === null || !$this->canOpen($user, $app)) {
            return false;
        }

        if ($record !== null && $record->appId !== $app->id) {
            return false;
        }

        $asset = self::ASSET . '.app.' . $app->id;

        return match ($ability) {
            Ability::ViewApp      => true,
            Ability::CreateRecord => $type !== null
                && $type->state === 1
                && \in_array($type->id, $app->typeIds, true)
                && $this->inLevel($user, (int) $type->params->get('submit_access', 2)),
            Ability::EditRecord   => $record !== null && ($user->authorise('core.edit', $asset)
                || $this->ownerMay($user, $record, 'edit_own', 1)),
            Ability::ChangeState  => $user->authorise('core.edit.state', $asset),
            Ability::DeleteRecord => $record !== null && ($user->authorise('core.delete', $asset)
                || $this->ownerMay($user, $record, 'delete_own', 0)),
            Ability::TagRecord    => $this->mayTag($user, $app, $record ? $this->structure->type($record->typeId) : $type, $record),
            Ability::RateRecord   => $record !== null && $this->mayRate($user, $record),
            Ability::ReadComments => $record !== null && $this->mayReadComments($user, $app, $record),
            Ability::WriteComment => $record !== null && $record->state === 1 && !$record->commentsClosed
                && $this->mayReadComments($user, $app, $record)
                && ($this->mayModerate($user, $app, $record) || $this->inLevel($user, $this->comments($record)->int('write_access'))),
            Ability::ModerateComment => $record !== null && $this->mayModerate($user, $app, $record),
            Ability::CloseComments   => $record !== null && ($this->mayModerate($user, $app, $record)
                || ($this->mayReadComments($user, $app, $record) && $this->isOwnerWith($user, $record, 'author_closes'))),
            Ability::Moderate     => $user->authorise('joomcck.comments', $asset),
            default               => false,
        };
    }

    public function demand(
        User $user,
        Ability $ability,
        ?AppDefinition $app = null,
        ?TypeDefinition $type = null,
        ?Record $record = null
    ): void {
        if (!$this->can($user, $ability, $app, $type, $record)) {
            throw new AccessDenied();
        }
    }

    /** @return int[] The Apps in which this person may do that */
    public function appsFor(User $user, Ability $ability): array
    {
        return array_values(array_filter(
            $this->structure->appIds(),
            fn (int $id) => ($app = $this->structure->app($id)) !== null && $this->can($user, $ability, $app)
        ));
    }

    public function canViewField(User $user, FieldDefinition $field): bool
    {
        return $field->state === 1 && $this->inLevel($user, $field->accessView);
    }

    /**
     * May this person fill it in, in a new record or in one that exists? A field they may not see is never
     * offered: its form would show the stored value.
     */
    public function canEditField(User $user, FieldDefinition $field, bool $isNew): bool
    {
        return $this->canViewField($user, $field)
            && $this->inLevel($user, $isNew ? $field->accessSubmit : $field->accessEdit);
    }

    /**
     * May this person say this about a record, such as when it is published or whose it is? Only together with the right
     * to change the record. Who publishes here says all of it; the content type can let others say some of it.
     */
    public function canSet(User $user, string $what, AppDefinition $app, ?TypeDefinition $type): bool
    {
        if ($this->can($user, Ability::ChangeState, $app)) {
            // A record somebody else owns is one more record of somebody else.
            return $what !== 'created_by' || $this->looksAfter($user, $app);
        }

        $setting = match ($what) {
            'publish_up', 'publish_down'              => 'dates_access',
            'language'                                => 'language_access',
            'alias', 'metadesc', 'keywords', 'robots' => 'address_access',
            default                                   => '',
        };
        $level = $setting === '' ? 0 : (int) $type?->params->get($setting, 0);

        return $level > 0 && $this->inLevel($user, $level);
    }

    /** Is this one of the people who look after everybody's records in this App? */
    public function looksAfter(User $user, AppDefinition $app): bool
    {
        return $user->authorise('core.edit', self::ASSET . '.app.' . $app->id);
    }

    /** Nobody means nobody: then this type has no tags at all, also not for a Super User. */
    public function canViewTags(User $user, TypeDefinition $type): bool
    {
        $level = (int) $type->params->get('tags_access', 0);

        return $level > 0 && $this->inLevel($user, $level);
    }

    /** People who tag a record can take their own tags back. All others are for who may change the record. */
    public function canRemoveTag(User $user, AppDefinition $app, Record $record, Tag $tag): bool
    {
        return $this->can($user, Ability::TagRecord, $app, null, $record)
            && ($this->can($user, Ability::EditRecord, $app, null, $record)
                || ((int) $user->id > 0 && $tag->addedBy === (int) $user->id));
    }

    /** May this person save the files of a field, not only look at them? The people who may change the record can. */
    public function canDownload(User $user, FileField $type, FieldDefinition $field, AppDefinition $app, Record $record): bool
    {
        $level = $type->accessToDownload($field);

        return $this->canViewField($user, $field)
            && (($level > 0 && $this->inLevel($user, $level)) || $this->can($user, Ability::EditRecord, $app, null, $record));
    }

    /**
     * May everybody see this field of a record that $viewer can see? Then its pictures need no check any more. When
     * it is not sure, the answer is no: the pictures then ask for permission one by one.
     */
    public function isPublic(User $viewer, AppDefinition $app, FieldDefinition $field, Record $record): bool
    {
        // A planned end is not an event anybody could react to, so these pictures never become public files.
        if ($record->publishDown !== null) {
            return false;
        }

        if ($viewer->guest) {
            return true;
        }

        $this->guest ??= new User();
        $now           = Factory::getDate()->toSql();
        $all           = $this->structure->categories($app->id)->all();
        $open          = $this->viewableCategories($this->guest, $app)->all();

        return $app->state === 1
            && $this->inLevel($this->guest, $app->access)
            && $this->canViewField($this->guest, $field)
            && $this->inLevel($this->guest, $record->access)
            && \in_array($record->state, [1, 2], true)
            && ($record->publishUp === null || $record->publishUp <= $now)
            && (\count($open) === \count($all) || array_intersect($record->categoryIds, array_keys($open)) !== []);
    }

    /** Private comments are for who wrote them, for who looks after comments, and for whom the content type names. */
    public function canReadPrivateComments(User $user, AppDefinition $app, Record $record): bool
    {
        $level = $this->comments($record)->int('private_access');

        return $this->mayModerate($user, $app, $record)
            || ($level > 0 && $this->inLevel($user, $level))
            || $this->isOwnerWith($user, $record, 'private_author');
    }

    public function canWritePrivateComment(User $user, AppDefinition $app, Record $record): bool
    {
        return $this->can($user, Ability::WriteComment, $app, null, $record)
            && $this->inLevelOrAuthor($user, $this->comments($record)->int('private_write_access'), $record);
    }

    /** May this person choose who can read what they write? */
    public function canChooseReaders(User $user, AppDefinition $app, Record $record): bool
    {
        $level = $this->comments($record)->int('level_access');

        return $level > 0 && $this->inLevel($user, $level) && $this->can($user, Ability::WriteComment, $app, null, $record);
    }

    /** The author of a record who looks after its comments can hide them, but not change what others wrote. */
    public function canEditComment(User $user, AppDefinition $app, Record $record, Comment $comment): bool
    {
        return !$comment->isGone() && $this->comments($record)->areOn() && ($this->can($user, Ability::Moderate, $app)
            || ($comment->isBy($user) && $this->comments($record)->int('edit_own') === 1 && $this->can($user, Ability::WriteComment, $app, null, $record)));
    }

    public function canRemoveComment(User $user, AppDefinition $app, Record $record, Comment $comment): bool
    {
        return !$comment->isGone() && ($this->mayModerate($user, $app, $record)
            || ($comment->isBy($user) && $this->comments($record)->int('delete_own') === 1 && $this->mayReadComments($user, $app, $record)));
    }

    /** Can this person send files with the comments they write or change? */
    public function canAddCommentFiles(User $user, Record $record): bool
    {
        $level = $this->comments($record)->int('files_access');

        return $level > 0 && $this->inLevel($user, $level);
    }

    public function canVoteComment(User $user, AppDefinition $app, Record $record, Comment $comment): bool
    {
        $level = $this->comments($record)->int('vote_access');

        return $comment->state === Comment::PUBLISHED && $record->state === 1 && !$comment->isBy($user)
            && $level > 0 && $this->inLevel($user, $level) && $this->mayReadComments($user, $app, $record);
    }

    /** Only people with an account: a guest can't be told anything later. */
    public function canFollow(User $user, FollowKind $kind, AppDefinition $app): bool
    {
        return $kind->isOfferedBy($app) && $this->mayFollow($user, $app);
    }

    /** Is this one of the people who can follow something here? */
    public function mayFollow(User $user, AppDefinition $app): bool
    {
        return (int) $user->id > 0 && $this->inLevel($user, (int) $app->params->get('follow_access', 2)) && $this->canOpen($user, $app);
    }

    /** The categories of an App this person can open. One below a closed category is closed too. */
    public function viewableCategories(User $user, AppDefinition $app): CategoryTree
    {
        $tree    = $this->structure->categories($app->id);
        $builder = $this->can($user, Ability::ManageStructure);
        $levels  = $user->authorise('core.admin') ? null : $this->levels($user);
        $person  = $builder ? 'builder' : ($levels === null ? 'all' : implode(',', $levels));

        // A page asks for this many times. A changed structure is another tree, so nothing old is used.
        $known = $this->viewable[$tree] ?? [];

        if (!isset($known[$person])) {
            $known[$person] = $tree->only(
                static fn (Category $category) => $builder
                    || ($category->state === 1 && ($levels === null || \in_array($category->access, $levels, true)))
            );
            $this->viewable[$tree] = $known;
        }

        return $known[$person];
    }

    public function inLevel(User $user, int $level): bool
    {
        return $user->authorise('core.admin') || \in_array($level, $this->levels($user), true);
    }

    /** @return int[] */
    public function levels(User $user): array
    {
        return array_values(array_unique(array_map('intval', $user->getAuthorisedViewLevels())));
    }

    private function canOpen(User $user, AppDefinition $app): bool
    {
        return ($app->state === 1 && $this->inLevel($user, $app->access))
            || $this->can($user, Ability::ManageStructure);
    }

    private function mayTag(User $user, AppDefinition $app, ?TypeDefinition $type, ?Record $record): bool
    {
        // Guests tag only what they are just adding: that form has a captcha.
        if ($type === null || !$this->canViewTags($user, $type) || ($record !== null && (int) $user->id === 0)) {
            return false;
        }

        return $this->looksAfter($user, $app) || $this->inLevelOrAuthor($user, (int) $type->params->get('tags_add_access', 2), $record);
    }

    /** Only what is published can be rated. Authors rate their own records when the type says so. */
    private function mayRate(User $user, Record $record): bool
    {
        $settings = $this->structure->type($record->typeId)?->params;
        $level    = (int) $settings?->get('rating_access', 0);
        $own      = (int) $user->id > 0 && $record->createdBy === (int) $user->id;

        return $record->state === 1
            && $this->inLevelOrAuthor($user, $level, $record)
            && (!$own || $level === -1 || (int) $settings->get('rating_own', 0) === 1);
    }

    private function comments(Record $record): CommentRules
    {
        return CommentRules::of($this->structure->type($record->typeId));
    }

    private function mayReadComments(User $user, AppDefinition $app, Record $record): bool
    {
        return $this->comments($record)->areOn()
            && ($this->inLevel($user, $this->comments($record)->int('access')) || $this->mayModerate($user, $app, $record));
    }

    private function mayModerate(User $user, AppDefinition $app, Record $record): bool
    {
        return $this->comments($record)->areOn()
            && ($user->authorise('joomcck.comments', self::ASSET . '.app.' . $app->id) || $this->isOwnerWith($user, $record, 'author_moderates'));
    }

    /** Is this the author of the record, and does a setting of the comments give them that right? */
    private function isOwnerWith(User $user, Record $record, string $setting): bool
    {
        return (int) $user->id > 0 && $record->createdBy === (int) $user->id && $this->comments($record)->int($setting) === 1;
    }

    /** For settings that are a view level, or -1 for only the author of the record. A new record is one's own. */
    private function inLevelOrAuthor(User $user, int $level, ?Record $record): bool
    {
        return $level === -1
            ? $record === null || ((int) $user->id > 0 && $record->createdBy === (int) $user->id)
            : $level > 0 && $this->inLevel($user, $level);
    }

    /**
     * What authors may do with their own records is a setting of the content type; Joomla's permissions are for
     * the people who look after everybody's records. Guests share the user id 0, so they own nothing.
     */
    private function ownerMay(User $user, Record $record, string $setting, int $default): bool
    {
        return (int) $user->id > 0
            && $record->createdBy === (int) $user->id
            && (int) $this->structure->type($record->typeId)?->params->get($setting, $default) === 1;
    }
}

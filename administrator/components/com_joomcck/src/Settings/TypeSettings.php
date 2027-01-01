<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Settings;

use JoomCoder\Component\Joomcck\Administrator\Files\EndingsRule;
use JoomCoder\Component\Joomcck\Administrator\Form\Block;
use JoomCoder\Component\Joomcck\Administrator\Form\Condition;
use JoomCoder\Component\Joomcck\Administrator\Form\Form;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Record\CommentRules;
use JoomCoder\Component\Joomcck\Administrator\Record\TitleRules;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** What the owner of a content type can set. */
final class TypeSettings
{
    public function __construct(private readonly StructureRepository $structure, private readonly Choices $choices)
    {
    }

    /** @param int $id The type, or 0 for a new one */
    public function form(int $id): Form
    {
        return new Form(
            Block::box(
                Text::_('COM_JOOMCCK_TAB_GENERAL'),
                Input::text('title')->label(Text::_('JGLOBAL_TITLE'))->required()->max(255)->inLanguages(),
                Input::text('alias')->label(Text::_('JFIELD_ALIAS_LABEL'))->max(191),
                Input::textarea('description', 3)->label(Text::_('JGLOBAL_DESCRIPTION'))->inLanguages(),
                Input::menu('state')->label(Text::_('JSTATUS'))->required()->options($this->choices->states())->default(1)
            ),
            ...Block::under('params', [$this->adding(), $this->titles(), $this->details(), $this->categories($id), $this->rating(), ...$this->comments(), $this->tags()])
        );
    }

    private function adding(): Block
    {
        return Block::box(
            Text::_('COM_JOOMCCK_TAB_SUBMISSION'),
            Input::level('submit_access', 0)->label(Text::_('COM_JOOMCCK_SUBMIT_ACCESS'))->help(Text::_('COM_JOOMCCK_SUBMIT_ACCESS_DESC'))->default(2),
            Input::toggle('autopublish')->label(Text::_('COM_JOOMCCK_AUTOPUBLISH'))->help(Text::_('COM_JOOMCCK_AUTOPUBLISH_DESC')),
            Input::toggle('edit_own', true)->label(Text::_('COM_JOOMCCK_EDIT_OWN')),
            Input::toggle('review_edits', true)->label(Text::_('COM_JOOMCCK_REVIEW_EDITS'))->help(Text::_('COM_JOOMCCK_REVIEW_EDITS_DESC')),
            Input::menu('change_in')->label(Text::_('COM_JOOMCCK_CHANGE_IN'))->help(Text::_('COM_JOOMCCK_CHANGE_IN_DESC'))->required()->options([
                'none'   => Text::_('COM_JOOMCCK_CHANGE_IN_NONE'),
                'record' => Text::_('COM_JOOMCCK_CHANGE_IN_RECORD'),
                'both'   => Text::_('COM_JOOMCCK_CHANGE_IN_BOTH'),
            ])->default('record'),
            Input::toggle('delete_own')->label(Text::_('COM_JOOMCCK_DELETE_OWN')),
            Input::toggle('preview', true)->label(Text::_('COM_JOOMCCK_PREVIEW'))->help(Text::_('COM_JOOMCCK_PREVIEW_DESC')),
            Input::toggle('drafts', true)->label(Text::_('COM_JOOMCCK_DRAFTS'))->help(Text::_('COM_JOOMCCK_DRAFTS_DESC')),
            Input::level('default_access')->label(Text::_('COM_JOOMCCK_DEFAULT_ACCESS'))->default(1)
        );
    }

    private function titles(): Block
    {
        return Block::box(
            Text::_('COM_JOOMCCK_TITLES'),
            Input::number('title_max')->label(Text::_('COM_JOOMCCK_TITLE_MAX'))->help(Text::sprintf('COM_JOOMCCK_TITLE_MAX_DESC', TitleRules::LONGEST))->min(0)->max(TitleRules::LONGEST)->default(0),
            Input::toggle('title_unique')->label(Text::_('COM_JOOMCCK_TITLE_UNIQUE'))->help(Text::_('COM_JOOMCCK_TITLE_UNIQUE_DESC'))
        );
    }

    /** Who may publish can always say these. */
    private function details(): Block
    {
        return Block::box(
            Text::_('COM_JOOMCCK_DETAILS'),
            Input::level('dates_access', 0)->label(Text::_('COM_JOOMCCK_DETAILS_DATES'))->help(Text::_('COM_JOOMCCK_DETAILS_DATES_DESC'))->default(0),
            Input::level('language_access', 0)->label(Text::_('COM_JOOMCCK_DETAILS_LANGUAGE'))->help(Text::_('COM_JOOMCCK_DETAILS_LANGUAGE_DESC'))->default(0),
            Input::level('address_access', 0)->label(Text::_('COM_JOOMCCK_DETAILS_ADDRESS'))->help(Text::_('COM_JOOMCCK_DETAILS_ADDRESS_DESC'))->default(0)
        );
    }

    private function categories(int $id): Block
    {
        return Block::box(
            Text::_('COM_JOOMCCK_CATEGORIES'),
            Input::level('category_access', 0)->label(Text::_('COM_JOOMCCK_CATEGORY_CHOOSE'))->default(1),
            Input::number('categories_max')->label(Text::_('COM_JOOMCCK_CATEGORIES_MOST'))->help(Text::_('COM_JOOMCCK_ZERO_NO_LIMIT'))->min(0)->max(100)->default(1),
            Input::toggle('category_required', true)->label(Text::_('COM_JOOMCCK_CATEGORY_REQUIRED')),
            Input::menu('categories_limit')->label(Text::_('COM_JOOMCCK_CATEGORIES_LIMIT'))->options([
                ''       => Text::_('COM_JOOMCCK_CATEGORIES_LIMIT_ALL'),
                'only'   => Text::_('COM_JOOMCCK_CATEGORIES_LIMIT_ONLY'),
                'except' => Text::_('COM_JOOMCCK_CATEGORIES_LIMIT_EXCEPT'),
            ])->default(''),
            Input::choice('categories_list')->multiple()->label(Text::_('COM_JOOMCCK_CATEGORIES_LIST'))->help(Text::_('COM_JOOMCCK_CATEGORIES_LIST_DESC'))
                ->options($this->categoriesOf($id))->showWhen('categories_limit'),
            Input::toggle('categories_below', true)->label(Text::_('COM_JOOMCCK_CATEGORIES_BELOW'))->showWhen('categories_limit'),
            Input::toggle('categories_closed')->label(Text::_('COM_JOOMCCK_CATEGORIES_CLOSED'))->help(Text::_('COM_JOOMCCK_CATEGORIES_CLOSED_DESC'))
        );
    }

    private function rating(): Block
    {
        $isOn    = Condition::isNot('rating_access', 0);
        $isSmart = $isOn->and(Condition::is('rating_mode', 'smart'));

        return Block::box(
            Text::_('COM_JOOMCCK_RATING'),
            Input::level('rating_access', 0, -1)->label(Text::_('COM_JOOMCCK_RATING_ACCESS'))->help(Text::_('COM_JOOMCCK_RATING_ACCESS_DESC'))->default(0),
            Input::toggle('rating_own')->label(Text::_('COM_JOOMCCK_RATING_OWN'))->showWhen(Condition::isNot('rating_access', 0, -1)),
            Input::textarea('rating_lines', 4)->label(Text::_('COM_JOOMCCK_RATING_LINES'))->help(Text::_('COM_JOOMCCK_RATING_LINES_DESC'))->showWhen($isOn)
                ->inLanguages('rating_line_texts', Text::_('COM_JOOMCCK_RATING_LINE_TEXTS_DESC')),
            Input::menu('rating_mode')->label(Text::_('COM_JOOMCCK_RATING_MODE'))->help(Text::_('COM_JOOMCCK_RATING_MODE_DESC'))->required()->options([
                'plain'    => Text::_('COM_JOOMCCK_RATING_MODE_PLAIN'),
                'bayesian' => Text::_('COM_JOOMCCK_RATING_MODE_BAYESIAN'),
                'smart'    => Text::_('COM_JOOMCCK_RATING_MODE_SMART'),
            ])->default('plain')->showWhen($isOn),
            Input::number('rating_minimum')->label(Text::_('COM_JOOMCCK_RATING_MINIMUM'))->min(1)->max(1000)->default(5)->showWhen($isSmart),
            Input::number('rating_days')->label(Text::_('COM_JOOMCCK_RATING_DAYS'))->help(Text::_('COM_JOOMCCK_RATING_DAYS_DESC'))->min(1)->max(3650)->default(60)->showWhen($isSmart)
        );
    }

    /** @return Block[] */
    private function comments(): array
    {
        $first     = CommentRules::DEFAULTS;
        $isOn      = Condition::is('comments_by', 'comments');
        $isPrivate = $isOn->and(Condition::isNot('comments_private_write_access', 0));
        $isVoted   = $isOn->and(Condition::isNot('comments_vote_access', 0));
        $hasFiles  = Condition::isNot('comments_files_access', 0);

        return [
            Block::box(
                Text::_('COM_JOOMCCK_COMMENTS'),
                Input::menu('comments_by')->label(Text::_('COM_JOOMCCK_COMMENTS_BY'))->help(Text::_('COM_JOOMCCK_COMMENTS_BY_DESC'))->required()->options([
                    'none'     => Text::_('COM_JOOMCCK_COMMENTS_BY_NONE'),
                    'comments' => Text::_('COM_JOOMCCK_COMMENTS_BY_COMMENTS'),
                    'outside'  => Text::_('COM_JOOMCCK_COMMENTS_BY_OUTSIDE'),
                ])->default($first['by']),
                Input::level('comments_access')->label(Text::_('COM_JOOMCCK_COMMENTS_ACCESS'))->default($first['access'])->showWhen($isOn),
                Input::level('comments_write_access', 0)->label(Text::_('COM_JOOMCCK_COMMENTS_WRITE_ACCESS'))->help(Text::_('COM_JOOMCCK_COMMENTS_WRITE_ACCESS_DESC'))->default($first['write_access'])->showWhen($isOn),
                Input::menu('comments_approve')->label(Text::_('COM_JOOMCCK_COMMENTS_APPROVE'))->help(Text::_('COM_JOOMCCK_COMMENTS_APPROVE_DESC'))->required()->options([
                    'none'   => Text::_('COM_JOOMCCK_COMMENTS_APPROVE_NONE'),
                    'guests' => Text::_('COM_JOOMCCK_COMMENTS_APPROVE_GUESTS'),
                    'all'    => Text::_('COM_JOOMCCK_COMMENTS_APPROVE_ALL'),
                ])->default($first['approve'])->showWhen($isOn),
                Input::toggle('comments_edit_own', (bool) $first['edit_own'])->label(Text::_('COM_JOOMCCK_COMMENTS_EDIT_OWN'))->showWhen($isOn),
                Input::toggle('comments_delete_own', (bool) $first['delete_own'])->label(Text::_('COM_JOOMCCK_COMMENTS_DELETE_OWN'))->showWhen($isOn),
                Input::toggle('comments_author_moderates', (bool) $first['author_moderates'])->label(Text::_('COM_JOOMCCK_COMMENTS_AUTHOR_MODERATES'))->help(Text::_('COM_JOOMCCK_COMMENTS_AUTHOR_MODERATES_DESC'))->showWhen($isOn),
                Input::toggle('comments_author_closes', (bool) $first['author_closes'])->label(Text::_('COM_JOOMCCK_COMMENTS_AUTHOR_CLOSES'))->showWhen($isOn),
                Input::level('comments_level_access', 0)->label(Text::_('COM_JOOMCCK_COMMENTS_LEVEL_ACCESS'))->help(Text::_('COM_JOOMCCK_COMMENTS_LEVEL_ACCESS_DESC'))->default($first['level_access'])->showWhen($isOn),
                Input::level('comments_private_write_access', 0, -1)->label(Text::_('COM_JOOMCCK_COMMENTS_PRIVATE_WRITE_ACCESS'))->help(Text::_('COM_JOOMCCK_COMMENTS_PRIVATE_WRITE_ACCESS_DESC'))->default($first['private_write_access'])->showWhen($isOn),
                Input::level('comments_private_access', 0)->label(Text::_('COM_JOOMCCK_COMMENTS_PRIVATE_ACCESS'))->help(Text::_('COM_JOOMCCK_COMMENTS_PRIVATE_ACCESS_DESC'))->default($first['private_access'])->showWhen($isPrivate),
                Input::toggle('comments_private_author', (bool) $first['private_author'])->label(Text::_('COM_JOOMCCK_COMMENTS_PRIVATE_AUTHOR'))->showWhen($isPrivate),
                Input::level('comments_vote_access', 0)->label(Text::_('COM_JOOMCCK_COMMENTS_VOTE_ACCESS'))->help(Text::_('COM_JOOMCCK_COMMENTS_VOTE_ACCESS_DESC'))->default($first['vote_access'])->showWhen($isOn),
                Input::level('comments_votes_access', 0)->label(Text::_('COM_JOOMCCK_COMMENTS_VOTES_ACCESS'))->default($first['votes_access'])->showWhen($isVoted),
                Input::number('comments_unpublish_at')->label(Text::_('COM_JOOMCCK_COMMENTS_UNPUBLISH_AT'))->help(Text::_('COM_JOOMCCK_COMMENTS_UNPUBLISH_AT_DESC'))->min(0)->max(1000)->default($first['unpublish_at'])->showWhen($isVoted)
            ),
            Block::box(
                Text::_('COM_JOOMCCK_COMMENTS_LOOK'),
                Input::choice('comments_show')->multiple()->label(Text::_('COM_JOOMCCK_COMMENTS_SHOW'))->options([
                    'title'  => Text::_('COM_JOOMCCK_COMMENTS_SHOW_TITLE'),
                    'name'   => Text::_('COM_JOOMCCK_COMMENTS_SHOW_NAME'),
                    'date'   => Text::_('COM_JOOMCCK_COMMENTS_SHOW_DATE'),
                    'avatar' => Text::_('COM_JOOMCCK_COMMENTS_SHOW_AVATAR'),
                ])->default($first['show']),
                Input::text('comments_title')->label(Text::_('COM_JOOMCCK_COMMENTS_TITLE'))->placeholder(Text::_('COM_JOOMCCK_COMMENTS'))->max(100)->inLanguages(),
                Input::menu('comments_sort')->label(Text::_('COM_JOOMCCK_COMMENTS_SORT'))->required()->options([
                    'oldest' => Text::_('COM_JOOMCCK_COMMENTS_SORT_OLDEST'),
                    'newest' => Text::_('COM_JOOMCCK_COMMENTS_SORT_NEWEST'),
                ])->default($first['sort']),
                Input::number('comments_limit')->label(Text::_('COM_JOOMCCK_COMMENTS_LIMIT'))->help(Text::_('COM_JOOMCCK_COMMENTS_LIMIT_DESC'))->min(1)->max(100)->default($first['limit']),
                Input::toggle('comments_limit_choice', (bool) $first['limit_choice'])->label(Text::_('COM_JOOMCCK_COMMENTS_LIMIT_CHOICE')),
                Input::number('comments_depth')->label(Text::_('COM_JOOMCCK_COMMENTS_DEPTH'))->help(Text::_('COM_JOOMCCK_COMMENTS_DEPTH_DESC'))->min(0)->max(20)->default($first['depth']),
                Input::toggle('comments_fold', (bool) $first['fold'])->label(Text::_('COM_JOOMCCK_COMMENTS_FOLD'))->showWhen(Condition::isNot('comments_depth', 0)),
                Input::toggle('comments_editor', (bool) $first['editor'])->label(Text::_('COM_JOOMCCK_COMMENTS_EDITOR'))->help(Text::_('COM_JOOMCCK_COMMENTS_EDITOR_DESC')),
                Input::number('comments_height')->label(Text::_('COM_JOOMCCK_COMMENTS_HEIGHT'))->min(60)->max(1000)->default($first['height']),
                Input::menu('comments_language')->label(Text::_('COM_JOOMCCK_COMMENTS_LANGUAGE'))->help(Text::_('COM_JOOMCCK_COMMENTS_LANGUAGE_DESC'))->required()->options([
                    'all'     => Text::_('COM_JOOMCCK_COMMENTS_LANGUAGE_ALL'),
                    'current' => Text::_('COM_JOOMCCK_COMMENTS_LANGUAGE_CURRENT'),
                ])->default($first['language']),
                Input::toggle('comments_feed', (bool) $first['feed'])->label(Text::_('COM_JOOMCCK_COMMENTS_FEED'))->help(Text::_('COM_JOOMCCK_COMMENTS_FEED_DESC'))
            )->showWhen($isOn),
            Block::box(
                Text::_('COM_JOOMCCK_COMMENTS_FILES'),
                Input::level('comments_files_access', 0)->label(Text::_('COM_JOOMCCK_COMMENTS_FILES_ACCESS'))->help(Text::_('COM_JOOMCCK_COMMENTS_FILES_ACCESS_DESC'))->default($first['files_access']),
                Input::text('comments_files_formats')->label(Text::_('COM_JOOMCCK_FILES_FORMATS'))->help(Text::_('COM_JOOMCCK_FILES_FORMATS_DESC'))->max(500)->rule(new EndingsRule())->default($first['files_formats'])->showWhen($hasFiles),
                Input::number('comments_files_size', 2)->label(Text::_('COM_JOOMCCK_FILES_MAX_SIZE'))->help(Text::_('COM_JOOMCCK_FILES_MAX_SIZE_DESC'))->min(0.01)->max(20000)->default($first['files_size'])->showWhen($hasFiles),
                Input::number('comments_files_most')->label(Text::_('COM_JOOMCCK_COMMENTS_FILES_MOST'))->min(1)->max(50)->default($first['files_most'])->showWhen($hasFiles),
                Input::choice('comments_files_show')->multiple()->label(Text::_('COM_JOOMCCK_COMMENTS_FILES_SHOW'))->options([
                    'size'      => Text::_('COM_JOOMCCK_COMMENTS_FILES_SHOW_SIZE'),
                    'downloads' => Text::_('COM_JOOMCCK_COMMENTS_FILES_SHOW_DOWNLOADS'),
                ])->default($first['files_show'])->showWhen($hasFiles)
            )->showWhen($isOn),
        ];
    }

    private function tags(): Block
    {
        $isOn = Condition::isNot('tags_access', 0);

        return Block::box(
            Text::_('COM_JOOMCCK_TAGS'),
            Input::level('tags_access', 0)->label(Text::_('COM_JOOMCCK_TAGS_ACCESS'))->help(Text::_('COM_JOOMCCK_TAGS_ACCESS_DESC'))->default(0),
            Input::level('tags_add_access', 0, -1)->label(Text::_('COM_JOOMCCK_TAGS_ADD'))->help(Text::_('COM_JOOMCCK_TAGS_ADD_DESC'))->default(2)->showWhen($isOn),
            Input::toggle('tags_new', true)->label(Text::_('COM_JOOMCCK_TAGS_NEW'))->help(Text::_('COM_JOOMCCK_TAGS_NEW_DESC'))->showWhen($isOn),
            Input::number('tags_max')->label(Text::_('COM_JOOMCCK_TAGS_MOST'))->help(Text::_('COM_JOOMCCK_ZERO_NO_LIMIT'))->min(0)->max(200)->default(25)->showWhen($isOn),
            Input::menu('tags_size')->label(Text::_('COM_JOOMCCK_TAGS_SIZE'))->help(Text::_('COM_JOOMCCK_TAGS_PAGE_DESC'))->options([
                ''        => Text::_('COM_JOOMCCK_TAGS_SIZE_SAME'),
                'records' => Text::_('COM_JOOMCCK_TAGS_SIZE_RECORDS'),
                'hits'    => Text::_('COM_JOOMCCK_TAGS_SIZE_HITS'),
            ])->default('')->showWhen($isOn),
            Input::menu('tags_number')->label(Text::_('COM_JOOMCCK_TAGS_NUMBER'))->help(Text::_('COM_JOOMCCK_TAGS_PAGE_DESC'))->options([
                ''        => Text::_('JNONE'),
                'records' => Text::_('COM_JOOMCCK_TAGS_NUMBER_RECORDS'),
                'hits'    => Text::_('COM_JOOMCCK_TAGS_NUMBER_HITS'),
                'both'    => Text::_('COM_JOOMCCK_TAGS_NUMBER_BOTH'),
            ])->default('')->showWhen($isOn)
        );
    }

    /** The categories of the Apps that use this type. */
    private function categoriesOf(int $id): array
    {
        $apps    = $this->structure->appsWith($id);
        $options = [];

        foreach ($apps as $appId) {
            $tree = $this->structure->categories($appId);
            $name = \count($apps) > 1 ? $this->structure->app($appId)?->title . ': ' : '';

            foreach ($tree->all() as $categoryId => $category) {
                $options[] = ['value' => $categoryId, 'text' => $name . $category->title, 'level' => $tree->level($categoryId)];
            }
        }

        return $options;
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Settings;

use JoomCoder\Component\Joomcck\Administrator\Form\Block;
use JoomCoder\Component\Joomcck\Administrator\Form\Condition;
use JoomCoder\Component\Joomcck\Administrator\Form\Form;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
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
            ...Block::under('params', [$this->adding(), $this->titles(), $this->details(), $this->categories($id), $this->rating(), $this->tags()])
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

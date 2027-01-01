<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Settings;

use JoomCoder\Component\Joomcck\Administrator\Activity\FollowKind;
use JoomCoder\Component\Joomcck\Administrator\Activity\Happening;
use JoomCoder\Component\Joomcck\Administrator\Activity\MessageRules;
use JoomCoder\Component\Joomcck\Administrator\Activity\Rounds;
use JoomCoder\Component\Joomcck\Administrator\Form\Block;
use JoomCoder\Component\Joomcck\Administrator\Form\Condition;
use JoomCoder\Component\Joomcck\Administrator\Form\Form;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Layout\LayoutRenderer;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Theme\ThemeRegistry;
use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** What the owner of an App can set. */
final class AppSettings
{
    public function __construct(
        private readonly Choices $choices,
        private readonly LayoutRenderer $layouts,
        private readonly ThemeRegistry $themes,
        private readonly Rounds $rounds
    ) {
    }

    public function form(AppDefinition $app): Form
    {
        return new Form(
            Block::box(
                Text::_('COM_JOOMCCK_TAB_GENERAL'),
                Input::text('title')->label(Text::_('JGLOBAL_TITLE'))->required()->max(255)->inLanguages(),
                Input::text('alias')->label(Text::_('JFIELD_ALIAS_LABEL'))->help(Text::_('COM_JOOMCCK_APP_ALIAS_DESC'))->max(191),
                Input::textarea('description', 3)->label(Text::_('JGLOBAL_DESCRIPTION'))->help(Text::_('COM_JOOMCCK_APP_DESCRIPTION_DESC'))->filter('html')->inLanguages(),
                Input::choice('types')->multiple()->label(Text::_('COM_JOOMCCK_CONTENT_TYPES'))->help(Text::_('COM_JOOMCCK_APP_TYPES_DESC'))->options($this->choices->types()),
                Input::level('access')->label(Text::_('JFIELD_ACCESS_LABEL'))->default(1),
                Input::menu('state')->label(Text::_('JSTATUS'))->required()->options($this->choices->states())->default(1)
            ),
            ...Block::under('params', [
                Block::box(
                    Text::_('COM_JOOMCCK_TAB_LIST'),
                    Input::menu('list_layout')->label(Text::_('COM_JOOMCCK_LIST_LAYOUT'))->required()->options($this->choices->styles($app, 'list'))->default('cards'),
                    Input::number('limit')->label(Text::_('COM_JOOMCCK_PER_PAGE'))->min(1)->max(100)->default(12),
                    Input::menu('sort')->label(Text::_('COM_JOOMCCK_DEFAULT_SORT'))->required()->options($this->choices->sorts($app->typeIds))->default('newest'),
                    Input::toggle('featured_first', true)->label(Text::_('COM_JOOMCCK_FEATURED_FIRST')),
                    Input::toggle('show_chosen', true)->label(Text::_('COM_JOOMCCK_SHOW_CHOSEN'))->help(Text::_('COM_JOOMCCK_SHOW_CHOSEN_DESC')),
                    ...$this->languages($app)
                ),
                ...$this->styles($app, 'list', 'list_layout', 'styles'),
                $this->look(),
                $this->categories($app),
                ...$this->styles($app, 'categories', 'category_layout', 'category_styles'),
                Block::box(
                    Text::_('COM_JOOMCCK_RATING'),
                    Input::menu('show_rating')->label(Text::_('COM_JOOMCCK_SHOW_RATING'))->help(Text::_('COM_JOOMCCK_RATING_APP_DESC'))->required()->options($this->choices->places())->default('both')
                ),
                Block::box(
                    Text::_('COM_JOOMCCK_COMMENTS'),
                    Input::menu('show_comments')->label(Text::_('COM_JOOMCCK_SHOW_COMMENTS'))->help(Text::_('COM_JOOMCCK_COMMENTS_APP_DESC'))->required()->options($this->choices->places())->default('both'),
                    Input::toggle('search_comments')->label(Text::_('COM_JOOMCCK_SEARCH_COMMENTS'))->help(Text::_('COM_JOOMCCK_SEARCH_COMMENTS_DESC'))->showWhen(Condition::is('show_comments', 'both', 'record'))
                ),
                Block::box(
                    Text::_('COM_JOOMCCK_TAGS'),
                    Input::menu('show_tags')->label(Text::_('COM_JOOMCCK_SHOW_TAGS'))->help(Text::_('COM_JOOMCCK_TAGS_APP_DESC'))->required()->options($this->choices->places())->default('both')
                ),
                Block::box(
                    Text::_('COM_JOOMCCK_FOLLOWING'),
                    Input::choice('follow')->multiple()->label(Text::_('COM_JOOMCCK_FOLLOW_WHAT'))->options(array_combine(
                        array_column(FollowKind::cases(), 'value'),
                        array_map(static fn (FollowKind $kind) => Text::_('COM_JOOMCCK_FOLLOW_KIND_' . strtoupper($kind->value)), FollowKind::cases())
                    ))->default(FollowKind::FIRST),
                    Input::level('follow_access')->label(Text::_('COM_JOOMCCK_FOLLOW_ACCESS'))->help(Text::_('COM_JOOMCCK_FOLLOW_ACCESS_DESC'))->default(2)->showWhen('follow')
                ),
                $this->messages(),
            ])
        );
    }

    /** @return Input[] Nothing on a website in one language */
    private function languages(AppDefinition $app): array
    {
        return !Multilanguage::isEnabled() && $app->params->get('record_languages', 'all') === 'all' ? [] : [
            Input::menu('record_languages')->label(Text::_('COM_JOOMCCK_LANGUAGE_RECORDS'))->help(Text::_('COM_JOOMCCK_LANGUAGE_RECORDS_DESC'))->required()->options([
                'all' => Text::_('COM_JOOMCCK_LANGUAGE_RECORDS_ALL'),
                'own' => Text::_('COM_JOOMCCK_LANGUAGE_RECORDS_OWN'),
            ])->default('all'),
        ];
    }

    private function messages(): Block
    {
        $about = array_map(
            fn (bool $isComment) => array_map($this->message(...), array_values(array_filter(Happening::cases(), static fn (Happening $what) => $what->isAboutComment() === $isComment))),
            [false, true]
        );

        return Block::box(
            Text::_('COM_JOOMCCK_MESSAGES'),
            ...array_filter([
                Block::text(Text::_('COM_JOOMCCK_MESSAGES_DESC')),
                $this->rounds->areOn() ? null : Block::text(Text::_('COM_JOOMCCK_MESSAGES_NO_TASK')),
                Input::toggle('messages.choice', true)->label(Text::_('COM_JOOMCCK_MESSAGES_CHOICE'))->help(Text::_('COM_JOOMCCK_MESSAGES_CHOICE_DESC')),
                Block::fold(Text::_('COM_JOOMCCK_MESSAGES_RECORDS'), ...$about[0]),
                Block::fold(Text::_('COM_JOOMCCK_COMMENTS'), ...$about[1]),
            ])
        );
    }

    /** Who is told about one thing, with a mail or not, and in which words. */
    private function message(Happening $what): Block
    {
        $at      = 'messages.' . MessageRules::key($what) . '.';
        $readers = MessageRules::readersOf($what);
        $isTold  = Condition::isNot($at . 'to', MessageRules::NOBODY);
        $names   = array_map(static fn (string $who) => Text::_('COM_JOOMCCK_MESSAGES_TO_' . strtoupper(match (true) {
            $who === MessageRules::AUTHOR && $what->isAboutComment() && $what !== Happening::CommentNew => 'writer',
            $who === MessageRules::FOLLOWERS && $what === Happening::RecordNew                         => 'new',
            default                                                                                    => $who,
        })), $readers);

        return Block::row(
            Input::menu($at . 'to')->label($what->title())->required()->options(array_combine($readers, $names))->default($readers[0]),
            Input::text($at . 'text')->label(Text::_('COM_JOOMCCK_MESSAGES_TEXT'))->placeholder(Text::_('COM_JOOMCCK_MESSAGE_' . strtoupper(MessageRules::key($what))))->max(255)->inLanguages()->showWhen($isTold),
            Input::toggle($at . 'mail', MessageRules::isLoud($what))->label(Text::_('COM_JOOMCCK_MESSAGES_MAIL'))->showWhen($isTold)
        )->with('widths', '2-3-1');
    }

    private function look(): Block
    {
        $same = ['' => Text::_('COM_JOOMCCK_LIKE_WEBSITE')];

        return Block::box(
            Text::_('COM_JOOMCCK_TAB_LOOK'),
            Input::menu('theme')->label(Text::_('COM_JOOMCCK_THEME'))->help(Text::_('COM_JOOMCCK_THEME_DESC'))->options($same + $this->themes->titles())->default(''),
            Input::menu('color_mode')->label(Text::_('COM_JOOMCCK_COLOR_MODE'))->help(Text::_('COM_JOOMCCK_COLOR_MODE_DESC'))->options($same + [
                'template' => Text::_('COM_JOOMCCK_COLOR_TEMPLATE'),
                'device'   => Text::_('COM_JOOMCCK_COLOR_DEVICE'),
                'light'    => Text::_('COM_JOOMCCK_COLOR_LIGHT'),
                'dark'     => Text::_('COM_JOOMCCK_COLOR_DARK'),
            ])->default('')
        );
    }

    private function categories(AppDefinition $app): Block
    {
        return Block::box(
            Text::_('COM_JOOMCCK_CATEGORIES'),
            Input::menu('home_records')->label(Text::_('COM_JOOMCCK_HOME_RECORDS'))->help(Text::_('COM_JOOMCCK_HOME_RECORDS_DESC'))->required()->options([
                'all'  => Text::_('COM_JOOMCCK_HOME_ALL'),
                'root' => Text::_('COM_JOOMCCK_HOME_ROOT'),
                'none' => Text::_('COM_JOOMCCK_HOME_NONE'),
            ])->default('all'),
            Input::menu('category_records')->label(Text::_('COM_JOOMCCK_CATEGORY_SHOWS'))->required()->options([
                'below' => Text::_('COM_JOOMCCK_RECORDS_BELOW'),
                'own'   => Text::_('COM_JOOMCCK_RECORDS_OWN'),
            ])->default('below'),
            Input::menu('category_search')->label(Text::_('COM_JOOMCCK_CATEGORY_SEARCH'))->required()->options([
                'category' => Text::_('COM_JOOMCCK_CATEGORY_SEARCH_HERE'),
                'app'      => Text::_('COM_JOOMCCK_CATEGORY_SEARCH_APP'),
            ])->default('category'),
            Input::menu('show_categories')->label(Text::_('COM_JOOMCCK_SHOW_CATEGORIES'))->required()->options($this->choices->places())->default('both'),
            Input::menu('record_address')->label(Text::_('COM_JOOMCCK_RECORD_ADDRESS'))->required()->options([
                'short'    => Text::_('COM_JOOMCCK_RECORD_ADDRESS_SHORT'),
                'category' => Text::_('COM_JOOMCCK_RECORD_ADDRESS_CATEGORY'),
            ])->default('short'),
            Input::menu('category_layout')->label(Text::_('COM_JOOMCCK_INDEX'))->required()
                ->options(['none' => Text::_('COM_JOOMCCK_INDEX_NONE')] + $this->choices->styles($app, 'categories'))->default('index')
        );
    }

    /**
     * The settings of every style of one kind, each shown while that style is chosen.
     *
     * @param string $choice The setting that chooses the style
     * @param string $group  Where their settings are kept
     *
     * @return Block[]
     */
    private function styles(AppDefinition $app, string $kind, string $choice, string $group): array
    {
        $boxes = [];

        foreach ($this->layouts->styles($app, $kind) as $name => $style) {
            if ($style['settings'] !== []) {
                $boxes[] = Block::box($style['label'], ...Block::under($group . '.' . $name, $style['settings']))->showWhen($choice, $name);
            }
        }

        return $boxes;
    }
}

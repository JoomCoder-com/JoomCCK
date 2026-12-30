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
use JoomCoder\Component\Joomcck\Administrator\Structure\Arrangement;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** Where a set of filters is, who gets it, and what happens when somebody chooses something. */
final class FilterSettings
{
    public function __construct(private readonly Choices $choices)
    {
    }

    public function form(Arrangement $set): Form
    {
        $onList = Condition::is('params.place', 'above', 'start', 'end');

        return new Form(
            Block::box(
                Text::_('COM_JOOMCCK_TAB_GENERAL'),
                ...[
                    // The main set is always there, and has its name from us.
                    ...($set->isMain() ? [] : [
                        Input::text('title')->label(Text::_('JGLOBAL_TITLE'))->required()->max(255)->inLanguages(),
                        Input::text('alias')->label(Text::_('JFIELD_ALIAS_LABEL'))->help(Text::_('COM_JOOMCCK_FILTER_ALIAS_DESC'))->max(60),
                    ]),
                    Input::menu('state')->label(Text::_('JSTATUS'))->required()->options($this->choices->states())->default(1),
                ]
            ),
            Block::box(
                Text::_('COM_JOOMCCK_FILTER_WHERE'),
                Input::menu('params.place')->label(Text::_('COM_JOOMCCK_FILTER_PLACE'))->help(Text::_('COM_JOOMCCK_FILTER_PLACE_DESC'))->required()->options([
                    'above' => Text::_('COM_JOOMCCK_FILTER_PLACE_ABOVE'),
                    'start' => Text::_('COM_JOOMCCK_FILTER_PLACE_START'),
                    'end'   => Text::_('COM_JOOMCCK_FILTER_PLACE_END'),
                    'own'   => Text::_('COM_JOOMCCK_FILTER_PLACE_OWN'),
                ])->default('above'),
                Input::menu('params.pages')->label(Text::_('COM_JOOMCCK_FILTER_PAGES'))->options([
                    ''         => Text::_('COM_JOOMCCK_FILTER_PAGES_ALL'),
                    'home'     => Text::_('COM_JOOMCCK_FILTER_PAGES_HOME'),
                    'category' => Text::_('COM_JOOMCCK_FILTER_PAGES_CATEGORY'),
                ])->default('')->showWhen($onList),
                Input::choice('params.groups')->multiple()->look('search')->label(Text::_('COM_JOOMCCK_FILTER_GROUPS'))->help(Text::_('COM_JOOMCCK_FILTER_GROUPS_DESC'))->options($this->choices->groups())
            ),
            Block::box(
                Text::_('COM_JOOMCCK_FILTER_USE'),
                Input::menu('params.apply')->label(Text::_('COM_JOOMCCK_FILTER_APPLY'))->required()->options([
                    'button'   => Text::_('COM_JOOMCCK_FILTER_APPLY_BUTTON'),
                    'live'     => Text::_('COM_JOOMCCK_FILTER_APPLY_LIVE'),
                    'computer' => Text::_('COM_JOOMCCK_FILTER_APPLY_COMPUTER'),
                ])->default('button'),
                Input::toggle('params.sheet', true)->label(Text::_('COM_JOOMCCK_FILTER_SHEET'))->help(Text::_('COM_JOOMCCK_FILTER_SHEET_DESC'))
            )
        );
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

return [
    'label'    => Text::_('COM_JOOMCCK_INDEX_LAYOUT'),
    'settings' => [
        Input::menu('scope')->label(Text::_('COM_JOOMCCK_INDEX_SCOPE'))->required()
            ->options(['below' => Text::_('COM_JOOMCCK_INDEX_SCOPE_BELOW'), 'all' => Text::_('COM_JOOMCCK_INDEX_SCOPE_ALL')])->default('below'),
        Input::menu('columns')->label(Text::_('COM_JOOMCCK_INDEX_COLUMNS'))->required()
            ->options([0 => Text::_('COM_JOOMCCK_COLUMNS_AUTO'), 1 => '1', 2 => '2', 3 => '3', 4 => '4'])->default(0),
        Input::menu('levels')->label(Text::_('COM_JOOMCCK_INDEX_LEVELS'))->required()->options([0 => Text::_('JNONE'), 1 => '1', 2 => '2', 3 => '3'])->default(1),
        Input::number('limit')->label(Text::_('COM_JOOMCCK_INDEX_LIMIT'))->help(Text::_('COM_JOOMCCK_ZERO_ALL'))->min(0)->max(1000)->default(5),
        Input::menu('sort')->label(Text::_('COM_JOOMCCK_INDEX_SORT'))->required()
            ->options(['order' => Text::_('COM_JOOMCCK_INDEX_SORT_ORDER'), 'title' => Text::_('COM_JOOMCCK_INDEX_SORT_TITLE')])->default('order'),
        Input::menu('counts')->label(Text::_('COM_JOOMCCK_INDEX_COUNTS'))->required()->options([
            'none' => Text::_('COM_JOOMCCK_INDEX_COUNTS_NONE'),
            'own'  => Text::_('COM_JOOMCCK_INDEX_COUNTS_OWN'),
            'all'  => Text::_('COM_JOOMCCK_INDEX_COUNTS_ALL'),
        ])->default('all'),
        Input::menu('text')->label(Text::_('JGLOBAL_DESCRIPTION'))->required()->options([
            'none'  => Text::_('JHIDE'),
            'short' => Text::_('COM_JOOMCCK_INDEX_TEXT_SHORT'),
            'full'  => Text::_('COM_JOOMCCK_INDEX_TEXT_FULL'),
        ])->default('short'),
        Input::menu('tag')->label(Text::_('COM_JOOMCCK_INDEX_TAG'))->required()->options(['h2' => 'h2', 'h3' => 'h3', 'h4' => 'h4', 'p' => 'p'])->default('h2'),
        Input::toggle('image', true)->label(Text::_('COM_JOOMCCK_INDEX_IMAGE')),
        Input::toggle('boxes', true)->label(Text::_('COM_JOOMCCK_INDEX_BOXES')),
        Input::toggle('empty', true)->label(Text::_('COM_JOOMCCK_INDEX_EMPTY')),
        Input::toggle('title')->label(Text::_('COM_JOOMCCK_INDEX_TITLE')),
    ],
];

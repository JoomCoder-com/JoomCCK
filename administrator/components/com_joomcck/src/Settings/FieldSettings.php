<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Settings;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldType;
use JoomCoder\Component\Joomcck\Administrator\Form\Block;
use JoomCoder\Component\Joomcck\Administrator\Form\Form;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** What the owner of a field can set: the same for every field, and what its type adds. */
final class FieldSettings
{
    public function __construct(private readonly Choices $choices)
    {
    }

    public function form(FieldType $type): Form
    {
        $parts = array_values($type->settings());
        $loose = array_filter($parts, static fn (Block|Input $part) => $part instanceof Input);

        return new Form(...[
            Block::box(
                Text::_('COM_JOOMCCK_TAB_GENERAL'),
                Input::text('label')->label(Text::_('COM_JOOMCCK_FIELD_LABEL'))->required()->max(255)->inLanguages(),
                Input::text('name')->label(Text::_('COM_JOOMCCK_FIELD_NAME'))->help(Text::_('COM_JOOMCCK_FIELD_NAME_DESC'))->max(64),
                Input::textarea('description', 2)->label(Text::_('COM_JOOMCCK_FIELD_HELP'))->inLanguages(),
                Input::toggle('required')->label(Text::_('COM_JOOMCCK_REQUIRED')),
                Input::menu('state')->label(Text::_('JSTATUS'))->required()->options($this->choices->states())->default(1)
            ),
            ...Block::under('params', [
                ...($loose === [] ? [] : [Block::box(Text::_('COM_JOOMCCK_TAB_SETTINGS'), ...$loose)]),
                ...array_diff_key($parts, $loose),
            ]),
            Block::box(
                Text::_('COM_JOOMCCK_TAB_DISPLAY'),
                Input::toggle('show_list', true)->label(Text::_('COM_JOOMCCK_SHOW_LIST')),
                Input::toggle('show_record', true)->label(Text::_('COM_JOOMCCK_SHOW_RECORD')),
                Input::toggle('searchable')->label(Text::_('COM_JOOMCCK_SEARCHABLE')),
                Input::toggle('filterable')->label(Text::_('COM_JOOMCCK_FILTERABLE')),
                Input::toggle('sortable')->label(Text::_('COM_JOOMCCK_SORTABLE'))
            ),
            Block::box(
                Text::_('COM_JOOMCCK_TAB_ACCESS'),
                Input::level('access_view', 0)->label(Text::_('COM_JOOMCCK_ACCESS_VIEW'))->help(Text::_('COM_JOOMCCK_ACCESS_VIEW_DESC'))->default(1),
                Input::level('access_submit', 0)->label(Text::_('COM_JOOMCCK_ACCESS_SUBMIT'))->default(1),
                Input::level('access_edit', 0)->label(Text::_('COM_JOOMCCK_ACCESS_EDIT'))->default(1)
            ),
        ]);
    }
}

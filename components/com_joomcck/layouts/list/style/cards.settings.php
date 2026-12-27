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
    'label'    => Text::_('COM_JOOMCCK_LAYOUT_CARDS'),
    'settings' => [
        Input::menu('columns')->label(Text::_('COM_JOOMCCK_COLUMNS'))->required()
            ->options([0 => Text::_('COM_JOOMCCK_COLUMNS_AUTO'), 1 => '1', 2 => '2', 3 => '3', 4 => '4'])->default(0),
        Input::toggle('cover', true)->label(Text::_('COM_JOOMCCK_COVER'))->help(Text::_('COM_JOOMCCK_COVER_DESC')),
    ],
];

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
    'label'    => Text::_('COM_JOOMCCK_LAYOUT_ROWS'),
    'settings' => [
        Input::toggle('cover', true)->label(Text::_('COM_JOOMCCK_COVER'))->help(Text::_('COM_JOOMCCK_COVER_DESC')),
    ],
];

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
    'label'    => Text::_('PLG_JOOMCCKAPPS_EVENTS_STYLE_AGENDA'),
    'settings' => [
        Input::toggle('months', true)->label(Text::_('PLG_JOOMCCKAPPS_EVENTS_MONTHS')),
        Input::text('date_field')->label(Text::_('PLG_JOOMCCKAPPS_EVENTS_DATE_FIELD'))->help(Text::_('PLG_JOOMCCKAPPS_EVENTS_DATE_FIELD_DESC'))->max(64)->default('day'),
    ],
];

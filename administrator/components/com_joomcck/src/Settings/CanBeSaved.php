<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Settings;

use JoomCoder\Component\Joomcck\Administrator\Form\Answers;
use JoomCoder\Component\Joomcck\Administrator\Form\FormFrame;
use JoomCoder\Component\Joomcck\Administrator\Form\Rule;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** Own buttons of a form: one of them has to save it, also a new record. */
final class CanBeSaved implements Rule
{
    public function check(mixed $value, Answers $answers): ?string
    {
        return array_intersect(array_column((array) $value, 'does'), FormFrame::SAVING) === [] ? Text::_('COM_JOOMCCK_FORM_BUTTONS_SAVE') : null;
    }

    public function forBrowser(): ?array
    {
        return null;
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Field;

use Joomla\CMS\Form\FormField;

\defined('_JEXEC') or die;

/** A date, or a date and time, entered with the browser's own picker. */
class NativedateField extends FormField
{
    protected $type = 'Nativedate';

    protected function getInput()
    {
        $time = (string) ($this->element['showtime'] ?? '') === 'true';
        $text = static fn ($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

        return '<input type="' . ($time ? 'datetime-local' : 'date') . '" class="form-control"'
            . ' id="' . $text($this->id) . '" name="' . $text($this->name) . '" value="' . $text($this->value) . '"'
            . ($this->description ? ' aria-describedby="' . $text($this->id) . '-desc"' : '')
            . ($this->required ? ' required' : '') . '>';
    }
}

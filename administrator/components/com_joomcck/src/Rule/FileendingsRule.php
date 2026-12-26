<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Rule;

use JoomCoder\Component\Joomcck\Administrator\Files\FileTypes;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormRule;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** Says which file endings can't be allowed, instead of leaving them out without a word. */
class FileendingsRule extends FormRule
{
    public function test(\SimpleXMLElement $element, $value, $group = null, ?Registry $input = null, ?Form $form = null)
    {
        $written = array_map(
            static fn (string $ext) => ltrim($ext, '.*'),
            preg_split('/[\s,;|]+/', strtolower((string) $value), -1, PREG_SPLIT_NO_EMPTY)
        );
        $refused = array_diff($written, FileTypes::endings((string) $value));

        if ($refused === []) {
            return true;
        }

        return new \UnexpectedValueException(Text::sprintf('COM_JOOMCCK_FILES_FORMATS_REFUSED', implode(', ', $refused)));
    }
}

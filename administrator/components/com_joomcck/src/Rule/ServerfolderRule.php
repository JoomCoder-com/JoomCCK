<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Rule;

use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormRule;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** A folder on the server that exists and can be written to; empty for the usual one. */
class ServerfolderRule extends FormRule
{
    public function test(\SimpleXMLElement $element, $value, $group = null, ?Registry $input = null, ?Form $form = null)
    {
        $folder = trim((string) $value);

        // Only a full path: anything else depends on where a script is started.
        if ($folder === '' || (preg_match('#^(/|[a-z]:[\\\\/])#i', $folder) && @is_dir($folder) && is_writable($folder))) {
            return true;
        }

        return new \UnexpectedValueException(Text::sprintf('COM_JOOMCCK_CONFIG_FOLDER_WRONG', $folder));
    }
}

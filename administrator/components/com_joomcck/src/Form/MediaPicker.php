<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Form;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormFactoryInterface;

\defined('_JEXEC') or die;

/** Joomla's media manager. Its button and window only come with a field of Joomla. */
final class MediaPicker
{
    /** @param mixed $value The answer of the input: an address, or an address with a text */
    public static function html(Input $input, mixed $value = ''): string
    {
        $id  = $input->id();
        $xml = new \SimpleXMLElement('<form><field type="media" preview="true"/></form>');

        $xml->field['name']      = $id;
        $xml->field['directory'] = (string) $input->prop('folder', '');

        $form = Factory::getContainer()->get(FormFactoryInterface::class)->createForm('com_joomcck.' . $id);
        $form->load($xml);
        $form->setValue($id, null, (string) (\is_array($value) ? $value['imagefile'] ?? '' : $value));

        return $form->getInput($id);
    }
}

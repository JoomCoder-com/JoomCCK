<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Field;

use JoomCoder\Component\Joomcck\Administrator\Record\TagStore;
use JoomCoder\Component\Joomcck\Site\Helper\Ui;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** Choose the tags of a record. Its look is the layout "form.tags". */
class TagsField extends FormField
{
    protected $type = 'Tags';

    /** @return string[] */
    public function filter($value, $group = null, ?Registry $input = null)
    {
        return array_values(TagStore::titles(\is_object($value) ? get_object_vars($value) : $value));
    }

    protected function getInput()
    {
        $component = Factory::getApplication()->bootComponent('com_joomcck');
        $user      = Factory::getApplication()->getIdentity();
        $app       = $component->structure()->app((int) $this->getAttribute('app_id'));
        $type      = $component->structure()->type((int) $this->getAttribute('type_id'));
        $recordId  = (int) $this->getAttribute('record_id');
        $record    = $recordId > 0 ? $component->finder()->find($recordId, $user) : null;

        return (new Ui($component, $app, $user))->tagInput($this->id, $this->name, array_values(TagStore::titles($this->value)), $type, $record);
    }
}

<?php
/**
 * Joomcck by joomcoder
 * a component for Joomla! 1.7 - 2.5 CMS (http://www.joomla.org)
 * Author Website: https://www.joomcoder.com/
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

defined('_JEXEC') or die;

jimport('joomla.html.html');
jimport('joomla.form.formfield');

class JFormFieldFlowupload extends \Joomla\CMS\Form\FormField
{
	public $type = 'flowupload';

	public function getInput($params = array())
	{
        $app = \Joomla\CMS\Factory::getApplication();
        $record_id = $app->input->getInt('id');

        // In the comment dialog "id" is the comment (0 for a reply), not the record.
        if ($app->input->getCmd('view') == 'comment')
        {
            $comment   = \Joomla\CMS\Table\Table::getInstance('Cobcomments', 'JoomcckTable');
            $record_id = $record_id && $comment->load($record_id) ? (int) $comment->record_id : $app->input->getInt('record_id');
        }

        $record = ItemsStore::getRecord($record_id);
        $type = ItemsStore::getType($record->type_id);

        $field = new stdClass();
        $field->id = $record_id;
        $field->params = new \Joomla\Registry\Registry([
            "params" => [
                "file_formats" => $type->params->get('comments.comments_allowed_formats'),
                "max_size" => $type->params->get('comments.comments_attachment_max')
            ]
        ]);
        $field->iscomment = true;

		$html = \Joomla\CMS\HTML\HTMLHelper::_('mrelements.flow', $this->name, $this->_getDefault(), $params, $field);
		return $html;

	}

	private function _getDefault()
	{
		if(!$this->value || !isset($this->value[0]))
		{
			return array();
		}

		if (is_string($this->value[0]))
		{
			$files = \Joomla\CMS\Table\Table::getInstance('Files', 'JoomcckTable');
			return $files->getFiles($this->value, 'filename');
		}

		if (is_object($this->value[0]))
		{
			foreach ($this->value as $key => $value)
			{
				$def[$key] = \Joomla\Utilities\ArrayHelper::fromObject($value);
			}

			return $def;
		}

		return array();
	}
}

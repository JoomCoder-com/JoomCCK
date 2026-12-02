<?php
/**
 * Joomcck by joomcoder
 * a component for Joomla! 1.7 - 2.5 CMS (http://www.joomla.org)
 * Author Website: https://www.joomcoder.com/
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

use Joomla\CMS\MVC\View\GenericDataException;

defined('_JEXEC') or die();
jimport('mint.mvc.controller.admin');
class JoomcckControllerField extends MControllerAdmin
{
	public function __construct($config = array())
	{
		parent::__construct($config);
		
		if(!$this->input)
		{
			$this->input = \Joomla\CMS\Factory::getApplication()->input;
		}
	}

	public function call()
	{
		$func  = $this->input->get('func');
		$field_id = $this->input->getInt('field_id');
		$record_id = $this->input->getInt('record_id');

		if(!$field_id)
		{

			throw new GenericDataException(\Joomla\CMS\Language\Text::_('CERRNOFILEID'), 500);

			return;
		}

		\Joomla\CMS\Table\Table::addIncludePath(JPATH_COMPONENT_ADMINISTRATOR . 'tables/field.php');
		$field_table = \Joomla\CMS\Table\Table::getInstance('Field', 'JoomcckTable');
		$field_table->load($field_id);

		if(!$field_table->id)
		{
			throw new GenericDataException(\Joomla\CMS\Language\Text::_('CERRNOFILEID'), 500);

			return;
		}


		$field_path =  JPATH_ROOT . '/components/com_joomcck/fields' . DIRECTORY_SEPARATOR . $field_table->field_type . DIRECTORY_SEPARATOR . $field_table->field_type . '.php';
		if(!is_file($field_path))
		{
			throw new GenericDataException(\Joomla\CMS\Language\Text::_('CERRNOFILEHDD'), 500);

			return;
		}

		if(!$func)
		{
			throw new GenericDataException(\Joomla\CMS\Language\Text::_('AJAX_NOFUNCNAME'), 500);
			return;
		}

		require_once  $field_path;


		$default = array();
		$record = NULL;
		if($record_id)
		{
			$record_model = MModelBase::getInstance('Record', 'JoomcckModel');
			$record = $record_model->getItem($record_id);
			if(!MECAccess::allowFieldCall($record, $field_table))
			{
				throw new GenericDataException(\Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR'), 403);
			}
			$values = json_decode($record->fields, TRUE);
			$default = @$values[$field_id];
		}

		$classname = 'JFormFieldC' . ucfirst($field_table->field_type);
		if(!class_exists($classname))
		{
			throw new GenericDataException(\Joomla\CMS\Language\Text::_('CCLASSNOTFOUND'), 500);
			return ;
		}

		$fieldclass = new $classname($field_table, $default);

		if(!method_exists($fieldclass, $func))
		{
			throw new GenericDataException(\Joomla\CMS\Language\Text::_('AJAX_METHODNOTFOUND'), 500);
			return ;
		}

		// GHSA-whf2-8p4w-v6xv: the field class decides whether $func may be reached
		// through this public dispatcher (blocks record-pipeline hooks by default).
		if(!$fieldclass->isDispatchable($func))
		{
			throw new GenericDataException(\Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR'), 403);
		}

		$result = $fieldclass->$func($_POST, $record, $this, (count($_POST) ? null : $_GET) );

		if($fieldclass->getErrors())
		{
			throw new GenericDataException($fieldclass->getError(), 500);

			return;
		}
	}
}
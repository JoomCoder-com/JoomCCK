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
		$func = $this->input->get('func');

		// Shared gate: field published, method public & allow-listed for the
		// 'call' dispatcher, and record/field access. GHSA-3q68-fh9w-c9m9.
		try
		{
			$gate = FieldDispatch::resolve(
				$this->input->getInt('field_id'),
				$func,
				$this->input->getInt('record_id'),
				'call'
			);
		}
		catch (\Throwable $e)
		{
			$code = $e->getCode() ?: 500;

			throw new GenericDataException($e->getMessage(), $code);
		}

		$fieldclass = $gate['fieldclass'];
		$record     = $gate['record'];

		$result = $fieldclass->$func($_POST, $record, $this, (count($_POST) ? null : $_GET) );

		if($fieldclass->getErrors())
		{
			throw new GenericDataException($fieldclass->getError(), 500);

			return;
		}
	}
}
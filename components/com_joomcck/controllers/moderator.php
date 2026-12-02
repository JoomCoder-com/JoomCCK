<?php
/**
 * Joomcck by joomcoder
 * a component for Joomla! 1.7 - 2.5 CMS (http://www.joomla.org)
 * Author Website: https://www.joomcoder.com/
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

defined('_JEXEC') or die();
jimport('mint.mvc.controller.form');

class JoomcckControllerModerator extends MControllerForm
{

	public function __construct($config = array())
	{
		parent::__construct($config);

		if(!$this->input)
		{
			$this->input = \Joomla\CMS\Factory::getApplication()->input;
		}
	}

	public function save($key = NULL, $urlVar = NULL)
	{
		// An existing moderator row stays in its section.
		$id = $this->input->getInt('id');
		if($id)
		{
			$stored = $this->_loadStored($id);
			if($stored)
			{
				$form = $this->input->post->get('jform', array(), 'array');
				$form['section_id'] = $stored->section_id;
				$this->input->post->set('jform', $form);
				$this->input->set('jform', $form);
			}
		}

		return parent::save($key, $urlVar);
	}

	/**
	 * Same rule as the moderators screens (views/moderator(s)): the component's main moderator,
	 * a JoomCCK admin, or a moderator of that section who may manage moderators.
	 */
	private function _canManage($section_id)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		if(!$user->get('id') || !$section_id)
		{
			return FALSE;
		}

		return MECAccess::isAdmin() || $user->authorise('core.manage', 'com_joomcck')
			|| MECAccess::isModerator($user->get('id'), $section_id);
	}

	private function _loadStored($id)
	{
		$table = \Joomla\CMS\Table\Table::getInstance('Moderators', 'JoomcckTable');

		return ($id && $table->load($id)) ? $table : NULL;
	}

	protected function allowAdd($data = array())
	{
		$form = $this->input->post->get('jform', array(), 'array');

		return $this->_canManage((int) ($data['section_id'] ?? $form['section_id'] ?? $this->input->getInt('section_id')));
	}

	protected function allowEdit($data = array(), $key = 'id')
	{
		$stored = $this->_loadStored((int) ($data[$key] ?? 0));

		return $stored ? $this->_canManage((int) $stored->section_id) : FALSE;
	}

	protected function getRedirectToItemAppend($recordId = NULL, $urlVar = 'id')
	{

		$tmpl = $this->input->getCmd('tmpl');
		$secton_id = $this->input->getCmd('section_id');
		$itemId = $this->input->getInt('Itemid');
		$return = $this->getReturnPage();

		$append = '';

		if($tmpl)
		{
			$append .= '&tmpl=' . $tmpl;
		}

		if($secton_id)
		{
			$append .= '&section_id=' . $secton_id;
		}

		if($recordId)
		{
			$append .= '&' . $urlVar . '=' . $recordId;
		}

		if($itemId)
		{
			$append .= '&Itemid=' . $itemId;
		}

		if($return)
		{
			$append .= '&return=' . base64_encode($return);
		}

		return $append;
	}

	protected function getRedirectToListAppend($recordId = NULL, $urlVar = 'id')
	{

		$tmpl = $this->input->getCmd('tmpl');
		$secton_id = $this->input->getCmd('section_id');
		$itemId = $this->input->getInt('Itemid');

		$append = '';

		if($tmpl)
		{
			$append .= '&tmpl=' . $tmpl;
		}

		if($secton_id)
		{
			$append .= '&section_id=' . $secton_id;
		}

		if($itemId)
		{
			$append .= '&Itemid=' . $itemId;
		}

		return $append;
	}

	protected function getReturnPage()
	{
		$return = $this->input->getBase64('return');

		if(!empty($return) || \Joomla\CMS\Uri\Uri::isInternal(JoomcckFilter::base64($return)))
		{
			return JoomcckFilter::base64($return);
		}

		return FALSE;
	}

	protected function postSaveHook(MModelBase $model, $validData = array())
	{

		$return =  trim(\Joomla\CMS\Factory::getApplication()->input->getString('return'));
		if($this->input->getCmd('task') == 'save' && $return)
		{
			$return = Url::get_back('return');
			if(!\Joomla\CMS\Uri\Uri::isInternal($return))
			{
				$return = '';
			}

			if($return)
			{
				$this->setRedirect($return);
				return TRUE;
			}
		}
	}
}
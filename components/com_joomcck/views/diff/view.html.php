<?php
/**
 * Joomcck by joomcoder
 * a component for Joomla! 1.7 - 2.5 CMS (http://www.joomla.org)
 * Author Website: https://www.joomcoder.com/
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */
defined('_JEXEC') or die();

class JoomcckViewDiff extends MViewBase
{

	function display($tpl = null)
	{
		$doc = \Joomla\CMS\Factory::getDocument();
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
		$app = \Joomla\CMS\Factory::getApplication();
		$this->input = $app->input;

		$model = MModelBase::getInstance('Auditversion', 'JoomcckModel');
		$this->state = $this->get('State');
		
		$version = $app->input->getInt('version', false);
		if(!$version)
		{	
			\Joomla\CMS\Factory::getApplication()->enqueueMessage(\Joomla\CMS\Language\Text::_('NOVERSIONID'),'warning');
			return;
		}
		
		$record_id = $app->input->getInt('record_id', false);
		if(!$record_id)
		{
			\Joomla\CMS\Factory::getApplication()->enqueueMessage(\Joomla\CMS\Language\Text::_('NORECORDID'),'warning');
			return;
		}
		
		// Check before loading the version, so a refusal does not tell which versions exist.
		$this->record  = ItemsStore::getRecord($record_id);
		$this->section = ItemsStore::getSection($this->record->section_id);
		$record_type   = ItemsStore::getType($this->record->type_id);

		if(!MECAccess::allowRecordView($this->record, $record_type, $this->section)
			|| !(MECAccess::allowCompare($this->record, $record_type, $this->section)
				|| MECAccess::allowRollback($this->record, $record_type, $this->section)
				|| MECAccess::allowAuditLog($this->section)))
		{
			\Joomla\CMS\Factory::getApplication()->setHeader('status', 403, TRUE);
			\Joomla\CMS\Factory::getApplication()->enqueueMessage(\Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR'), 'warning');

			return;
		}

		$item = $model->getItem($version, $record_id);
		
		if(!$item)
		{
			return false;
		}
		$this->item = $item;

		$this->current_fields = json_decode($this->record->fields, true);
		$this->version_fields = json_decode($item->record->fields, true);
		$vers = MModelBase::getInstance('Auditversions', 'JoomcckModel');
		$vers->record = $this->record;
		$this->versions = $vers->getItems();

		foreach ($this->versions as $key => $vals) {
			if($vals->version == $this->record->version || $vals->version == $version)
			{
				unset($this->versions[$key]);
			}
		}

		$current_field_keys = array_keys((array)$this->current_fields);
		$version_field_keys = array_keys((array)$this->version_fields);
		
		$this->all_field_keys = array_unique(array_merge($current_field_keys, $version_field_keys));
		
		$field_model = MModelBase::getInstance('Fields', 'JoomcckModel');
		$this->fields = $field_model->getFormFields($this->record->type_id, $this->record->id);
		
		$this->_prepareDocument();
		
		parent::display($tpl);
		
	}
	
	private function _prepareDocument()
	{
		\Joomla\CMS\HTML\HTMLHelper::_('bootstrap.tooltip');
		$app = \Joomla\CMS\Factory::getApplication();
		$doc = \Joomla\CMS\Factory::getDocument();
		$menus = $app->getMenu();
		$menu = $menus->getActive();
		$this->appParams = $app->getParams();
		$pathway = $app->getPathway();
	
		$title = null;
		$path = array();
		
		if($menu)
		{
			$title = $menu->getParams()->get('page_title', $menu->title);
			$this->appParams->def('page_heading', $title);
		}
		
		if($this->record->title)
		{
			$title = \Joomla\CMS\Language\Text::_('CAUDITVERSIONSCOMPARE').' : '.$this->record->title.' v. '.$this->record->version.' '.\Joomla\CMS\Language\Text::_('and').' v.'.$this->item->version;
		}
		$path = array(array('title' => $title, 'link' => ''));
		$path[] = array('title' => $this->section->name, 'link' => \Joomla\CMS\Router\Route::_(Url::records($this->section)));
	
		if(empty($title))
		{
			$title = $app->getCfg('sitename');
		}
		elseif($app->getCfg('sitename_pagetitles', 0) == 1)
		{
			$title = \Joomla\CMS\Language\Text::sprintf('JPAGETITLE', $app->getCfg('sitename'), $title);
		}
		elseif($app->getCfg('sitename_pagetitles', 0) == 2)
		{
			$title = \Joomla\CMS\Language\Text::sprintf('JPAGETITLE', $title, $app->getCfg('sitename'));
		}
	
		$doc->setTitle($title);
	
		$path = array_reverse($path);
	
		foreach($path as $item)
		{
			$pathway->addItem($item['title'], $item['link']);
		}
	}
}
?>
<?php
/**
 * Joomcck by joomcoder
 * a component for Joomla! 1.7 - 2.5 CMS (http://www.joomla.org)
 * Author Website: https://www.joomcoder.com/
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

defined( '_JEXEC' ) or die( 'Restricted access');

jimport('joomla.table.table');
jimport('legacy.access.rules');


class  JoomcckTableFiles extends \Joomla\CMS\Table\Table
{

	public function __construct( &$_db ) {
		parent::__construct('#__js_res_files', 'id', $_db);
	}

	public function check()
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
		$this->user_id = $user->get('id');

		$this->ctime = \Joomla\CMS\Factory::getDate()->toSql();
		$this->ip = $_SERVER['REMOTE_ADDR'];

		return true;
	}

	public function getFiles($ids, $key = 'id')
	{
		$query	= $this->_db->getQuery(true);

		$key = in_array($key, array('id', 'filename'), TRUE) ? $key : 'id';
		$ids = (array) $ids;
		if(!$ids)
		{
			return array();
		}
		$in = implode(', ', array_map(array($this->_db, 'quote'), array_map('strval', $ids)));
		$query->select('*');
		$query->from('#__js_res_files');
		$query->where($this->_db->quoteName($key) . " IN ({$in})");
		
		$this->_db->setQuery($query);

		return $this->_db->loadObjectList();
	}
	public function prepareSave($files)
	{

		if(!$files) return;

		settype($files, 'array');
		$files = array_filter($files, 'is_scalar');
		if(!$files)
		{
			return;
		}

		$this->_db->setQuery("SELECT `id`, `filename`, `realname`, `ext`, `size`, `title`, `description`, `width`, `height`, `fullpath`, `params`, `default`
			FROM `#__js_res_files`
			WHERE filename IN(" . implode(',', array_map(array($this->_db, 'quote'), array_map('strval', $files))) . ")");

		return json_encode($this->_db->loadAssocList());
	}
	public function markDeleted($filenameOrId, $userId = null)
	{
		$key = is_numeric($filenameOrId) ? 'id' : 'filename';

		if (!$this->load(array($key => $filenameOrId))) {
			return false;
		}

		if ($userId === null) {
			$userId = (int) \Joomla\CMS\Factory::getApplication()->getIdentity()->id;
		}

		$this->saved      = 2;
		$this->deleted_at = \Joomla\CMS\Factory::getDate()->toSql();
		$this->deleted_by = (int) $userId;

		return $this->store();
	}

	public function markSaved($files, $record, $field_id = 0)
	{

		// no need to continue if no files ids
		if(!$files) return;

		// record id
		$record_id = (int) $record['id'];

		foreach ($files as $file) {

			// A file that belongs to another record or field stays there.
			$query = $this->_db->getQuery(true)
				->update($this->_db->quoteName('#__js_res_files'))
				->set($this->_db->quoteName('saved') . ' = 1')
				->set($this->_db->quoteName('record_id') . ' = ' . $record_id)
				->set($this->_db->quoteName('field_id') . ' = ' . (int) $field_id)
				->where($this->_db->quoteName('filename') . ' = ' . $this->_db->quote((string) $file))
				->where('COALESCE(' . $this->_db->quoteName('record_id') . ', 0) IN (0, ' . $record_id . ')')
				->where('COALESCE(' . $this->_db->quoteName('field_id') . ', 0) IN (0, ' . ((int) $field_id ?: $record_id) . ')');

			$this->_db->setQuery($query)->execute();

		}

	}

}
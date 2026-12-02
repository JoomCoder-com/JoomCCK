<?php
/**
 * Joomcck by joomcoder
 * a component for Joomla! 1.7 - 2.5 CMS (http://www.joomla.org)
 * Author Website: https://www.joomcoder.com/
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

use Joomla\CMS\Factory;

defined('_JEXEC') or die();

class JoomcckControllerUsercategory extends MControllerForm
{

	public function __construct($config = array())
	{
		parent::__construct($config);
		
		if(!$this->input)
		{
			$this->input = \Joomla\CMS\Factory::getApplication()->input;
		}
		$this->view_list = 'categories';
		$this->view_item = 'category';
	}

	public function add()
	{


		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
		$db = \Joomla\CMS\Factory::getDbo();
		$sql = "SELECT count(id) FROM #__js_res_category_user WHERE user_id=" . $user->get('id') . ' AND section_id =' . $this->input->getInt('section_id');
		$db->setQuery($sql);
		$result = $db->loadResult();

		$section = ItemsStore::getSection($this->input->getInt('section_id'));

		if($result >= $section->params->get('personalize.pcat_limit') && $section->params->get('personalize.pcat_limit'))
		{

			Factory::getApplication()->enqueueMessage(\Joomla\CMS\Language\Text::_('CMSG_YOU_REACHMAX') . ' ' . $section->params->get('personalize.pcat_limit'),'warning');
			$this->setRedirect(\Joomla\CMS\Router\Route::_('index.php?option=com_joomcck&view=categories&section_id' . $this->input->getInt('section_id')));
			return;
		}
		parent::add();
	}

	private function _loadStored($id)
	{
		$table = \Joomla\CMS\Table\Table::getInstance('Usercategory', 'JoomcckTable');

		return ($id && $table->load($id)) ? $table : NULL;
	}

	/**
	 * A logged-in user may create personal categories in a section that allows them, up to the
	 * section's limit (the same limit add() shows).
	 */
	protected function allowAdd($data = array())
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
		$form = $this->input->post->get('jform', array(), 'array');
		$section_id = (int) ($data['section_id'] ?? $form['section_id'] ?? $this->input->getInt('section_id'));
		$section = ItemsStore::getSection($section_id);

		if(!$user->get('id') || empty($section->id) || !$section->params->get('personalize.personalize'))
		{
			return FALSE;
		}

		if(!in_array($section->params->get('personalize.pcat_submit'), $user->getAuthorisedViewLevels()))
		{
			return FALSE;
		}

		$limit = (int) $section->params->get('personalize.pcat_limit');
		if($limit)
		{
			$db = \Joomla\CMS\Factory::getDbo();
			$db->setQuery('SELECT COUNT(id) FROM #__js_res_category_user WHERE user_id = ' . (int) $user->get('id') . ' AND section_id = ' . (int) $section->id);
			if((int) $db->loadResult() >= $limit)
			{
				return FALSE;
			}
		}

		return TRUE;
	}

	/**
	 * Only the owner edits a personal category (the table makes the saving user its owner).
	 */
	protected function allowEdit($data = array(), $key = 'id')
	{
		$user   = \Joomla\CMS\Factory::getApplication()->getIdentity();
		$stored = $this->_loadStored((int) ($data[$key] ?? 0));

		return $stored && $user->get('id') && $stored->user_id == $user->get('id');
	}

	protected function getRedirectToItemAppend($recordId = null, $urlVar = 'id')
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

	protected function getRedirectToListAppend($recordId = null, $urlVar = 'id')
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

		if(! empty($return) || \Joomla\CMS\Uri\Uri::isInternal(JoomcckFilter::base64($return)))
		{
			return JoomcckFilter::base64($return);
		}

		return false;
	}
	
	public function save($key = null, $urlVar = null)
	{
		$form = $this->input->get('jform', array(), 'array');
		
		$form['description'] = \Joomla\CMS\Filter\InputFilter::getInstance()->clean($form['description']);

		// An existing personal category stays in its section.
		$stored = $this->_loadStored($this->input->getInt('id'));
		if($stored)
		{
			$form['section_id'] = $stored->section_id;
		}

		$this->input->post->set('jform', $form);
		
		parent::save($key, $urlVar);
	}

	public function postSaveHook(MModelBase $model, $validData = array())
	{
		$app = \Joomla\CMS\Factory::getApplication();
		$files = $app->input->files->get('jform', [], 'array');

		if(!empty($files['icon']['name']))
		{
			$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
			if (!$user->get('id')) {
				return;
			}

			$id = (int)$model->getState($this->context . '.id');
			$path = JPATH_ROOT . '/images/usercategories' . DIRECTORY_SEPARATOR . $user->get('id') . DIRECTORY_SEPARATOR;
			$ext = strtolower(pathinfo($files['icon']['name'], PATHINFO_EXTENSION));

			// Whitelist allowed image extensions
			$allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'svg'];
			if (!in_array($ext, $allowedExts)) {
				$app->enqueueMessage(\Joomla\CMS\Language\Text::_('JERROR_ILLEGAL_FILE_EXTENSION'), 'warning');
				return;
			}

			// Verify MIME type matches an image
			if (function_exists('finfo_open')) {
				$finfo = finfo_open(FILEINFO_MIME_TYPE);
				$mimeType = finfo_file($finfo, $files['icon']['tmp_name']);
				finfo_close($finfo);
				$allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/bmp', 'image/webp', 'image/svg+xml'];
				if (!in_array($mimeType, $allowedMimes)) {
					$app->enqueueMessage(\Joomla\CMS\Language\Text::_('JERROR_ILLEGAL_FILE_EXTENSION'), 'warning');
					return;
				}
			}

			if(!is_dir($path))
			{
				\Joomla\Filesystem\Folder::create($path, 0755);
				\Joomla\Filesystem\File::write($path . DIRECTORY_SEPARATOR . 'index.html', '<html><body></body></html>');
			}

			if(\Joomla\Filesystem\File::upload($files['icon']['tmp_name'], $path . $id . '.' . $ext))
			{
				$db = \Joomla\CMS\Factory::getDbo();
				$query = $db->getQuery(true)
					->update($db->quoteName('#__js_res_category_user'))
					->set($db->quoteName('icon') . ' = ' . $db->quote($id . '.' . $ext))
					->where($db->quoteName('id') . ' = ' . (int)$id);
				$db->setQuery($query);
				$db->execute();
			}
		}

		// Go back to the return page only when there is one: without it Url::get_back() gives
		// the site root and the user lost the categories list after every save.
		if($this->getTask() == 'save' && $this->input->getString('return'))
		{
			$return = Url::get_back('return');
			if(! \Joomla\CMS\Uri\Uri::isInternal($return))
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
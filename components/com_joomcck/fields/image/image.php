<?php
/**
 * Joomcck by joomcoder
 * a component for Joomla! 1.7 - 2.5 CMS (http://www.joomla.org)
 * Author Website: https://www.joomcoder.com/
 *
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license   GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;

defined('_JEXEC') or die();
require_once JPATH_ROOT . '/components/com_joomcck/library/php/fields/joomcckfield.php';

class JFormFieldCImage extends CFormField
{

	/**
	 * Methods the public field dispatchers may call on this field (see
	 * CFormField::dispatchWhitelist(); everything else is denied).
	 */
	protected function dispatchWhitelist()
	{
		return array_merge_recursive(parent::dispatchWhitelist(), array(
			'ajax' => array('deleteImage')
		));
	}

	public static $loaded = FALSE;
	public $directory;
	public $script_loaded;

	/** Image taken over from the source record by onCopy(). */
	private $copied = array();

	public function __construct($field, $default)
	{
		parent::__construct($field, $default);

		// register layouts folder
		$this->layoutFolder = __DIR__ . '/layouts';

	}

	public function getInput()
	{


		\Joomla\CMS\Factory::getDocument()->addScript(\Joomla\CMS\Uri\Uri::root(TRUE) . '/components/com_joomcck/fields/image/assets/input.js');
		$params = $this->params;
		$user   = \Joomla\CMS\Factory::getApplication()->getIdentity();
		$doc    = \Joomla\CMS\Factory::getDocument();
		\Joomla\CMS\HTML\HTMLHelper::_('bootstrap.modal');
		$this->directory = str_replace('\\', '/', $params->get('params.directory', 'images')) . '/';

		if(is_string($this->value))
		{
			$this->value = json_decode($this->value, TRUE);
			if(!is_array($this->value))
			{
				settype($this->value, 'array');
			}
		}
		if(!empty($this->value['image']))
		{
			$this->value['image'] = ltrim($this->value['image'], '/');
		}

		if(!self::$loaded)
		{
			$this->script_loaded = FALSE;
			self::$loaded        = TRUE;
		}
		else
		{
			$this->script_loaded = TRUE;
		}

		return $this->_display_input();
	}

	public function onJSValidate()
	{
		if($this->required)
		{


			// joomla core media field
			if($this->params->get('params.select_type', 2) == 1){

				return "\n\t\tif(!jQuery('#jform_fields__{$this->id}__image').val()){ hfid.push({$this->id}); isValid = false; errorText.push('" . addslashes(\Joomla\CMS\Language\Text::sprintf('CFIELDREQUIRED', $this->label)) . "');}";

			}


			return "\n\t\tif(!jQuery('#jformfields{$this->id}image').val() && !jQuery('#jformfields{$this->id}hiddenimage').val()){ hfid.push({$this->id}); isValid = false; errorText.push('" . addslashes(\Joomla\CMS\Language\Text::sprintf('CFIELDREQUIRED', $this->label)) . "');}";
		}
	}

	public function validateField($value, $record, $type, $section)
	{
		if($this->params->get('params.select_type', 2) == 2) // upload mode
		{
			$file  = new \Joomla\Input\Files();
			$file  = $file->get('fields' . $this->id . 'image', FALSE);
			$check = is_array($file) && isset($file['name']) ? $file['name'] : '';

			// A file that did not arrive is a failed save, not a record without its image.
			if($check && !empty($file['error']))
			{
				$this->setError(\Joomla\CMS\Language\Text::sprintf('I_ERRUPLOADFILE', $this->label));

				return FALSE;
			}

			if(!$check)
			{
				$check = isset($value['image']) ? $value['image'] : '';
			}

		}
		elseif($this->params->get('params.select_type', 2) == 1){ // joomla media field
			$check = empty($value['image']) ? '' : \Joomla\CMS\HTML\HTMLHelper::cleanImageURL((string) $value['image'])->url;
		}
		else // other modes
		{
			$check = empty($value['image']) ? '' : $value['image'];
		}

		if($check && !JoomcckUploads::isPlainPath(preg_replace('#^https?://#i', '', (string) $check)))
		{
			$check = 'invalid';
		}

		$ext = pathinfo($check, PATHINFO_EXTENSION);

		$formats = explode(',', strtolower(str_replace(array(' '), '', $this->params->get('params.formats', 'png,jpg,gif,jpeg,webp,avif'))));


		if($check && FALSE === array_search(strtolower($ext), $formats))
		{
			$this->setError(\Joomla\CMS\Language\Text::sprintf('F_NOTALLOWEDEXT', $this->label, str_replace(',', ', ', $this->params->get('params.formats', 'png,jpg,gif,jpeg,webp,avif'))));

			return FALSE;
		}

		return parent::validateField($check, $record, $type, $section);
	}

	public function onStoreValues($validData, $record)
	{
		if($this->params->get('params.select_type', 2) == 2) // upload mode
		{
			$table = \Joomla\CMS\Table\Table::getInstance('Files', 'JoomcckTable');
			$table->load(array('record_id' => $record->id, 'field_id' => $this->id));


			if(empty($this->value['image']))
			{
				if($table->id)
				{
					$this->deleteUploaded($table->fullpath);
					$table->delete();
				}
			}
			else
			{
				if(!empty($this->value['filename']) && !empty($this->value['realname']) && JoomcckUploads::isUpload($this->value['image']))
				{
					$data = array(
						'id'         => NULL,
						'filename'   => $this->value['filename'],
						'realname'   => urldecode($this->value['realname']),
						'section_id' => $record->section_id,
						'record_id'  => $record->id,
						'type_id'    => $record->type_id,
						'field_id'   => $this->id,
						'saved'      => 1,
						'fullpath'   => $this->value['image'],
						'ext'        => pathinfo($this->value['filename'],PATHINFO_EXTENSION)
					);

					if($table->id)
					{
						if(strtolower($this->value['filename']) != strtolower($table->filename))
						{
							$this->deleteUploaded($table->fullpath);
							$table->delete();
							$table->reset();
							$table->id = NULL;
							$table->save($data);
						}
					}
					else
					{
						$table->save($data);
					}
				}
			}
		}

		return isset($this->value['image']) ? $this->value['image'] : NULL;
	}

	/**
	 * Delete an uploaded image. A stored path outside the upload folder is left alone.
	 */
	private function deleteUploaded($path)
	{
		if(JoomcckUploads::isUpload($path) && is_file(JPATH_ROOT . '/' . $path))
		{
			File::delete(JPATH_ROOT . '/' . $path);
		}
	}

	public function onPrepareSave($value, $record, $type, $section)
	{
		// upload mode
		if($this->params->get('params.select_type', 2) == 2)
		{
			$file = new \Joomla\Input\Files();
			$file = $file->get('fields' . $this->id . 'image', FALSE);
			$uploaded = array();

			if(is_array($file) && !$file['error'] && !empty($file['name']))
			{
				$time   = time();
				$params = \Joomla\CMS\Component\ComponentHelper::getParams('com_joomcck');
				$date   = date($params->get('folder_format', 'Y-m'), $time);
				$ext    = pathinfo($file['name'],PATHINFO_EXTENSION);

				$subfolder = $this->params->get('params.subfolder');


				$dest  = $params->get('general_upload') . DIRECTORY_SEPARATOR . $subfolder . DIRECTORY_SEPARATOR;
				$index = '<html><body></body></html>';
				if(!is_dir($dest))
				{
					Folder::create(JPATH_ROOT . DIRECTORY_SEPARATOR .$dest, 0755);
					File::write(JPATH_ROOT . DIRECTORY_SEPARATOR .$dest . DIRECTORY_SEPARATOR . 'index.html', $index);
				}

				$dest .= $date . DIRECTORY_SEPARATOR;
				if(!is_dir($dest))
				{
					Folder::create(JPATH_ROOT . DIRECTORY_SEPARATOR .$dest, 0755);
					File::write(JPATH_ROOT . DIRECTORY_SEPARATOR .$dest . DIRECTORY_SEPARATOR . 'index.html', $index);
				}

				$filename = $time . '_' . md5($file['name']);
				$dest .= File::stripExt($filename) . '.' . $ext;

				// GHSA-whf2-8p4w-v6xv: only write files whose extension is one of the
				// field's allowed image formats, so an uploaded .php (or other
				// executable) can never be planted. Covers the authenticated save path
				// too, not only the (now hook-blocked) public field dispatcher.
				$formats = explode(',', strtolower(str_replace(' ', '', $this->params->get('params.formats', 'png,jpg,gif,jpeg,webp,avif'))));
				if(in_array(strtolower((string) $ext), $formats, true) && JoomcckUploads::isAllowedName($file['name']) && File::upload($file['tmp_name'], JPATH_ROOT . DIRECTORY_SEPARATOR . $dest))
				{
					$uploaded = array(
						'image'    => ltrim(str_replace('\\', '/', $dest), '/'),
						'realname' => $file['name'],
						'filename' => $filename . '.' . $ext
					);
				}
			}

			// The path and names come from the upload, the copied image or the saved record,
			// never from the request. The request only says whether to keep the image.
			$posted = is_array($value) ? $value : array();
			$value  = array();

			if($uploaded)
			{
				$value = $uploaded;
			}
			elseif($this->copied)
			{
				$value = $this->copied;
			}
			elseif(!empty($posted['image']))
			{
				$value = JoomcckUploads::storedValue(empty($record->id) ? 0 : $record->id, $this->id);
			}

			if(!empty($value['image']) && isset($posted['image_title']) && is_scalar($posted['image_title']))
			{
				$value['image_title'] = (string) $posted['image_title'];
			}
		}

		if(!empty($value['image']) && is_string($value['image']))
		{
			$value['image'] = ltrim($value['image'], '/');

			return $value;
		}

		return FALSE;
	}

	/**
	 * Save as copy: the new record gets its own copy of an uploaded image.
	 */
	public function onCopy($value, $record, $type, $section, $field)
	{
		if($this->params->get('params.select_type', 2) != 2 || !is_array($value) || empty($value['image']))
		{
			return $value;
		}

		$source = JoomcckUploads::storedValue(JoomcckUploads::copySource(), $this->id);
		if(empty($source['image']))
		{
			return $value;
		}

		// An image outside the upload folder (imported records) is shared, not copied.
		$this->copied = array_intersect_key($source, array('image' => 1, 'image_title' => 1));

		if(JoomcckUploads::isUpload($source['image'])
			&& JoomcckUploads::isAllowedName($source['image'], $this->params->get('params.formats', 'png,jpg,gif,jpeg,webp,avif'))
			&& is_file(JPATH_ROOT . '/' . $source['image']))
		{
			$name = time() . '_' . md5(random_bytes(16)) . '.' . JoomcckUploads::extension($source['image']);
			$path = dirname($source['image']) . '/' . $name;

			if(File::copy(JPATH_ROOT . '/' . $source['image'], JPATH_ROOT . '/' . $path))
			{
				$this->copied['image']    = $path;
				$this->copied['filename'] = $name;
				$this->copied['realname'] = isset($source['realname']) ? $source['realname'] : $name;
			}
		}

		return $value;
	}

	public function onRenderFull($record, $type, $section, $client = 'full')
	{

		// Add this check to ensure $this->value is an array
		if (!is_array($this->value)) {
			$this->value = array();
			$this->value['image'] = '';
		}

		// if no image, use default image
		if(empty($this->value['image']) && $this->params->get('params.default_img', ''))
		{
			$defaultImage = \Joomla\CMS\HTML\HTMLHelper::cleanImageURL($this->params->get('params.default_img', ''));
			$this->value['image'] = $defaultImage->url;
		}

		// use uploaded image
		if(!empty($this->value['image']))
		{
			return $this->_display_output($client, $record, $type, $section);
		}

		// don't do anything
		return false;
	}

	public function onRenderList($record, $type, $section)
	{
		return $this->onRenderFull($record, $type, $section, 'list');
	}

	public function onImportData($row, $params)
	{
		return $row->get($params->get('field.' . $this->id . '.fname'));
	}

	public function onImport($value, $params, $record = NULL)
	{
		$file = str_replace('\\', '/', $value);
		$file = explode('/', $file);
		$file = $file[count($file) - 1];


		if(!$file)
		{
			return;
		}

		$file = $this->_find_import_file($params->get('field.' . $this->id . '.path'), $file);

		if(!$file)
		{
			return;
		}


		$upload_path = DIRECTORY_SEPARATOR . \Joomla\CMS\Component\ComponentHelper::getParams('com_joomcck')->get('general_upload') . DIRECTORY_SEPARATOR . $this->params->get('params.subfolder');
		if(!is_dir(JPATH_ROOT . $upload_path))
		{
			Folder::create(JPATH_ROOT . $upload_path, 0755);
			File::write(JPATH_ROOT . $upload_path . DIRECTORY_SEPARATOR . 'index.html', $index = '<html><body></body></html>');
		}
		$upload_path .= DIRECTORY_SEPARATOR . time() . '_' . md5($file) . '.' . strtolower(pathinfo(basename($file),PATHINFO_EXTENSION));

		if(File::copy($file, JPATH_ROOT . $upload_path))
		{
			$upload_path = str_replace('\\', '/', $upload_path);

			return array('image' => $upload_path);
		}

		return;
	}

	public function onImportForm($heads, $defaults)
	{
		$out = $this->_import_fieldlist($heads, $defaults->get('field.' . $this->id . '.fname'), 'fname');
		$out .= sprintf('<div class="mt-2"><small class="text-muted">%s</small></div><input type="text" name="import[field][%d][path]" value="%s" class="form-control">',
			\Joomla\CMS\Language\Text::_('IIMPPATH'), $this->id, $defaults->get('field.' . $this->id . '.path', 'images'));

		return $out;
	}

	public function deleteImage()
	{
		$input = \Joomla\CMS\Factory::getApplication()->input;
		$file  = $input->getString('file');

		// GHSA-whf2-8p4w-v6xv: `file` is joined to JPATH_ROOT and passed to
		// File::delete() below. Confine it to the component upload area so it cannot
		// remove arbitrary site files (e.g. configuration.php) via an absolute path
		// or a traversal sequence.
		$gu_params     = \Joomla\CMS\Component\ComponentHelper::getParams('com_joomcck');
		$uploadRoot    = \Joomla\Filesystem\Path::clean(JPATH_ROOT . DIRECTORY_SEPARATOR . $gu_params->get('general_upload', 'images'));
		$requestedPath = \Joomla\Filesystem\Path::clean(JPATH_ROOT . DIRECTORY_SEPARATOR . (string) $file);
		if($file === '' || strpos((string) $file, '..') !== FALSE || $uploadRoot === \Joomla\Filesystem\Path::clean(JPATH_ROOT) || strpos($requestedPath, $uploadRoot . DIRECTORY_SEPARATOR) !== 0)
		{
			echo json_encode(array('success' => 2));
			\Joomla\CMS\Factory::getApplication()->close();

			return;
		}

		$files_table  = \Joomla\CMS\Table\Table::getInstance('Files', 'JoomcckTable');
		$record_table = \Joomla\CMS\Table\Table::getInstance('Record', 'JoomcckTable');

		$files_table->load(array('fullpath' => $file));

		// Only the uploader (unsaved upload) or someone who may edit the record the
		// image belongs to, with the CSRF token. Before, any visitor could delete
		// any uploaded file by path.
		if(!FieldDispatch::checkToken() || !$this->canManageFile($files_table))
		{
			echo json_encode(array('success' => 0, 'error' => \Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR')));
			\Joomla\CMS\Factory::getApplication()->close();

			return;
		}

		$record_table->load($files_table->record_id);
		$type   = ItemsStore::getType($files_table->type_id);
		$params = \Joomla\CMS\Component\ComponentHelper::getParams('com_joomcck');

		$subfolder = $this->params->get('params.subfolder', 'image');

		$exist = FALSE;

		$full_file_path = JPATH_ROOT . DIRECTORY_SEPARATOR . $file;

		$out = array(
			'success' => is_file($full_file_path) ? 1 : 2
		);

		if(is_file($full_file_path))
		{
			File::delete($full_file_path);
		}

		if(!$files_table->record_id || !$files_table->saved)
		{
			$files_table->delete();
		}
		else
		{
			$file_snapshot = $files_table->getProperties();
			$files_table->markDeleted($files_table->id);

			if($type->params->get('audit.audit_log') && $type->params->get('audit.al27.on'))
			{
				$data             = $record_table->id ? $record_table->getProperties() : array();
				$data['file']     = $file_snapshot;
				$data['field']    = $this->label;
				$data['field_id'] = $this->id;
				ATlog::log($data, ATlog::REC_FILE_DELETED, 0, $files_table->field_id);
			}
		}

		if($out['success'] > 0 && $record_table->id && $files_table->saved)
		{
			$fields = json_decode($record_table->fields, TRUE);

			if(isset($fields[$this->id]))
			{
				unset($fields[$this->id]);
				$record_table->fields = json_encode($fields);
				$record_table->store();
			}
		}

		echo json_encode($out);
		\Joomla\CMS\Factory::getApplication()->close();
	}

	public function getCompatabilityPath($path)
	{
		$params    = \Joomla\CMS\Component\ComponentHelper::getParams('com_joomcck');
		$subfolder = $this->params->get('params.subfolder', 'image');

		if(is_file(JPATH_ROOT . DIRECTORY_SEPARATOR . $params->get('general_upload') . DIRECTORY_SEPARATOR . $subfolder . DIRECTORY_SEPARATOR . $path))
		{
			return $params->get('general_upload') . '/' . $subfolder . '/' . $path;
		}

		return $path;
	}
}
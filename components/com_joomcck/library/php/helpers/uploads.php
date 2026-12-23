<?php
/**
 * Joomcck by joomcoder
 * a component for Joomla! 1.7 - 2.5 CMS (http://www.joomla.org)
 * Author Website: https://www.joomcoder.com/
 *
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license   GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

defined('_JEXEC') or die();

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\Filesystem\Path;

/**
 * Rules for the paths and names of uploaded files.
 *
 * A path that is stored with a record or in #__js_res_files is only used on disk after one of
 * these checks: older versions let a visitor post it.
 */
class JoomcckUploads
{
	/**
	 * Extensions a web server may execute. Never stored, whatever the field allows.
	 */
	const EXECUTABLE = array('php', 'phtml', 'php3', 'php4', 'php5', 'php6', 'php7', 'php8', 'phps', 'pht', 'phar',
		'cgi', 'pl', 'py', 'jsp', 'asp', 'aspx', 'sh', 'bash', 'exe', 'bat', 'cmd', 'com', 'htaccess');

	/**
	 * Extension of a file name, in lower case.
	 */
	public static function extension($name)
	{
		return strtolower(pathinfo((string) $name, PATHINFO_EXTENSION));
	}

	/**
	 * May a file with this name be stored, by its extension?
	 *
	 * @param   string  $name     File name or path.
	 * @param   string  $formats  Comma separated list of the field. Empty: only executables are refused.
	 */
	public static function isAllowedName($name, $formats = '')
	{
		$ext = self::extension($name);

		if($ext === '' || in_array($ext, self::EXECUTABLE, TRUE))
		{
			return FALSE;
		}

		$formats = array_filter(explode(',', strtolower(str_replace(' ', '', (string) $formats))), 'strlen');

		return !$formats || in_array($ext, $formats, TRUE);
	}

	/**
	 * Is this a plain relative path, without a way out of the folder it is joined to?
	 */
	public static function isPlainPath($path)
	{
		if(!is_string($path) || trim($path, " /\\") === '' || preg_match('/[\x00-\x1F:]/', $path))
		{
			return FALSE;
		}

		return !in_array('..', array_map('trim', explode('/', str_replace('\\', '/', $path))), TRUE);
	}

	/**
	 * Is this path, relative to the site root, inside this folder (also relative to the site root)?
	 */
	public static function isInFolder($path, $folder)
	{
		$folder = trim(preg_replace('#/+#', '/', str_replace('\\', '/', (string) $folder)), '/');

		if($folder === '' || !self::isPlainPath($path))
		{
			return FALSE;
		}

		$path = ltrim(preg_replace('#/+#', '/', str_replace('\\', '/', $path)), '/');

		return strpos($path, $folder . '/') === 0;
	}

	/**
	 * Is this path, relative to the site root, inside the upload folder of the component?
	 */
	public static function isUpload($path)
	{
		return self::isInFolder($path, ComponentHelper::getParams('com_joomcck')->get('general_upload'));
	}

	/**
	 * Full path of an uploaded file, or an empty string when the stored path is not a usable one.
	 *
	 * @param   string  $fullpath   Path stored in #__js_res_files, relative to the subfolder of the field.
	 * @param   string  $subfolder  Subfolder of the field in the upload folder.
	 */
	public static function path($fullpath, $subfolder)
	{
		if(!self::isPlainPath($fullpath))
		{
			return '';
		}

		return Path::clean(JPATH_ROOT . DIRECTORY_SEPARATOR . ComponentHelper::getParams('com_joomcck')->get('general_upload')
			. DIRECTORY_SEPARATOR . $subfolder . DIRECTORY_SEPARATOR . $fullpath);
	}

	/**
	 * The value a saved record holds for a field, read from the database (a record object that is
	 * being saved carries the posted values).
	 *
	 * @return  array
	 */
	public static function storedValue($record_id, $field_id)
	{
		if(!(int) $record_id)
		{
			return array();
		}

		$db     = Factory::getDbo();
		$fields = json_decode((string) $db->setQuery(
			$db->getQuery(TRUE)->select($db->quoteName('fields'))->from($db->quoteName('#__js_res_record'))->where('id = ' . (int) $record_id)
		)->loadResult(), TRUE);

		$value = isset($fields[$field_id]) ? $fields[$field_id] : array();

		if(is_string($value))
		{
			$value = json_decode($value, TRUE);
		}

		return is_array($value) ? $value : array();
	}

	/**
	 * Id of the record a "save as copy" request copies. The form controller has checked that the
	 * user may edit it.
	 */
	public static function copySource()
	{
		$input = Factory::getApplication()->input;

		return $input->getCmd('task') == 'save2copy' ? $input->getInt('id') : 0;
	}

	/**
	 * Keep only the posted file names this user may put in this record: files the record already
	 * holds and new uploads for the same field that belong to no record yet.
	 *
	 * @return  array
	 */
	public static function ownFiles($files, $record_id, $field_id)
	{
		$files = array_values(array_unique(array_map('strval', array_filter((array) $files, 'is_scalar'))));

		if(!$files)
		{
			return array();
		}

		$stored = self::storedValue($record_id, $field_id);
		$stored = isset($stored['files']) && is_array($stored['files']) ? $stored['files'] : $stored;
		$held   = array();
		foreach($stored as $file)
		{
			if(is_array($file) && isset($file['filename']) && is_scalar($file['filename']))
			{
				$held[] = (string) $file['filename'];
			}
		}

		$db   = Factory::getDbo();
		$rows = $db->setQuery(
			$db->getQuery(TRUE)
				->select($db->quoteName(array('filename', 'record_id', 'field_id', 'user_id', 'fullpath', 'saved')))
				->from($db->quoteName('#__js_res_files'))
				->where($db->quoteName('filename') . ' IN (' . implode(',', array_map(array($db, 'quote'), $files)) . ')')
		)->loadObjectList();

		$user_id = (int) Factory::getApplication()->getIdentity()->get('id');
		$own     = array();
		foreach($rows as $row)
		{
			if(!self::isPlainPath($row->fullpath))
			{
				continue;
			}

			$same_field = !(int) $row->field_id || (int) $row->field_id === (int) $field_id;
			$same_rec   = (int) $record_id && (int) $row->record_id === (int) $record_id;
			$new        = !(int) $row->record_id && !(int) $row->saved && (int) $row->user_id === $user_id;

			if(in_array($row->filename, $held, TRUE) || ($same_field && ($same_rec || $new)))
			{
				$own[] = $row->filename;
			}
		}

		return array_values(array_intersect($files, $own));
	}
}

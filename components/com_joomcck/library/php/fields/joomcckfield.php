<?php
/**
 * Joomcck by joomcoder
 * a component for Joomla! 1.7 - 2.5 CMS (http://www.joomla.org)
 * Author Website: https://www.joomcoder.com/
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

defined('_JEXEC') or die();

jimport('joomla.html.html');
jimport('joomla.form.formfield');

class CFormField extends \Joomla\CMS\Form\FormField{

	/**
	 * Record save/delete pipeline hooks. These run only inside the trusted record
	 * pipeline (see tables/record.php / models/record.php) with validated arguments.
	 * They must never be invoked directly through the public field dispatchers
	 * (task=field.call, task=ajax.field_call, view=elements&layout=field), where the
	 * request would supply their arguments and they become unauthenticated
	 * file-write / file-delete primitives. GHSA-whf2-8p4w-v6xv.
	 *
	 * @var string[] lower-cased method names
	 */
	protected static $dispatchBlacklist = array(
		'onpreparesave', 'oncleanvalue', 'oncopy', 'oncomment', 'onpreparefulltextsearch',
		// Called by the records model with the filter value; never meant for the dispatchers.
		'onfilterwornlabel',
	);

	/**
	 * Strict per-dispatcher allow-list of the methods this field type exposes to the
	 * public field dispatchers, keyed by dispatcher ('ajax' = task=ajax.field_call,
	 * 'call' = task=field.call, 'elements' = view=elements&layout=field). The base
	 * exposes nothing: a field type opts in by overriding dispatchWhitelist() and
	 * merging its own methods onto parent::dispatchWhitelist(). An empty list means
	 * deny, so a method is reachable only where a real front-end caller needs it.
	 * This replaces the earlier blacklist-only default (GHSA-whf2-8p4w-v6xv), which
	 * left every other public method callable (GHSA-3q68-fh9w-c9m9 and siblings).
	 *
	 * @return  array  ['ajax'=>string[], 'call'=>string[], 'elements'=>string[]]
	 */
	protected function dispatchWhitelist()
	{
		// Payment gateway callbacks (PayPal IPN / adaptive, 2Checkout return) reach the
		// field through task=field.call. They stay open for every field so a site whose
		// JoomCCK Extended is older than its core keeps receiving payments; the gateway
		// check inside these methods is their security boundary, as before.
		return array('ajax' => array(), 'call' => array('onReceivePayment', 'onAdaptivePayment'), 'elements' => array());
	}

	/**
	 * Policy check used by the public field dispatchers: may $func be invoked on this
	 * field through $dispatcher by the current (possibly anonymous) request? Deny by
	 * default; the field class owns the allow-list. The pipeline-hook blacklist stays
	 * as a backstop so a save/delete hook can never be reached even if mis-listed.
	 *
	 * @param   string  $func
	 * @param   string  $dispatcher  'ajax' | 'call' | 'elements'
	 * @return  bool
	 */
	public function isDispatchable($func, $dispatcher = 'ajax')
	{
		$func = strtolower((string) $func);

		if ($func === '' || strncmp($func, '__', 2) === 0)
		{
			return false;
		}

		if (in_array($func, static::$dispatchBlacklist, true))
		{
			return false;
		}

		$allowed = $this->dispatchWhitelist();
		$list    = isset($allowed[$dispatcher]) ? array_map('strtolower', (array) $allowed[$dispatcher]) : array();

		return in_array($func, $list, true);
	}

	/**
	 * May the current user change or delete this uploaded file (a #__js_res_files
	 * row) through a field method? The file must belong to this field, and either
	 * be attached to a record the user may edit, or be an upload not attached yet
	 * that this user made (guests: same IP, as recorded by JoomcckTableFiles).
	 * Used by deleteImage / onMakeDefault / onSaveDetails, which used to act on any
	 * file id or path a visitor sent.
	 *
	 * @param   object  $file  a loaded files row (JoomcckTableFiles or stdClass)
	 * @return  bool
	 */
	protected function canManageFile($file)
	{
		if(empty($file->id) || (int) $file->field_id !== (int) $this->id)
		{
			return false;
		}

		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		if((int) $file->record_id > 0)
		{
			$record = \Joomla\CMS\Table\Table::getInstance('Record', 'JoomcckTable');
			if(!$record->load((int) $file->record_id))
			{
				return false;
			}

			$type    = ItemsStore::getType($record->type_id);
			$section = ItemsStore::getSection($record->section_id);

			return $type && $section && MECAccess::allowEdit($record, $type, $section);
		}

		if($user->get('id'))
		{
			return (int) $file->user_id === (int) $user->get('id');
		}

		return (int) $file->user_id === 0 && !empty($file->ip) && $file->ip === \Joomla\CMS\Factory::getApplication()->input->server->getString('REMOTE_ADDR');
	}

	/**
	 * SQL condition limiting a #__js_res_record_values query to records the current
	 * user may see in a list: published, not hidden or archived, in one of their
	 * access levels (or their own), already started and not expired. Used by the
	 * filter/autocomplete value lists, which used to suggest values taken from
	 * unpublished and access-restricted records as well.
	 *
	 * @param   string  $column  the record id column of the values query
	 * @return  string
	 */
	protected function visibleRecordsCondition($column = 'record_id')
	{
		$db     = \Joomla\CMS\Factory::getDbo();
		$user   = \Joomla\CMS\Factory::getApplication()->getIdentity();
		$levels = array_map('intval', $user->getAuthorisedViewLevels()) ?: array(1);
		$now    = $db->quote(\Joomla\CMS\Factory::getDate()->toSql());

		$own = $user->get('id') ? ' OR vr.user_id = ' . (int) $user->get('id') : '';

		return $column . ' IN (SELECT vr.id FROM #__js_res_record AS vr WHERE vr.published = 1 AND vr.hidden = 0 AND vr.archive = 0'
			. ' AND (vr.access IN (' . implode(',', $levels) . ')' . $own . ')'
			. ' AND (vr.ctime IS NULL OR vr.ctime <= ' . $now . ')'
			. " AND (vr.extime IS NULL OR vr.extime = '0000-00-00 00:00:00' OR vr.extime > " . $now . '))';
	}

	public $layoutFolder;

	public $label_orig;

	public $group_title;

	public $group_descr;
	public $access;
	public $published;
	public $type_id;
	public $key;
	public $fieldclass;
	public $group_id;
	public $group_icon;
	public $ordering;
	public $alias_keys = [];
	public $group_order;
	public $record;
	public $values;
	public $result;
	public $print;
	public  $sortby;
	public $isnew;
	public $js;
	public $inputvalue;
	public $labelvalue;
	/**
	 * @var \Joomla\Registry\Registry
	 */
	public $params;

	public $value;

	/**
	 * @var JInput
	 */
	public $request;
	/**
	 *
	 * @var JUser
	 */
	public $user;

	protected $error = array();

	public function __construct($field, $default)
	{


		if(is_array($field->params))
		{
			$params = new \Joomla\Registry\Registry();
			$params->loadArray($field->params);
			$field->params = $params;
		}
		elseif(is_string($field->params))
		{
			$params = new \Joomla\Registry\Registry();
			$params->loadString((string)$field->params);
			$field->params = $params;
		}

		$this->params = $field->params;

		if($field->params instanceof \Joomla\Registry\Registry)
		{
			$this->element = $field->params->toArray();
		}

		$this->label = Mint::_($field->label);
		$this->label_orig = $field->label;
		$this->element['label'] = $this->label;
		$this->request = \Joomla\CMS\Factory::getApplication()->input;
		$this->value = $default;
		$this->description = Mint::_($field->params->get('core.description'));
		$this->required = (boolean)$field->params->get('core.required');
		$this->id = $field->id;
		$this->key = $field->key;
		$this->access = $field->access;
		$this->type = $field->field_type;
		$this->published = $field->published;
		$this->type_id = $field->type_id;
		$this->class = ($this->required ? 'required' : null);
		$this->class .= ' ' . $this->params->get('core.lable_class', '');
		$this->fieldclass .= ' ' . $this->params->get('core.field_class', '');
		$this->group_title = !empty($field->group_title) ? Mint::_($field->group_title) : null;
		$this->group_descr = !empty($field->group_descr) ? $field->group_descr : null;
		$this->group_id = $field->group_id;
		$this->group_icon = @$field->group_icon;
		$this->ordering = $field->ordering;
		$this->group_order = @$field->gordering;

		FieldHelper::loadLang($this->type);
		$this->user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		// register layouts folder
		$this->layoutFolder = __DIR__ . '/layouts';

	}

	protected  function _display_filter($section, $module = false)
	{
		$module = $module ? '_module' : '';
		ob_start();

		$layoutName = $this->params->get('params.template_filter'.$module,  'default.php');

		// b/c break of toggle_links
		$layoutName = $layoutName == 'toggle_links.php' ? 'toggle_buttons.php' : $layoutName;

		$template = \Joomla\CMS\Factory::getApplication()->getTemplate();
		$tpath = JPATH_THEMES . '/' . $template . '/html/com_joomcck/fields/'.$this->type.'/filter/' . $layoutName;


		if(!is_file($tpath))
		{
			$tpath = JPATH_ROOT. '/components/com_joomcck/fields'. DIRECTORY_SEPARATOR .$this->type. DIRECTORY_SEPARATOR .'tmpl/filter'. DIRECTORY_SEPARATOR .$layoutName;
		}


		include $tpath;

		$out = ob_get_contents();
		ob_end_clean();
		return $out;
	}

	protected  function _display_input()
	{
		ob_start();
		$template = \Joomla\CMS\Factory::getApplication()->getTemplate();
		$tpath = JPATH_THEMES . '/' . $template . '/html/com_joomcck/fields/'.$this->type.'/input/' . $this->params->get('params.template_input',  'default.php');
		if(!is_file($tpath))
		{
			$tpath = JPATH_ROOT. '/components/com_joomcck/fields'. DIRECTORY_SEPARATOR .$this->type. DIRECTORY_SEPARATOR .'tmpl/input'. DIRECTORY_SEPARATOR .$this->params->get('params.template_input',  'default.php');
		}
		include $tpath;
		$out = ob_get_contents();
		ob_end_clean();
		return $out;
	}

	protected  function _display_output($client, $record, $type, $section)
	{

		// some inits
		$tmpl = $this->params->get('params.template_output_'.$client,  'default.php'); // output tmpl filename
		$tmplName = explode('.', $tmpl)[0]; // output tmpl name

		// get output tmpl params
		$outputParams = $this->params->get('tmpl_'.$tmplName,[]);
		$outputParams = new \Joomla\Registry\Registry($outputParams);

		ob_start();

		$template = \Joomla\CMS\Factory::getApplication()->getTemplate();
		$tpath = JPATH_THEMES . '/' . $template . '/html/com_joomcck/fields/'.$this->type.'/output/' . $tmpl;
		if(!is_file($tpath))
		{
			$tpath = JPATH_ROOT. '/components/com_joomcck/fields/' .$this->type. '/tmpl/output/'. $tmpl;
		}
		include $tpath;
		$out = ob_get_contents();
		ob_end_clean();
		return $out;
	}

	public function getInput()
	{
		return parent::getInput();
	}

	public function getLabel()
	{
		return parent::getLabel();
	}

	public function getLabelName()
	{
		return $this->label;
	}

	public function onFilterWornLabel($section)
	{

	}

	public function onFilterWhere($section, &$query)
	{

	}

	public function onRenderFilter($section)
	{
		return TRUE;
	}

	public function onJSValidate()
	{
		return NULL;
	}

	public function onCopy($value, $record, $type, $section, $field)
	{
		return $value;
	}

	/**
	 * Returns value to be later set ad default value to $this->value for
	 * onPrepareList, onStoreValues, onPrepareFull and others.
	 * Enter description here ...
	 * @param unknown_type $value
	 * @param unknown_type $record
	 */
	public function onPrepareSave($value, $record, $type, $section)
	{
		return $value;
	}

	/**
	 * This method returns text to bee added for text search indexing.
	 * Will be triggered only for fields that are searchabe.
	 * @param mixed $value
	 * @param \Joomla\CMS\Table\Table $record
	 * @return string|json If it is array, it should be converted to string anyway.
	 */
	public function onPrepareFullTextSearch($value, $record, $type, $section)
	{
		if(is_array($value) || is_object($value))
		{
			$value = json_encode($value);
		}
		return $value;
	}

	/**
	 * Run for saving values in record_values table for filtering and indexing.
	 * @param array $record
	 * @return string|array
	 */
	public function onStoreValues($validData, $record)
	{
		return $this->value;
	}

	public function validateField($value, $record, $type, $section)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
		$jform = $this->request->get('jform', array(), 'array');
		$submission = TRUE;

		if (!$record['id'] && !in_array($this->params->get('core.field_submit_access'), $user->getAuthorisedViewLevels()))
		{
			$submission = false;
		}
		elseif($record['id'] && !in_array($this->params->get('core.field_edit_access'), $user->getAuthorisedViewLevels()))
		{
			$submission = false;
		}

		$method = $record['id'] ? 'edit' : 'submit';
		if ($this->params->get('emerald.field_'.$method.'_subscription') &&
			!CEmeraldHelper::allowField($method, $this, $record['user_id'], $section,
				json_encode(array("id" => $record['id'],"user_id" => $record['user_id'],"type_id" => $record['type_id'])), TRUE, FALSE))
		{
			$submission = false;
		}

		if($this->required && !$value && $submission)
		{
			if(! $record->id)
			{
				if(! in_array($this->params->get('core.field_submit_access'), $user->getAuthorisedViewLevels()))
				{
					return;
				}
			}
			else
			{
				if(! in_array($this->params->get('core.field_edit_access'), $user->getAuthorisedViewLevels()))
				{
					return;
				}
			}
			$this->setError(\Joomla\CMS\Language\Text::sprintf('CFIELDREQUIRED', $this->label));
		}
	}


	public function onRenderList($record, $type, $section)
	{
		return true;
	}

	public function onRenderFull($record, $type, $section)
	{
		return true;
	}

	/**
	 * @return the $error
	 */
	public function getErrors()
	{
		return $this->error;
	}

	protected function getIds($sql)
	{
		Static $ids = array();
		Static $db = NULL;

		If(! $db)
		{
			$db = \Joomla\CMS\Factory::getDbo();
		}

		// Expand field_key condition for alias-based cross-type matching
		if (!empty($this->alias_keys) && count($this->alias_keys) > 1) {
			$quoted = array_map([$db, 'quote'], $this->alias_keys);
			$inClause = 'field_key IN (' . implode(',', $quoted) . ')';
			$sql = str_replace(
				'field_key = ' . $db->quote($this->key),
				$inClause,
				$sql
			);
		}

		if(! isset($ids[md5($sql)]))
		{
			$db->setQuery($sql);
			$array = $db->loadColumn();
			$array[] = 0;
			$ids[md5($sql)] = array_unique($array);
		}
		return $ids[md5($sql)];
	}

	public function getError()
	{
		return $this->error[0];
	}

	/**
	 * @param field_type $error
	 */
	public function setError($error)
	{
		$this->error[] = $error;
	}

	public function onNotification($text, $event)
	{
		if(is_string($event->params) || is_array($event->params))
		{
			$event->params = new \Joomla\Registry\Registry($event->params);
		}

		$s = (int)$event->params->get('status');
		if($s <= 5 && $s > 0)
		{
			$stat = array(
				1 => \Joomla\CMS\Language\Text::_('STAT_CANCEL'),
				2 => \Joomla\CMS\Language\Text::_('STAT_FAIL'),
				3 => \Joomla\CMS\Language\Text::_('STAT_WAIT'),
				4 => \Joomla\CMS\Language\Text::_('STAT_REFUND'),
				5 => \Joomla\CMS\Language\Text::_('STAT_CONFIRM')
			);
			$text = str_replace('[STATUS]', "<b>{$stat[$s]}</b>", $text);
		}

		return $text;
	}

	/**
	 * @param string $client - 'list' or 'full'
	 * @return array ids of the fields to hide.
	 */
	public function hideOthers($client)
	{
		return array();
	}
	public function isFilterActive()
	{
		return !empty($this->value);
	}

	public function onAdaptivePayment($post, $record, $controller, $get) {
		if(empty($this->gateway)) return;

		$this->gateway->adaptive($this, $post, $record);
	}
	public function onImport($value, $params, $record = null)
	{
		return NULL;
	}
	public function onImportForm($heads, $defaults)
	{
		return NULL;
	}
	public function onImportData($row, $params)
	{
		return $row->get($params->get('field.'.$this->id));
	}
	protected function _import_fieldlist($heads, $default, $name = null)
	{
		static $list = null;

		if($list === null)
		{
			foreach($heads as $head)
				$list[$head] = $head;
			ArrayHelper::clean_r($list);
			array_unshift($list, \Joomla\CMS\Language\Text::_('CIMPORTNOIMPORT'));
		}

		$add_name = "[$this->id]".($name ? "[$name]" : null);

		return \Joomla\CMS\HTML\HTMLHelper::_('select.genericlist', $list, 'import[field]' . $add_name, 'class="form-select"', 'value', 'text', $default);
	}
	protected function _find_import_file($path, $file)
	{
		static $lists = array();

		$file = basename($file);

		// Files that came in the same archive as the data go first
		$paths = array(
			\Joomla\CMS\Factory::getSession()->get('media', NULL, 'import'),
			JPATH_ROOT . '/' . ltrim((string) $path, '/')
		);

		foreach(array_filter($paths) AS $path)
		{
			if(!array_key_exists($path, $lists))
			{
				$lists[$path] = is_dir($path) ? \Joomla\Filesystem\Folder::files($path, '.', true, true) : array();
			}

			foreach($lists[$path] AS $f)
			{
				if(basename($f) == $file)
				{
					return $f;
				}
			}
		}

		return null;
	}

	protected function _getVal($value, $html = TRUE)
	{
		$c = explode($this->params->get('params.color_separator', '^'), $value);
		ArrayHelper::clean_r($c);

		$label = $c[0];

		if(!preg_match('/^[0-9,\.]*$/', $c[0]) && !$this->params->get('params.mask'))
		{
			$label = \Joomla\CMS\Language\Text::_($label);
		}

		if($html && isset($c[1]))
		{
			$label = "<span class=\"{$c[1]}\">{$label}</SPAN>";
		}

		return $label;
	}
}
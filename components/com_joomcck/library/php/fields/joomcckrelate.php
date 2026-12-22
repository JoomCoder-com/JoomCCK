<?php
/**
 * Joomcck by joomcoder
 * a component for Joomla! 1.7 - 2.5 CMS (http://www.joomla.org)
 * Author Website: https://www.joomcoder.com/
 *
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license   GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

use Joomcck\Layout\Helpers\Layout;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Table;
use Joomla\Registry\Registry;

defined('_JEXEC') or die();

jimport('joomla.html.html');

\Joomla\CMS\HTML\HTMLHelper::_('bootstrap.modal');

require_once JPATH_ROOT . '/components/com_joomcck/library/php/fields/joomcckfield.php';
require_once JPATH_ROOT . '/components/com_joomcck/api.php';

#[\AllowDynamicProperties]
class  CFormFieldRelate extends CFormField
{

	/**
	 * Methods the public field dispatchers may call on this field (see
	 * CFormField::dispatchWhitelist(); everything else is denied).
	 */
	protected function dispatchWhitelist()
	{
		return array_merge_recursive(parent::dispatchWhitelist(), array(
			'ajax' => array('onGetList', 'onAttachExisting')
		));
	}

	public $isFilter = FALSE;
	public $user_strict = TRUE;

    public $field_key = null;

	public function __construct($field, $default)
	{

		parent::__construct($field, $default);
	}


	public function getList($types,$section_id){

		// inits
		$db      = Factory::getDbo();
		$user    = Factory::getApplication()->getIdentity();
		$app     = Factory::getApplication();
		$section = ItemsStore::getSection($section_id);

		// no need to continue if types is empty
		if(empty($types))
			return [];

		// start building query
		$query = $db->getQuery(TRUE);
		$query->select('id as value, title');
		$query->from('#__js_res_record');
		$this->_applyVisibility($query, $section_id, $types);

		// exclude current if in form view
		if($app->input->getInt('id') && $app->input->getCmd('option') == 'com_joomcck' && $app->input->getCmd('view') == 'form')
			$query->where('id != ' . $app->input->getInt('id'));

		// strict to user
		if(!in_array($this->params->get('params.strict_to_user'), $user->getAuthorisedViewLevels()) && $this->user_strict)
		{
			if($this->params->get('params.strict_to_user_mode') > 1 && $app->input->getInt('id'))
			{
				$record = Table::getInstance('Record', 'JoomcckTable');
				$record->load($app->input->getInt('id'));
				$user_id = $record->user_id;
				if(!$user_id && $this->params->get('params.strict_to_user_mode') == 3)
				{
					$user_id = $user->get('id');
				}
			}
			else
			{
				$user_id = $user->get('id');
			}

			$user_id = $user_id ? $user_id : 1;

			$isme = ((int)$user_id === (int)$user->get('id', null));

			if($section->params->get('personalize.post_anywhere'))
			{
				if($section->params->get('personalize.records_mode') == 1 || $isme)
				{
					// Show all records posted on user home and all records posted by this user on homes of others.
					$query->where("(id IN (SELECT record_id FROM `#__js_res_record_repost` WHERE host_id = {$user_id}) OR user_id = {$user_id})");
				}
				else
				{
					// Show only records posted on this user home
					$query->where("id IN (SELECT record_id FROM `#__js_res_record_repost` WHERE host_id = {$user_id})");
				}
			}
			else
			{
				$query->where('user_id = ' . $user_id);
			}


		}

		// parent exclude
		if($this->type == 'parent' && !$this->isFilter)
		{
			$table = Table::getInstance('Field', 'JoomcckTable');


			$table->load($this->params->get('params.child_field'));
			$child = new Registry($table->params);
			if($child->get('params.multi_parent') == 0)
			{
				$query->where("id NOT IN(SELECT record_id FROM #__js_res_record_values WHERE field_id = " . $table->id . ")");
			}
		}

		// sort items
		if($this->params->get('params.input_sort',''))
		{
			$query->order($this->params->get('params.input_sort',''));
		}


		$db->setQuery($query);
		$list = $db->loadObjectList();


		return is_null($list) ? [] : $list;

	}

	/**
	 * Restrict a query on #__js_res_record to the records the current user may see in the
	 * given section and types: published, not hidden, view access, future and past records.
	 *
	 * @param   \Joomla\Database\QueryInterface  $query
	 * @param   int                              $section_id
	 * @param   array                            $types       type ids
	 *
	 * @return  void
	 */
	protected function _applyVisibility($query, $section_id, $types)
	{
		$db      = Factory::getDbo();
		$user    = Factory::getApplication()->getIdentity();
		$section = ItemsStore::getSection($section_id);
		$levels  = $user->getAuthorisedViewLevels();

		$types = array_filter(\Joomla\Utilities\ArrayHelper::toInteger((array) $types));
		$types = $types ?: [0];

		if(CStatistics::hasUnPublished($section_id))
		{
			$query->where('published = 1');
		}
		$query->where('hidden = 0');
		$query->where('section_id = ' . (int) $section_id);
		$query->where('type_id IN(' . implode(',', $types) . ')');

		if(!in_array($section->params->get('general.show_restrict'), $levels) && !MECAccess::allowRestricted($user, $section))
		{
			$query->where('(access IN(' . implode(',', $levels) . ') OR user_id = ' . (int) $user->get('id') . ')');
		}

		if(!in_array($section->params->get('general.show_future_records'), $levels))
		{
			$query->where('ctime < ' . $db->quote(Factory::getDate()->toSql()));
		}

		if(!in_array($section->params->get('general.show_past_records'), $levels))
		{
			$query->where("(extime = '0000-00-00 00:00:00' OR ISNULL(extime) OR extime > " . $db->quote(Factory::getDate()->toSql()) . ')');
		}
	}

	/**
	 * Load id (as value) and title of the given records.
	 *
	 * With a section, only the records the current user may see there are returned. Pass
	 * no section only for ids read from the relation table of the record being edited.
	 *
	 * @param   mixed     $ids
	 * @param   int|null  $section_id
	 * @param   array     $types
	 *
	 * @return  array
	 */
	protected function _loadRecords($ids, $section_id = null, $types = [])
	{
		$ids = array_unique(array_filter(\Joomla\Utilities\ArrayHelper::toInteger((array) $ids)));

		if(empty($ids))
		{
			return [];
		}

		$db    = Factory::getDbo();
		$query = $db->getQuery(true)
			->select('id AS value, title')
			->from($db->quoteName('#__js_res_record'))
			->where('id IN (' . implode(',', $ids) . ')');

		if($section_id !== null)
		{
			if(!$section_id)
			{
				return [];
			}

			$this->_applyVisibility($query, $section_id, $types);
		}

		$db->setQuery($query);

		return $db->loadObjectList() ?: [];
	}

	/**
	 * Comma separated, escaped titles of the given records that the current user may see.
	 *
	 * @param   mixed  $ids
	 * @param   int    $section_id
	 * @param   array  $types
	 *
	 * @return  string
	 */
	protected function _visibleTitles($ids, $section_id, $types)
	{
		$titles = array_map(
			static fn($item) => htmlspecialchars((string) $item->title, ENT_QUOTES, 'UTF-8'),
			$this->_loadRecords($ids, (int) $section_id, $types)
		);

		return implode(', ', $titles);
	}

	protected function _render_input($type, $name, $section_id, $types, $multi = TRUE,$fieldOptions = [])
	{

		// inits
		$app = Factory::getApplication();
		$db  = Factory::getDbo();

		// force types to array
		settype($types, 'array');

		$attribs = $html = $record_id = '';
		$default = array();
		$loadedFromDb = false;

		// In the edit form, load the current relations from the relation table. The record JSON
		// is not reliable: relations created from the other side never write it.
		if($app->input->getInt('id') && $app->input->getCmd('option') == 'com_joomcck' && $app->input->getCmd('view') == 'form')
		{
			$record_id = $app->input->getInt('id');
			$default_query = null;
			if($this->type == 'child')
			{
				$default_query = $db->getQuery(true)
					->select($db->quoteName('field_value'))
					->from($db->quoteName('#__js_res_record_values'))
					->where($db->quoteName('record_id') . ' = ' . (int)$record_id)
					->where($db->quoteName('field_id') . ' = ' . (int)$this->id);
			}
			elseif($this->type == 'parent')
			{
				$default_query = $db->getQuery(true)
					->select($db->quoteName('record_id'))
					->from($db->quoteName('#__js_res_record_values'))
					->where($db->quoteName('field_value') . ' = ' . $db->quote($record_id))
					->where($db->quoteName('field_id') . ' = ' . (int)$this->params->get('params.child_field'));
			}
			if($default_query)
			{
				$db->setQuery($default_query);
				$this->value  = $db->loadColumn();
				$loadedFromDb = true;
			}
		}

		// get items list
		$list = $this->getList($types,$section_id);

		// getList() filters (one parent per child, strict to user, access, dates) can hide records
		// that are already related. Add them back, otherwise the form does not resubmit them and
		// saving the record silently deletes those relations. Only for ids read from the relation
		// table: in filters $this->value comes from the request and must not reveal hidden titles.
		if($loadedFromDb)
		{
			$list = $this->_addRelatedToList($list);
		}

		// no need to continue if there is no items
		if(count($list) == 0 && empty($this->value))
		{
			return NULL;
		}

		if(count($list) == 1 && $this->type == 'child' && ($this->params->get('params.multi_parent') == 0) && ($this->params->get('core.required') == 1))
		{
			$default = $list;
			$type    = 10;
		}

		if($this->params->get('params.multi_limit') && $this->params->get('params.multi_parent', 1) && $type != 10)
		{
			$html .= '<p><small>' . Text::sprintf('CSELECTLIMIT', $this->params->get('params.multi_limit')) . '</small></p>';
		}

		if($multi == FALSE)
		{
			$this->params->set('params.multi_limit', 1);
		}

        switch($type)
		{
			case 2:

				if($this->value)
				{
					$default = $this->_loadRecords($this->value, $loadedFromDb ? null : $section_id, $types);
				}

				// build list for selected items
				$list = [];

				foreach ($default as $item){
					$list[] = $item->value;
				}

				$html .= $this->_render_autocomplete($multi, $list, $default,	($multi ? $this->params->get('params.multi_limit') : 1), $name,$fieldOptions);


				break;

			case 3:


				$html .= $this->_render_checkbox($multi, $list, $this->value, $name);
				break;

			case 4:
				if(!$this->required)
				{
					array_unshift($list, \Joomla\CMS\HTML\HTMLHelper::_('select.option', '', Text::_('P_SELECT_ITEM'),'value', 'title'));
				}

				$html .= $this->_render_select($multi, $list, $this->value, $name);
				break;

			case 5:


				if($this->value)
				{
					$default = $this->_loadRecords($this->value, $loadedFromDb ? null : $section_id, $types);
				}
				$html .= $this->_render_popup($multi, $default, $section_id, $types, $name);
				break;

			case 10:
				if($this->value)
				{
					$default = $this->_loadRecords($this->value, $loadedFromDb ? null : $section_id, $types);
				}

				$html .= $this->_render_display($default, $name);
				break;
		}


		return $html;
	}

	/**
	 * Append the records in $this->value that are missing from $list.
	 *
	 * @param   array  $list  objects with value/title, as returned by getList()
	 *
	 * @return  array
	 */
	protected function _addRelatedToList(array $list)
	{
		$current = \Joomla\Utilities\ArrayHelper::toInteger((array) $this->value);
		$current = array_filter($current);

		if(empty($current))
		{
			return $list;
		}

		$listed  = array_map(static fn($item) => (int) $item->value, $list);
		$missing = array_diff($current, $listed);

		if(empty($missing))
		{
			return $list;
		}

		return array_merge($list, $this->_loadRecords($missing));
	}

	protected function _render_display($default, $name)
	{
		$li = array();
		foreach($default AS $record)
		{
			$li[] = htmlspecialchars((string) $record->title, ENT_QUOTES, 'UTF-8') . "<input type=\"hidden\" id=\"jformfields{$this->id}\" value=\"" . (int) $record->value . "\" name=\"{$name}\">";
		}
		//var_dump($li);
		if(!$li)
		{
			return;
		}

		if(count($li) == 1)
		{
			return implode(" ", $li);
		}
		else
		{
			return '<ul><li>' . implode("</li><li>", $li) . '</li></ul>';
		}
	}

	protected function _render_autocomplete($multi, $list, $default, $limit, $name,$FieldOptions = [])
	{
        $app = Factory::getApplication();

        $options['only_suggestions'] = 1;
        $options['can_add'] = isset($FieldOptions['can_add']) ? $FieldOptions['can_add'] : 0;
        $options['can_delete'] =  isset($FieldOptions['can_delete']) ? $FieldOptions['can_delete'] :  1;
        $options['suggestion_limit'] = $this->params->get('params.max_result', 10);
        $options['limit'] = $limit;
        $options['suggestion_url'] =  "index.php?option=com_joomcck&task=ajax.field_call&tmpl=component&field_id={$this->id}&func=onGetList&field={$this->type}&record_id=" . ($app->input->getCmd('option') == 'com_joomcck' ? $app->input->getInt('id', 0) : 0) . "&section_id=" . $app->input->getInt('section_id');

		$options['valueFieldName'] = 'value';
		$options['labelFieldName'] = 'title';
		$options['searchFieldName'] = 'title';

		return \Joomla\CMS\HTML\HTMLHelper::_('mrelements.pills', $name, "field_" . $this->id, $default, $list, $options);
	}

	/*
	 * $default : saved and default values
	 * $name: attr name value
	 */

	protected function _render_checkbox($multi, $list, $default, $name)
	{

		$type    = 'radio';
		$ch      = $html = array();
		$attribs = ($this->required ? ' required="true" ' : '');
		if($multi)
		{
			$type = 'checkbox';
			$name .= '[]';
			$attribs .= ' onchange="Joomcck.countFieldValues(jQuery(this), ' . $this->id . ', ' . $this->params->get('params.multi_limit', 0) . ', \'checkbox\');"';
		}

		$patern = '%s<div class="col-md-6"><label class="checkbox" for="field_%d_%d"><input type="%s" %s value="%s" name="%s" %s id="field_%d_%d"/> %s</label></div>%s';
		$i      = 0;

		foreach($list AS $k => $item)
		{
			$checked = NULL;
			if(in_array($item->value, $default))
			{
				$checked = ' checked="checked"';
			}
			$ch[] = sprintf($patern, ($i % 2 == 0 ? '<div class="row">' : NULL), $this->id, $k, $type, $checked, $item->value, $name, $attribs,
				$this->id, $k, htmlspecialchars($item->title, ENT_COMPAT, 'UTF-8'), ($i % 2 != 0 ? '</div>' : NULL));
			$i++;
		}
		$html[] = '<div id="form_field_list_' . $this->id . '">' . implode("\n", $ch) . ($i % 2 != 0 ? '</div>' : NULL) . '</div>';

		return implode("\n", $html);
	}

	protected function _render_popup($multi, $default, $section_id, $type_id, $name)
	{

		$name .= ($multi ? '[]' : NULL);
		$ids = array();

		foreach($default as $item)
		{
			$ids[] = $item->value;
		}

		$type_id = implode(',', $type_id);

		$data = [
			'id' => $this->id,
			'ids' => $ids,
			'name' => $name,
			'params' => $this->params,
			'multi' => $multi,
			'default' => $default,
			'section_id' => $section_id,
			'type_id' => $type_id
		];

		return Layout::render('core.fields.modalAdder',$data);

	}

	protected function _render_select($multi, $list, $default, $name)
	{
		$html = array();


		$attribs = ($this->required ? ' required="true" ' : '');
		if($multi)
		{
			$name .= '[]';
			$attribs .= ' class="elements-list form-select"';
			$attribs .= ' multiple="true"';
			$attribs .= ' onchange="Joomcck.countFieldValues(this, ' . $this->id . ', ' . $this->params->get('params.multi_limit', 0) . ', \'select\');"';
			$attribs .= ' size="' . (count($list) > 20 ? 20 : count($list)) . '"';
		}
		$html[] = '<joomla-field-fancy-select>';
		$html[] = \Joomla\CMS\HTML\HTMLHelper::_('select.genericlist', $list, $name, $attribs, 'value', 'title', $default);
		$html[] = '</joomla-field-fancy-select>';

		Factory::getApplication()->getDocument()->getWebAssetManager()
			->usePreset('choicesjs')
			->useScript('webcomponent.field-fancy-select');

		return implode("\n", $html);
	}

	protected function _render($client, $record, $field_id, $type_id, $section_id, $view_what)
	{
		$html = $links = array();
		$app  = Factory::getApplication();

		if(in_array($record->id, $this->_get_skiper()))
		{
			return NULL;
		}

		$app->input->set('_rrid', $record->id);
		$app->input->set('_rfid', $field_id);
		$app->input->set('_rmfid', $record->id);

		$api           = new JoomcckApi();
		$this->content = $api->records($section_id, $view_what, $this->params->get('params.orderby', 'r.ctime DESC'),
			$type_id, NULL, $this->params->get('params.cat_id', 0), $this->params->get('params.limit_' . $client, 10),
			$this->params->get('params.tmpl_' . $client)
		);

		$section = ItemsStore::getSection($section_id);
		$type    = ItemsStore::getType($type_id);

		$this->show_btn_new = $this->show_btn_exist = $this->show_btn_all = NULL;

		if(in_array($this->params->get('params.add_more_access'), Factory::getApplication()->getIdentity()->getAuthorisedViewLevels()))
		{
			$this->show_btn_new = TRUE;
		}
		if($this->params->get('params.add_more_access_auth') && (Factory::getApplication()->getIdentity()->get('id') == $record->user_id && $record->user_id))
		{
			$this->show_btn_new = TRUE;
		}
		if($this->params->get('params.add_more_access') == '-1' && Factory::getApplication()->getIdentity()->get('id') == $record->user_id && $record->user_id)
		{
			$this->show_btn_new = TRUE;
		}
		if(!$this->params->get('params.add_more_access_' . $client))
		{
			$this->show_btn_new = NULL;
		}

		if($this->_canAttachExisting($record))
		{
			$this->show_btn_exist = TRUE;
		}
		if(!$this->params->get('params.add_existing_access_' . $client))
		{
			$this->show_btn_exist = NULL;
		}

		if($this->show_btn_exist)
		{
			$ids                    = $this->_getRecordsIds($record->id, $field_id, $view_what);
			$this->content['total'] = count($ids);
			$this->content['ids']   = $ids;

			$limit = $this->params->get('params.multi_limit');

			if($this->type == 'child')
			{
				$limit = $this->params->get('params.multi_parent', 0) ? $this->params->get('params.multi_limit') : 1;
			}

			if($this->content['total'] >= $limit)
			{
				$this->show_btn_exist = NULL;
			}
		}


		if($this->content['html'] && ($this->content['total'] >= $this->params->get('params.limit_' . $client, 10)) && in_array($this->params->get('params.show_list_all'), Factory::getApplication()->getIdentity()->getAuthorisedViewLevels()) && $this->params->get('params.show_list_all_' . $client))
		{
			// comparability with easysocial
			$file = JPATH_SITE . '/components/com_joomcck/tables/field.php';
			require_once $file;
			$db    = Factory::getDbo();
			$field = new JoomcckTableField($db);
			$field->load($this->params->get('params.' . ($this->type == 'parent' ? 'child' : 'parent') . '_field'));
			$this->field_key = $field->key;

			switch($this->params->get('params.show_list_type'))
			{
				case 1:
					$url = 'index.php?option=com_joomcck&view=records';
					$url .= '&section_id=' . $section->id;
					$url .= '&task=records.filter';
					$url .= '&filter_name[0]=filter_type';
					$url .= '&filter_val[0]=' . $type->id;
					$url .= '&filter_name[1]=filter_' . $this->field_key;
					$url .= '&filter_val[1]=' . $record->id;
					$url .= '&Itemid=' . $section->params->get('general.category_itemid');

					break;
				default:
					$url = 'index.php?option=com_joomcck&view=records';
					$url .= '&view_what=show_all_' . ($this->type == 'child' ? 'parents' : 'children');
					$url .= '&section_id=' . $section->id;
					$url .= '&_rsid=' . $record->section_id;
					$url .= '&_rfaid=' . ($this->type == 'child' ? $this->id : $this->params->get('params.child_field'));
					$url .= '&Itemid=' . $section->params->get('general.category_itemid');
					break;
			}
			$this->show_btn_all = $url;

		}


		return $this->_display_output($client, $record, $type, $section);
	}

	public function validateField($value, $record, $type, $section)
	{
		if($this->params->get('params.multi_limit'))
		{
			if(is_array($value) && count($value) > $this->params->get('params.multi_limit'))
			{
				$this->setError(Text::sprintf('CSELECTLIMITF', $this->params->get('params.multi_limit'), $this->label));
			}
		}

		if($this->_hasForbiddenRelation($value, (int) (is_array($record) ? ($record['id'] ?? 0) : ($record->id ?? 0))))
		{
			$this->setError($this->label . ': ' . Text::_('JERROR_ALERTNOAUTHOR'));
		}

		return parent::validateField($value, $record, $type, $section);
	}

	/**
	 * Does the posted value add a relation to a record the user could not pick in the form?
	 * A relation may open restricted records (show_relate), so it must not be made up: a new one
	 * needs a record the user can see in the related section, or their own. Relations the record
	 * already has are kept.
	 */
	protected function _hasForbiddenRelation($value, $record_id)
	{
		$ids = array_unique(array_filter(\Joomla\Utilities\ArrayHelper::toInteger((array) $value)));

		if(!$ids || !in_array($this->type, ['child', 'parent'], true))
		{
			return false;
		}

		$db = Factory::getDbo();

		if($this->type == 'child')
		{
			$field_id = (int) $this->id;
			$section  = (int) $this->params->get('params.parent_section');
			$types    = [$this->params->get('params.parent_type')];
			$current  = "SELECT field_value FROM #__js_res_record_values WHERE record_id = {$record_id} AND field_id = {$field_id}";
		}
		else
		{
			$field_id = (int) $this->params->get('params.child_field');
			$section  = (int) $this->params->get('params.child_section');
			$types    = [MModelBase::getInstance('Fields', 'JoomcckModel')->getFieldTypeId($field_id)];
			$current  = "SELECT record_id FROM #__js_res_record_values WHERE field_value = '{$record_id}' AND field_id = {$field_id}";
		}

		if($record_id)
		{
			$db->setQuery($current);
			$ids = array_diff($ids, \Joomla\Utilities\ArrayHelper::toInteger($db->loadColumn()));
		}

		$user_id = (int) Factory::getApplication()->getIdentity()->get('id');

		if($ids && $user_id)
		{
			$db->setQuery('SELECT id FROM #__js_res_record WHERE user_id = ' . $user_id . ' AND id IN (' . implode(',', $ids) . ')');
			$ids = array_diff($ids, \Joomla\Utilities\ArrayHelper::toInteger($db->loadColumn()));
		}

		if(!$ids)
		{
			return false;
		}

		$visible = array_map(static fn($item) => (int) $item->value, $this->_loadRecords($ids, $section, $types));

		return (bool) array_diff($ids, $visible);
	}

	public function onJSValidate()
	{
		$js = "var selected{$this->id} = 0;";

		switch($this->params->get('params.input_mode'))
		{
			case 2:
				$js .= "\n\t\tselected{$this->id} = jQuery('#field_{$this->id}').val(); if(selected{$this->id}) selected{$this->id} = selected{$this->id}.split(',').length;";
				break;
			case 3:
				$js .= "\n\t\tselected{$this->id} = jQuery('input:checked', jQuery('#form_field_list_{$this->id}')).length;";
				break;
			case 5:
				$js .= "\n\t\tselected{$this->id} = jQuery('#parent_list{$this->id}').children('div.alert').length;";
				break;

			case 4:
				$js .= "\n\t\tselected{$this->id} = jQuery('#jformfields{$this->id} option:selected').length;";
				break;
			case 10:
				$js .= "\n\t\tselected{$this->id} = 1;";
				break;
		}
		if($js)
		{
			$js .= "\n\t\tif(!selected{$this->id}) {selected{$this->id} = jQuery('#jformfields{$this->id}').length;}";
		}
		if($this->required)
		{
			$js .= "\n\t\tif(!selected{$this->id}){hfid.push({$this->id}); isValid = false; errorText.push('" . addslashes(Text::sprintf('CFIELDREQUIRED', $this->label)) . "');}";
		}
		if($this->params->get('params.multi_limit'))
		{
			$js .= "\n\t\tif(selected{$this->id} > " . $this->params->get('params.multi_limit') . ") {hfid.push({$this->id}); isValid = false; errorText.push('" . addslashes(Text::sprintf('CSELECTLIMIT', $this->params->get('params.multi_limit'))) . "');}";
		}

		return $js;
	}

	public function onPrepareFullTextSearch($value, $record, $type, $section)
	{
		$value = $this->onPrepareSave($value, $record, $type, $section);

		if(!empty($value))
		{
			$titles = array_map(static fn($item) => $item->title, $this->_loadRecords($value));

			return implode(', ', $titles);
		}
	}

	public function onPrepareSave($value, $record, $type, $section)
	{

		// clean array from empty values
		if(is_array($value))
			ArrayHelper::clean_r($value);

		return $value;
	}

	public function onAttachExisting($params, $record)
	{
		if(!\Joomla\CMS\Session\Session::checkToken('request'))
		{
			$this->setError(Text::_('JINVALID_TOKEN'));

			return;
		}

		$params['record_id'] = (int) ($params['record_id'] ?? 0);
		$params['attach']    = (int) ($params['attach'] ?? 0);

		if(!in_array($this->type, ['child', 'parent'], true)
			|| empty($record->id) || (int) $record->id !== $params['record_id']
			|| (int) $record->type_id !== (int) $this->type_id
			|| !$this->_canAttachExisting($record))
		{
			$this->setError(Text::_('JERROR_ALERTNOAUTHOR'));

			return;
		}

		// The record to attach must be one the user can see in the related section.
		if($this->type == 'child')
		{
			$target_section = $this->params->get('params.parent_section');
			$target_types   = [$this->params->get('params.parent_type')];
		}
		else
		{
			$target_section = $this->params->get('params.child_section');
			$target_types   = [MModelBase::getInstance('Fields', 'JoomcckModel')->getFieldTypeId((int) $this->params->get('params.child_field'))];
		}

		if(!$this->_loadRecords([$params['attach']], (int) $target_section, $target_types)
			|| !$this->_canPickForAttach($params['attach'], $record))
		{
			$this->setError(Text::_('JERROR_ALERTNOAUTHOR'));

			return;
		}

		$table = Table::getInstance('Record_values', 'JoomcckTable');

		if($this->type == 'child')
		{
			$save['record_id']   = $params['record_id'];
			$save['field_value'] = $params['attach'];
			$save['field_id']    = $this->id;
			$view_what           = 'show_parents';
			$limit               = $this->params->get('params.multi_parent') ? $this->params->get('params.multi_limit') : 1;
		}
		else
		{
			$save['record_id']   = $params['attach'];
			$save['field_value'] = $params['record_id'];
			$save['field_id']    = $this->params->get('params.child_field');
			$view_what           = 'show_children';
			$limit               = $this->params->get('params.multi_limit', 1);
		}
		$save['field_type'] = 'child';

		$ids = $this->_getRecordsIds($params['record_id'], $save['field_id'], $view_what);

		if($limit < count($ids))
		{
			$this->setError('Limit reached.');

			return;
		}

		$table->load($save);

		if($table->id)
		{
			$this->setError('Already attached:' . print_r($save, TRUE));

			return;
		}

		$field = Table::getInstance('Field', 'JoomcckTable');
		$field->load($save['field_id']);

		$save['field_label'] = $field->label;
		$save['field_key'] 	= $field->key;
		$save['user_id'] 	= Factory::getApplication()->getIdentity()->get('id');
		$save['section_id'] = $this->_getChildSectionId($save['field_id']);
		$save['type_id'] 	= MModelBase::getInstance('Fields', 'JoomcckModel')->getFieldTypeId((int) $save['field_id']);



		if(!$table->save($save))
		{
			$this->setError('Cannot save');

			return;
		}

		CEventsHelper::notify('record', $this->type . '_attached', $record->id, $record->section_id, 0, 0, $this->id, $record, $this->params->get('params.notify_attach'));

		return 1;
	}

	/**
	 * May the current user attach existing records to $record through this field?
	 * Same rule as the "Attach existing" button.
	 *
	 * @param   object  $record
	 *
	 * @return  bool
	 */
	protected function _canAttachExisting($record)
	{
		$user    = Factory::getApplication()->getIdentity();
		$isOwner = $record->user_id && (int) $user->get('id') === (int) $record->user_id;
		$access  = $this->params->get('params.add_existing');

		if(in_array($access, $user->getAuthorisedViewLevels()))
		{
			return true;
		}

		return $isOwner && ($this->params->get('params.add_existing_auth') || $access == '-1');
	}

	/**
	 * Is $attach_id one of the records the "attach existing" popup offers for $record?
	 * Applies the popup's "strict to user" and "one parent per child" rules
	 * (views/elements/view.html.php::_records()).
	 *
	 * @param   int     $attach_id
	 * @param   object  $record     the record the existing one is attached to
	 *
	 * @return  bool
	 */
	protected function _canPickForAttach($attach_id, $record)
	{
		$user = Factory::getApplication()->getIdentity();

		if(!in_array($this->params->get('params.strict_to_user'), $user->getAuthorisedViewLevels()))
		{
			$user_id = (int) $user->get('id');

			if($this->params->get('params.strict_to_user_mode') > 1)
			{
				$user_id = (int) $record->user_id;

				if(!$user_id && $this->params->get('params.strict_to_user_mode') == 3)
				{
					$user_id = (int) $user->get('id');
				}
			}

			$attach = Table::getInstance('Record', 'JoomcckTable');
			$attach->load((int) $attach_id);

			if(!$user_id || (int) $attach->user_id !== $user_id)
			{
				return false;
			}
		}

		if($this->type == 'parent')
		{
			$child_field = Table::getInstance('Field', 'JoomcckTable');
			$child_field->load((int) $this->params->get('params.child_field'));
			$child_params = new Registry($child_field->params);

			if($child_params->get('params.multi_parent') == 0)
			{
				$db = Factory::getDbo();
				$db->setQuery(
					$db->getQuery(true)
						->select('COUNT(*)')
						->from($db->quoteName('#__js_res_record_values'))
						->where($db->quoteName('field_id') . ' = ' . (int) $child_field->id)
						->where($db->quoteName('record_id') . ' = ' . (int) $attach_id)
				);

				if($db->loadResult())
				{
					return false;
				}
			}
		}

		return true;
	}

	private function _getChildSectionId($field_id)
	{
		$db = Factory::getDbo();
		$query = $db->getQuery(true)
			->select($db->quoteName('section_id'))
			->from($db->quoteName('#__js_res_record_values'))
			->where($db->quoteName('field_id') . ' = ' . (int)$field_id)
			->where($db->quoteName('field_type') . ' = ' . $db->quote('child'));
		$db->setQuery($query);

		return $db->loadResult();
	}

	public function _get_skiper()
	{
		$app = Factory::getApplication();

		return $app->getUserState('skipers.all', array());
	}

	private function _getRecordsIds($record_id, $field_id, $view_what)
	{

        if(empty($field_id) || empty($record_id) || empty($view_what))
            return [];

		$record_id = (int)$record_id;
		$field_id = (int)$field_id;

		$db = Factory::getDbo();
		if($view_what == 'show_parents')
		{
			$query = $db->getQuery(true)
				->select($db->quoteName('field_value'))
				->from($db->quoteName('#__js_res_record_values'))
				->where($db->quoteName('record_id') . ' = ' . $record_id)
				->where($db->quoteName('field_id') . ' = ' . $field_id);
			$db->setQuery($query);
		}
		if($view_what == 'show_children')
		{
			$query = $db->getQuery(true)
				->select($db->quoteName('record_id'))
				->from($db->quoteName('#__js_res_record_values'))
				->where($db->quoteName('field_value') . ' = ' . $db->quote($record_id))
				->where($db->quoteName('field_id') . ' = ' . $field_id);
			$db->setQuery($query);
		}

		return $db->loadColumn();
	}

	public function onImportData($row, $params)
	{
		return 1;
	}

	public function onImport($value, $params, $record = NULL)
	{
		$values = $params->get('field.' . $this->id);

		if(!$values)
		{
			return;
		}

		return $values;
	}

	public function onImportForm($heads, $defaults)
	{
		$section = ($this->type == 'child' ? $this->params->get('params.parent_section') : $this->params->get('params.child_section'));
		$type = ($this->type == 'child' ? $this->params->get('params.parent_type') : MModelBase::getInstance('Fields', 'JoomcckModel')->getFieldTypeId($this->params->get('params.child_field')));

		$out = $this->_render_input(5, "import[field][{$this->id}][]", $section, $type, $this->params->get('params.multi_parent', 1));

		return $out;
	}
}
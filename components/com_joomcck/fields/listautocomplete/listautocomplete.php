<?php
/**
 * Joomcck by joomcoder
 * a component for Joomla! 1.7 - 2.5 CMS (http://www.joomla.org)
 * Author Website: https://www.joomcoder.com/
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license   GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

use Joomla\Utilities\ArrayHelper;

defined('_JEXEC') or die();
require_once JPATH_ROOT . '/components/com_joomcck/library/php/fields/joomcckselectable.php';

class JFormFieldCListautocomplete extends CFormFieldSelectable
{

	/**
	 * Methods the public field dispatchers may call on this field (see
	 * CFormField::dispatchWhitelist(); everything else is denied).
	 */
	protected function dispatchWhitelist()
	{
		return array_merge_recursive(parent::dispatchWhitelist(), array(
			'ajax' => array('onGetSqlValues')
		));
	}


	public function getInput()
	{

		$options['only_suggestions'] = $this->params->get('params.only_values', 0);
		$options['suggestion_limit'] = $this->params->get('params.max_result', 10);
		$options['limit']            = $this->params->get('params.max_items', 10);

		$out = [];
		if ($this->params->get('params.sql_source'))
		{
			$options['suggestion_url'] = "index.php?option=com_joomcck&task=ajax.field_call&tmpl=component&field_id={$this->id}&func=onGetSqlValues&field=listautocomplete";
		}
		else
		{
			$list = explode("\n", str_replace("\r", "", $this->params->get('params.values', '')));
			$list = array_values($list);
			$out  = $this->_getPillValues($list, 1);


		}


		if ($this->isnew && $this->params->get('params.default_val',''))
		{
			$this->value[] = $this->params->get('params.default_val');
		}

		// we use here tomselect layout
		$this->inputvalue = \Joomla\CMS\HTML\HTMLHelper::_(
			'mrelements.pills',
			"jform[fields][{$this->id}]",
			"field_" . $this->id,
			$out,
			$this->value,
			$options,
			$this->params
		);

		return $this->_display_input();
	}

	public function onJSValidate()
	{
		$js = "\n\t\tvar lac{$this->id} = jQuery('[name^=\"jform\\\\[fields\\\\]\\\\[$this->id\\\\]\"]').val();";
		if ($this->required)
		{
			$js .= "\n\t\tif(!lac{$this->id}){hfid.push({$this->id}); isValid = false; errorText.push('" . addslashes(\Joomla\CMS\Language\Text::sprintf("CFIELDREQUIRED", $this->label)) . "');}";
		}

		return $js;
	}

	public function validateField($value, $record, $type, $section)
	{
		if ($this->params->get('params.max_items', 0) && (is_array($value) && count($value) > $this->params->get('params.max_items')))
		{
			$this->setError(\Joomla\CMS\Language\Text::sprintf("L_ITEMSLIMITMSG", $this->label));

			return false;
		}

		return parent::validateField($value, $record, $type, $section);
	}

	public function onGetSqlValues($post)
	{
		// The option list feeds the record form: only for users who may fill in
		// this field (submit or edit access). It runs the administrator's SQL.
		$levels = \Joomla\CMS\Factory::getApplication()->getIdentity()->getAuthorisedViewLevels();
		if(!in_array($this->params->get('core.field_submit_access', 1), $levels) && !in_array($this->params->get('core.field_edit_access', 1), $levels))
		{
			$this->setError(\Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR'));

			return array();
		}

		if ($this->params->get('params.sql_source'))
		{
			$db   = \Joomla\CMS\Factory::getDbo();
			$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
			$sql  = $this->params->get('params.sql', "SELECT 1 AS id, 'No sql query entered' AS text");
			$sql  = str_replace('[USER_ID]', $user->get('id', 0), $sql);
			$db->setQuery($sql);
			$out = $db->loadObjectList();
		}
		else
		{
			$list = explode("\n", str_replace("\r", "", $this->params->get('params.values', '')));
			$list = array_values($list);
			$out  = $this->_getPillValues($list);
		}

		// adapt to autocomplete
		if (is_array($out))
		{

			$autoCompleteResult = [];

			foreach ($out as $item)
			{

				if (is_array($item))
				{
					$autoCompleteResult[] = ['id' => $item['id'], 'text' => $item['title']];
				}
				else
				{
					$autoCompleteResult[] = ['id' => $item, 'text' => $item];
				}


			}

			return $autoCompleteResult;

		}

		return $out;
	}

	public function onImportData($row, $params)
	{
		return $row->get($params->get('field.' . $this->id . '.fname'));
	}

	public function onImport($value, $params, $record = null)
	{
		$values = explode($params->get('field.' . $this->id . '.separator', ','), $value);
		ArrayHelper::clean_r($values);

		return $values;
	}

	public function onImportForm($heads, $defaults, $record = null)
	{
		$out = $this->_import_fieldlist($heads, $defaults->get('field.' . $this->id . '.fname'), 'fname');
		$out .= sprintf('<div class="mt-2"><small class="text-muted">%s</small></div><input type="text" name="import[field][%d][separator]" value="%s" class="form-control" style="width:80px;">',
			\Joomla\CMS\Language\Text::_('CMULTIVALFIELDSEPARATOR'), $this->id, $defaults->get('field.' . $this->id . '.separator', ','));

		return $out;
	}

}

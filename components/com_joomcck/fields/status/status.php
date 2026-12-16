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
require_once JPATH_ROOT . '/components/com_joomcck/library/php/fields/joomcckfield.php';


class JFormFieldCStatus extends CFormField
{

	/**
	 * Methods the public field dispatchers may call on this field (see
	 * CFormField::dispatchWhitelist(); everything else is denied).
	 */
	protected function dispatchWhitelist()
	{
		return array_merge_recursive(parent::dispatchWhitelist(), array(
			'ajax' => array('_changeStatus')
		));
	}


	public $out;
	public $statuses;
	public $color;
	public $clienttype;
	public $type_default;

	public function getInput()
	{
		$doc = \Joomla\CMS\Factory::getDocument();
		$app = \Joomla\CMS\Factory::getApplication();
		if($app->input->get('id', 0))
		{
			$this->record = ItemsStore::getRecord($app->input->get('id'));
		}
		$params = $this->params;

		$this->user    = \Joomla\CMS\Factory::getApplication()->getIdentity();
		$this->default = !$this->value ? $params->get('params.default', 1) : $this->value;

		$statuses    = $color = array();
		$statuses[1] = $params->get('params.status1');
		$statuses[2] = $params->get('params.status2');
		$statuses[3] = $params->get('params.status3');
		$statuses[4] = $params->get('params.status4');
		$statuses[5] = $params->get('params.status5');
		$statuses[6] = $params->get('params.status6');
		foreach($statuses as $key => $status)
		{
			$val            = explode('^', (string) $status);
			$statuses[$key] = \Joomla\CMS\Language\Text::_($val[0]);
			$color[$key]    = isset($val[1]) ? $val[1] : FALSE;
		}
		if($params->get('params.sort') == 2)
		{
			asort($statuses);
		}
		if($params->get('params.sort') == 3)
		{
			rsort($statuses);
		}

		$this->statuses = $statuses;

		return $this->_display_input();

	}

	public function onJSValidate()
	{
		$js = '';
		if($this->required)
		{
			$js .= "\n\t\tif($('field_{$this->id}').value == ''){hfid.push({$this->id}); isValid = false; errorText.push('" . addslashes(\Joomla\CMS\Language\Text::sprintf('CFIELDREQUIRED', $this->label)) . "');}";
		}

		return $js;
	}

	public function validateField($value, $record, $type, $section)
	{
		return parent::validateField($value, $record, $type, $section);
	}

	public function onPrepareSave($value, $record, $type, $section)
	{
		$value = !$value ? $this->params->get('params.default', 1) : $value;

		return $value;
	}

	public function onStoreValues($validData, $record)
	{
		$value = !$this->value ? $this->params->get('params.default', 1) : $this->value;

		if($this->params->get('params.sql_action_on_save', 0))
		{
			$this->_runSql($value, $record);
		}

		if(!\Joomla\CMS\Factory::getApplication()->input->get('id') && \Joomla\CMS\Factory::getApplication()->input->get('view') == 'form')
		{
			$this->_sendAlert($value, $record);
		}

		return $value;
	}

	public function onFilterWornLabel($section)
	{
		$value = $this->value;
		$label = array();
		settype($value, 'array');
		foreach($value as $val)
		{
			$c = explode('^', $this->params->get('params.status' . $val));
			ArrayHelper::clean_r($c);
			$label[] = (isset($c[1]) ? "<SPAN style=\"color:{$c[1]}\">" . \Joomla\CMS\Language\Text::_($c[0]) . "</SPAN>" : \Joomla\CMS\Language\Text::_($c[0]));
		}
		$value = implode(', ', $label);

		return $value;


	}

	public function onFilterWhere($section, &$query)
	{
		$value = $this->value;
		ArrayHelper::trim_r($value);
		ArrayHelper::clean_r($value);

		if(!$value)
		{
			return NULL;
		}

		$db = \Joomla\CMS\Factory::getDbo();
		foreach($value as $text)
		{
			$sql[] = "field_value = " . $db->quote($text);
		}

		$ids = $this->getIds("SELECT record_id FROM #__js_res_record_values WHERE (" . implode(' OR ', $sql) . ") AND section_id = " . (int)$section->id . " AND field_key = " . $db->quote($this->key));

		return $ids;
	}

	public function onRenderFilter($section, $module = FALSE)
	{
		$db     = \Joomla\CMS\Factory::getDbo();
		$params = $this->params;
		$query  = $db->getQuery(TRUE);

		$query->select('field_value');
		$query->from('#__js_res_record_values');
		$query->where("section_id = " . (int)$section->id);
		$query->where("`field_key` = " . $db->quote($this->key));
		$query->group('field_value');

		if($this->params->get('params.filter_show_number', 1))
		{
			$query->select('count(record_id) as num');
		}
		$db->setQuery($query);

		$this->values = $values = $db->loadObjectList();
		if(!$this->values)
		{
			return;
		}

		return $this->_display_filter($section, $module);
	}

	public function onPrepareFullTextSearch($value, $record, $type, $section)
	{
		$value = !$this->value ? $this->params->get('params.default', 1) : $this->value;

		return \Joomla\CMS\Language\Text::_($this->params->get('params.status' . $value));

	}

	public function onRenderFull($record, $type, $section)
	{
		$user   = \Joomla\CMS\Factory::getApplication()->getIdentity();
		$params = $this->params;
		if($params->get('params.moderator', 3) && in_array($params->get('params.moderator', 3), $user->getAuthorisedViewLevels()))
		{
			if($this->value == $params->get('params.default', 1) && $this->request->getCmd('view') != 'diff')
			{
				if($params->get('params.change_default', 2))
				{
					$post = array(
						'from'      => $this->value, 'to' => $params->get('params.change_default', 2),
						'record_id' => $record->id, 'section_id' => $section->id, 'ajax' => FALSE
					);
					if($this->_changeStatus($post) == TRUE)
					{
						$this->value = $params->get('params.change_default', 2);
					}
				}
			}
		}
		$out = $this->_getStatusView('full', $record, $type, $section);

		return $out;
	}

	public function onRenderList($record, $type, $section)
	{
		return $this->_getStatusView('list', $record, $type, $section);
	}

	private function _getStatusView($client, $record, $type, $section)
	{
		if(!$this->value)
		{
			return;
		}
		$this->record = $record;
		$this->user   = \Joomla\CMS\Factory::getApplication()->getIdentity();
		$params       = $this->params;
		$out          = array();

		$val   = explode('^', $params->get('params.status' . $this->value));
		$value = $value_color = \Joomla\CMS\Language\Text::_($val[0]);

		if(isset($val[1]))
		{
			$value = '<span style="color: ' . $val[1] . '">' . $value . '</span>';
		}

		if($this->params->get('params.filter_enable'))
		{
			$tip = ($this->params->get('params.filter_tip') ?
				\Joomla\CMS\Language\Text::sprintf($this->params->get('params.filter_tip'), '<b>' . \Joomla\CMS\Language\Text::_($this->label) . '</b>', $value) :
				NULL
			);
			switch($this->params->get('params.filter_linkage'))
			{
				case 1 :
					$value = FilterHelper::filterLink('filter_' . $this->id, $this->value, strip_tags($value), $this->type_id, $tip, $section);
					break;

				case 2 :
					$value = $value . ' ' . FilterHelper::filterButton('filter_' . $this->id, $this->value, $this->type_id, $tip, $section, $this->params->get('params.filter_icon', 'funnel-small.png'));
					break;
			}
		}

		$path = \Joomla\CMS\Uri\Uri::root() . 'components/com_joomcck/fields/status/icons/';

		$type_default = $client == 'full' ? 3 : 1;

		switch($params->get('params.' . $client, $type_default))
		{
			case 1 :
				$out[] = \Joomla\CMS\HTML\HTMLHelper::image($path . $params->get('params.icon' . $this->value), strip_tags($value), array(
					'class' => 'hasTip',
					'title' => strip_tags($value),
					'align' => 'absmiddle'
				));
				break;
			case 2 :
				$out[] = $value;
				break;
			case 3 :
				$out[] = \Joomla\CMS\HTML\HTMLHelper::image($path . $params->get('params.icon' . $this->value), strip_tags($value), array(
						'class' => 'hasTip',
						'title' => strip_tags($value),
						'align' => 'absmiddle'
					)) . ' ';
				$out[] = $value;
				break;
		}

		$this->out = implode($out);

		$statuses    = $color = array();
		$statuses[1] = $params->get('params.status1');
		$statuses[2] = $params->get('params.status2');
		$statuses[3] = $params->get('params.status3');
		$statuses[4] = $params->get('params.status4');
		$statuses[5] = $params->get('params.status5');
		$statuses[6] = $params->get('params.status6');
		foreach($statuses as $key => $status)
		{

			$status = !empty($status) ? $status : '';

			$val            = explode('^', $status);
			$statuses[$key] = \Joomla\CMS\Language\Text::_($val[0]);
			$color[$key]    = isset($val[1]) ? $val[1] : FALSE;
		}

		if($params->get('params.sort') == 2)
		{
			asort($statuses);
		}
		if($params->get('params.sort') == 3)
		{
			rsort($statuses);
		}

		$this->statuses     = $statuses;
		$this->color        = $color;
		$this->clienttype   = $client;
		$this->type_default = $type_default;

		return $this->_display_output($client, $record, $type, $section);
	}

	public function _changeStatus($post, $record = null)
	{
		// Acts on the record the dispatcher has access-checked, never on ids from the
		// request (the section used for the moderator check came from the request,
		// so a moderator of one section could change statuses in another), and
		// needs the CSRF token.
		if(empty($record->id) || !FieldDispatch::checkToken())
		{
			$this->setError(\Joomla\CMS\Language\Text::_('ST_STATUSNORIGHTS'));

			return;
		}

		$to     = (int) @$post['to'];
		$params = $this->params;

		$this->record = $record;

		if(!$params->get('params.status' . $to) || !$this->checkStatus($params->get('params.access' . $to)))
		{
			$this->setError(\Joomla\CMS\Language\Text::_('ST_STATUSNORIGHTS'));

			return;
		}
		$record_id  = (int) $record->id;
		$section_id = (int) $record->section_id;
		$user       = \Joomla\CMS\Factory::getApplication()->getIdentity();

		$table_rec = \Joomla\CMS\Table\Table::getInstance('Record', 'JoomcckTable');
		$table_rec->load($record_id);

		if(in_array($to, $params->get('params.rsubscribe', array())))
		{
			CSubscriptionsHelper::subscribe_record($table_rec);
		}
		if(in_array($to, $params->get('params.runsubscribe', array())))
		{
			CSubscriptionsHelper::unsubscribe_record($table_rec);
		}

		$rfields            = json_decode($table_rec->fields, TRUE);
		$rfields[$this->id] = $to;
		$table_rec->fields  = json_encode($rfields);

		if($params->get('core.searchable', 0))
		{
			$table_rec->fieldsdata = str_replace(\Joomla\CMS\Language\Text::_($this->params->get('params.status' . $this->value)), \Joomla\CMS\Language\Text::_($this->params->get('params.status' . $to)), $table_rec->fieldsdata);
		}

		if($params->get('params.block_comment') == $to)
		{
			$rec_params = new \Joomla\Registry\Registry($table_rec->params);
			$rec_params->set('comments.comments_access_post', 0);

			$table_rec->params = $rec_params->toString();
		}
		$table_rec->store();

		$table = \Joomla\CMS\Table\Table::getInstance('Record_values', 'JoomcckTable');
		$table->load(array('field_id' => $this->id, 'record_id' => $record_id, 'section_id' => $section_id));
		$table->field_value = $to;

		if(!$table->store())
		{
			$this->setError(\Joomla\CMS\Language\Text::_('ST_STATUSWASCHANGED'));

			return;
		}

		if($params->get('params.sql_action_s' . $to, FALSE) && $params->get('params.sql_source_s' . $to))
		{
			$db      = \Joomla\CMS\Factory::getDbo();
			$queries = explode(";", $params->get('params.sql_source_s' . $to));
			foreach($queries AS $sql)
			{
				$sql = str_replace(array('[ID]', '[RECORD_ID]', '[USER_ID]', '[AUTHOR_ID]', '[PARENT_ID]'),
					array(
						$table->id,
						$record_id,
						$user->get('id', 0),
						$table_rec->user_id,
						$table_rec->parent_id
					), $sql
				);
				$db->setQuery($sql);
				$db->execute();
			}
		}

		if($params->get('params.notified') && $params->get('params.notify') != '' && in_array($to, $params->get('params.notify')))
		{
			$table_rec->status = $to;
			CEventsHelper::notify('record', CEventsHelper::_FIELDS_STATUS_CHANGED, $record_id, $section_id, $this->request->getInt('cat_id'), 0, $this->id, $table_rec, $params->get('params.notified'), $table_rec->user_id);
		}

		ATlog::log($table_rec, ATlog::FLD_STATUSCHANGE, 0, $this->id);

		$this->_sendAlert($to);

		if(!empty($post['ajax']))
		{
			$type         = in_array(@$post['view_type'], array('full', 'list'), true) ? $post['view_type'] : 'list';
			$out          = array();
			$value        = explode('^', $params->get('params.status' . $to));
			$status       = (isset($value[1])) ? '<span style="color: ' . $value[1] . '">' . $value[0] . '</span>' : $value[0];
			$value        = $value[0];
			$path         = \Joomla\CMS\Uri\Uri::root() . 'components/com_joomcck/fields/status/icons/';
			$type_default = $type == 'full' ? 3 : 1;
			switch($params->get('params.' . $type, $type_default))
			{
				case 1 :
					$out[] = \Joomla\CMS\HTML\HTMLHelper::image($path . $params->get('params.icon' . $to), $value, array(
						'class' => 'hasTip',
						'title' => $value,
						'align' => 'absmiddle'
					));
					break;
				case 2 :
					$out[] = $status;
					break;
				case 3 :
					$out[] = \Joomla\CMS\HTML\HTMLHelper::image($path . $params->get('params.icon' . $to), $value, array(
							'class' => 'hasTip',
							'title' => $value,
							'align' => 'absmiddle'
						)) . ' ';
					$out[] = $status;
					break;
			}

			return implode('', $out);
		}

		return TRUE;
	}

	public function onComment($record, $section)
	{
		$user   = \Joomla\CMS\Factory::getApplication()->getIdentity();
		$params = $this->params;
		if($params->get('params.moderator', 3) && in_array($params->get('params.moderator', 3), $user->getAuthorisedViewLevels()))
		{
			if($params->get('params.add_comment', 2))
			{
				$post = array(
					'from'      => $this->value, 'to' => $params->get('params.add_comment', 2),
					'record_id' => $record->id, 'section_id' => $section->id, 'ajax' => FALSE
				);
				$this->_changeStatus($post);
			}
		}
	}

	public function onNotification($text, $event)
	{
		$value = explode('^', $this->params->get('params.status' . $event->params->get('status', 1), ''));
		ArrayHelper::clean_r($value);
		if($value)
		{
			$status = (isset($value[1])) ? '<span style="color: ' . $value[1] . '">' . $value[0] . '</span>' : $value[0];
			$text   = str_replace('[STATUS]', "<b>\"{$status}\"</b>", $text);
		}

		return $text;
	}

	public function checkStatus($access, $act = 'submit')
	{
		if(!$access)
		{
			return FALSE;
		}

		$app  = \Joomla\CMS\Factory::getApplication();
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		if(in_array($this->params->get('params.moderator', 3), $user->getAuthorisedViewLevels()))
		{
			return TRUE;
		}

		$section_id = !empty($this->record->section_id) ? (int) $this->record->section_id : $app->input->getInt('section_id');
		if($section_id && MECAccess::allowRestricted($user, ItemsStore::getSection($section_id)))
		{
			return TRUE;
		}

		if($app->input->get('ajax'))
		{
			$act = 'edit';
		}

		if($app->input->get('id'))
		{
			$act = 'edit';
		}

		if(!in_array($this->params->get('core.field_' . $act . '_access', 1), $user->getAuthorisedViewLevels()))
		{
			return FALSE;
		}

		if(in_array($access, $user->getAuthorisedViewLevels()))
		{
			return TRUE;
		}

		if(!isset($this->record->user_id) && $app->input->get('record_id', FALSE))
		{
			$this->record = ItemsStore::getRecord($app->input->get('record_id'));
		}

		if(in_array($access, array(-1, 3)) && ((!empty($this->record->user_id) && $this->record->user_id == $user->get('id')) || !isset($this->record->user_id)))
		{
			return TRUE;
		}

		return FALSE;
	}

	private function _sendAlert($to, $record = NULL)
	{
		$body = $this->params->get('params.emailbody' . $to, '');
		$body = \Joomla\String\StringHelper::trim($body);

		if(!$body)
		{
			return;
		}
		$app          = \Joomla\CMS\Factory::getApplication();
		$this->record = $record ? $record : ItemsStore::getRecord($app->input->get('record_id'));

		$send_to = $this->params->get('params.sendto', 1);
		$emails  = array();
		switch($send_to)
		{
			case 1:
				$emails[] = \Joomla\CMS\Factory::getUser($this->record->user_id)->get('email');
				break;
			case 2:
				$fields_model = MModelBase::getInstance('Tfields', 'JoomcckModel');
				$fields       = $fields_model->getRecordFields($this->record);
				foreach($fields as $id => $field)
				{
					if($field->type == 'email')
					{
						$emails[] = $field->value;
					}
				}
				break;
			case 3:
				$emails[] = $this->params->get('params.custom_email', FALSE);
				break;
		}

		ArrayHelper::clean_r($emails);

		if(empty($emails))
		{
			return;
		}

		$mailer   = \Joomla\CMS\Factory::getMailer();
		$from     = \Joomla\CMS\Factory::getConfig()->get('mailfrom');
		$fromName = \Joomla\CMS\Factory::getConfig()->get('fromname');
		$mailer->SetFrom($from, $fromName);
		foreach($emails as $email)
		{
			$mailer->AddAddress($email);
		}
		$mailer->setSubject($this->params->get('params.email_subject'));
		$mailer->IsHTML();

		$url  = \Joomla\CMS\Uri\Uri::root() . Url::record($this->record);
		$link = \Joomla\CMS\HTML\HTMLHelper::link($url, $this->record->title);
		$body = \Joomla\CMS\Language\Text::_($body);
		$body = str_replace(
			array('[USERNAME]', '[LINK]', '[TITLE]', '[URL]'),
			array(\Joomla\CMS\Factory::getUser($this->record->user_id)->get('name'), $link, $this->record->title, $url),
			$body
		);
		$mailer->setBody($body);
		$mailer->Send();
	}

	protected function _getVal($value, $html = TRUE)
	{
		$value = $this->params->get('params.status' . $value, 0);
		$c     = explode('^', $value);
		ArrayHelper::clean_r($c);

		$label = $c[0];

		$label = \Joomla\CMS\Language\Text::_($label);

		if($html && isset($c[1]))
		{
			$label = "<span style=\"color:{$c[1]}\">{$label}</SPAN>";
		}

		return $label;
	}

	public function onImport($value, $params, $record = NULL)
	{
		return (int)$value;
	}

	public function onImportForm($heads, $defaults)
	{
		return $this->_import_fieldlist($heads, $defaults->get('field.' . $this->id));
	}

	private function _runSql($to, $table_rec, $record_values_id = NULL)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
		if(!$record_values_id)
		{
			$table = \Joomla\CMS\Table\Table::getInstance('Record_values', 'JoomcckTable');
			$table->load(array('field_id' => $this->id, 'record_id' => $table_rec->id, 'section_id' => $table_rec->section_id));
			$record_values_id = $table->id;
		}

		if($this->params->get('params.sql_action_s' . $to, FALSE) && $this->params->get('params.sql_source_s' . $to))
		{
			$db      = \Joomla\CMS\Factory::getDbo();
			$queries = explode(";", $this->params->get('params.sql_source_s' . $to));
			foreach($queries AS $sql)
			{
				$sql = str_replace(array('[ID]', '[RECORD_ID]', '[USER_ID]', '[AUTHOR_ID]', '[PARENT_ID]'),
					array(
						$record_values_id,
						$table_rec->id,
						$user->get('id', 0),
						$table_rec->user_id,
						$table_rec->parent_id
					), $sql
				);
				$db->setQuery($sql);
				$db->execute();
			}
		}
	}
}
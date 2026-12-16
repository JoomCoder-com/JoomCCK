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

jimport('joomla.mail.helper');
require_once JPATH_ROOT . '/components/com_joomcck/library/php/fields/joomcckfield.php';

class JFormFieldCUrl extends CFormField
{

	/**
	 * Methods the public field dispatchers may call on this field (see
	 * CFormField::dispatchWhitelist(); everything else is denied).
	 */
	protected function dispatchWhitelist()
	{
		return array_merge_recursive(parent::dispatchWhitelist(), array(
			'ajax' => array('_gettitle', 'onFilterData'),
			'call' => array('_redirect')
		));
	}


	public $labels;
	public $author;
	public $url;

	public function getInput()
	{
		$document = \Joomla\CMS\Factory::getDocument();
		$document->addScript(\Joomla\CMS\Uri\Uri::root(TRUE) . '/components/com_joomcck/fields/url/assets/url.js');
		$user   = \Joomla\CMS\Factory::getApplication()->getIdentity();
		$params = $this->params;

		$labels = explode("\n", $params->get('params.default_labels', ''));

		ArrayHelper::clean_r($labels);
		ArrayHelper::trim_r($labels);

		$this->labels = $labels;

		return $this->_display_input();
	}

	public function onJSValidate()
	{
		$js = "\n\t\t" . 'var vals' . $this->id . ' = 0;
		jQuery.each(jQuery("#url-list' . $this->id . '").children("div.url-item"), function(key, val){
			if(jQuery(jQuery("input", val)[0]).val()) {
				vals' . $this->id . '++;
			}
		});';
		if($this->required)
		{
			$js .= "\n\t\tif(vals{$this->id} === 0){hfid.push({$this->id}); isValid = false; errorText.push('" . addslashes(\Joomla\CMS\Language\Text::sprintf('CFIELDREQUIRED', $this->label)) . "');}";
		}
		$limit = $this->params->get('params.limit');
		if($limit > 0)
		{
			$js .= "\n\t\tif(vals{$this->id} > {$limit}){hfid.push({$this->id}); isValid = false; errorText.push('" . addslashes(\Joomla\CMS\Language\Text::sprintf('U_REACHEDLIMIT', $limit)) . "');}";
		}

		return $js;
	}

	public function validateField($value, $record, $type, $section)
	{
		$vals = 0;
		if($value)
		{
			foreach($value as $i => $val)
			{
				if(!empty($val['url']))
				{
					$vals++;
				}
			}
		}
		if($this->required && !$vals)
		{
			$this->setError(\Joomla\CMS\Language\Text::sprintf('CFIELDNOTENTERED', $this->label));

			return FALSE;
		}
		if($limit = $this->params->get('params.limit'))
		{
			if($limit > 0 && $vals > $limit)
			{
				$this->setError(\Joomla\CMS\Language\Text::sprintf('U_REACHEDLIMIT', $this->label));

				return FALSE;
			}
		}

		return parent::validateField($value, $record, $type, $section);
	}

	public function onStoreValues($validData, $record)
	{
		$value = array();
		foreach($this->value as $val)
		{
			$value[] = $val['url'];
		}

		return $value;
	}

	public function onPrepareSave($value, $record, $type, $section)
	{
		if(!is_array($value))
		{
			return array();
		}

		foreach($value as $i => $val)
		{
			if(empty($val['url']) || $val['url'] == 'http://')
			{
				unset($value[$i]);
				continue;
			}
			//$value[$i]['url'] = str_replace('http://', '', $val['url']);
			if($this->params->get('params.link_redirect', 0) && !isset($val['hits']))
			{
				$value[$i]['hits'] = 0;
			}

		}

		if(!count($value))
		{
			return array();
		}


		foreach($value as $i => $val)
		{
			$array[] = $val;
		}

		return $array;
	}

	public function onFilterWornLabel($section)
	{
		return $this->value;
	}

	public function onFilterWhere($section, &$query)
	{
		$db = \Joomla\CMS\Factory::getDbo();
		$ids = $this->getIds("SELECT record_id FROM #__js_res_record_values WHERE field_value = " . $db->quote($this->value) . " AND section_id = " . (int)$section->id . " AND field_key = " . $db->quote($this->key));

		return $ids;
	}

	public function onRenderFilter($section, $module = FALSE)
	{
		return $this->_display_filter($section, $module);
	}

	public function onPrepareFullTextSearch($value, $record, $type, $section)
	{
		if(!is_array($value))
		{
			return array();
		}

		$out = array();
		foreach($value AS $link)
		{
			$link  = new \Joomla\Registry\Registry($link);
			$out[] = $link->get('label', $link->get('url'));
		}

		return implode(', ', $out);
	}

	public function onRenderFull($record, $type, $section)
	{
		return $this->_render('full', $record, $type, $section);
	}

	public function onRenderList($record, $type, $section)
	{
		return $this->_render('list', $record, $type, $section);
	}

	private function _render($client, $record, $type, $section)
	{
		if(!count((array)$this->value))
		{
			return;
		}

		return $this->_display_output($client, $record, $type, $section);
	}

	/**
	 * Fetch a page's <title> for the URL field's "get title" button (assets/url.js).
	 * Hardened against server-side request forgery: logged-in users with the CSRF
	 * token only, http(s) on the standard ports only, the host must resolve to
	 * public addresses only (no loopback, private, link-local or reserved ranges)
	 * and the request is pinned to the checked address, no redirects, short
	 * timeout, limited read. Before, any visitor could make the
	 * site fetch any URL (internal services included) and read back its title.
	 */
	public function _gettitle($post)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		if(!$user->get('id') || !FieldDispatch::checkToken())
		{
			$this->setError(\Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR'));

			return '';
		}

		$url = trim((string) @$post['url']);
		if($url !== '' && !preg_match('#^https?://#i', $url))
		{
			$url = 'http://' . $url;
		}

		$parts = parse_url($url);
		if(empty($parts['host']) || !in_array(strtolower(@$parts['scheme']), array('http', 'https'), true) || !empty($parts['user']) || !empty($parts['pass']))
		{
			return 'Could not open URL';
		}

		$port = isset($parts['port']) ? (int) $parts['port'] : (strtolower($parts['scheme']) === 'https' ? 443 : 80);
		if(!in_array($port, array(80, 443), true) || !function_exists('curl_init'))
		{
			return 'Could not open URL';
		}

		// Resolve once, require every address to be public, then make cURL connect to
		// exactly that checked address (CURLOPT_RESOLVE). Letting the HTTP client look
		// the name up again would allow DNS rebinding: a public answer for the check,
		// an internal one for the request.
		$host = trim($parts['host'], '[]');
		$ips  = $this->_publicIps($host);
		if(!$ips)
		{
			return 'Could not open URL';
		}
		$ip = $ips[0];

		$body = '';
		$ch   = curl_init();
		curl_setopt_array($ch, array(
			CURLOPT_URL            => $url,
			CURLOPT_RESOLVE        => array($host . ':' . $port . ':' . (strpos($ip, ':') !== false ? '[' . $ip . ']' : $ip)),
			CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
			CURLOPT_FOLLOWLOCATION => false,
			CURLOPT_CONNECTTIMEOUT => 5,
			CURLOPT_TIMEOUT        => 8,
			CURLOPT_USERAGENT      => 'JoomCCK',
			CURLOPT_SSL_VERIFYPEER => true,
			CURLOPT_SSL_VERIFYHOST => 2,
			CURLOPT_WRITEFUNCTION  => function($ch, $chunk) use (&$body) {
				$body .= $chunk;

				// Stop reading once the title is in or 256 KB have arrived.
				return (stripos($body, '</title>') !== false || strlen($body) > 262144) ? 0 : strlen($chunk);
			},
		));
		curl_exec($ch);
		curl_close($ch);

		if(!preg_match("/<title[^>]*>(.*)<\\/title>/isU", $body, $out))
		{
			return $body === '' ? 'Could not open URL' : '';
		}

		return trim(html_entity_decode(strip_tags($out[1]), ENT_QUOTES, 'UTF-8'));
	}

	/**
	 * The host's addresses, or an empty array if it does not resolve or if ANY
	 * address is loopback, private, link-local or otherwise reserved.
	 */
	private function _publicIps($host)
	{
		$ips = filter_var($host, FILTER_VALIDATE_IP) ? array($host) : array();

		if(!$ips)
		{
			$records = @dns_get_record($host, DNS_A + DNS_AAAA);
			foreach((array) $records as $r)
			{
				if(!empty($r['ip']))   $ips[] = $r['ip'];
				if(!empty($r['ipv6'])) $ips[] = $r['ipv6'];
			}
			if(!$ips)
			{
				$ips = (array) @gethostbynamel($host);
			}
		}

		foreach($ips as $ip)
		{
			if(!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE))
			{
				return array();
			}
		}

		return array_values($ips);
	}

	public function onFilterData($post)
	{
		$db = \Joomla\CMS\Factory::getDbo();

		$q = $this->request->get('q');
		$q = $db->escape($q);

		$query = $db->getQuery(TRUE);

		$query->select("field_value as value, CONCAT(field_value, ' (', count(record_id), ')') as label");
		$query->from('#__js_res_record_values');
		$query->where("field_key = " . $db->quote($this->key));
		$query->where("field_value LIKE " . $db->quote('%' . $db->escape($q, true) . '%', false));
		$query->where($this->visibleRecordsCondition());
		$query->group('field_value');
		$db->setQuery($query, 0, 10);
		$result = $db->loadObjectList();

		return $result;
	}

	public function onImport($value, $params, $record = NULL)
	{
		return $value;
	}

	public function onImportData($row, $params)
	{
		$return = array();
		if($row->get($params->get('field.' . $this->id . '.url')))
		{
			$return[0]['url'] = $row->get($params->get('field.' . $this->id . '.url'));
			if($row->get($params->get('field.' . $this->id . '.label')))
			{
				$return[0]['label'] = $row->get($params->get('field.' . $this->id . '.label'));
			}
		}

		return $return;
	}

	public function onImportForm($heads, $defaults)
	{
		$pattern = '<div><small>%s</small></div>%s';

		$out = sprintf($pattern, \Joomla\CMS\Language\Text::_('Label'), $this->_import_fieldlist($heads, $defaults->get('field.' . $this->id . '.label'), 'label'));
		$out .= sprintf($pattern, \Joomla\CMS\Language\Text::_('URL'), $this->_import_fieldlist($heads, $defaults->get('field.' . $this->id . '.url'), 'url'));

		return $out;
	}


	/**
	 * Secure implementation of URL redirect functionality
	 *
	 * Includes both the security fixes we developed and the client's solution
	 */

	public function _redirect($post, $record, $field, $get)
	{
		// Validate request
		$app = \Joomla\CMS\Factory::getApplication();

		// 1. Add CSRF protection
		\Joomla\CMS\Session\Session::checkToken('get') or die('Invalid Token');

		// 2. Verify record ID is numeric
		$recordId = isset($record->id) ? (int)$record->id : 0;
		if (!$recordId) {
			$app->enqueueMessage(\Joomla\CMS\Language\Text::_('COM_JOOMCCK_ERROR_INVALID_RECORD'), 'error');
			$app->redirect(\Joomla\CMS\Uri\Uri::root());
			return;
		}

		// 3. Get record data
		$rfields = json_decode($record->fields, TRUE);
		if (!isset($rfields[$this->id])) {
			$app->enqueueMessage(\Joomla\CMS\Language\Text::_('COM_JOOMCCK_ERROR_FIELD_NOT_FOUND'), 'error');
			$app->redirect(\Joomla\CMS\Uri\Uri::root());
			return;
		}

		// 4. Get and validate URL parameter using base64 decoding
		$encodedUrl = isset($get['url']) ? trim($get['url']) : '';

		if (empty($encodedUrl)) {
			$app->enqueueMessage(\Joomla\CMS\Language\Text::_('COM_JOOMCCK_ERROR_INVALID_URL'), 'error');
			$app->redirect(\Joomla\CMS\Uri\Uri::root());
			return;
		}

		// Decode the URL from base64
		$urlParam = base64_decode($encodedUrl, true);

		// Validate the base64 decoding was successful
		if ($urlParam === false) {
			$app->enqueueMessage(\Joomla\CMS\Language\Text::_('COM_JOOMCCK_ERROR_INVALID_URL_ENCODING'), 'error');
			$app->redirect(\Joomla\CMS\Uri\Uri::root());
			return;
		}

		// 5. Check if URL exists in the record (client's solution)
		if (!in_array($urlParam, array_column($rfields[$this->id], 'url'), true)) {
			$app->enqueueMessage('<b><center>Redirect to URL '. htmlspecialchars($urlParam, ENT_QUOTES, 'UTF-8') .' not allowed!</center></b>', 'error');
			$app->redirect('index.php');
			return;
		}

		// 6. Validate URL format before redirect
		if (!filter_var($urlParam, FILTER_VALIDATE_URL)) {
			$app->enqueueMessage(\Joomla\CMS\Language\Text::_('COM_JOOMCCK_ERROR_INVALID_URL_FORMAT'), 'error');
			$app->redirect(\Joomla\CMS\Uri\Uri::root());
			return;
		}

		// 7. Make sure it's http or https
		$scheme = parse_url($urlParam, PHP_URL_SCHEME);
		if (!in_array($scheme, ['http', 'https'])) {
			$app->enqueueMessage(\Joomla\CMS\Language\Text::_('COM_JOOMCCK_ERROR_INVALID_URL_PROTOCOL'), 'error');
			$app->redirect(\Joomla\CMS\Uri\Uri::root());
			return;
		}

		// 8. Update hit counter
		$record_table = \Joomla\CMS\Table\Table::getInstance('Record', 'JoomcckTable');
		if (!$record_table->load($recordId)) {
			$app->enqueueMessage(\Joomla\CMS\Language\Text::_('COM_JOOMCCK_ERROR_LOADING_RECORD'), 'error');
			$app->redirect(\Joomla\CMS\Uri\Uri::root());
			return;
		}

		foreach ($rfields[$this->id] as $k => $value) {
			if (!isset($value['hits'])) {
				$rfields[$this->id][$k]['hits'] = 0;
			}
			settype($rfields[$this->id][$k]['hits'], 'int');
			if ($value['url'] === $urlParam) {
				$rfields[$this->id][$k]['hits']++;
			}
		}

		$record_table->fields = json_encode($rfields);
		if (!$record_table->store()) {
			$app->enqueueMessage($record_table->getError(), 'error');
			$app->redirect(\Joomla\CMS\Uri\Uri::root());
			return;
		}

		// 9. Finally, do the redirect
		$app->redirect($urlParam);
	}

}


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

class JFormFieldCPasswd extends CFormField
{

	/**
	 * Methods the public field dispatchers may call on this field (see
	 * CFormField::dispatchWhitelist(); everything else is denied).
	 */
	protected function dispatchWhitelist()
	{
		return array_merge_recursive(parent::dispatchWhitelist(), array(
			'ajax' => array('onShowPassword')
		));
	}


	public $encrypt;

	public function getInput()
	{
		$params = $this->params;
		$user   = \Joomla\CMS\Factory::getApplication()->getIdentity();
		$value  = '';
		if($this->value && ($params->get('params.show_edit', 0) || in_array($params->get('params.allow_view', 0), $user->getAuthorisedViewLevels())))
		{
			$value = $this->_md5_decrypt((string) $this->value, $this->getKey());
		}
		$this->encrypt = $value;

		return $this->_display_input();
	}

	public function onJSValidate()
	{
	}

	public function validateField($value, $record, $type, $section)
	{
		return parent::validateField($value, $record, $type, $section);
	}

	public function onPrepareSave($value, $record, $type, $section)
	{
		if($value)
		{
			return $this->_md5_encrypt($value, $this->getKey());
		}
	}

	public function onRenderFull($record, $type, $section)
	{
		return $this->_render('full', $record, $type, $section);
	}

	public function onRenderList($record, $type, $section)
	{
		return $this->_render('list', $record, $type, $section);
	}

	/**
	 * "Show password" link (tmpl/output/default.php, task=ajax.field_call).
	 * Returns the plaintext only to the users the field shows it to on the record
	 * page: the "allow view" access level or the record's author. The dispatcher has
	 * already checked the record is visible to the caller. GHSA-3q68-fh9w-c9m9.
	 */
	public function onShowPassword($params, $record)
	{
		if(!$this->value || empty($record->id) || !$this->canView($record))
		{
			$this->setError(\Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR'));

			return '';
		}

		return $this->_md5_decrypt((string) $this->value, $this->getKey());
	}

	private function canView($record)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		return in_array($this->params->get('params.allow_view', 0), $user->getAuthorisedViewLevels())
			|| ($user->id && $user->id == $record->user_id);
	}

	private function _render($client, $record, $type, $section)
	{
		if(!$this->value || !$this->canView($record))
		{
			return;
		}

		$this->value = str_repeat('*', strlen($this->_md5_decrypt((string) $this->value, $this->getKey())));

		return $this->_display_output($client, $record, $type, $section);
	}

	/**
	 * Encryption key: the field's secret word, else the site secret.
	 * (Factory::getConfig()->getValue() used before does not exist on Joomla 4+.)
	 */
	private function getKey()
	{
		$secret_word = (string) $this->params->get('params.secret_word');

		return $secret_word !== '' ? $secret_word : (string) \Joomla\CMS\Factory::getApplication()->get('secret');
	}

	//encode - decode passwd
	private function _get_rnd_iv($iv_len)
	{
		return random_bytes($iv_len);
	}

	private function _md5_encrypt($plain_text, $password, $iv_len = 16)
	{
		$plain_text .= "\x13";
		$n = strlen($plain_text);
		if($n % 16)
		{
			$plain_text .= str_repeat("\0", 16 - ($n % 16));
		}
		$i        = 0;
		$enc_text = $this->_get_rnd_iv($iv_len);
		$iv       = substr($password ^ $enc_text, 0, 512);
		while($i < $n)
		{
			$block = substr($plain_text, $i, 16) ^ pack('H*', md5($iv));
			$enc_text .= $block;
			$iv = substr($block . $iv, 0, 512) ^ $password;
			$i += 16;
		}

		return base64_encode($enc_text);
	}

	/**
	 * Ciphertext is opaque binary: decode it strictly. The old JoomcckFilter::base64()
	 * ran strip_tags() on the decoded bytes and returned '' whenever they happened to
	 * contain a "<...>" sequence, so some stored passwords randomly failed to decrypt.
	 */
	private function _md5_decrypt($enc, $password, $iv_len = 16)
	{
		$enc_text = base64_decode($enc, true);
		if($enc_text === false || strlen($enc_text) <= $iv_len)
		{
			return '';
		}

		$n          = strlen($enc_text);
		$i          = $iv_len;
		$plain_text = '';
		$iv         = substr($password ^ substr($enc_text, 0, $iv_len), 0, 512);
		while($i < $n)
		{
			$block = substr($enc_text, $i, 16);
			$plain_text .= $block ^ pack('H*', md5($iv));
			$iv = substr($block . $iv, 0, 512) ^ $password;
			$i += 16;
		}

		return preg_replace('/\x13\x00*$/', '', $plain_text);
	}
}

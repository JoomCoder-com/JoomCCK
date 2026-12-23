<?php
/**
 * Joomcck by joomcoder
 * a component for Joomla! 1.7 - 2.5 CMS (http://www.joomla.org)
 * Author Website: https://www.joomcoder.com/
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

use Joomcck\Layout\Helpers\Layout;

defined('_JEXEC') or die();

class CVideoAdapterYoutube extends CVideoAdapterAbstarct
{

	public $key;
	public $width;

	static private $tamplate = '<iframe  src="https://www.youtube.com/embed/%s" frameborder="0" allowfullscreen></iframe>';

	public function __construct($params)
	{
		$this->params = $params;
		$this->width = $this->params->get('params.default_width','100%');


	}

	public function check($url)
	{
		$i = preg_match('/.*youtu\.be\/(.*)/i', $url, $matches);
		if($i)
		{
			return $this->setKey($matches[1]);
		}

		$url = \Joomla\CMS\Uri\Uri::getInstance($url);
		$v = $url->getVar('v');
		if($v)
		{
			return $this->setKey($v);
		}
		return false;
	}

	/**
	 * A video id has letters, digits, "-" and "_"; what follows it in the link is not part of it.
	 */
	private function setKey($key)
	{
		if(!is_string($key) || !preg_match('/^[\w-]+/', $key, $match))
		{
			return false;
		}

		$this->key = $match[0];

		return true;
	}

	public function getHtml()
	{

		return Layout::render('output.type.embedPlayers.youtube', [
			'key' => $this->key,
			'width' => $this->width
		],JPATH_ROOT . '/components/com_joomcck/fields/video/layouts');

	}
}
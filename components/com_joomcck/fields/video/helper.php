<?php
/**
 * Joomcck by joomcoder
 * a component for Joomla! 1.7 - 2.5 CMS (http://www.joomla.org)
 * Author Website: https://www.joomcoder.com/
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

defined('_JEXEC') or die();

class CVideoAdapterHelper
{

	public $params;

	static function getVideoCode($params, $url)
	{
		$adapters = $params->get('params.adapters', false);
		
		if(! $adapters)
		{
			return \Joomla\CMS\Language\Text::_('F_ADAPTERNOTSELECTED');
		}
		
		settype($adapters, 'array');
		
		$adp = new CVideoAdapterAbstarct($params);
		
		$url = (string) $url;

		foreach($adapters as $adapter_name)
		{
			$instance = $adp->getAdapter($adapter_name);
			if($instance->check($url))
			{
				return $instance->getHtml();
			}
		}
		
		return \Joomla\CMS\Language\Text::sprintf('F_UNKNOWNLINK', htmlspecialchars($url, ENT_QUOTES, 'UTF-8'));
	}

	static public function constrain($object, $max_width)
	{
		preg_match("/width=(?:\"|&quot;|')?([0-9]*)p?x?(?:\"|&quot;|')?/i", $object, $match);
		$width = @$match[1];
		preg_match("/height=(?:\"|&quot;|')?([0-9]*)p?x?(?:\"|&quot;|')?/i", $object, $match);
		$height = @$match[1];

		if(($width && $height) && $width > $max_width)
		{
			$k = $width / $height;
			$new_width = $max_width;
			$new_height = round($max_width / $k);
			
			$what = array(
				"width=\"{$width}\"",
				"height=\"{$height}\"",
				"width=\"{$width}px\"",
				"height=\"{$height}px\"",
				"width='{$width}'",
				"height='{$height}'",
				"width='{$width}px'",
				"height='{$height}px'",
				"width:{$width}",
				"width: {$width}",
				"height:{$height}",
				"height: {$height}"
			);
			$for = array(
				"width=\"{$new_width}\"",
				"height=\"{$new_height}\"",
				"width=\"{$new_width}\"",
				"height=\"{$new_height}\"",
				"width=\"{$new_width}\"",
				"height=\"{$new_height}\"",
				"width=\"{$new_width}\"",
				"height=\"{$new_height}\"",
				"width:{$new_width}",
				"width: {$new_width}",
				"height:{$new_height}",
				"height: {$new_height}"
			);
			
			$object = str_replace($what, $for, $object);
		}
		
		return $object;
	}

	/**
	 * Embed code rebuilt from a pasted one: an iframe with the address and size of the player and
	 * nothing else of what was pasted.
	 */
	static public function getVideoEmbed($text)
	{
		if(empty($text) || !is_string($text) || !preg_match('/<(iframe|embed|object)\b/i', $text))
		{
			return NULL;
		}

		$doc    = new \DOMDocument();
		$errors = libxml_use_internal_errors(TRUE);
		$doc->loadHTML('<?xml encoding="utf-8"?><div>' . $text . '</div>', LIBXML_NONET);
		libxml_clear_errors();
		libxml_use_internal_errors($errors);

		foreach(array('iframe' => 'src', 'embed' => 'src', 'object' => 'data') as $tag => $attribute)
		{
			foreach($doc->getElementsByTagName($tag) as $node)
			{
				$src = trim($node->getAttribute($attribute));

				if(!preg_match('#^(https?:)?//[^\s<>"\'\\\\]+$#i', $src))
				{
					continue;
				}

				$html = '<iframe src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '"';
				foreach(array('width', 'height') as $size)
				{
					if(preg_match('/^\d{1,4}(px|%)?$/', trim($node->getAttribute($size)), $match))
					{
						$html .= ' ' . $size . '="' . str_replace('px', '', $match[0]) . '"';
					}
				}

				return $html . ' frameborder="0" allowfullscreen></iframe>';
			}
		}

		return NULL;
	}
}

class CVideoAdapterAbstarct
{

	public $params;

	public function __construct($params)
	{
		$this->params = $params;
	}

	public function getAdapter($name)
	{
		static $adapters = array();
		
		if(isset($adapters[$name]))
		{
			//return $adapters[$name];
		}
		
		require_once dirname(__FILE__) . DIRECTORY_SEPARATOR . 'adapters' . DIRECTORY_SEPARATOR . $name . '.php';
		
		$class = "CVideoAdapter" . ucfirst($name);
		
		$adapters[$name] = new $class($this->params);
		
		return $adapters[$name];
	}

	protected function getObject($link)
	{
		$ch = curl_init();
		$timeout = 5;
		curl_setopt($ch, CURLOPT_URL, $this->key);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $timeout);
		$data = curl_exec($ch);
		curl_close($ch);
		
		if(preg_match("/<object(.*)<\/object>/isU", $data, $matches))
		{
			$object = CVideoAdapterHelper::constrain($matches[0], $this->params->get('width'));
			
			return $object;
		}
		else
		{
			return \Joomla\CMS\Language\Text::sprintf('Video not found by URL %s', $this->key);
		}
	}
}
<?php
/**
 * Joomcck by joomcoder
 * Author Website: https://www.joomcoder.com/
 *
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license   GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

namespace Joomcck\Formatter;

use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

defined('_JEXEC') or die();

/**
 * Shared helpers for the mint formatter plugins (csv, json, xml, ini, joomlaupdate).
 */
class FormatterHelper
{
	/**
	 * Resolve a formatter template file: the requested one if it exists, otherwise the default.
	 */
	public static function template(string $pluginDir, string $kind, ?string $requested, string $default): string
	{
		$dir = $pluginDir . '/tmpl/' . $kind . '/';

		if ($requested)
		{
			$file = $dir . basename($requested, '.php') . '.php';

			if (is_file($file))
			{
				return $file;
			}
		}

		return $dir . $default;
	}

	/**
	 * JSON for embedding nested values in text formats.
	 */
	public static function json($value, int $flags = 0): string
	{
		return json_encode($value, $flags | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
	}

	/**
	 * Scalar text of a value; arrays become JSON.
	 */
	public static function text($value): string
	{
		return is_array($value) ? self::json($value) : (string) $value;
	}

	/**
	 * Field values are stored either as arrays or as JSON strings (media/upload fields). Decode the latter.
	 */
	public static function value($value)
	{
		if (is_string($value) && $value !== '' && ($value[0] === '{' || $value[0] === '['))
		{
			$decoded = json_decode($value, true);

			if (json_last_error() === JSON_ERROR_NONE)
			{
				return $decoded;
			}
		}

		return $value;
	}

	/**
	 * Flatten a (possibly nested) value into a string.
	 */
	public static function flatten($value, string $glue = ', '): string
	{
		if (!is_array($value))
		{
			return (string) $value;
		}

		$parts = [];

		array_walk_recursive($value, function ($v) use (&$parts) {
			if ($v !== null && $v !== '')
			{
				$parts[] = (string) $v;
			}
		});

		return implode($glue, $parts);
	}

	/**
	 * Machine-friendly key for a field.
	 */
	public static function key($field): string
	{
		$key = $field->params->get('core.xml_tag_name') ?: $field->label;
		$key = trim(preg_replace('/[^a-z0-9_.-]+/', '_', strtolower($key)), '_');

		return $key ?: 'field_' . $field->id;
	}

	/**
	 * Make a record URL absolute. $item->url may be raw (index.php?...) or already routed (/base/index.php?...).
	 */
	public static function absoluteUrl(string $url): string
	{
		if (preg_match('#^https?://#i', $url))
		{
			return $url;
		}

		if ($url[0] !== '/')
		{
			return Route::_($url, false, Route::TLS_IGNORE, true);
		}

		return Uri::getInstance()->toString(['scheme', 'host', 'port']) . $url;
	}

	/**
	 * Normalised record data shared by every formatter.
	 */
	public static function record($item): array
	{
		$fields = [];

		foreach ((array) $item->fields_by_id as $field)
		{
			$fields[] = [
				'id'    => (int) $field->id,
				'key'   => self::key($field),
				'label' => $field->label,
				'value' => self::value($field->value),
			];
		}

		return [
			'id'         => (int) $item->id,
			'title'      => $item->title,
			'type'       => $item->type_name ?? '',
			// ctime/mtime/extime are Date objects after _prepareItem(); the raw SQL strings live here.
			'created'    => (string) ($item->created ?? $item->ctime ?? ''),
			'modified'   => (string) ($item->modify ?? $item->mtime ?? ''),
			'expired'    => (string) ($item->expire ?? $item->extime ?? ''),
			'access'     => $item->access ?? '',
			'published'  => $item->published ?? '',
			'rating'     => $item->votes_result ?? '',
			'hits'       => $item->hits ?? '',
			'categories' => (array) ($item->categories ?? []),
			'url'        => empty($item->url) ? '' : self::absoluteUrl($item->url),
			'fields'     => $fields,
		];
	}

	public static function sectionTitle($view): string
	{
		return (string) ($view->section->title ?: $view->section->name);
	}

	public static function xml($value): string
	{
		return htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
	}
}

<?php
/**
 * Glossary for Joomcck
 * a component for Joomla! 3.5 CMS (http://www.joomla.org)
 * Author Website: https://www.joomcoder.com/
 *
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license   GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

use Joomla\CMS\Factory;

defined('_JEXEC') or die('Restricted access');

jimport('joomla.plugin.plugin');
require_once JPATH_ROOT . '/components/com_joomcck/library/php/helpers/helper.php';

class plgContentGlossary extends \Joomla\CMS\Plugin\CMSPlugin
{

	function onContentPrepare($context, &$article, &$params, $page = 0)
	{
		$db = \Joomla\CMS\Factory::getDBO();
		$app = \Joomla\CMS\Factory::getApplication();
		$document = \Joomla\CMS\Factory::getDocument();

		if(!$app->isClient('site'))
		{
			return;
		}

		\Joomla\CMS\HTML\HTMLHelper::_('bootstrap.tooltip');
		\Joomla\CMS\HTML\HTMLHelper::_('bootstrap.tooltip', '*[rel^="tooltip"]');

		$field = $this->params->get('field');
		if(! $field)
		{
			Factory::getApplication()->enqueueMessage('Glossary plugin - parameters not set. Edit plugin or unpublish it.','warning');
			return;
		}

		$where = array();
		$sections = $this->params->get('categories');
		ArrayHelper::clean_r($sections);
		$sections = \Joomla\Utilities\ArrayHelper::toInteger($sections);
		$sections[] = 0;

		$query = $db->getQuery(true);

		$query->select('r.*');
		$query->select("(SELECT field_value FROM #__js_res_record_values WHERE field_key = '{$field}' AND record_id = r.id) as field_value");
		$query->from('#__js_res_record AS r');
		$query->where('r.published = 1');

		// Only records the visitor can open.
		$now = $db->quote(Factory::getDate()->toSql());
		$query->where('r.hidden = 0');
		$query->where('r.access IN(' . implode(',', $app->getIdentity()->getAuthorisedViewLevels()) . ')');
		$query->where('r.ctime <= ' . $now);
		$query->where("(r.extime IS NULL OR r.extime = '0000-00-00 00:00:00' OR r.extime > " . $now . ')');
		$query->where('r.section_id IN(' . implode(',', $sections) . ')');
		if($this->params->get('types'))
		{
			$query->where('r.type_id IN(' . implode(',', (array)$this->params->get('types')) . ')');
		}

		static $result = array();
		$key = md5((string)$query);

		if(! isset($result[$key]))
		{
			$db->setQuery($query);
			$result[$key] = $db->loadObjectList();

			$css = '.glossarydef{' . $this->params->get('css', "cursor:pointer; background-color:yellow; text-decoration:underline;") . '}';
			$document->addStyleDeclaration($css);

			settype($result[$key], 'array');
		}

		static $num = array();
		foreach($result[$key] as $vall)
		{
			if($this->params->get('link'))
			{
				$link = Url::record($vall);
				$title = htmlspecialchars($vall->title, ENT_COMPAT, 'UTF-8');
				$nums = '';
				if($this->params->get('link') == 2)
				{
					if(!isset($num[$vall->title]))
					{
						$query = $db->getQuery(true);
						$query->select('count(id)');
						$query->from('#__js_res_hits');
						$query->where("record_id = '{$vall->id}'");
						$db->setQuery($query);
						$num[$vall->title] = $db->loadResult();
					}
					$lang = \Joomla\CMS\Factory::getLanguage();
					$lang->load('com_joomcck', JPATH_ROOT. DIRECTORY_SEPARATOR .'components'. DIRECTORY_SEPARATOR .'com_joomcck');
					$nums = " (".\Joomla\CMS\Language\Text::_('CHITS').': '.$num[$vall->title].")";
				}
				$string = sprintf('<a href="%s"><span data-placement="top" rel="popover" data-bs-original-title="%s" data-content="%s" class="hasTooltip glossarydef">%s</span></a>',
					$link, htmlspecialchars($vall->field_value, ENT_COMPAT, 'UTF-8'), htmlspecialchars($vall->field_value, ENT_COMPAT, 'UTF-8'), $title);
			}
			else
			{
				$string = sprintf('<span data-placement="top" rel="popover" data-bs-original-title="%s" data-content="%s" class="hasTooltip glossarydef">\\1</span>',
					htmlspecialchars($vall->field_value, ENT_COMPAT, 'UTF-8'), 
					htmlspecialchars($vall->field_value, ENT_COMPAT, 'UTF-8')
				);
			}

			$article->text = preg_replace("/\b(" . preg_quote($vall->title) . ")\b/isU", $string, $article->text);
		}
	}
}
?>
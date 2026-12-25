<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
$text   = $displayData['texts'][0] ?? '';
$length = $displayData['place'] === 'list' ? (int) $displayData['field']->params->get('excerpt', 200) : 0;

echo nl2br($this->escape($displayData['ui']->shorten($text, $length)));

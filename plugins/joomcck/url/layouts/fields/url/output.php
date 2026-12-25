<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
$params = $displayData['field']->params;
$url    = $displayData['texts'][0] ?? '';
$rel    = trim('noopener noreferrer' . ((int) $params->get('nofollow', 1) ? ' nofollow ugc' : ''));
?>
<a href="<?php echo $this->escape($url); ?>" rel="<?php echo $this->escape($rel); ?>"<?php echo (int) $params->get('new_tab', 1) ? ' target="_blank"' : ''; ?>><?php echo $this->escape(preg_replace('#^https?://(www\.)?|/$#i', '', $url)); ?></a>

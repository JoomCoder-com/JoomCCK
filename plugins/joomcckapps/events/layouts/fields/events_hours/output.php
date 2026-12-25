<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

/** @var \Joomla\CMS\Layout\FileLayout $this */
?>
<span class="jcck-hours jcck-number"><?php echo $this->escape(implode(', ', $displayData['texts'])); ?></span>

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['ui' => $ui] = $displayData;
?>
<div class="jcck-choices jcck-choices-buttons"><?php echo $ui->render('filters.choices', $displayData); ?></div>

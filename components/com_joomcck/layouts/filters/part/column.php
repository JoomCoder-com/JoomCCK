<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

/**
 * Parts below each other. What has no layout of its own is drawn like this too.
 *
 * @var \Joomla\CMS\Layout\FileLayout $this
 * @var array{form: \JoomCoder\Component\Joomcck\Site\Helper\FilterForm, parts: array} $displayData
 */
['form' => $form, 'parts' => $parts] = $displayData;
?>
<div class="jcck-form-column"><?php echo $form->html($parts); ?></div>

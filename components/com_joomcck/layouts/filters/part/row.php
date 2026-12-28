<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['form' => $form, 'props' => $props, 'parts' => $parts] = $displayData;

// "2-1": the first one is twice as wide.
$widths = preg_match('/^[1-9](-[1-9])+$/', (string) ($props['widths'] ?? '')) ? 'minmax(0, ' . implode('fr) minmax(0, ', explode('-', $props['widths'])) . 'fr)' : '';
?>
<div class="jcck-form-row<?php echo $widths === '' ? '' : ' jcck-form-row-widths" style="--jcck-row: ' . $this->escape($widths); ?>"><?php echo $form->html($parts); ?></div>

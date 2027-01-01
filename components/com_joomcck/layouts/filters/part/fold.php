<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

use JoomCoder\Component\Joomcck\Administrator\Form\Icons;

\defined('_JEXEC') or die;

/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['form' => $form, 'props' => $props, 'parts' => $parts] = $displayData;
?>
<details class="jcck-form-fold"<?php echo ($props['open'] ?? 0) ? ' open' : ''; ?>>
    <summary><?php echo Icons::html($props['icon'] ?? ''), $this->escape($props['title'] ?? ''); ?></summary>
    <div class="jcck-form-page"><?php echo $form->html($parts); ?></div>
</details>

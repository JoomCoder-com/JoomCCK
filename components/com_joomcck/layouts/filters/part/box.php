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
<section class="jcck-form-box">
    <?php if (($props['title'] ?? '') !== '') : ?>
        <h3 class="jcck-form-title"><?php echo Icons::html($props['icon'] ?? ''), $this->escape($props['title']); ?></h3>
    <?php endif; ?>
    <?php echo $form->html($parts); ?>
</section>

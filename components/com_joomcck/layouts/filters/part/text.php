<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['ui' => $ui, 'props' => $props] = $displayData;
?>
<div class="jcck-form-text">
    <?php if (($props['title'] ?? '') !== '') : ?>
        <h3 class="jcck-form-title"><?php echo $this->escape($props['title']); ?></h3>
    <?php endif; ?>
    <?php if (($props['html'] ?? '') !== '') : ?>
        <div><?php echo $ui->text($props['html']); ?></div>
    <?php endif; ?>
</div>

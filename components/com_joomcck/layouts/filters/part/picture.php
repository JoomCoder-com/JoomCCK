<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['props' => $props] = $displayData;
?>
<?php if (($props['src'] ?? '') !== '') : ?>
    <img class="jcck-form-picture" src="<?php echo $this->escape($props['src']); ?>" alt="<?php echo $this->escape($props['alt'] ?? ''); ?>" loading="lazy">
<?php endif; ?>

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['ui' => $ui, 'field' => $field, 'values' => $values, 'texts' => $texts, 'place' => $place] = $displayData;
$excerpt = (int) $field->params->get('excerpt', 200);
?>
<?php if ($place === 'list' && $excerpt > 0) : ?>
    <?php echo $this->escape($ui->shorten($texts[0] ?? '', $excerpt)); ?>
<?php else : ?>
    <div class="jcck-html"><?php echo $ui->html($values[0] ?? '', (int) $field->params->get('plugins', 0) === 1); ?></div>
<?php endif; ?>

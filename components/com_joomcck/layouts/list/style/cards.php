<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
$ui = $displayData['ui'];
?>
<div class="jcck-cards" data-columns="<?php echo (int) $ui->styleSetting('columns', 0); ?>">
    <?php foreach ($displayData['records'] as $record) : ?>
        <?php echo $ui->render('list.card', ['record' => $record]); ?>
    <?php endforeach; ?>
</div>

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['ui' => $ui, 'record' => $record] = $displayData;
?>
<article class="jcck-card<?php echo $record->featured ? ' jcck-card-featured' : ''; ?>">
    <h2 class="jcck-card-title">
        <a href="<?php echo $this->escape($ui->url($record)); ?>"><?php echo $this->escape($record->title); ?></a>
    </h2>
    <?php if ($record->state !== 1) : ?>
        <span class="jcck-badge jcck-badge-warning"><?php echo Text::_($record->state === -2 ? 'JTRASHED' : 'COM_JOOMCCK_PENDING'); ?></span>
    <?php elseif ($record->featured) : ?>
        <span class="jcck-badge"><?php echo Text::_('JFEATURED'); ?></span>
    <?php endif; ?>
    <?php echo $ui->render('record.fields', ['record' => $record, 'place' => 'list']); ?>
</article>

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * What a list is narrowed by, with a link to take each back.
 *
 * @var \Joomla\CMS\Layout\FileLayout $this
 * @var array{ui: \JoomCoder\Component\Joomcck\Site\Helper\Ui, app: \JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition, chosen: \JoomCoder\Component\Joomcck\Administrator\Filter\Chosen} $displayData
 */
['ui' => $ui, 'app' => $app, 'chosen' => $chosen] = $displayData;

$items = (int) $app->params->get('show_chosen', 1) === 1 ? $chosen->items() : [];

if ($items === []) {
    return;
}
?>
<div class="jcck-chosen">
    <ul class="jcck-picked" aria-label="<?php echo $this->escape(Text::_('COM_JOOMCCK_CHOSEN')); ?>">
        <?php foreach ($items as $item) : ?>
            <li>
                <span><small><?php echo $this->escape($item['label']); ?>:</small> <?php echo $this->escape($item['text']); ?></span>
                <a href="<?php echo $this->escape($ui->address($item['without'])); ?>" rel="nofollow" data-jcck-list aria-label="<?php echo $this->escape(Text::sprintf('COM_JOOMCCK_CHOSEN_REMOVE', $item['label'] . ': ' . $item['text'])); ?>"><span aria-hidden="true">&times;</span></a>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php if (count($items) > 1) : ?>
        <a class="jcck-chosen-clear" href="<?php echo $this->escape($ui->listUrl()); ?>" rel="nofollow" data-jcck-list><?php echo Text::_('COM_JOOMCCK_CHOSEN_CLEAR'); ?></a>
    <?php endif; ?>
</div>

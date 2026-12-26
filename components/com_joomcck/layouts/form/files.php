<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * The uploads of a record form. The script finds its parts by the data-jcck-* attributes, so keep them in an override.
 *
 * @var \Joomla\CMS\Layout\FileLayout $this
 * @var array $displayData
 */
[
    'ui' => $ui, 'id' => $id, 'field' => $field, 'items' => $items, 'endings' => $endings, 'most' => $most, 'largest' => $largest,
    'canSend' => $canSend, 'canLink' => $canLink, 'settings' => $settings,
] = $displayData;
$row   = array_intersect_key($displayData, array_flip(['name', 'titles', 'texts', 'moves']));
$empty = ['file' => 0, 'name' => '__name__', 'size' => '', 'image' => '', 'url' => '', 'title' => '', 'text' => ''];
$texts = [
    'wait'    => Text::_('COM_JOOMCCK_FILE_WAIT'),
    'failed'  => Text::_('COM_JOOMCCK_FILE_NOT_ARRIVED'),
    'check'   => Text::_('COM_JOOMCCK_FILE_CHECK'),
    'most'    => Text::_('COM_JOOMCCK_FILE_MOST_REACHED'),
    'done'    => Text::_('COM_JOOMCCK_FILE_DONE'),
    'removed' => Text::_('COM_JOOMCCK_FILE_REMOVED'),
    'ending'  => Text::_('COM_JOOMCCK_FILE_ENDING'),
    'large'   => Text::sprintf('COM_JOOMCCK_FILE_TOO_LARGE', $largest),
];
?>
<div class="jcck-files" data-jcck-files="<?php echo $this->escape(json_encode($settings + ['texts' => $texts])); ?>">
    <ul class="jcck-files-rows" data-jcck-rows>
        <?php foreach ($items as $i => $item) : ?>
            <?php echo $ui->render('form.file', $row + ['item' => $item, 'index' => 'r' . $i]); ?>
        <?php endforeach; ?>
    </ul>
    <template data-jcck-new="file"><?php echo $ui->render('form.file', $row + ['item' => $empty, 'index' => '__new__']); ?></template>
    <?php if ($canLink) : ?>
        <template data-jcck-new="link"><?php echo $ui->render('form.file', $row + ['item' => $empty, 'index' => '__new__', 'isLink' => true]); ?></template>
    <?php endif; ?>
    <?php if ($canSend) : ?>
        <div class="jcck-files-drop" data-jcck-drop>
            <label class="jcck-button" for="<?php echo $this->escape($id); ?>"><?php echo Text::_($most > 1 ? 'COM_JOOMCCK_FILE_CHOOSE_MANY' : 'COM_JOOMCCK_FILE_CHOOSE'); ?></label>
            <input class="jcck-unseen" type="file" id="<?php echo $this->escape($id); ?>" accept=".<?php echo $this->escape(implode(',.', $endings)); ?>"<?php echo $most > 1 ? ' multiple' : ''; ?> aria-describedby="<?php echo $this->escape($id); ?>-hint">
            <span class="jcck-files-or"><?php echo Text::_('COM_JOOMCCK_FILE_DROP'); ?></span>
            <small class="jcck-files-hint" id="<?php echo $this->escape($id); ?>-hint"><?php echo $this->escape(Text::sprintf('COM_JOOMCCK_FILE_HINT', strtoupper(implode(', ', $endings)), $largest)); ?><?php echo $most > 1 && $most < 200 ? ' ' . $this->escape(Text::sprintf('COM_JOOMCCK_FILE_HINT_MOST', $most)) : ''; ?></small>
        </div>
    <?php endif; ?>
    <?php if ($canLink) : ?>
        <button class="jcck-button" type="button" data-jcck-link><?php echo Text::_('COM_JOOMCCK_FILE_ADD_LINK'); ?></button>
    <?php endif; ?>
    <p class="jcck-files-status" role="status" data-jcck-status></p>
    <noscript><p><?php echo Text::_('COM_JOOMCCK_FILE_NEEDS_SCRIPT'); ?></p></noscript>
</div>

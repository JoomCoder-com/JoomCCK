<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * @var \Joomla\CMS\Layout\FileLayout $this
 * @var array $displayData
 */
['ui' => $ui, 'field' => $field, 'record' => $record, 'place' => $place, 'files' => $files] = $displayData;
$inList = $place !== 'record';
$shown  = (array) $field->params->get($inList ? 'in_list' : 'in_record', $inList ? [] : ['size', 'text']);
$click  = (string) $field->params->get('click', 'save');
$most   = $inList ? (int) $field->params->get('list_count', 3) : 0;
$more   = $most > 0 ? max(0, count($files) - $most) : 0;
$files  = $most > 0 ? array_slice($files, 0, $most) : $files;
$hits   = in_array('downloads', $shown, true) ? $ui->downloads($files) : [];
$zip    = !$inList && (int) $field->params->get('zip', 0) === 1 ? $ui->zipUrl($record, $field) : '';
?>
<ul class="jcck-file-list">
    <?php foreach ($files as $file) : ?>
        <?php $url = $click !== 'save' && $file->url !== '' ? $file->url : $file->saveUrl; ?>
        <li>
            <span class="jcck-file-type" aria-hidden="true"><?php echo $this->escape($file->ext); ?></span>
            <span class="jcck-file-about">
                <?php if ($url !== '') : ?>
                    <a href="<?php echo $this->escape($url); ?>"<?php echo $click === 'tab' && $url === $file->url ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo $this->escape($file->label()); ?></a>
                <?php else : ?>
                    <?php echo $this->escape($file->label()); ?>
                <?php endif; ?>
                <?php if (in_array('size', $shown, true) && $file->size !== '') : ?>
                    <small><?php echo $this->escape($file->size); ?></small>
                <?php endif; ?>
                <?php if (isset($hits[$file->id])) : ?>
                    <small class="jcck-file-hits"><?php echo Text::plural('COM_JOOMCCK_FILE_N_DOWNLOADS', $hits[$file->id]); ?></small>
                <?php endif; ?>
                <?php if (in_array('text', $shown, true) && $file->text !== '') : ?>
                    <span class="jcck-file-text"><?php echo nl2br($this->escape($file->text)); ?></span>
                <?php endif; ?>
            </span>
        </li>
    <?php endforeach; ?>
</ul>
<?php if ($more > 0) : ?>
    <p class="jcck-file-more"><a href="<?php echo $this->escape($ui->url($record)); ?>"><?php echo Text::plural('PLG_JOOMCCK_FILE_N_MORE', $more); ?></a></p>
<?php endif; ?>
<?php if ($zip !== '') : ?>
    <p class="jcck-files-all"><a class="jcck-button" href="<?php echo $this->escape($zip); ?>"><?php echo Text::_('COM_JOOMCCK_FILE_ALL'); ?></a></p>
<?php endif; ?>

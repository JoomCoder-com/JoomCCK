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
$params  = $field->params;
$inList  = $place !== 'record';
$style   = $params->get('style', 'rows') === 'rows' ? 'rows' : 'grid';
$size    = $inList ? 'list' : 'record';
$enlarge = !$inList || ($place === 'list' && $params->get('list_click', 'record') === 'gallery');

if ($inList) {
    if ((int) $params->get('list_random', 0) === 1) {
        shuffle($files);
    }

    $files = array_slice($files, 0, $place === 'cover' ? 1 : max(1, (int) $params->get('list_count', 1)));
}

if ($files === []) {
    return;
}

$zip   = !$inList && (int) $params->get('zip', 0) === 1 ? $ui->zipUrl($record, $field) : '';
$group = (int) $field->id . '-' . (int) $record->id;
?>
<ul class="jcck-gallery jcck-gallery-<?php echo $this->escape($inList ? $place : $style); ?>" style="--jcck-row: <?php echo (int) $params->get('row_height', 220); ?>px; --jcck-box: <?php echo (int) $params->get('record_width', 320) ?: 320; ?>px<?php echo (int) $params->get('per_row', 0) > 0 ? '; --jcck-most: ' . (int) $params->get('per_row', 0) : ''; ?>">
    <?php foreach ($files as $file) : ?>
        <li style="--jcck-shape: <?php echo $file->height > 0 ? round($file->width / $file->height, 3) : 1; ?>">
            <?php if ($enlarge) : ?>
                <a href="<?php echo $this->escape($ui->pictureUrl($file, 'large')); ?>" data-jcck-view="<?php echo $this->escape($group); ?>" data-jcck-title="<?php echo $this->escape($file->title); ?>" data-jcck-text="<?php echo $this->escape($file->text); ?>" data-jcck-save="<?php echo $this->escape($file->saveUrl); ?>"><?php echo $ui->picture($file, $size, $file->title ?: $record->title); ?></a>
            <?php else : ?>
                <a href="<?php echo $this->escape($ui->url($record)); ?>"<?php echo $place === 'cover' ? ' tabindex="-1" aria-hidden="true"' : ''; ?>><?php echo $ui->picture($file, $size, $place === 'cover' ? '' : ($file->title ?: $record->title)); ?></a>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ul>
<?php if ($zip !== '') : ?>
    <p class="jcck-files-all"><a class="jcck-button" href="<?php echo $this->escape($zip); ?>"><?php echo Text::_('COM_JOOMCCK_FILE_ALL'); ?></a></p>
<?php endif; ?>

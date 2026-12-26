<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

/**
 * One picture. $place is "record", "list", or "cover" for the picture on top of a card.
 *
 * @var \Joomla\CMS\Layout\FileLayout $this
 * @var array $displayData
 */
['ui' => $ui, 'field' => $field, 'record' => $record, 'place' => $place, 'files' => $files] = $displayData;
$file = $files[0] ?? null;

if ($file === null) {
    return;
}

$size    = $place === 'record' ? 'record' : 'list';
$enlarge = $place !== 'cover' && in_array($size, (array) $field->params->get('enlarge', ['record']), true) && $file->data !== [];
$link    = $enlarge ? $ui->pictureUrl($file, 'large') : ($place === 'record' ? '' : $ui->url($record));
$caption = $place !== 'cover' && (int) $field->params->get('titles', 0) === 1 ? $file->title : '';
// In a card the title right below leads to the same page: one link is enough for a screen reader.
$alt     = $place === 'cover' || $caption !== '' ? '' : ($file->title ?: $record->title);
?>
<figure class="jcck-picture jcck-picture-<?php echo $this->escape($place); ?>">
    <?php if ($link !== '') : ?>
        <a href="<?php echo $this->escape($link); ?>"<?php if ($enlarge) : ?> data-jcck-view="<?php echo (int) $field->id; ?>-<?php echo (int) $record->id; ?>" data-jcck-title="<?php echo $this->escape($file->title); ?>" data-jcck-save="<?php echo $this->escape($file->saveUrl); ?>"<?php elseif ($place === 'cover') : ?> tabindex="-1" aria-hidden="true"<?php endif; ?>><?php echo $ui->picture($file, $size, $enlarge ? ($file->title ?: $record->title) : $alt); ?></a>
    <?php else : ?>
        <?php echo $ui->picture($file, $size, $alt); ?>
    <?php endif; ?>
    <?php if ($caption !== '') : ?>
        <figcaption><?php echo $this->escape($caption); ?></figcaption>
    <?php endif; ?>
</figure>

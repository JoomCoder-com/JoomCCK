<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/** The tags of a record. On its page they can have sizes and numbers, and people may change them there. */
/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['ui' => $ui, 'record' => $record, 'place' => $place] = $displayData;

$tags = $ui->tags($record, $place);
$type = $ui->type($record);
$may  = $place === 'record' && $ui->canTag($record);

if ($tags === [] && !$may) {
    return;
}

$by      = $place === 'record' ? $type->params->get('tags_size', '') : '';
$number  = $place === 'record' ? $type->params->get('tags_number', '') : '';
$counts  = $tags !== [] && ($by === 'records' || in_array($number, ['records', 'both'], true)) ? $ui->tagCounts($tags) : [];
$sizes   = $by === '' ? [] : $ui->tagSizes($by === 'records' ? $counts : array_column($tags, 'hits', 'id'));
$rel     = $ui->filterRel();
$removes = $may ? array_filter($tags, static fn ($tag) => $ui->canRemoveTag($record, $tag)) : [];
?>
<div class="jcck-tags">
    <?php if ($tags !== []) : ?>
        <ul class="jcck-tag-list" aria-label="<?php echo $this->escape(Text::_('COM_JOOMCCK_TAGS')); ?>">
            <?php foreach ($tags as $tag) : ?>
                <?php $size = (int) ($sizes[$tag->id] ?? 0); ?>
                <li>
                    <a class="jcck-tag<?php echo $size > 0 ? ' jcck-tag-' . (int) $size : ''; ?>" href="<?php echo $this->escape($ui->tagUrl($tag)); ?>"<?php echo $rel !== '' ? ' rel="' . $this->escape($rel) . '"' : ''; ?>><?php echo $this->escape($tag->title); ?></a>
                    <?php if (in_array($number, ['records', 'both'], true)) : ?>
                        <small class="jcck-tag-number"><?php echo Text::plural('COM_JOOMCCK_TAG_RECORDS', $counts[$tag->id]); ?></small>
                    <?php endif; ?>
                    <?php if (in_array($number, ['hits', 'both'], true)) : ?>
                        <small class="jcck-tag-number"><?php echo Text::plural('COM_JOOMCCK_TAG_HITS', $tag->hits); ?></small>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <?php if ($may) : ?>
        <details class="jcck-tag-tools">
            <summary><?php echo Text::_($removes ? 'COM_JOOMCCK_TAGS_CHANGE' : 'COM_JOOMCCK_TAGS_ADD'); ?></summary>
            <form action="<?php echo $this->escape($ui->url($record)); ?>" method="post">
                <label for="jcck-add-tags"><?php echo Text::_('COM_JOOMCCK_TAGS_ADD'); ?></label>
                <?php echo $ui->tagInput('jcck-add-tags', 'tags[]', [], $type, $record); ?>
                <button class="jcck-button jcck-button-primary" type="submit"><?php echo Text::_('COM_JOOMCCK_TAGS_ADD'); ?></button>
                <?php // After the button that adds: a browser takes the first one when somebody presses Enter. ?>
                <?php if ($removes) : ?>
                    <ul class="jcck-tag-list">
                        <?php foreach ($removes as $tag) : ?>
                            <li><button class="jcck-tag jcck-tag-remove" type="submit" name="remove" value="<?php echo (int) $tag->id; ?>" aria-label="<?php echo $this->escape(Text::sprintf('COM_JOOMCCK_TAG_REMOVE', $tag->title)); ?>"><?php echo $this->escape($tag->title); ?> <span aria-hidden="true">&times;</span></button></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <input type="hidden" name="task" value="record.tags">
                <input type="hidden" name="id" value="<?php echo (int) $record->id; ?>">
                <?php echo HTMLHelper::_('form.token'); ?>
            </form>
        </details>
    <?php endif; ?>
</div>

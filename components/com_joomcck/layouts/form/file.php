<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * One file, or one link, in the record form. Its place in the list is its place in the record.
 *
 * @var \Joomla\CMS\Layout\FileLayout $this
 * @var array $displayData
 */
['name' => $name, 'item' => $item, 'index' => $index, 'titles' => $titles, 'texts' => $texts, 'moves' => $moves] = $displayData;
$isLink = $displayData['isLink'] ?? $item['url'] !== '';
$prefix = $name . '[' . $index . ']';
?>
<li class="jcck-file" data-jcck-file="<?php echo (int) $item['file']; ?>">
    <?php if (!$isLink) : ?>
        <span class="jcck-file-preview" data-jcck-preview><?php if ($item['image'] !== '') : ?><img src="<?php echo $this->escape($item['image']); ?>" alt=""><?php endif; ?></span>
        <input type="hidden" name="<?php echo $this->escape($prefix); ?>[file]" value="<?php echo (int) $item['file']; ?>">
    <?php endif; ?>
    <div class="jcck-file-texts">
        <?php if ($isLink) : ?>
            <label><?php echo Text::_('COM_JOOMCCK_FILE_LINK'); ?>
                <input class="form-control" type="text" name="<?php echo $this->escape($prefix); ?>[url]" value="<?php echo $this->escape($item['url']); ?>" maxlength="4000" placeholder="https://"></label>
        <?php else : ?>
            <p class="jcck-file-name"><span data-jcck-name><?php echo $this->escape($item['name']); ?></span> <small data-jcck-size><?php echo $this->escape($item['size']); ?></small></p>
            <progress max="100" value="0" data-jcck-progress hidden></progress>
            <p class="jcck-file-error" role="alert" data-jcck-error hidden></p>
        <?php endif; ?>
        <?php if ($titles) : ?>
            <label><?php echo Text::_('COM_JOOMCCK_FILE_TITLE'); ?>
                <input class="form-control" type="text" name="<?php echo $this->escape($prefix); ?>[title]" value="<?php echo $this->escape($item['title']); ?>" maxlength="190"></label>
        <?php endif; ?>
        <?php if ($texts) : ?>
            <label><?php echo Text::_('COM_JOOMCCK_FILE_TEXT'); ?>
                <textarea class="form-control" name="<?php echo $this->escape($prefix); ?>[text]" rows="2" maxlength="2000"><?php echo $this->escape($item['text']); ?></textarea></label>
        <?php endif; ?>
    </div>
    <div class="jcck-file-tools">
        <?php if ($moves) : ?>
        <button class="jcck-button" type="button" data-jcck-do="up" aria-label="<?php echo $this->escape(Text::sprintf('COM_JOOMCCK_FILE_UP', $item['name'])); ?>">&uarr;</button>
        <button class="jcck-button" type="button" data-jcck-do="down" aria-label="<?php echo $this->escape(Text::sprintf('COM_JOOMCCK_FILE_DOWN', $item['name'])); ?>">&darr;</button>
        <?php endif; ?>
        <button class="jcck-button" type="button" data-jcck-do="remove" aria-label="<?php echo $this->escape(Text::sprintf('COM_JOOMCCK_FILE_REMOVE', $item['name'])); ?>">&times;</button>
    </div>
</li>

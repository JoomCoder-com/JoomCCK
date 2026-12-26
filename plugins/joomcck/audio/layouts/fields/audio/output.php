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
['ui' => $ui, 'field' => $field, 'place' => $place, 'files' => $files] = $displayData;
$size     = $place === 'record' ? 'record' : 'list';
$tags     = (array) $field->params->get('tags', []);
$playable = array_values(array_filter($files, static fn ($file) => $file->url !== ''));
$isPlayer = $field->params->get('style', 'each') === 'player' && count($playable) > 1;
$hits     = in_array($size, (array) $field->params->get('downloads', []), true) ? $ui->downloads($files) : [];
?>
<div class="jcck-audio"<?php echo $isPlayer ? ' data-jcck-playlist' : ''; ?>>
    <?php if ($isPlayer) : ?>
        <audio controls preload="none" src="<?php echo $this->escape($playable[0]->url); ?>" aria-label="<?php echo $this->escape($field->label); ?>"></audio>
    <?php endif; ?>
    <ol class="jcck-tracks">
        <?php foreach ($files as $file) : ?>
            <li>
                <?php if ($isPlayer && $file->url !== '') : ?>
                    <a class="jcck-track-title" href="<?php echo $this->escape($file->url); ?>" data-jcck-track><?php echo $this->escape($file->label()); ?></a>
                <?php else : ?>
                    <span class="jcck-track-title"><?php echo $this->escape($file->label()); ?></span>
                <?php endif; ?>
                <?php foreach (array_intersect_key($file->tags, array_flip($tags)) as $name => $text) : ?>
                    <small class="jcck-track-tag"><span class="jcck-unseen"><?php echo Text::_('PLG_JOOMCCK_AUDIO_' . strtoupper($name)); ?></span> <?php echo $this->escape($text); ?></small>
                <?php endforeach; ?>
                <?php if (!$isPlayer && $file->url !== '') : ?>
                    <audio controls preload="none" src="<?php echo $this->escape($file->url); ?>" aria-label="<?php echo $this->escape($file->label()); ?>"></audio>
                <?php endif; ?>
                <?php if ($file->text !== '' && $place === 'record') : ?>
                    <p class="jcck-file-text"><?php echo nl2br($this->escape($file->text)); ?></p>
                <?php endif; ?>
                <?php if ($file->saveUrl !== '') : ?>
                    <a class="jcck-file-save" href="<?php echo $this->escape($file->saveUrl); ?>" aria-label="<?php echo $this->escape(Text::sprintf('COM_JOOMCCK_FILE_SAVE_X', $file->label())); ?>"><?php echo Text::_('COM_JOOMCCK_FILE_SAVE'); ?></a>
                <?php endif; ?>
                <?php if (isset($hits[$file->id])) : ?>
                    <small class="jcck-file-hits"><?php echo Text::plural('COM_JOOMCCK_FILE_N_DOWNLOADS', $hits[$file->id]); ?></small>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</div>

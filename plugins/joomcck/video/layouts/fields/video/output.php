<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use JoomCoder\Plugin\Joomcck\Video\VideoLinks;
use Joomla\CMS\Language\Text;

/**
 * @var \Joomla\CMS\Layout\FileLayout $this
 * @var array $displayData
 */
['ui' => $ui, 'field' => $field, 'record' => $record, 'place' => $place, 'files' => $files] = $displayData;
$size   = $place === 'record' ? 'record' : 'list';
$files  = $size === 'list' ? array_slice($files, 0, 1) : $files;
$links  = new VideoLinks((array) $field->params->get('sites', ['youtube', 'vimeo']), VideoLinks::hosts((string) $field->params->get('hosts', '')));
$atOnce = $field->params->get('start', 'click') === 'page';
$hits   = in_array($size, (array) $field->params->get('downloads', []), true) ? $ui->downloads($files) : [];
$allow  = 'accelerometer; autoplay; clipboard-write; encrypted-media; fullscreen; gyroscope; picture-in-picture';
?>
<div class="jcck-videos">
    <?php foreach ($files as $file) : ?>
        <?php $link = $file->id > 0 ? ['name' => '', 'page' => '', 'player' => '', 'file' => $file->url] : $links->show($file->data); ?>
        <?php $title = $file->label() ?: ($link['name'] !== '' ? $link['name'] . ': ' . $record->title : $record->title); ?>
        <figure class="jcck-video">
            <?php if ($link['file'] !== '') : ?>
                <video controls playsinline preload="metadata" src="<?php echo $this->escape($link['file']); ?>" aria-label="<?php echo $this->escape($title); ?>"></video>
            <?php elseif ($link['player'] !== '' && $atOnce) : ?>
                <iframe class="jcck-video-frame" src="<?php echo $this->escape($link['player']); ?>" title="<?php echo $this->escape($title); ?>" loading="lazy" allow="<?php echo $this->escape($allow); ?>" referrerpolicy="strict-origin-when-cross-origin" sandbox="allow-scripts allow-same-origin allow-presentation allow-popups"></iframe>
            <?php elseif ($link['player'] !== '') : ?>
                <a class="jcck-video-frame jcck-video-ask" href="<?php echo $this->escape($link['page']); ?>" target="_blank" rel="noopener noreferrer" data-jcck-player="<?php echo $this->escape($link['player']); ?>" data-jcck-allow="<?php echo $this->escape($allow); ?>" data-jcck-title="<?php echo $this->escape($title); ?>">
                    <span class="jcck-video-play" aria-hidden="true"></span>
                    <span><?php echo $this->escape(Text::sprintf('PLG_JOOMCCK_VIDEO_PLAY', $link['name'])); ?></span>
                    <small><?php echo $this->escape(Text::sprintf('PLG_JOOMCCK_VIDEO_PLAY_NOTE', $link['name'])); ?></small>
                </a>
            <?php elseif ($link['page'] !== '') : ?>
                <a href="<?php echo $this->escape($link['page']); ?>" target="_blank" rel="noopener noreferrer nofollow ugc"><?php echo $this->escape($title); ?></a>
            <?php elseif ($file->saveUrl === '') : ?>
                <span><?php echo $this->escape($file->label()); ?></span>
            <?php endif; ?>
            <?php if ($file->title !== '' || $file->text !== '' || $file->saveUrl !== '' || isset($hits[$file->id])) : ?>
                <figcaption>
                    <?php if ($file->title !== '') : ?><strong><?php echo $this->escape($file->title); ?></strong><?php endif; ?>
                    <?php if ($file->text !== '' && $place === 'record') : ?><p class="jcck-file-text"><?php echo nl2br($this->escape($file->text)); ?></p><?php endif; ?>
                    <?php if ($file->saveUrl !== '') : ?><a class="jcck-file-save" href="<?php echo $this->escape($file->saveUrl); ?>" aria-label="<?php echo $this->escape(Text::sprintf('COM_JOOMCCK_FILE_SAVE_X', $file->label())); ?>"><?php echo Text::_('COM_JOOMCCK_FILE_SAVE'); ?></a> <small><?php echo $this->escape($file->size); ?></small><?php endif; ?>
                    <?php if (isset($hits[$file->id])) : ?><small class="jcck-file-hits"><?php echo Text::plural('COM_JOOMCCK_FILE_N_DOWNLOADS', $hits[$file->id]); ?></small><?php endif; ?>
                </figcaption>
            <?php endif; ?>
        </figure>
    <?php endforeach; ?>
</div>

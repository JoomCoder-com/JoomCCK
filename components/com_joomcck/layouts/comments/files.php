<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** The files that came with a comment. */
/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['ui' => $ui, 'record' => $record, 'comment' => $comment] = $displayData;
$files = $ui->comments($record)->files($comment);

if ($files === []) {
    return;
}
?>
<ul class="jcck-file-list jcck-comment-files" aria-label="<?php echo Text::_('COM_JOOMCCK_COMMENT_FILES'); ?>">
    <?php foreach ($files as $file) : ?>
        <li>
            <span class="jcck-file-type" aria-hidden="true"><?php echo $this->escape($file['ext']); ?></span>
            <span class="jcck-file-about">
                <a href="<?php echo $this->escape($file['url']); ?>" target="_blank" rel="nofollow noopener"><?php echo $this->escape($file['name']); ?></a>
                <?php if ($file['size'] !== '') : ?>
                    <small><?php echo $this->escape($file['size']); ?></small>
                <?php endif; ?>
                <?php if ($file['downloads'] !== null) : ?>
                    <small class="jcck-file-hits"><?php echo Text::plural('COM_JOOMCCK_FILE_N_DOWNLOADS', $file['downloads']); ?></small>
                <?php endif; ?>
            </span>
        </li>
    <?php endforeach; ?>
</ul>

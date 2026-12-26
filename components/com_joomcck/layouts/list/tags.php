<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** The tags a list was opened with. */
/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['ui' => $ui, 'tags' => $tags] = $displayData;

if ($tags === []) {
    return;
}
?>
<p class="jcck-chosen">
    <?php echo Text::_(count($tags) > 1 ? 'COM_JOOMCCK_CHOSEN_TAGS' : 'COM_JOOMCCK_CHOSEN_TAG'); ?>
    <strong><?php echo $this->escape(implode(', ', array_map(static fn ($tag) => $tag->title, $tags))); ?></strong>
    <a href="<?php echo $this->escape($ui->listUrl()); ?>"><?php echo Text::_('COM_JOOMCCK_CHOSEN_ALL'); ?></a>
</p>

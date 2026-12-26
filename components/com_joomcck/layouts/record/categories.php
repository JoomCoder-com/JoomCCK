<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** The categories of a record, in lists and on its page. */
/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['ui' => $ui, 'record' => $record, 'place' => $place] = $displayData;

if (!in_array($ui->app->params->get('show_categories', 'both'), ['both', $place], true)) {
    return;
}

// In the list of a category its own name says nothing new.
$categories = array_filter($ui->categoriesOf($record), static fn ($category) => $place === 'record' || $category !== $ui->category);

if ($categories === []) {
    return;
}
?>
<ul class="jcck-record-categories" aria-label="<?php echo $this->escape(Text::_('COM_JOOMCCK_CATEGORIES')); ?>">
    <?php foreach ($categories as $category) : ?>
        <li><a href="<?php echo $this->escape($ui->categoryUrl($category)); ?>"><?php echo $this->escape($category->title); ?></a></li>
    <?php endforeach; ?>
</ul>

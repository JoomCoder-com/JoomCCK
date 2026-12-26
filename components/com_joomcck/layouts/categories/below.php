<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** The subcategories inside the category index; it calls itself for the next level. */
/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['ui' => $ui, 'category' => $category, 'below' => $below, 'counts' => $counts, 'levels' => $levels] = $displayData;
$children = $levels > 0 ? $below($category->id) : [];
$limit    = (int) $ui->indexSetting('limit', 5);
$shown    = $limit > 0 ? array_slice($children, 0, $limit) : $children;

if ($children === []) {
    return;
}
?>
<ul class="jcck-subcategories">
    <?php foreach ($shown as $child) : ?>
        <li<?php echo $ui->category?->id === $child->id ? ' class="jcck-current"' : ''; ?>>
            <a href="<?php echo $this->escape($ui->categoryUrl($child)); ?>"<?php echo $ui->category?->id === $child->id ? ' aria-current="page"' : ''; ?>><?php echo $this->escape($child->title); ?></a>
            <?php if ($counts !== 'none') : ?>
                <span class="jcck-category-count"><?php echo $ui->countIn($child, $counts === 'all'); ?></span>
            <?php endif; ?>
            <?php echo $ui->render('categories.below', ['category' => $child, 'levels' => $levels - 1] + $displayData); ?>
        </li>
    <?php endforeach; ?>
    <?php if (count($children) > count($shown)) : ?>
        <li><a href="<?php echo $this->escape($ui->categoryUrl($category)); ?>"><?php echo Text::plural('COM_JOOMCCK_N_MORE_CATEGORIES', count($children) - count($shown)); ?></a></li>
    <?php endif; ?>
</ul>

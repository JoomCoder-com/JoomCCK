<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * The categories of an App, or those below the current one. $ui->indexSetting() reads the settings in index.xml.
 *
 * @var \Joomla\CMS\Layout\FileLayout $this
 * @var array{ui: \JoomCoder\Component\Joomcck\Site\Helper\Ui} $displayData
 */
$ui      = $displayData['ui'];
$current = $ui->category;
$tree    = $ui->categories();
$counts  = (string) $ui->indexSetting('counts', 'all');
$empty   = (int) $ui->indexSetting('empty', 1) === 1;
$byTitle = $ui->indexSetting('sort', 'order') === 'title';
$tag     = in_array($ui->indexSetting('tag', 'h2'), ['h2', 'h3', 'h4', 'p'], true) ? $ui->indexSetting('tag', 'h2') : 'h2';

$below = static function (int $id) use ($ui, $tree, $empty, $byTitle): array {
    $found = array_filter($tree->children($id), static fn ($category) => $empty || $ui->countIn($category) > 0);

    if ($byTitle) {
        usort($found, static fn ($a, $b) => strnatcasecmp($a->title, $b->title));
    }

    return array_values($found);
};

$categories = $below($current && $ui->indexSetting('scope', 'below') === 'below' ? $current->id : 0);

if ($categories === []) {
    return;
}

$length = ['none' => 0, 'short' => 140][$ui->indexSetting('text', 'short')] ?? null;
$texts  = $length === 0 ? [] : $ui->descriptions($categories);
?>
<section class="jcck-index" aria-labelledby="jcck-index-title">
    <h2 class="<?php echo (int) $ui->indexSetting('title', 0) === 1 ? 'jcck-index-title' : 'jcck-unseen'; ?>" id="jcck-index-title"><?php echo Text::_('COM_JOOMCCK_CATEGORIES'); ?></h2>
    <ul class="jcck-categories<?php echo (int) $ui->indexSetting('boxes', 1) === 1 ? ' jcck-categories-boxes' : ''; ?>" data-columns="<?php echo (int) $ui->indexSetting('columns', 0); ?>">
        <?php foreach ($categories as $category) : ?>
            <li class="jcck-category<?php echo $current?->id === $category->id ? ' jcck-current' : ''; ?>">
                <?php if ((int) $ui->indexSetting('image', 1) === 1 && $category->image !== '') : ?>
                    <?php echo $ui->image($category->image, '', 'jcck-category-image'); ?>
                <?php endif; ?>
                <<?php echo $this->escape($tag); ?> class="jcck-category-title">
                    <a href="<?php echo $this->escape($ui->categoryUrl($category)); ?>"<?php echo $current?->id === $category->id ? ' aria-current="page"' : ''; ?>><?php echo $this->escape($category->title); ?></a>
                    <?php if ($counts !== 'none') : ?>
                        <span class="jcck-category-count"><?php echo $ui->countIn($category, $counts === 'all'); ?></span>
                    <?php endif; ?>
                </<?php echo $this->escape($tag); ?>>
                <?php if (trim($texts[$category->id] ?? '') !== '') : ?>
                    <div class="jcck-category-text"><?php echo $length ? $this->escape($ui->shorten($ui->plain($texts[$category->id]), $length)) : $ui->text($texts[$category->id]); ?></div>
                <?php endif; ?>
                <?php echo $ui->render('categories.below', ['category' => $category, 'below' => $below, 'counts' => $counts, 'levels' => (int) $ui->indexSetting('levels', 1)]); ?>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

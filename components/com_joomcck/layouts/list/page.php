<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * The start page of an App, or the page of one of its categories.
 *
 * @var \Joomla\CMS\Layout\FileLayout $this
 * @var array{ui: \JoomCoder\Component\Joomcck\Site\Helper\Ui, app: \JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition, category: \JoomCoder\Component\Joomcck\Administrator\Structure\Category|null, listed: bool, records: array, total: int, criteria: \JoomCoder\Component\Joomcck\Administrator\Record\Criteria, pagination: \Joomla\CMS\Pagination\Pagination} $displayData
 */
['ui' => $ui, 'app' => $app, 'category' => $category, 'listed' => $listed] = $displayData;

$index  = $ui->indexStyle();
$text   = $category ? ($ui->descriptions([$category])[$category->id] ?? '') : $app->description;
$parent = $category ? $ui->above($category) : null;
?>
<div class="com-joomcck jcck-page jcck-app-<?php echo $this->escape($app->alias); ?>">
    <?php if ($category) : ?>
        <p class="jcck-back"><a href="<?php echo $this->escape($parent ? $ui->categoryUrl($parent) : $ui->url()); ?>">&larr; <?php echo $this->escape($parent->title ?? $app->title); ?></a></p>
    <?php endif; ?>
    <header class="jcck-header">
        <div>
            <h1 class="jcck-title"><?php echo $this->escape($category->title ?? $app->title); ?></h1>
            <?php if ($category) : ?>
                <?php echo $ui->image($category->image, '', 'jcck-category-picture'); ?>
            <?php endif; ?>
            <?php if (trim($text) !== '') : ?>
                <div class="jcck-lead"><?php echo $ui->text($text); ?></div>
            <?php endif; ?>
        </div>
        <div class="jcck-actions">
            <?php foreach ($ui->submitLinks() as $url => $title) : ?>
                <a class="jcck-button jcck-button-primary" href="<?php echo $this->escape($url); ?>">
                    <?php echo $this->escape(Text::sprintf('COM_JOOMCCK_ADD_X', $title)); ?>
                </a>
            <?php endforeach; ?>
        </div>
    </header>

    <?php if ($index !== '') : ?>
        <?php echo $ui->render('categories.style.' . $index, $displayData); ?>
    <?php endif; ?>

    <?php echo $ui->render('list.tags', $displayData); ?>
    <?php echo $ui->render('list.filters', $displayData); ?>

    <?php if ($listed) : ?>
        <?php echo $ui->render('list.results', $displayData); ?>
    <?php endif; ?>
</div>

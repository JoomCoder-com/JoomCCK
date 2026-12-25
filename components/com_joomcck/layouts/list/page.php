<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * The list page of an App.
 *
 * @var \Joomla\CMS\Layout\FileLayout $this
 * @var array{ui: \JoomCoder\Component\Joomcck\Site\Helper\Ui, app: \JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition, records: array, total: int, criteria: \JoomCoder\Component\Joomcck\Administrator\Record\Criteria, pagination: \Joomla\CMS\Pagination\Pagination} $displayData
 */
['ui' => $ui, 'app' => $app, 'records' => $records, 'total' => $total, 'pagination' => $pagination] = $displayData;

$style = (string) $app->params->get('list_layout', 'cards');
$style = in_array($style, ['cards', 'rows', 'table'], true) ? $style : 'cards';
?>
<div class="com-joomcck jcck-page jcck-app-<?php echo $this->escape($app->alias); ?>">
    <header class="jcck-header">
        <div>
            <h1 class="jcck-title"><?php echo $this->escape($app->title); ?></h1>
            <?php if ($app->description !== '') : ?>
                <p class="jcck-lead"><?php echo nl2br($this->escape($app->description)); ?></p>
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

    <?php echo $ui->render('list.filters', $displayData); ?>

    <p class="jcck-count" role="status"><?php echo Text::plural('COM_JOOMCCK_N_RECORDS', $total); ?></p>

    <?php if ($records === []) : ?>
        <?php echo $ui->render('list.empty', $displayData); ?>
    <?php else : ?>
        <?php echo $ui->render('list.' . $style, $displayData); ?>
        <?php if ($pagination->pagesTotal > 1) : ?>
            <nav class="jcck-pagination" aria-label="<?php echo $this->escape(Text::_('JLIB_HTML_PAGINATION')); ?>">
                <?php echo $pagination->getPagesLinks(); ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

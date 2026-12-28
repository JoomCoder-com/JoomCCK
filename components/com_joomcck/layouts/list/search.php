<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

/**
 * The page of one set of filters. The list comes once somebody searches.
 *
 * @var \Joomla\CMS\Layout\FileLayout $this
 * @var array{ui: \JoomCoder\Component\Joomcck\Site\Helper\Ui, app: \JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition, chosen: \JoomCoder\Component\Joomcck\Administrator\Filter\Chosen, listed: bool, form: \JoomCoder\Component\Joomcck\Site\Helper\FilterForm|null, title: string} $displayData
 */
['ui' => $ui, 'app' => $app, 'listed' => $listed, 'form' => $form, 'title' => $title] = $displayData;
?>
<div class="com-joomcck jcck-page jcck-app-<?php echo $this->escape($app->alias); ?>">
    <header class="jcck-header"><h1 class="jcck-title"><?php echo $this->escape($title); ?></h1></header>
    <?php echo $form?->render(); ?>
    <div class="jcck-main" data-jcck-results>
        <?php echo $ui->render('filters.chosen', $displayData); ?>
        <?php if ($listed) : ?>
            <?php echo $ui->render('list.results', $displayData); ?>
        <?php endif; ?>
    </div>
</div>

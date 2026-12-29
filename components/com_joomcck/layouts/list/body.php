<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

/**
 * The filters and the list, each at its place. The script of the filters changes what is in "data-jcck-results"
 * without loading the whole page again.
 *
 * @var \Joomla\CMS\Layout\FileLayout $this
 * @var array{ui: \JoomCoder\Component\Joomcck\Site\Helper\Ui, chosen: \JoomCoder\Component\Joomcck\Administrator\Filter\Chosen, listed: bool} $displayData
 */
['ui' => $ui, 'chosen' => $chosen, 'listed' => $listed] = $displayData;

$sides = array_filter(['start' => $ui->filterForms('start', $chosen), 'end' => $ui->filterForms('end', $chosen)]);
?>
<?php foreach ($ui->filterForms('above', $chosen) as $form) : ?>
    <?php echo $form->render(); ?>
<?php endforeach; ?>
<div class="jcck-columns">
    <div class="jcck-columns-row<?php echo $sides === [] ? '' : ' jcck-columns-' . $this->escape(implode('-', array_keys($sides))); ?>">
        <?php foreach ($sides as $side => $forms) : ?>
            <div class="jcck-side jcck-side-<?php echo $this->escape($side); ?>">
                <?php foreach ($forms as $form) : ?>
                    <?php echo $form->render(); ?>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
        <div class="jcck-main" data-jcck-results="<?php echo $this->escape($ui->listUrl()); ?>">
            <?php echo $ui->render('filters.chosen', $displayData); ?>
            <?php if ($listed) : ?>
                <?php echo $ui->render('list.results', $displayData); ?>
            <?php endif; ?>
        </div>
    </div>
</div>

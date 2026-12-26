<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** The records that were found, in the list style of the page, with the links to more pages. */
/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['ui' => $ui, 'records' => $records, 'total' => $total, 'pagination' => $pagination] = $displayData;
?>
<p class="jcck-count" role="status"><?php echo Text::plural('COM_JOOMCCK_N_RECORDS', $total); ?></p>

<?php if ($records === []) : ?>
    <?php echo $ui->render('list.empty', $displayData); ?>
<?php else : ?>
    <?php echo $ui->render('list.style.' . $ui->listStyle(), $displayData); ?>
    <?php if ($pagination->pagesTotal > 1) : ?>
        <nav class="jcck-pagination" aria-label="<?php echo $this->escape(Text::_('JLIB_HTML_PAGINATION')); ?>">
            <?php echo $pagination->getPagesLinks(); ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * The page with the form of a record. To give the questions another place, override form/fields.php.
 *
 * @var \Joomla\CMS\Layout\FileLayout $this
 * @var array $displayData
 */
['ui' => $ui, 'app' => $app, 'type' => $type, 'record' => $record, 'page' => $page] = $displayData;
?>
<div class="com-joomcck jcck-page jcck-app-<?php echo $this->escape($app->alias); ?>">
    <h1 class="jcck-title"><?php echo $this->escape(Text::sprintf($record ? 'COM_JOOMCCK_EDIT_X' : 'COM_JOOMCCK_ADD_X', $record?->title ?? $type->title)); ?></h1>
    <form class="jcck-form" data-jcck-form novalidate>
        <noscript><p class="jcck-form-errors"><?php echo Text::_('COM_JOOMCCK_FORM_NEEDS_SCRIPT'); ?></p></noscript>
        <?php echo $ui->renderFirst(['form.fields.' . $type->alias, 'form.fields'], $displayData); ?>
        <?php echo $page->data(); ?>
    </form>
</div>

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['ui' => $ui, 'app' => $app, 'type' => $type, 'record' => $record, 'form' => $form] = $displayData;
?>
<div class="com-joomcck jcck-page jcck-app-<?php echo $this->escape($app->alias); ?>">
    <h1 class="jcck-title"><?php echo $this->escape(Text::sprintf($record ? 'COM_JOOMCCK_EDIT_X' : 'COM_JOOMCCK_ADD_X', $record?->title ?? $type->title)); ?></h1>
    <form class="jcck-form form-validate" method="post" action="<?php echo Route::_('index.php?option=com_joomcck'); ?>">
        <?php foreach (['record', 'categories', 'content', 'tags', 'publishing', 'captcha'] as $set) : ?>
            <?php echo $form->renderFieldset($set); ?>
        <?php endforeach; ?>
        <div class="jcck-actions">
            <button class="jcck-button jcck-button-primary" type="submit"><?php echo Text::_('JSAVE'); ?></button>
            <a class="jcck-button" href="<?php echo $this->escape($ui->url($record)); ?>"><?php echo Text::_('JCANCEL'); ?></a>
        </div>
        <input type="hidden" name="task" value="record.save">
        <input type="hidden" name="app_id" value="<?php echo (int) $app->id; ?>">
        <input type="hidden" name="type_id" value="<?php echo (int) $type->id; ?>">
        <input type="hidden" name="id" value="<?php echo (int) ($record?->id ?? 0); ?>">
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
</div>

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * A set of filters. It is a normal form, so it works without JavaScript; "data-jcck-..." tells the script what more
 * it can do. A file set-<alias>.php next to this one is only for the set with this alias.
 *
 * @var \Joomla\CMS\Layout\FileLayout $this
 * @var array{form: \JoomCoder\Component\Joomcck\Site\Helper\FilterForm, set: \JoomCoder\Component\Joomcck\Administrator\Structure\Arrangement} $displayData
 */
['form' => $form, 'set' => $set] = $displayData;

$title = $set->isMain() || $set->title === '' ? Text::_('COM_JOOMCCK_FILTERS') : $set->text();
$sheet = $form->hasSheet();
$used  = $form->used();
?>
<form class="jcck-form jcck-filters jcck-filters-<?php echo $this->escape($set->alias); ?>" id="<?php echo $this->escape($form->id); ?>" method="get" autocomplete="off" action="<?php echo $this->escape($form->action()); ?>"
    role="search" aria-label="<?php echo $this->escape($title); ?>" data-jcck-filters="<?php echo $this->escape($form->applies()); ?>" data-jcck-known="<?php echo $this->escape($form->known()); ?>" data-jcck-usual="<?php echo $this->escape($form->chosen->usual); ?>"<?php echo $sheet ? ' data-jcck-sheet' : ''; ?>>
    <?php foreach ($form->hidden() as $name => $value) : ?>
        <input type="hidden" name="<?php echo $this->escape((string) $name); ?>" value="<?php echo $this->escape($value); ?>">
    <?php endforeach; ?>
    <div class="jcck-filters-parts">
        <?php echo $form->lead(); ?>
        <?php if ($sheet) : ?>
            <div class="jcck-filters-phone">
                <button class="jcck-button jcck-filters-open" type="button" aria-haspopup="dialog" data-close="<?php echo $this->escape(Text::_('JCLOSE')); ?>"><?php echo $used > 0 ? Text::sprintf('COM_JOOMCCK_N_FILTERS', $used) : Text::_('COM_JOOMCCK_FILTERS'); ?></button>
                <?php if ($form->lead() !== '') : ?>
                    <button class="jcck-button jcck-filters-go" type="submit"><?php echo Text::_('COM_JOOMCCK_SEARCH'); ?></button>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <div class="jcck-filters-rest">
            <?php echo $form->rest(); ?>
            <div class="jcck-filters-actions">
                <button class="jcck-button jcck-button-primary jcck-filters-apply" type="submit"><?php echo Text::_('COM_JOOMCCK_APPLY'); ?></button>
                <span class="jcck-filters-clear">
                    <?php if ($form->isUsed()) : ?>
                        <a class="jcck-button" href="<?php echo $this->escape($form->clearUrl()); ?>" rel="nofollow" data-jcck-list><?php echo Text::_('JCLEAR'); ?></a>
                    <?php endif; ?>
                </span>
            </div>
        </div>
    </div>
</form>

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** The form in which a person says what they want to hear, and how often mails come. */
/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
$form = $displayData['page']->form();
?>
<form class="jcck-form" data-jcck-form novalidate>
    <noscript><p class="jcck-form-errors"><?php echo Text::_('COM_JOOMCCK_FORM_NEEDS_SCRIPT'); ?></p></noscript>
    <jcck-errors></jcck-errors>
    <jcck-fields></jcck-fields>
    <?php echo $form->data(); ?>
</form>

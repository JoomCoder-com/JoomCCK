<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

// Examples for the theme editor, with the classes of the real pages. Everything on it is made up.
$text = Text::_('COM_JOOMCCK_SAMPLE_TEXT');
?>
<div class="com-joomcck jcck-page">
    <header class="jcck-header">
        <div>
            <h1 class="jcck-title"><?php echo Text::_('COM_JOOMCCK_SAMPLE_TITLE'); ?></h1>
            <p class="jcck-lead"><?php echo $text; ?></p>
        </div>
        <div class="jcck-actions">
            <button type="button" class="jcck-button"><?php echo Text::_('JACTION_EDIT'); ?></button>
            <button type="button" class="jcck-button jcck-button-primary"><?php echo Text::_('COM_JOOMCCK_SAMPLE_ADD'); ?></button>
        </div>
    </header>
    <div class="jcck-cards" data-columns="2">
        <?php foreach ([1, 2] as $number) : ?>
            <article class="jcck-card<?php echo $number === 1 ? ' jcck-card-featured' : ''; ?>">
                <h2 class="jcck-card-title"><a href="#"><?php echo Text::sprintf('COM_JOOMCCK_SAMPLE_RECORD', $number); ?></a></h2>
                <?php if ($number === 1) : ?>
                    <span class="jcck-badge"><?php echo Text::_('JFEATURED'); ?></span>
                <?php endif; ?>
                <p><?php echo $text; ?></p>
                <dl class="jcck-fields">
                    <div class="jcck-field"><dt><?php echo Text::_('COM_JOOMCCK_SAMPLE_FIELD'); ?></dt><dd><?php echo Text::_('COM_JOOMCCK_SAMPLE_ANSWER'); ?></dd></div>
                </dl>
                <div class="jcck-tags">
                    <ul class="jcck-tag-list">
                        <?php foreach ([1, 2, 3] as $tag) : ?>
                            <li><a class="jcck-tag" href="#"><?php echo Text::sprintf('COM_JOOMCCK_SAMPLE_TAG', $tag); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <form class="jcck-form" data-jcck-form novalidate>
        <jcck-fields></jcck-fields>
        <?php echo $this->page->data(); ?>
    </form>
</div>

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['ui' => $ui, 'app' => $app, 'criteria' => $criteria, 'tags' => $chosen] = $displayData;

$search  = (int) $app->params->get('show_search', 1) === 1;
$filters = $ui->filters();
$sorts   = $ui->sortable();
$action  = new Uri($ui->listUrl());
$tags    = count($chosen) < 2 ? $ui->tagFilter() : [];
$used    = $criteria->filled() + count($chosen);

if (!$search && $filters === [] && $sorts === [] && $tags === [] && !$ui->sortsByRating()) {
    return;
}
?>
<form class="jcck-filters" method="get" action="<?php echo $this->escape($action->toString(['path'])); ?>" role="search">
    <?php foreach ($action->getQuery(true) as $name => $value) : ?>
        <input type="hidden" name="<?php echo $this->escape($name); ?>" value="<?php echo $this->escape($value); ?>">
    <?php endforeach; ?>

    <?php if ($search) : ?>
        <div class="jcck-filter jcck-filter-search">
            <label for="jcck-q"><?php echo Text::_('JSEARCH_FILTER'); ?></label>
            <input class="form-control" type="search" id="jcck-q" name="q" value="<?php echo $this->escape($criteria->search); ?>">
        </div>
    <?php endif; ?>

    <?php if ($filters !== [] || $tags !== []) : ?>
        <button class="jcck-button jcck-filters-toggle" type="button" aria-expanded="false">
            <?php echo $used > 0 ? Text::sprintf('COM_JOOMCCK_N_FILTERS', $used) : Text::_('COM_JOOMCCK_FILTERS'); ?>
        </button>
    <?php endif; ?>

    <?php foreach ($filters as $field) : ?>
        <?php echo $ui->filter($field, $criteria->filters[$field->name] ?? null); ?>
    <?php endforeach; ?>

    <?php if ($tags !== []) : ?>
        <div class="jcck-filter jcck-filter-tag">
            <label for="jcck-tag"><?php echo Text::_('COM_JOOMCCK_TAG'); ?></label>
            <select class="form-select" id="jcck-tag" name="tag">
                <option value=""><?php echo Text::_('COM_JOOMCCK_ANY'); ?></option>
                <?php foreach ($tags as $tag) : ?>
                    <option value="<?php echo $this->escape($tag->slug()); ?>"<?php echo $tag->id === ($chosen[0]->id ?? 0) ? ' selected' : ''; ?>><?php echo $this->escape($tag->title); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php elseif ($chosen !== []) : ?>
        <input type="hidden" name="tag" value="<?php echo $this->escape(implode(',', array_map(static fn ($tag) => $tag->slug(), $chosen))); ?>">
    <?php endif; ?>

    <div class="jcck-filter jcck-filter-sort">
        <label for="jcck-sort"><?php echo Text::_('COM_JOOMCCK_SORT'); ?></label>
        <select class="form-select" id="jcck-sort" name="sort">
            <?php
            $choices = [
                'newest' => Text::_('COM_JOOMCCK_SORT_NEWEST'),
                'oldest' => Text::_('COM_JOOMCCK_SORT_OLDEST'),
                'title'  => Text::_('COM_JOOMCCK_SORT_TITLE'),
            ] + ($ui->sortsByRating() ? ['rating' => Text::_('COM_JOOMCCK_SORT_RATING')] : []);

            foreach ($sorts as $field) {
                $choices[$field->name . '.asc']  = Text::sprintf('COM_JOOMCCK_SORT_ASC', $field->label);
                $choices[$field->name . '.desc'] = Text::sprintf('COM_JOOMCCK_SORT_DESC', $field->label);
            }

            foreach ($choices as $value => $label) : ?>
                <option value="<?php echo $this->escape($value); ?>"<?php echo $criteria->sort === $value ? ' selected' : ''; ?>><?php echo $this->escape($label); ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="jcck-filter-actions">
        <button class="jcck-button jcck-button-primary" type="submit"><?php echo Text::_('COM_JOOMCCK_APPLY'); ?></button>
        <?php if ($criteria->isNarrowed()) : ?>
            <a class="jcck-button" href="<?php echo $this->escape($ui->listUrl()); ?>"><?php echo Text::_('JCLEAR'); ?></a>
        <?php endif; ?>
    </div>
</form>

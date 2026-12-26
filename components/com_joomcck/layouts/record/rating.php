<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/**
 * The stars of a record: the result, the lines of it, and on the page of the record the stars people can give.
 * Without JavaScript the stars to choose are the slider of the browser.
 */
/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['ui' => $ui, 'record' => $record, 'place' => $place] = $displayData;

if (!$ui->showsRating($record, $place)) {
    return;
}

$onPage = $place === 'record';
$may    = $onPage && $ui->canRate($record);

if (!$onPage && $record->votes === 0) {
    return;
}

$stars = fn (float $value, string $label): string => sprintf(
    '<meter class="jcck-stars" min="0" max="5" value="%1$s" style="--jcck-value: %1$s" aria-label="%2$s" aria-valuetext="%3$s">%3$s</meter>',
    round($value, 2),
    $this->escape($label),
    $this->escape(Text::sprintf('COM_JOOMCCK_STARS', $ui->starsText($value)))
);
$own   = $may ? $ui->ownRating($record) : [];
$rated = array_filter(array_column($own, 'stars')) !== [];
?>
<div class="jcck-rating">
    <p class="jcck-rating-result">
        <?php if ($record->stars > 0) : ?>
            <?php echo $stars($record->stars, Text::_('COM_JOOMCCK_RATING')); ?>
            <strong><?php echo $ui->starsText($record->stars); ?></strong>
        <?php elseif ($record->votes > 0) : ?>
            <span><?php echo Text::_('COM_JOOMCCK_RATING_WAITS'); ?></span>
        <?php endif; ?>
        <small><?php echo Text::plural('COM_JOOMCCK_N_RATINGS', $record->votes); ?></small>
    </p>
    <?php if ($onPage && $record->votes > 0 && $lines = $ui->ratingLines($record)) : ?>
        <dl class="jcck-rating-lines">
            <?php foreach ($lines as $line) : ?>
                <dt><?php echo $this->escape($line->label); ?></dt>
                <dd><?php echo $line->stars > 0 ? $stars($line->stars, $line->label) . ' ' . $ui->starsText($line->stars) : '&ndash;'; ?></dd>
            <?php endforeach; ?>
        </dl>
    <?php endif; ?>
    <?php if ($may && $rated && !$ui->isKnown()) : ?>
        <p class="jcck-rate"><small><?php echo Text::_('COM_JOOMCCK_RATED'); ?></small></p>
    <?php elseif ($may) : ?>
        <details class="jcck-rate"<?php echo $rated ? '' : ' open'; ?>>
            <summary><?php echo Text::_($rated ? 'COM_JOOMCCK_RATE_AGAIN' : 'COM_JOOMCCK_RATE_YOU'); ?></summary>
            <form action="<?php echo $this->escape($ui->url($record)); ?>" method="post">
                <div class="jcck-rate-lines">
                    <?php foreach ($own as $number => $line) : ?>
                        <div>
                            <label for="jcck-stars-<?php echo $number; ?>"<?php echo $line['label'] === '' ? ' class="visually-hidden"' : ''; ?>><?php echo $this->escape($line['label'] ?: Text::_('COM_JOOMCCK_RATE_YOU')); ?></label>
                            <input class="jcck-stars" id="jcck-stars-<?php echo $number; ?>" type="range" name="stars[<?php echo $number; ?>]" min="0" max="5" step="1" value="<?php echo $line['stars']; ?>"
                                data-jcck-stars="<?php echo $this->escape(Text::_('COM_JOOMCCK_STARS')); ?>" data-none="<?php echo $this->escape(Text::_('COM_JOOMCCK_STARS_NONE')); ?>">
                        </div>
                    <?php endforeach; ?>
                </div>
                <button class="jcck-button jcck-button-primary" type="submit"><?php echo Text::_('COM_JOOMCCK_RATE'); ?></button>
                <?php if ($rated) : ?>
                    <button class="jcck-button" type="submit" name="remove" value="1"><?php echo Text::_('COM_JOOMCCK_RATE_REMOVE'); ?></button>
                <?php endif; ?>
                <input type="hidden" name="task" value="record.rate">
                <input type="hidden" name="id" value="<?php echo $record->id; ?>">
                <?php echo HTMLHelper::_('form.token'); ?>
            </form>
        </details>
    <?php endif; ?>
</div>

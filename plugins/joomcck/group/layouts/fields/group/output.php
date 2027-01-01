<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['ui' => $ui, 'field' => $field, 'type' => $type, 'record' => $record, 'place' => $place, 'values' => $values] = $displayData;
$entries = $type->entries($values, $field);
// Only the questions somebody answered.
$parts = array_intersect_key($type->parts($field), array_merge([], ...$entries));
$look  = $place === 'list' ? 'lines' : $field->params->get('site_look', 'auto');
$look  = $look !== 'auto' ? $look : (count($parts) === 1 ? 'lines' : (count($parts) <= 4 ? 'table' : 'cards'));
// A list of records shows the start of it.
$shown = $place === 'list' ? array_slice($entries, 0, 3) : $entries;
$more  = count($entries) - count($shown);
$say   = static fn (array $entry, string $name) => isset($entry[$name]) ? $ui->value($record, $parts[$name], $entry[$name], $place, $field) : '';
?>
<?php if ($look === 'table') : ?>
    <div class="jcck-table-wrap" tabindex="0" role="region" aria-label="<?php echo $this->escape($field->label); ?>">
        <table class="jcck-table jcck-entries jcck-entries-table">
            <thead>
                <tr>
                    <?php foreach ($parts as $part) : ?>
                        <th scope="col"><?php echo $this->escape($part->label); ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($shown as $entry) : ?>
                    <tr>
                        <?php foreach (array_keys($parts) as $name) : ?>
                            <td><?php echo $say($entry, $name); ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php elseif ($look === 'cards') : ?>
    <ul class="jcck-entries jcck-entries-cards">
        <?php foreach ($shown as $entry) : ?>
            <li>
                <dl class="jcck-fields">
                    <?php foreach (array_intersect_key($parts, $entry) as $name => $part) : ?>
                        <div class="jcck-field jcck-field-<?php echo $this->escape($name); ?>">
                            <dt><?php echo $this->escape($part->label); ?></dt>
                            <dd><?php echo $say($entry, $name); ?></dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
            </li>
        <?php endforeach; ?>
    </ul>
<?php elseif ($shown !== []) : ?>
    <ul class="jcck-entries jcck-entries-lines">
        <?php foreach ($shown as $entry) : ?>
            <li>
                <?php foreach (array_keys(array_intersect_key($parts, $entry)) as $name) : ?>
                    <div class="jcck-field-<?php echo $this->escape($name); ?>"><?php echo $say($entry, $name); ?></div>
                <?php endforeach; ?>
            </li>
        <?php endforeach; ?>
        <?php if ($more > 0) : ?>
            <li class="jcck-entries-more"><?php echo $this->escape(Text::plural('PLG_JOOMCCK_GROUP_N_MORE', $more)); ?></li>
        <?php endif; ?>
    </ul>
<?php endif; ?>

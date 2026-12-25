<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

use JoomCoder\Component\Joomcck\Administrator\Fields\PlainText;

\defined('_JEXEC') or die;

/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['ui' => $ui, 'field' => $field, 'texts' => $texts, 'place' => $place] = $displayData;
$text   = $texts[0] ?? '';
$html   = $field->params->get('format', 'plain') === 'html';
$length = $place === 'list' ? (int) $field->params->get('excerpt', 200) : 0;
?>
<?php if ($html && $length === 0) : ?>
    <?php echo $ui->text($text); ?>
<?php else : ?>
    <?php echo nl2br($this->escape($ui->shorten($html ? PlainText::fromHtml($text) : $text, $length))); ?>
<?php endif; ?>

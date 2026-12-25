<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['field' => $field, 'values' => $values, 'texts' => $texts] = $displayData;
$rel    = trim('noopener noreferrer' . ((int) $field->params->get('nofollow', 1) ? ' nofollow ugc' : ''));
$newTab = (int) $field->params->get('new_tab', 1) === 1;
$links  = array_map(static fn (string $value) => (string) (json_decode($value, true)['url'] ?? ''), $values);
?>
<?php if (count($links) > 1) : ?><ul class="jcck-links"><?php endif; ?>
<?php foreach ($links as $i => $url) : ?>
    <?php if (count($links) > 1) : ?><li><?php endif; ?>
    <a href="<?php echo $this->escape($url); ?>" rel="<?php echo $this->escape($rel); ?>"<?php echo $newTab ? ' target="_blank"' : ''; ?>><?php echo $this->escape($texts[$i]); ?></a>
    <?php if (count($links) > 1) : ?></li><?php endif; ?>
<?php endforeach; ?>
<?php if (count($links) > 1) : ?></ul><?php endif; ?>

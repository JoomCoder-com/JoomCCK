<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use JoomCoder\Component\Joomcck\Site\Helper\RouteHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/**
 * The button to follow something, or to stop that. "kind" is app, category, record or author, "id" the number of the App,
 * the category or the record, "isOn" whether it is followed now, and "name" who is followed, for an author.
 */
/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['kind' => $kind, 'id' => $id, 'isOn' => $isOn, 'name' => $name, 'url' => $url] = $displayData;
$texts = $name === ''
    ? [Text::_('COM_JOOMCCK_FOLLOW'), Text::_('COM_JOOMCCK_UNFOLLOW')]
    : [Text::sprintf('COM_JOOMCCK_FOLLOW_X', $name), Text::sprintf('COM_JOOMCCK_UNFOLLOW_X', $name)];
?>
<form class="jcck-follow" action="<?php echo $this->escape($url); ?>" method="post" data-jcck-follow="<?php echo $this->escape(RouteHelper::task('follow.set')); ?>">
    <button type="submit" class="jcck-button" data-jcck-other="<?php echo $this->escape($texts[$isOn ? 0 : 1]); ?>"><?php echo $this->escape($texts[$isOn ? 1 : 0]); ?></button>
    <input type="hidden" name="task" value="follow.set">
    <input type="hidden" name="kind" value="<?php echo $this->escape($kind); ?>">
    <input type="hidden" name="id" value="<?php echo (int) $id; ?>">
    <input type="hidden" name="on" value="<?php echo $isOn ? 0 : 1; ?>">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>

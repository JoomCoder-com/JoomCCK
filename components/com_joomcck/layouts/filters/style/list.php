<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['ui' => $ui, 'id' => $id, 'choices' => $choices] = $displayData;

$isTree = array_filter(array_column($choices, 'level')) !== [];
?>
<div class="jcck-list-choices"<?php echo count($choices) > 12 ? ' data-jcck-find="' . $this->escape(Text::_('COM_JOOMCCK_FORM_SEARCH')) . '"' : ''; ?>>
    <div class="jcck-choices<?php echo $isTree ? ' jcck-choices-tree' : ''; ?>"><?php echo $ui->render('filters.choices', $displayData); ?></div>
</div>

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var array $displayData */
$criteria = $displayData['criteria'];
$filtered = $criteria->search !== '' || array_filter($criteria->filters) !== [];
?>
<p class="jcck-empty"><?php echo Text::_($filtered ? 'COM_JOOMCCK_EMPTY_FILTERED' : 'COM_JOOMCCK_EMPTY'); ?></p>

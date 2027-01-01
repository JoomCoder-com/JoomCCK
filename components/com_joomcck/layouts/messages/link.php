<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** The link to the messages of a person, on the pages of an App. It is only there when some of them are new. */
/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
['count' => $count, 'url' => $url] = $displayData;
?>
<a class="jcck-button jcck-messages-link" href="<?php echo $this->escape($url); ?>"><?php echo Text::plural('COM_JOOMCCK_N_NEW_MESSAGES', $count); ?></a>

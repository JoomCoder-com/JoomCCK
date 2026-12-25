<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;

/** @var \Joomla\CMS\Layout\FileLayout $this */
/** @var array $displayData */
echo HTMLHelper::_('email.cloak', $this->escape($displayData['texts'][0] ?? ''));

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
$address = $displayData['texts'][0] ?? '';

// What came from an old website can be something else, and Joomla only hides addresses.
echo str_contains($address, '@') ? HTMLHelper::_('email.cloak', $this->escape($address)) : $this->escape($address);

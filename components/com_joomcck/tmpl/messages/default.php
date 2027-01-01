<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

// Only the entry point: the page itself is the overridable layout messages/page.php.
echo $this->page?->render('messages.page') ?? $this->stopped;

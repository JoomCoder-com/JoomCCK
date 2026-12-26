<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldPluginProvider;
use JoomCoder\Plugin\Joomcck\Gallery\Extension\Gallery;

return new FieldPluginProvider('gallery', Gallery::class);

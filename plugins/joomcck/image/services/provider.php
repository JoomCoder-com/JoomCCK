<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldPluginProvider;
use JoomCoder\Plugin\Joomcck\Image\Extension\Image;

return new FieldPluginProvider('image', Image::class);

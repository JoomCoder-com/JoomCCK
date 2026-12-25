<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Controller;

use JoomCoder\Component\Joomcck\Administrator\Controller\ApiController as SharedApiController;

\defined('_JEXEC') or die;

/** The management app on the website uses the website's own address, with the same rules. */
class ApiController extends SharedApiController
{
}

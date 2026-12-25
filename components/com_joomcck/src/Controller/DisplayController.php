<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Controller;

use Joomla\CMS\MVC\Controller\BaseController;

\defined('_JEXEC') or die;

class DisplayController extends BaseController
{
    protected $default_view = 'records';

    /** Pages depend on who is looking, so they are never kept in the shared view cache. */
    public function display($cachable = false, $urlparams = [])
    {
        return parent::display(false, $urlparams);
    }
}

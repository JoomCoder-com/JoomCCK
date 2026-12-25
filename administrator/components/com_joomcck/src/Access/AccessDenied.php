<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Access;

\defined('_JEXEC') or die;

final class AccessDenied extends \RuntimeException
{
    public function __construct(string $message = '')
    {
        parent::__construct($message ?: \Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR'), 403);
    }
}

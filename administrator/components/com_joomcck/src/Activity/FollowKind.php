<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Activity;

use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;

\defined('_JEXEC') or die;

/** What people can follow. A record tells them what happens to it, and everything else which records are new. */
enum FollowKind: string
{
    case App      = 'app';
    case Category = 'category';
    case Record   = 'record';
    case Author   = 'author';

    /** What an App offers until somebody decides about it. */
    public const FIRST = ['app', 'category', 'record'];

    public function isOfferedBy(AppDefinition $app): bool
    {
        return \in_array($this->value, (array) $app->params->get('follow', self::FIRST), true);
    }
}

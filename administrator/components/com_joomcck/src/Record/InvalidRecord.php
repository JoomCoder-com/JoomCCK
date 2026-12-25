<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

\defined('_JEXEC') or die;

/** The form was not filled in correctly; the messages are for the person who sent it. */
final class InvalidRecord extends \RuntimeException
{
    /** @param string[] $messages */
    public function __construct(public readonly array $messages)
    {
        parent::__construct(implode("\n", $messages), 422);
    }
}

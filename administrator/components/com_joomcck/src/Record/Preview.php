<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

\defined('_JEXEC') or die;

/** A record as it would be after saving, for the person who fills it in. Nothing of it is stored. */
final class Preview
{
    /** @param string[] $wrong The questions whose answers are left out, because something is not right there */
    public function __construct(public readonly Record $record, public readonly array $wrong)
    {
    }
}

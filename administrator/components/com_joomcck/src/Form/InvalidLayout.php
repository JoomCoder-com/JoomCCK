<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Form;

\defined('_JEXEC') or die;

/** The arrangement of a form that can't be used. */
final class InvalidLayout extends \RuntimeException
{
    /** @param array<string, string[]> $errors Messages by the key of the block or the path of the question, and the setting */
    public function __construct(public readonly array $errors)
    {
        parent::__construct((string) (reset($errors)[0] ?? ''), 422);
    }
}

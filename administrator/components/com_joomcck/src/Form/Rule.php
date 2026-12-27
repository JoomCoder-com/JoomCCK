<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Form;

\defined('_JEXEC') or die;

/** One thing that has to be true for a value. The server always checks it; the browser too, when it knows the rule. */
interface Rule
{
    /**
     * Only asked when there is a value.
     *
     * @param mixed   $value   Already cleaned
     * @param Answers $answers All that was typed, for rules that compare
     *
     * @return string|null What to do about it, for the person who typed it; null when the value is fine
     */
    public function check(mixed $value, Answers $answers): ?string;

    /** @return array{string, mixed, string}|null Name, option and text of a rule the browser has too; null for one it does not have */
    public function forBrowser(): ?array;
}

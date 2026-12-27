<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Files;

use JoomCoder\Component\Joomcck\Administrator\Form\Answers;
use JoomCoder\Component\Joomcck\Administrator\Form\Rule;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** Says which file endings can't be allowed, instead of leaving them out without a word. */
final class EndingsRule implements Rule
{
    public function check(mixed $value, Answers $answers): ?string
    {
        $written = array_map(
            static fn (string $ending) => ltrim($ending, '.*'),
            preg_split('/[\s,;|]+/', strtolower((string) $value), -1, PREG_SPLIT_NO_EMPTY)
        );
        $refused = array_diff($written, FileTypes::endings((string) $value));

        return $refused === [] ? null : Text::sprintf('COM_JOOMCCK_FILES_FORMATS_REFUSED', implode(', ', $refused));
    }

    public function forBrowser(): ?array
    {
        return null;
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

\defined('_JEXEC') or die;

/** What people typed is not right. The messages are for them, and say what to do. */
final class InvalidRecord extends \RuntimeException
{
    /** @var string[] All messages, for places without a form */
    public readonly array $messages;

    /** @var array<string, string[]> Path of the input => messages; '' for the form as a whole */
    public readonly array $errors;

    /** @param array<int|string, string|string[]> $errors With the path of an input as key where there is one */
    public function __construct(array $errors)
    {
        $byPath = [];

        foreach ($errors as $path => $messages) {
            $path          = \is_int($path) ? '' : $path;
            $byPath[$path] = [...($byPath[$path] ?? []), ...(array) $messages];
        }

        $this->errors   = $byPath;
        $this->messages = array_merge([], ...array_values($byPath));

        parent::__construct(implode("\n", $this->messages), 422);
    }
}

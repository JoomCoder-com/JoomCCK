<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Api;

\defined('_JEXEC') or die;

/** An error whose message is safe to show. Any other exception is logged and answered in general words. */
final class ApiError extends \RuntimeException
{
    /**
     * @param string[]                $messages
     * @param array<string, string[]> $errors   The same for a form: path of the question => messages
     */
    public function __construct(int $status, string $message, public readonly array $messages = [], public readonly array $errors = [])
    {
        parent::__construct($message, $status);
    }

    /** @param array<string, string[]> $errors */
    public static function inForm(int $status, array $errors): self
    {
        $messages = array_merge(...array_values($errors));

        return new self($status, $messages[0], $messages, $errors);
    }
}

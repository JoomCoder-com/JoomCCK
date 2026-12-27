<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Form;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Mail\MailHelper;
use Joomla\CMS\String\PunycodeHelper;

\defined('_JEXEC') or die;

/** The rules that are the same here and in the browser: see media/com_joomcck/app/src/forms/rules.ts. */
final class CoreRule implements Rule
{
    private readonly string $text;

    /**
     * @param string $name   One of those in holds()
     * @param mixed  $option What it compares with
     * @param string $text   Another text for people, already translated
     */
    public function __construct(private readonly string $name, private readonly mixed $option = null, string $text = '')
    {
        $key        = 'COM_JOOMCCK_RULE_' . strtoupper($name);
        $this->text = $text ?: (\is_int($option) ? Text::plural($key, $option) : Text::sprintf($key, \is_scalar($option) ? (string) $option : ''));
    }

    public function check(mixed $value, Answers $answers): ?string
    {
        return $this->holds($value) ? null : $this->text;
    }

    public function forBrowser(): ?array
    {
        return [$this->name, $this->option, $this->text];
    }

    private function holds(mixed $value): bool
    {
        if ($this->name === 'min_items' || $this->name === 'max_items') {
            $count = \count(array_filter((array) $value, static fn ($item) => $item !== '' && $item !== []));

            return $this->name === 'min_items' ? $count >= $this->option : $count <= $this->option;
        }

        // Every other rule is about a single text.
        foreach (\is_array($value) ? $value : [$value] as $text) {
            if (!\is_scalar($text) || !$this->fits((string) $text)) {
                return false;
            }
        }

        return true;
    }

    private function fits(string $text): bool
    {
        // People also write 9,50. More digits than this do not fit in the database.
        $number = preg_match('/^-?\d{1,15}([.,]\d+)?$/', $text) ? strtr($text, ',', '.') : null;

        return match ($this->name) {
            'min_length' => mb_strlen($text) >= $this->option,
            'max_length' => mb_strlen($text) <= $this->option,
            'pattern'    => preg_match('~' . str_replace('~', '\~', (string) $this->option) . '~u', $text) === 1,
            'number'     => $number !== null,
            'min'        => $number === null || (float) $number >= (float) $this->option,
            'max'        => $number === null || (float) $number <= (float) $this->option,
            'decimals'   => $number === null || \strlen(rtrim(explode('.', $number)[1] ?? '', '0')) <= $this->option,
            'email'      => MailHelper::isEmailAddress($text),
            // Only web addresses: javascript: and data: links run code when someone clicks them.
            'link'       => self::isLink($text),
            // The same, or a path on this website.
            'address'    => self::isLink($text) || preg_match('~^(?![a-z][a-z0-9+.-]*:|[/\\\\]{2})[^\x00-\x1f<>"]+$~i', $text) === 1,
            'date'       => self::isDate($text, 'Y-m-d'),
            'moment'     => self::isDate(substr($text, 0, 16), 'Y-m-d\TH:i'),
            default      => throw new \LogicException('Unknown rule ' . $this->name),
        };
    }

    /** Addresses with letters like "é" are fine: browsers write them in another way when they open them. */
    private static function isLink(string $text): bool
    {
        $plain = preg_replace_callback('/[^\x00-\x7f]+/', static fn (array $match) => rawurlencode($match[0]), (string) PunycodeHelper::urlToPunycode($text));

        return filter_var($plain, FILTER_VALIDATE_URL) !== false
            && preg_match('/[\x00-\x20<>"]/', $text) === 0
            && \in_array(strtolower((string) parse_url($plain, PHP_URL_SCHEME)), ['http', 'https'], true);
    }

    /** createFromFormat() turns 31 February into 3 March; that is a typing mistake, not a date. */
    private static function isDate(string $text, string $format): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!' . $format, $text);

        return $date && $date->format($format) === $text;
    }
}

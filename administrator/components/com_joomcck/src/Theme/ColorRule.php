<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Theme;

use JoomCoder\Component\Joomcck\Administrator\Form\Answers;
use JoomCoder\Component\Joomcck\Administrator\Form\Rule;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** A colour as CSS writes it. Browsers know best which names there are, so they check it once more while people type. */
final class ColorRule implements Rule
{
    private const COLOR = '~^(#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})|[a-z]{3,24}|(rgba?|hsla?|hwb|lab|lch|oklab|oklch|color|color-mix|light-dark|var)\(.+\))$~i';

    public function check(mixed $value, Answers $answers): ?string
    {
        return Theme::isValue($value) && preg_match(self::COLOR, (string) $value) === 1 ? null : Text::_('COM_JOOMCCK_RULE_COLOR');
    }

    public function forBrowser(): ?array
    {
        return ['color', null, Text::_('COM_JOOMCCK_RULE_COLOR')];
    }
}

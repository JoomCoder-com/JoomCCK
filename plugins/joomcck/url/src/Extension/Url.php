<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Joomcck\Url\Extension;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldPlugin;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

final class Url extends FieldPlugin
{
    public function icon(): string
    {
        return 'link';
    }

    public function input(FieldDefinition $field): array
    {
        return ['type' => 'url', 'hint' => 'https://'];
    }

    /** Only web addresses: javascript: and data: links run code when someone clicks them. */
    public function validate(array $values, FieldDefinition $field): ?string
    {
        $valid = filter_var($values[0], FILTER_VALIDATE_URL) !== false
            && \in_array(strtolower((string) parse_url($values[0], PHP_URL_SCHEME)), ['http', 'https'], true);

        return $valid ? null : Text::_('PLG_JOOMCCK_URL_INVALID');
    }
}

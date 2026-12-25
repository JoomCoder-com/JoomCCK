<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Joomcck\Email\Extension;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldType;
use JoomCoder\Component\Joomcck\Administrator\Fields\ReadsVersion6;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Mail\MailHelper;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

final class Email extends FieldType implements ReadsVersion6
{
    public function icon(): string
    {
        return 'envelope';
    }

    public function input(FieldDefinition $field): array
    {
        return ['type' => 'email', 'validate' => 'email'];
    }

    public function validate(array $values, FieldDefinition $field): ?string
    {
        return MailHelper::isEmailAddress($values[0]) ? null : Text::_('PLG_JOOMCCK_EMAIL_INVALID');
    }

    public function version6Types(): array
    {
        return ['email'];
    }

    /** Version 6 had a second level for the address itself; others only got a contact form. */
    public function version6Field(string $type, Registry $old): ?array
    {
        return ['access_view' => (int) $old->get('view_mail', 1)];
    }

    public function version6Values(mixed $stored, Registry $old): array
    {
        return [\is_scalar($stored) ? trim((string) $stored) : null];
    }
}

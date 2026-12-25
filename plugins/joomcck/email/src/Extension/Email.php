<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Joomcck\Email\Extension;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldPlugin;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Mail\MailHelper;

\defined('_JEXEC') or die;

final class Email extends FieldPlugin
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
}

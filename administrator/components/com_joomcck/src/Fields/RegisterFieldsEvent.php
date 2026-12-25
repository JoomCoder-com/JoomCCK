<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Fields;

use Joomla\Event\Event;

\defined('_JEXEC') or die;

final class RegisterFieldsEvent extends Event
{
    public const NAME = 'onJoomcckRegisterFields';

    /** @var array<string, FieldType> */
    private array $fields = [];

    public function __construct()
    {
        parent::__construct(self::NAME);
    }

    public function add(FieldType $field): void
    {
        $this->fields[$field->type()] = $field;
    }

    /** @return array<string, FieldType> */
    public function fields(): array
    {
        return $this->fields;
    }
}

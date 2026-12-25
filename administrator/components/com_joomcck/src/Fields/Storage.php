<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Fields;

\defined('_JEXEC') or die;

/** The typed column a field keeps its values in, so sorting and ranges work on real types. */
enum Storage: string
{
    case String = 'value_string';
    case Text   = 'value_text';
    case Number = 'value_number';
    case Date   = 'value_date';
    /** Not plain text: JSON for values with several parts, or HTML. FieldType::plainText() gives what is searched. */
    case Data   = 'value_data';

    /** The column to compare and sort by. */
    public function comparedBy(): string
    {
        return match ($this) {
            self::Text, self::Data => self::String->value,
            default                => $this->value,
        };
    }
}

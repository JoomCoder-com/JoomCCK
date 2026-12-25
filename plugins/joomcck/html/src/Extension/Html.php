<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Joomcck\Html\Extension;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldType;
use JoomCoder\Component\Joomcck\Administrator\Fields\Storage;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** Text with formatting. What is not allowed is removed when it is saved, on the server. */
final class Html extends FieldType
{
    public function icon(): string
    {
        return 'file-lines';
    }

    public function storage(): Storage
    {
        return Storage::Data;
    }

    public function input(FieldDefinition $field): array
    {
        return [
            'type'    => 'editor',
            'height'  => (string) $field->params->get('height', 300),
            'buttons' => (int) $field->params->get('buttons', 0) === 1 ? 'true' : 'false',
            'hide'    => 'pagebreak,readmore',
            // "joomla" follows the text filters of the user groups, which may allow scripts for trusted people.
            'filter'  => $field->params->get('allowed', 'safe') === 'joomla' ? 'JComponentHelper::filterText' : 'safehtml',
        ];
    }

    /** An editor sends "<p></p>" for nothing. */
    public function normalise(mixed $raw, FieldDefinition $field): array
    {
        return array_values(array_filter(
            parent::normalise($raw, $field),
            fn (string $value) => $this->plainText($value) !== '' || preg_match('/<(img|video|audio|iframe|table|hr|svg|object|embed)\b/i', $value)
        ));
    }

    public function validate(array $values, FieldDefinition $field): ?string
    {
        $limit = (int) $field->params->get('maxlength', 100000) ?: 100000;

        return mb_strlen($values[0]) > $limit ? Text::sprintf('PLG_JOOMCCK_HTML_TOO_LONG', $limit) : null;
    }

    public function plainText(string $value): string
    {
        // A space where a block ends, so the last word of one line and the first of the next stay two words.
        $text = strip_tags(preg_replace('#<(br|/p|/div|/li|/h[1-6]|/t[dhr]|/blockquote)\b#i', ' $0', $value));

        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
    }

    public function display(array $values, FieldDefinition $field): array
    {
        return array_map($this->plainText(...), $values);
    }

    public function filterKind(FieldDefinition $field): string
    {
        return 'text';
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Fields;

use JoomCoder\Component\Joomcck\Administrator\Form\Block;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * The base of every field type.
 *
 * A field author says how a value is entered, checked, stored and shown. Permissions, SQL, escaping
 * and saving happen around it, so a field cannot get them wrong. All methods have a working default;
 * see docs/fields.md.
 */
abstract class FieldType
{
    /**
     * @param string $type         Its name, stored with every field of this type
     * @param string $layoutFolder The folder that holds fields/<type>/output.php and filter.php, if it has any
     */
    final public function __construct(
        private readonly string $type,
        private readonly string $layoutFolder
    ) {
    }

    final public function type(): string
    {
        return $this->type;
    }

    public function title(): string
    {
        return Text::_('PLG_JOOMCCK_' . strtoupper($this->type()) . '_TITLE');
    }

    /** A Font Awesome icon name shown in the field picker. */
    public function icon(): string
    {
        return 'pen';
    }

    public function storage(): Storage
    {
        return Storage::String;
    }

    /** Can one record hold several values of this field? */
    public function isMultiple(FieldDefinition $field): bool
    {
        return false;
    }

    /**
     * What people fill in, with the rules for it: Input::text()->max(100). The label, the help and whether it is
     * required come from the settings of the field.
     */
    abstract public function input(FieldDefinition $field): Input;

    /**
     * What the owner of a field can set, next to what every field has: [Input::number('maxlength')->label(...)->default(100)].
     * They come back as $field->params->get('maxlength'). Put them in boxes when there are many.
     *
     * @return array<int, Block|Input>
     */
    public function settings(): array
    {
        return [];
    }

    /**
     * Completes the settings before they are stored, for what nobody has to type.
     *
     * @param array<string, mixed> $settings Already checked
     *
     * @return array<string, mixed>
     */
    public function complete(array $settings): array
    {
        return $settings;
    }

    /**
     * Can it be one of the questions of a repeatable group? Not when Joomla draws its input, such as an editor or the
     * media manager, and not with uploads.
     */
    public function fitsInGroup(): bool
    {
        return true;
    }

    /** @return array<string, string> value => label, for fields with a fixed choice. */
    public function options(FieldDefinition $field): array
    {
        return [];
    }

    /**
     * What was sent, as a list of plain values. An empty list means "no value".
     *
     * @return string[]
     */
    public function normalise(mixed $raw, FieldDefinition $field): array
    {
        $values = array_map(
            static fn ($value) => \is_scalar($value) ? trim((string) $value) : '',
            \is_array($raw) ? array_values($raw) : [$raw]
        );
        $values = array_values(array_filter($values, static fn (string $value) => $value !== ''));

        return $this->isMultiple($field) ? $values : \array_slice($values, 0, 1);
    }

    /** Is there something to show for a record without a value, such as a standard picture? */
    public function showsEmpty(FieldDefinition $field): bool
    {
        return false;
    }

    /**
     * An error for the person filling in the form, or null when the values are fine. The rules of input() were
     * checked before: this is for what a rule can't say, such as whether something still exists.
     *
     * @param string[] $values
     */
    public function validate(array $values, FieldDefinition $field): ?string
    {
        return null;
    }

    /**
     * The stored values, as the input expects them.
     *
     * @param string[] $values
     */
    public function toForm(array $values, FieldDefinition $field): mixed
    {
        return $this->isMultiple($field) ? $values : ($values[0] ?? '');
    }

    /**
     * The stored values as plain text for people. Layouts escape it, so never return HTML here.
     *
     * @param string[] $values
     *
     * @return string[]
     */
    public function display(array $values, FieldDefinition $field): array
    {
        return $values;
    }

    /**
     * The same for a text that is not on a page, such as an e-mail: a link is its address there.
     *
     * @param string[] $values
     *
     * @return string[]
     */
    public function asText(array $values, FieldDefinition $field): array
    {
        return $this->storage() === Storage::Data
            ? array_values(array_filter(array_map($this->plainText(...), $values), 'strlen'))
            : $this->display($values, $field);
    }

    /** What a value says, without markup. Only asked for Storage::Data; it is what people search and sort by. */
    public function plainText(string $value): string
    {
        return $value;
    }

    /** How visitors filter by this field: text, options, range, or '' for no filter. */
    public function filterKind(FieldDefinition $field): string
    {
        return '';
    }

    /** Narrow the list. The filter object writes the SQL, a field never does. */
    public function filter(ValueFilter $filter, mixed $value, FieldDefinition $field): void
    {
        match ($this->filterKind($field)) {
            'text'    => $filter->contains(\is_scalar($value) ? (string) $value : ''),
            'options' => $filter->isOneOf(array_values(array_intersect(
                array_map('strval', array_filter((array) $value, 'is_scalar')),
                array_map('strval', array_keys($this->options($field)))
            ))),
            'range'   => $filter->isBetween(
                \is_array($value) && \is_scalar($value['min'] ?? null) ? (string) $value['min'] : '',
                \is_array($value) && \is_scalar($value['max'] ?? null) ? (string) $value['max'] : ''
            ),
            default   => null,
        };
    }

    /**
     * Widen the settings so that values which exist already stay valid, for example after an upgrade: longer
     * texts, more decimals, more options.
     *
     * @param array<int, string[]> $records The values of each record
     */
    public function accept(Registry $settings, array $records): void
    {
    }

    /** A value with several parts, as the text that is stored. */
    final protected function pack(array $parts): string
    {
        return json_encode($parts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    final protected function unpack(string $value): array
    {
        return (array) json_decode($value, true);
    }

    final public function layoutFolder(): string
    {
        return $this->layoutFolder;
    }
}

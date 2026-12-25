<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Fields;

use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;

\defined('_JEXEC') or die;

/**
 * The base of every field type.
 *
 * A field author says how a value is entered, checked, stored and shown. Permissions, SQL, escaping
 * and saving happen around it, so a field cannot get them wrong. All methods have a working default;
 * see docs/fields.md.
 */
abstract class FieldPlugin extends CMSPlugin implements SubscriberInterface
{
    protected $autoloadLanguage = true;

    public static function getSubscribedEvents(): array
    {
        return [RegisterFieldsEvent::NAME => 'onRegister'];
    }

    final public function onRegister(RegisterFieldsEvent $event): void
    {
        $event->add($this);
    }

    /** The plugin's element, for example "text". Stored with every field of this type. */
    final public function type(): string
    {
        return $this->_name;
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
     * The attributes of the Joomla form field used to enter the value; "type" is required.
     *
     * @return array<string, string>
     */
    abstract public function input(FieldDefinition $field): array;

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

    /**
     * An error for the person filling in the form, or null when the values are fine.
     *
     * @param string[] $values
     */
    public function validate(array $values, FieldDefinition $field): ?string
    {
        return null;
    }

    /**
     * The stored values, as the form field expects them.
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

    /** The settings XML shown when someone adds this field, or null. */
    final public function settingsFile(): ?string
    {
        $file = $this->folder() . '/forms/settings.xml';

        return is_file($file) ? $file : null;
    }

    /** The plugin's own layouts, for example layouts/fields/text/output.php. */
    final public function layoutFolder(): string
    {
        return $this->folder() . '/layouts';
    }

    private function folder(): string
    {
        return JPATH_PLUGINS . '/joomcck/' . $this->type();
    }
}

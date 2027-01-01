<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Joomcck\Group\Extension;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldRegistry;
use JoomCoder\Component\Joomcck\Administrator\Fields\FieldType;
use JoomCoder\Component\Joomcck\Administrator\Fields\PlainText;
use JoomCoder\Component\Joomcck\Administrator\Fields\Storage;
use JoomCoder\Component\Joomcck\Administrator\Form\Block;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Form\SettingsForm;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Names;
use JoomCoder\Component\Joomcck\Administrator\Structure\Translations;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * Several questions people answer together, as often as they like. Every question is one of the other field types.
 * An entry is stored as one value, with a list for each answered question: {"name": ["Office"], "days": ["mo", "tu"]}.
 */
final class Group extends FieldType
{
    private const MOST_QUESTIONS = 30;

    private const MOST_ENTRIES = 200;

    /** @var \WeakMap<FieldDefinition, array<string, FieldDefinition>>|null */
    private ?\WeakMap $parts = null;

    public function icon(): string
    {
        return 'layer-group';
    }

    public function storage(): Storage
    {
        return Storage::Data;
    }

    public function isMultiple(FieldDefinition $field): bool
    {
        return true;
    }

    public function fitsInGroup(): bool
    {
        return false;
    }

    public function settings(): array
    {
        $types = $this->types();
        $auto  = ['auto' => Text::_('PLG_JOOMCCK_GROUP_AUTO')];

        return [
            Block::box(
                Text::_('PLG_JOOMCCK_GROUP_ENTRY'),
                Input::rows(
                    'questions',
                    Input::text('label')->label(Text::_('PLG_JOOMCCK_GROUP_QUESTION_LABEL'))->required()->max(255)->inLanguages(),
                    Input::menu('type')->label(Text::_('PLG_JOOMCCK_GROUP_QUESTION_TYPE'))->required()
                        ->options(array_map(static fn (FieldType $type) => $type->title(), $types))->default(isset($types['text']) ? 'text' : null),
                    Input::toggle('required')->label(Text::_('PLG_JOOMCCK_GROUP_QUESTION_REQUIRED')),
                    Input::textarea('description', 2)->label(Text::_('PLG_JOOMCCK_GROUP_QUESTION_HELP'))->inLanguages(),
                    Input::hidden('name')
                )
                    ->kinds('type', array_map(static fn (FieldType $type) => Block::under('params', $type->settings()), $types))
                    ->label(Text::_('PLG_JOOMCCK_GROUP_QUESTIONS'))
                    ->help(Text::_('PLG_JOOMCCK_GROUP_QUESTIONS_DESC'))
                    ->look('cards')
                    ->with('folded', true)
                    ->with('add', Text::_('PLG_JOOMCCK_GROUP_ADD_QUESTION'))
                    ->required()
                    ->max(self::MOST_QUESTIONS)
            ),
            Block::box(
                Text::_('PLG_JOOMCCK_GROUP_ENTRIES'),
                Input::number('min')->label(Text::_('PLG_JOOMCCK_GROUP_MIN'))->help(Text::_('PLG_JOOMCCK_GROUP_MIN_DESC'))->min(0)->max(self::MOST_ENTRIES)->default(0),
                Input::number('max')->label(Text::_('PLG_JOOMCCK_GROUP_MAX'))->min(1)->max(self::MOST_ENTRIES)->default(20),
                Input::text('add_text')->label(Text::_('PLG_JOOMCCK_GROUP_ADD_TEXT'))->placeholder(Text::_('PLG_JOOMCCK_GROUP_ADD'))->max(100)->inLanguages()
            ),
            Block::box(
                Text::_('PLG_JOOMCCK_GROUP_LOOK'),
                Input::menu('form_look')->label(Text::_('PLG_JOOMCCK_GROUP_FORM_LOOK'))->help(Text::_('PLG_JOOMCCK_GROUP_FORM_LOOK_DESC'))->required()->options($auto + [
                    'lines' => Text::_('PLG_JOOMCCK_GROUP_FORM_LOOK_LINES'),
                    'cards' => Text::_('PLG_JOOMCCK_GROUP_FORM_LOOK_CARDS'),
                ])->default('auto'),
                Input::menu('site_look')->label(Text::_('PLG_JOOMCCK_GROUP_SITE_LOOK'))->help(Text::_('PLG_JOOMCCK_GROUP_SITE_LOOK_DESC'))->required()->options($auto + [
                    'table' => Text::_('PLG_JOOMCCK_GROUP_SITE_LOOK_TABLE'),
                    'cards' => Text::_('PLG_JOOMCCK_GROUP_SITE_LOOK_CARDS'),
                    'lines' => Text::_('PLG_JOOMCCK_GROUP_SITE_LOOK_LINES'),
                ])->default('auto')
            ),
        ];
    }

    /** Every question gets a name of its own. The answers are stored with it, so it stays when the label changes. */
    public function complete(array $settings): array
    {
        $questions = (array) ($settings['questions'] ?? []);
        // A row has its texts in other languages under this name.
        $taken = [Translations::KEY];

        foreach ([true, false] as $isKnown) {
            foreach ($questions as $i => $question) {
                if (((string) ($question['name'] ?? '') !== '') === $isKnown) {
                    $taken[] = $questions[$i]['name'] = Names::field((string) ($question['name'] ?? ''), (string) $question['label'], $taken);
                }
            }
        }

        return ['questions' => $questions] + $settings;
    }

    /**
     * The questions of an entry as fields of their own, by name. One whose type is not installed any more is left out.
     *
     * @return array<string, FieldDefinition>
     */
    public function parts(FieldDefinition $field): array
    {
        $this->parts ??= new \WeakMap();

        if (!isset($this->parts[$field])) {
            $parts = [];

            foreach ((array) ($field->params->toArray()['questions'] ?? []) as $question) {
                $name = (string) ($question['name'] ?? '');

                if ($name !== '' && $this->registry()->get((string) ($question['type'] ?? ''))?->fitsInGroup()) {
                    $parts[$name] = $field->part(
                        $name,
                        Translations::words((string) ($question['label'] ?? '')),
                        Translations::words((string) ($question['description'] ?? '')),
                        $question['type'],
                        (int) ($question['required'] ?? 0) === 1,
                        (array) ($question['params'] ?? [])
                    );
                }
            }

            $this->parts[$field] = $parts;
        }

        return $this->parts[$field];
    }

    /**
     * The stored values as answers to the questions: the values of each one that was answered, by name.
     *
     * @param string[] $values
     *
     * @return array<int, array<string, string[]>>
     */
    public function entries(array $values, FieldDefinition $field): array
    {
        $entries = [];

        foreach ($values as $value) {
            $stored = $this->unpack($value);
            $entry  = [];

            foreach ($this->parts($field) as $name => $part) {
                $storage = $this->typeOf($part)->storage();
                // A question can be of another kind than when it was answered.
                $fitting = array_filter((array) ($stored[$name] ?? []), static fn (mixed $one) => match ($storage) {
                    Storage::Data   => \is_array($one),
                    Storage::Number => is_numeric($one),
                    Storage::Date   => \is_string($one) && preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/', $one) === 1,
                    default         => \is_scalar($one),
                });

                if ($fitting !== []) {
                    $entry[$name] = array_values(array_map(fn (mixed $one) => \is_array($one) ? $this->pack($one) : (string) $one, $fitting));
                }
            }

            if ($entry !== []) {
                $entries[] = $entry;
            }
        }

        return $entries;
    }

    public function input(FieldDefinition $field): Input
    {
        $inputs = array_map(fn (FieldDefinition $part) => $this->typeOf($part)->input($part)
            ->at($part->name)
            ->from($field->name . '/' . $part->name, $part->fieldType)
            ->label($part->label)
            ->help($part->description)
            ->required($part->required), array_values($this->parts($field)));

        $look = (string) $field->params->get('form_look', 'auto');
        $look = $look !== 'auto' ? $look : (\count($inputs) <= 3 && array_filter($inputs, self::isShort(...)) === $inputs ? 'lines' : 'cards');
        $min  = $this->limit($field, 'min', 0);
        $max  = max(1, $min, $this->limit($field, 'max', 20));

        foreach ($look === 'lines' ? $inputs : [] as $part) {
            // A list of choices is too high for a line.
            if ($part->is === 'choice' && !$part->isMultiple() && $part->prop('look', 'auto') === 'auto') {
                $part->look('select');
            }
        }

        $input = Input::rows('', ...$inputs)
            ->look($look)
            ->with('add', Translations::words(trim((string) $field->params->get('add_text', ''))) ?: Text::_('PLG_JOOMCCK_GROUP_ADD'))
            ->rule('max_items', $max, Text::plural('PLG_JOOMCCK_GROUP_N_TOO_MANY', $max));

        return $min > 0 ? $input->rule('min_items', $min, Text::plural('PLG_JOOMCCK_GROUP_N_TOO_FEW', $min)) : $input;
    }

    public function normalise(mixed $raw, FieldDefinition $field): array
    {
        $values = [];

        foreach (array_filter(\is_array($raw) ? $raw : [], 'is_array') as $row) {
            $entry = [];

            foreach ($this->parts($field) as $name => $part) {
                $type     = $this->typeOf($part);
                $answered = $type->normalise($row[$name] ?? null, $part);

                if ($answered !== []) {
                    $entry[$name] = $type->storage() === Storage::Data ? array_map($this->unpack(...), $answered) : $answered;
                }
            }

            if ($entry !== []) {
                $values[] = $this->pack($entry);
            }
        }

        return $values;
    }

    public function validate(array $values, FieldDefinition $field): ?string
    {
        foreach ($this->entries($values, $field) as $entry) {
            foreach (array_intersect_key($this->parts($field), $entry) as $name => $part) {
                if (($wrong = $this->typeOf($part)->validate($entry[$name], $part)) !== null) {
                    return Text::sprintf('PLG_JOOMCCK_GROUP_WRONG', $part->label, $wrong);
                }
            }
        }

        return null;
    }

    public function toForm(array $values, FieldDefinition $field): mixed
    {
        return array_map(
            fn (array $entry) => array_map(fn (FieldDefinition $part) => $this->typeOf($part)->toForm($entry[$part->name] ?? [], $part), $this->parts($field)),
            $this->entries($values, $field)
        );
    }

    /** One text for each entry. */
    public function display(array $values, FieldDefinition $field): array
    {
        return $this->said($values, $field, static fn (FieldType $type, array $answered, FieldDefinition $part) => $type->display($answered, $part));
    }

    public function asText(array $values, FieldDefinition $field): array
    {
        $entries = $this->said($values, $field, static fn (FieldType $type, array $answered, FieldDefinition $part) => $type->asText($answered, $part));

        return $entries === [] ? [] : [implode('; ', $entries)];
    }

    public function plainText(string $value): string
    {
        return PlainText::fromData($this->unpack($value), 100000);
    }

    public function filterKind(FieldDefinition $field): string
    {
        return 'text';
    }

    /**
     * @param callable(FieldType, string[], FieldDefinition): string[] $say
     *
     * @return string[]
     */
    private function said(array $values, FieldDefinition $field, callable $say): array
    {
        return array_map(
            fn (array $entry) => implode(', ', array_merge(...array_values(array_map(
                fn (FieldDefinition $part) => $say($this->typeOf($part), $entry[$part->name], $part),
                array_intersect_key($this->parts($field), $entry)
            )))),
            $this->entries($values, $field)
        );
    }

    /** @return array<string, FieldType> What a question can be, by the name people read */
    private function types(): array
    {
        // Who can do something is a setting of the whole field.
        $isOpen = static fn (FieldType $type) => array_filter(Block::flat($type->settings()), SettingsForm::isLevel(...)) === [];
        $types  = array_filter(
            $this->registry()->all(),
            static fn (FieldType $type) => $type->fitsInGroup() && $isOpen($type)
        );
        uasort($types, static fn (FieldType $a, FieldType $b) => strnatcasecmp($a->title(), $b->title()));

        return $types;
    }

    private function typeOf(FieldDefinition $part): FieldType
    {
        return $this->registry()->get($part->fieldType);
    }

    private function registry(): FieldRegistry
    {
        return Factory::getApplication()->bootComponent('com_joomcck')->fields();
    }

    private function limit(FieldDefinition $field, string $name, int $default): int
    {
        return max(0, min(self::MOST_ENTRIES, (int) $field->params->get($name, $default)));
    }

    /** Is there room for others next to it? */
    private static function isShort(Input $input): bool
    {
        return \in_array($input->is, ['text', 'email', 'link', 'number', 'date'], true) || ($input->is === 'choice' && !$input->isMultiple());
    }
}

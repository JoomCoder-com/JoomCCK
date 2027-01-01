<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Form;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * One question of a form: how it looks, what may be answered, and how an answer is cleaned. For example:
 *
 *     Input::text('title')->label('Title')->required()->max(100)->showWhen('kind', 'long')
 *
 * The part drawn in the browser is a Vue component with the name in $is. Own ones have a script, see module().
 */
final class Input implements \JsonSerializable
{
    private string $label = '';

    private string $help = '';

    private string $placeholder = '';

    private bool|Condition $required = false;

    private ?Condition $shown = null;

    private bool|Condition $locked = false;

    private bool $isConcealed = false;

    /** @var array<int, array{filling: Filling, when: ?Condition}> */
    private array $fillings = [];

    /** @var array<int, array{options: string[], when: ?Condition}> */
    private array $offers = [];

    /** @var Rule[] */
    private array $rules = [];

    /** @var array<int, array{value: string, text: string}>|null */
    private ?array $options = null;

    /** Can other values than the options be sent? */
    private bool $isOpen = false;

    private bool $isMultiple = false;

    private string $filter = 'text';

    private string $module = '';

    /** What it starts with; null for nothing */
    private mixed $default = null;

    private bool $isLevel = false;

    /** Can it be written in other languages too? The name of what they are stored as, and what people read about it. */
    private ?string $inLanguages = null;

    private string $languagesHelp = '';

    /** @var self[] The same question in the other languages of the website */
    private array $translations = [];

    /** @var array<string, mixed> What only this kind of input knows */
    private array $props = [];

    /** The questions of one row, for an input with rows */
    private ?Rows $rows = null;

    /** @var string[] The name and the type of the field it comes from, or nothing */
    private array $origin = [];

    /** @param string $path Its place in the answers, for example "fields.city" */
    private function __construct(public readonly string $is, private string $path)
    {
    }

    // ---- The kinds

    /** Any component, also one of your own. Its answer is a text, a list or named parts; markup is taken out. */
    public static function make(string $component, string $path = ''): self
    {
        return (new self($component, $path))->filter('data');
    }

    public static function text(string $path = ''): self
    {
        return new self('text', $path);
    }

    public static function textarea(string $path = '', int $rows = 5): self
    {
        return (new self('textarea', $path))->with('rows', $rows);
    }

    public static function email(string $path = ''): self
    {
        return (new self('email', $path))->rule('email');
    }

    /** A web address. */
    public static function link(string $path = ''): self
    {
        return (new self('link', $path))->placeholder('https://')->max(2000)->rule('link');
    }

    /** A number, with this many decimals at most. */
    public static function number(string $path = '', int $decimals = 0): self
    {
        return (new self('number', $path))->with('decimals', $decimals)->rule('number')->rule('decimals', $decimals);
    }

    public static function date(string $path = '', bool $withTime = false): self
    {
        return (new self('date', $path))->with('time', $withTime)->rule($withTime ? 'moment' : 'date');
    }

    /** One of several options, or some of them with multiple(). */
    public static function choice(string $path = ''): self
    {
        return new self('choice', $path);
    }

    /** Yes or no; the answer is "1", "0", or '' when nobody chose. */
    public static function yesNo(string $path = '', string $yes = '', string $no = ''): self
    {
        return (new self('choice', $path))->look('buttons')->options(['1' => $yes ?: Text::_('JYES'), '0' => $no ?: Text::_('JNO')]);
    }

    /** One of several options, in a menu that opens. */
    public static function menu(string $path = ''): self
    {
        return self::choice($path)->look('select');
    }

    /** Yes or no, as a switch. It always has an answer. */
    public static function toggle(string $path = '', bool $isOn = false): self
    {
        return self::yesNo($path)->look('switch')->required()->default($isOn);
    }

    /**
     * Who can do something: one of the view levels of Joomla.
     *
     * @param int ...$more 0 offers "nobody" too, and -1 the author of a record
     */
    public static function level(string $path = '', int ...$more): self
    {
        $texts          = [0 => Text::_('COM_JOOMCCK_NOBODY'), -1 => Text::_('COM_JOOMCCK_AUTHOR')];
        $input          = self::menu($path)->required()
            ->options(array_intersect_key($texts, array_flip($more)) + array_column(HTMLHelper::_('access.assetgroups'), 'text', 'value'));
        $input->isLevel = true;

        return $input;
    }

    /**
     * A picture of Joomla's media manager. The answer is its address, or with a text for people who don't see it two
     * parts: "imagefile" and "alt_text".
     */
    public static function media(string $path = '', bool $withText = false): self
    {
        $input = (new self('media', $path))->with('alt', $withText);

        return $withText ? $input->filter('data') : $input->rule('address');
    }

    /** Joomla's editor. */
    public static function editor(string $path = ''): self
    {
        return (new self('editor', $path))->filter('html');
    }

    /** Words, chosen or typed. */
    public static function words(string $path = ''): self
    {
        return (new self('words', $path))->multiple()->filter('plain');
    }

    /**
     * The same inputs several times, as rows people can add, sort and remove. Their paths and the rules between them
     * are about the row: Input::rows('', Input::text('name'), Input::text('why')->showWhen('name')). Not for an
     * editor, a picture of the media manager, uploads, or who can do something.
     */
    public static function rows(string $path = '', Block|self ...$inputs): self
    {
        $rows       = new self('rows', $path);
        $rows->rows = new Rows(Block::flat($inputs));

        return $rows;
    }

    /**
     * Rows of different kinds: the answer to one of their questions says what is asked in addition.
     *
     * @param string                              $by    The path of that question
     * @param array<string, array<int, Block|self>> $kinds By its answer
     */
    public function kinds(string $by, array $kinds): self
    {
        $this->rows = $this->rows->withKinds($by, array_map(Block::flat(...), $kinds));

        return $this;
    }

    /** Files people send from their device. */
    public static function files(string $path = ''): self
    {
        return (new self('files', $path))->filter('files');
    }

    /** Something the form sends along and nobody sees. */
    public static function hidden(string $path = ''): self
    {
        return new self('hidden', $path);
    }

    // ---- What people read

    public function label(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    public function help(string $help): self
    {
        $this->help = $help;

        return $this;
    }

    /** An example in the empty input. It goes away when people type, so what they need to know belongs in help(). */
    public function placeholder(string $placeholder): self
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    /** What it starts with: a text or a number, or a list for several answers. */
    public function default(mixed $value): self
    {
        $this->default = $value;

        return $this;
    }

    /**
     * A text that can be written in every language of the website. Who reads it gets theirs, without any work for you:
     * $field->params->get('hint') is in the right language already.
     *
     * @param string $name When it is more than a text, such as lines with values that are stored: the other languages
     *                     come as a setting with this name, and this one stays as it is
     * @param string $help What people have to know when they write it
     */
    public function inLanguages(string $name = '', string $help = ''): self
    {
        $this->inLanguages   = $name;
        $this->languagesHelp = $help;

        return $this;
    }

    // ---- When

    public function required(bool|Condition $required = true): self
    {
        $this->required = $required;

        return $this;
    }

    /** Only shown, and only saved, when another answer is one of these. */
    public function showWhen(string|Condition $path, string|int|float|bool ...$values): self
    {
        $this->shown = $path instanceof Condition ? $path : ($values === [] ? Condition::filled($path) : Condition::is($path, ...$values));

        return $this;
    }

    /**
     * It is shown, and nobody changes it: a record keeps what it has, a new one gets what it is filled in with. This is
     * about one form and not a permission.
     */
    public function locked(bool|Condition $locked = true): self
    {
        $this->locked = $locked;

        return $this;
    }

    /** Locked, and not on the page at all. The browser still gets it, since other questions can depend on it. */
    public function concealed(): self
    {
        $this->isConcealed = true;

        return $this->locked();
    }

    /**
     * Filled in by itself, until somebody answers it. With several, the first one that fits counts; one without a
     * condition is for when no other does.
     *
     * @param string|string[]|Filling $value One of the choices or several, or a text: "Concert in {fields.city}"
     */
    public function fillWith(string|array|Filling $value, ?Condition $when = null): self
    {
        $filling = match (true) {
            $value instanceof Filling                      => $value,
            $this->options !== null || \is_array($value) => Filling::choices($value),
            default                                       => Filling::text($value),
        };

        $this->fillings[] = ['filling' => $filling, 'when' => $when];

        return $this;
    }

    /**
     * Only some of the choices. What several of these offer adds up; when none of them fits, everything can be chosen.
     *
     * @param array<int, string|int> $values
     */
    public function offer(array $values, ?Condition $when = null): self
    {
        $this->offers[] = ['options' => array_values(array_map('strval', $values)), 'when' => $when];

        return $this;
    }

    // ---- What is allowed

    /** A rule of your own, or the name of one of CoreRule with its option. */
    public function rule(string|Rule $rule, mixed $option = null, string $text = ''): self
    {
        $this->rules[] = $rule instanceof Rule ? $rule : new CoreRule($rule, $option, $text);

        return $this;
    }

    /** The largest number, the most characters, or for several values the most of them. */
    public function max(int|float $max): self
    {
        return $this->rule('max' . $this->limitOf(), $max);
    }

    public function min(int|float $min): self
    {
        return $this->rule('min' . $this->limitOf(), $min);
    }

    /**
     * What can be chosen: value => text, or rows with "value", "text" and more: "level" for a tree, "closed" for one
     * that shows and can't be chosen.
     *
     * @param bool $isOpen Other values are checked somewhere else
     */
    public function options(array $options, bool $isOpen = false): self
    {
        $this->isOpen  = $isOpen;
        $this->options = [];

        foreach ($options as $value => $option) {
            $this->options[] = \is_array($option)
                ? ['value' => (string) $option['value'], 'text' => (string) $option['text']] + $option
                : ['value' => (string) $value, 'text' => (string) $option];
        }

        return $this;
    }

    public function multiple(bool $isMultiple = true): self
    {
        $this->isMultiple = $isMultiple;

        return $this;
    }

    // ---- How

    /** Another look of the same input, for example "buttons" or "search" for a choice. */
    public function look(string $look): self
    {
        return $this->with('look', $look);
    }

    /** More for the component; it finds them in input.props. */
    public function with(string $name, mixed $value): self
    {
        $this->props[$name] = $value;

        return $this;
    }

    /** The script of an own component, below the media folder: "plg_joomcck_stars/stars.js". */
    public function module(string $file): self
    {
        $this->module = $file;

        return $this;
    }

    /**
     * How answers are cleaned: "text" takes markup out, "html" keeps what is safe for everybody, "group-html" follows
     * the text filters of Joomla's user groups, "data" is for lists and named parts, "files" for uploads. "plain" is
     * as typed: only for a field that checks the text itself, and escapes it wherever it is shown, as always. "spaces"
     * is like "text" and keeps the spaces around it, for words that are put before or after something.
     */
    public function filter(string $filter): self
    {
        $this->filter = $filter;

        return $this;
    }

    /** The same input at another place. */
    public function at(string $path): self
    {
        $input       = clone $this;
        $input->path = $path;

        return $input;
    }

    /** One step deeper: "size" becomes "params.size", also where it depends on another answer. */
    public function under(string $prefix): self
    {
        $input           = $this->at($prefix . '.' . $this->path);
        $input->shown    = $this->shown?->under($prefix);
        $input->required = $this->required instanceof Condition ? $this->required->under($prefix) : $this->required;
        $input->locked   = $this->locked instanceof Condition ? $this->locked->under($prefix) : $this->locked;
        $input->fillings = array_map(static fn (array $one) => ['filling' => $one['filling']->under($prefix), 'when' => $one['when']?->under($prefix)], $this->fillings);
        $input->offers   = array_map(static fn (array $one) => ['when' => $one['when']?->under($prefix)] + $one, $this->offers);

        return $input;
    }

    /** The field it is about. An own script for that field or its type is found by this. */
    public function from(string $name, string $type): self
    {
        $this->origin = [$name, $type];

        return $this;
    }

    // ---- For the form

    /**
     * With one more question for each language, if it can have them.
     *
     * @param array<string, string> $languages Tag => name
     * @param string                $at        Where the answers are kept, for example "params.languages"
     */
    public function translated(array $languages, string $at): self
    {
        if ($this->inLanguages === null && $this->rows === null) {
            return $this;
        }

        $copy       = clone $this;
        $copy->rows = $this->rows?->translated($languages);

        if ($this->inLanguages === null) {
            return $copy;
        }

        $path = $this->inLanguages === '' ? $this->path : preg_replace('/[^.]+$/', $this->inLanguages, $this->path);

        foreach ($languages as $tag => $name) {
            $one = $this->at($at . '.' . $tag . '.' . $path)->label(Text::sprintf('COM_JOOMCCK_LABEL_IN_LANGUAGE', $this->label, $name))->help($this->languagesHelp);
            $one->required        = false;
            $one->default         = null;
            $one->inLanguages     = null;
            $copy->translations[] = $one;
        }

        return $copy;
    }

    /** @return self[] */
    public function translations(): array
    {
        return $this->translations;
    }

    /** @return string[] The name and the type of the field it comes from, or nothing */
    public function origin(): array
    {
        return $this->origin;
    }

    /** @return self[] The questions of its rows */
    public function parts(): array
    {
        return $this->rows?->all() ?? [];
    }

    public function path(): string
    {
        return $this->path;
    }

    /** The id of the element on the page. */
    public function id(): string
    {
        return 'jcck-' . strtr($this->path, '.', '-');
    }

    public function condition(): ?Condition
    {
        return $this->shown;
    }

    public function start(): mixed
    {
        return self::plain($this->default);
    }

    /** Is the answer a view level? You can only give one you have yourself. */
    public function isLevel(): bool
    {
        return $this->isLevel;
    }

    /** Something set by with(). */
    public function prop(string $name, mixed $default = null): mixed
    {
        return $this->props[$name] ?? $default;
    }

    public function isMultiple(): bool
    {
        return $this->isMultiple || $this->is === 'rows' || $this->filter === 'files';
    }

    public function labelText(): string
    {
        return $this->label;
    }

    public function placeholderText(): string
    {
        return $this->placeholder;
    }

    public function helpText(): string
    {
        return $this->help;
    }

    /** Whatever else is answered. */
    public function isAlwaysRequired(): bool
    {
        return $this->required === true;
    }

    /** What can be chosen, or null when it is no choice. */
    public function choices(): ?array
    {
        return $this->options;
    }

    /** What it can be filled in with: "text", "choice", or '' for an input that doesn't know. */
    public function fillsWith(): string
    {
        return match (true) {
            $this->is === 'choice'                                                                       => 'choice',
            \in_array($this->is, ['text', 'textarea', 'email', 'link', 'number', 'date'], true) => 'text',
            default                                                                                      => '',
        };
    }

    /** Can its answer stand in a text? */
    public function hasText(): bool
    {
        return $this->fillsWith() !== '' || $this->is === 'words';
    }

    /** Can other answers stand in what it is filled in with, as words? Not in a number or a date. */
    public function takesText(): bool
    {
        return !\in_array($this->is, ['number', 'date'], true);
    }

    /** An answer as people read it. */
    public function textOf(mixed $answer, bool $isForPeople = true): string
    {
        $texts = $this->options === null ? [] : array_column($this->options, 'text', 'value');
        $words = array_map(
            static fn (mixed $one) => (string) ($texts[(string) $one] ?? $one),
            array_filter((array) $answer, static fn (mixed $one) => \is_scalar($one) && (string) $one !== '')
        );

        return implode(', ', $isForPeople && $this->is === 'date' ? array_map(static fn (string $date) => strtr($date, 'T', ' '), $words) : $words);
    }

    /** A text that was put together, as this question can take it: not too long, and nothing when it is no number. */
    public function fitting(string $text): string
    {
        $nothing = new Answers();

        foreach ($this->rules as $rule) {
            [$name, $option] = $rule->forBrowser() ?? ['', null];

            if ($name === 'max_length') {
                $text = trim(mb_substr($text, 0, (int) $option));
            } elseif ($text !== '' && !$this->takesText() && $rule->check($text, $nothing) !== null) {
                return '';
            }
        }

        return $text;
    }

    /** @param callable(string): mixed $valueOf */
    public function isLocked(callable $valueOf): bool
    {
        return \is_bool($this->locked) ? $this->locked : $this->locked->met($valueOf);
    }

    /** Does its answer depend on others? */
    public function fillsItself(): bool
    {
        return $this->fillings !== [] || $this->offers !== [];
    }

    public function canLock(): bool
    {
        return $this->locked !== false;
    }

    /**
     * What it is filled in with now, or null when nothing fits.
     *
     * @param callable(string): mixed  $valueOf
     * @param callable(string): ?Input $inputOf
     */
    public function filled(callable $valueOf, callable $inputOf): string|array|null
    {
        $otherwise = null;

        foreach ($this->fillings as ['filling' => $filling, 'when' => $when]) {
            if ($when === null) {
                $otherwise ??= $filling;
            } elseif ($when->met($valueOf)) {
                return $filling->valueFor($this, $valueOf, $inputOf);
            }
        }

        return $otherwise?->valueFor($this, $valueOf, $inputOf);
    }

    /**
     * What can be chosen now, or null for everything.
     *
     * @param callable(string): mixed $valueOf
     *
     * @return string[]|null
     */
    public function offered(callable $valueOf): ?array
    {
        $fits = array_filter($this->offers, static fn (array $offer) => $offer['when'] === null || $offer['when']->met($valueOf));

        return $fits === [] ? null : array_values(array_unique(array_merge(...array_column($fits, 'options'))));
    }

    public function moduleFile(): string
    {
        return $this->module;
    }

    /** Is it a list where one answer is expected? A form never sends that, but a program may. */
    public function isMisshapen(mixed $raw): bool
    {
        return \is_array($raw) && !$this->isMultiple() && $this->filter !== 'data';
    }

    /** What was sent, in the shape and with the content this input can have. */
    public function clean(mixed $raw): mixed
    {
        if ($this->rows !== null) {
            $rows = array_map($this->rows->clean(...), array_filter(\is_array($raw) ? $raw : [], 'is_array'));

            // A row nobody filled in is no row.
            return array_values(array_filter($rows, fn (array $row) => !$this->rows->isBlank($row)));
        }

        if ($this->filter === 'files') {
            return array_map(
                fn (array $row) => array_map($this->cleanOne(...), array_filter(array_intersect_key($row, array_flip(['file', 'title', 'text', 'url'])), 'is_scalar')),
                array_values(array_filter(\is_array($raw) ? $raw : [], 'is_array'))
            );
        }

        if ($this->filter === 'data' && \is_array($raw)) {
            return self::cleanData($raw, 4);
        }

        if ($this->isMultiple) {
            return array_values(array_filter(array_map($this->cleanOne(...), array_filter((array) $raw, 'is_scalar')), 'strlen'));
        }

        return $this->cleanOne(\is_scalar($raw) ? $raw : '');
    }

    private function cleanOne(string|int|float|bool $text): string
    {
        return match ($this->filter) {
            'html'           => InputFilter::getInstance([], [], 1, 1)->clean((string) $text, 'html'),
            'group-html'     => ComponentHelper::filterText((string) $text),
            'plain', 'files' => trim(mb_scrub((string) $text, 'UTF-8')),
            'spaces'         => (string) InputFilter::getInstance()->clean((string) $text, 'string'),
            default          => self::cleanText($text),
        };
    }

    /** A stored value as the browser has it. A choice that is gone is no choice any more. */
    public function known(mixed $stored): mixed
    {
        if ($this->rows !== null) {
            return array_map($this->rows->known(...), array_values(array_filter((array) $stored, 'is_array')));
        }

        $value = $this->isMultiple ? array_values((array) $stored) : $stored;
        $value = self::plain($value);

        if ($this->options === null || $this->isOpen) {
            return $value;
        }

        $known = array_column($this->options, 'value');

        return $this->isMultiple ? array_values(array_intersect(array_filter($value, 'is_string'), $known)) : (\in_array($value, $known, true) ? $value : '');
    }

    /** An answer as the type it stands for: 12 and not "12". A number nobody filled in gets the one it starts with. */
    public function typed(mixed $value): mixed
    {
        if ($this->rows !== null) {
            return array_map($this->rows->typed(...), (array) $value);
        }

        if ($this->is === 'number' && $value === '') {
            return $this->default ?? '';
        }

        $isNumber = $this->is === 'number' || ($this->options !== null && $this->options !== []
            && array_filter(array_column($this->options, 'value'), static fn (string $option) => (string) (int) $option !== $option) === []);
        $cast     = static fn (mixed $one) => \is_string($one) && is_numeric($number = strtr($one, ',', '.')) ? $number + 0 : $one;

        return !$isNumber ? $value : (\is_array($value) ? array_map($cast, $value) : $cast($value));
    }

    /**
     * Checks an answer that clean() returned, and tells $answers what is wrong.
     *
     * @param string[]|null $offered Those of the options that can be chosen now, null for all
     */
    public function check(mixed $value, string $path, Answers $answers, ?array $offered = null): void
    {
        if (self::isEmpty($value)) {
            if ($this->isRequired($answers)) {
                $answers->refuse($path, $this->requiredText());
            }

            return;
        }

        if ($this->options !== null && !$this->isOpen) {
            $known = array_column(array_filter($this->options, static fn (array $option) => !($option['closed'] ?? false)), 'value');

            if (array_diff(array_map('strval', (array) $value), $known) !== []) {
                $answers->refuse($path, Text::_('COM_JOOMCCK_RULE_OPTIONS'));

                return;
            }
        }

        if ($offered !== null && array_diff(array_map('strval', (array) $value), $offered) !== []) {
            $answers->refuse($path, Text::_('COM_JOOMCCK_RULE_OPTIONS'));

            return;
        }

        foreach ($this->rules as $rule) {
            if (($wrong = $rule->check($value, $answers)) !== null) {
                $answers->refuse($path, $wrong);
                break;
            }
        }

        $this->rows?->check($value, $path, $answers);
    }

    /** For a value that turned out to be empty after all, such as an editor with an empty paragraph. */
    public function requiredText(): string
    {
        return Text::sprintf('COM_JOOMCCK_ERROR_REQUIRED', $this->label);
    }

    public function invalidText(): string
    {
        return Text::sprintf('JLIB_FORM_VALIDATE_FIELD_INVALID', $this->label);
    }

    public function isRequired(Answers $answers): bool
    {
        return \is_bool($this->required) ? $this->required : $this->required->met($answers->get(...));
    }

    public static function isEmpty(mixed $value): bool
    {
        return $value === null || $value === '' || $value === [];
    }

    /** What the browser needs to draw and check it. */
    public function jsonSerialize(): array
    {
        $rule = static fn (?Condition $when, array $rest): array => $rest + ($when === null ? [] : ['when' => $when]);

        return array_filter([
            'is'          => $this->isConcealed ? 'hidden' : $this->is,
            'label'       => $this->label,
            'help'        => $this->help,
            'placeholder' => $this->placeholder,
            'required'    => $this->required,
            'when'        => $this->shown,
            'lock'        => $this->locked,
            'fill'        => array_map(static fn (array $one) => $rule($one['when'], $one['filling']->jsonSerialize()), $this->fillings),
            'only'        => array_map(static fn (array $one) => $rule($one['when'], ['options' => $one['options']]), $this->offers),
            'rules'       => array_values(array_filter(array_map(static fn (Rule $rule) => $rule->forBrowser(), $this->rules))),
            'options'     => $this->options,
            'multiple'    => $this->isMultiple(),
            'props'       => $this->props,
            'languages'   => array_map(static fn (self $input) => $input->path(), $this->translations),
            ...($this->rows?->jsonSerialize() ?? []),
        ], static fn (mixed $value) => $value !== '' && $value !== false && $value !== null && $value !== []);
    }

    /**
     * The same question for a form without the others: its rules are worked out already.
     *
     * @param string[]|null $offered The options that can be chosen, or null for all of them
     */
    public function settled(bool $isRequired, ?array $offered): self
    {
        $copy           = clone $this;
        $copy->required = $isRequired;
        $copy->shown    = null;
        $copy->locked   = false;
        $copy->fillings = [];
        $copy->offers   = [];

        if ($offered !== null && $copy->options !== null) {
            $copy->options = array_values(array_filter($copy->options, static fn (array $option) => \in_array((string) $option['value'], $offered, true)));
        }

        return $copy;
    }

    /** Numbers and switches as texts, as forms send them. */
    private static function plain(mixed $value): mixed
    {
        return match (true) {
            \is_array($value) => array_map(self::plain(...), $value),
            \is_bool($value)  => $value ? '1' : '0',
            \is_scalar($value) => (string) $value,
            default           => $value,
        };
    }

    /** What min() and max() are about. */
    private function limitOf(): string
    {
        return match (true) {
            $this->is === 'number' => '',
            $this->isMultiple()    => '_items',
            default                => '_length',
        };
    }

    private static function cleanText(string|int|float|bool $text): string
    {
        return trim((string) InputFilter::getInstance()->clean((string) $text, 'string'));
    }

    private static function cleanData(array $data, int $depth): array
    {
        $clean = [];

        foreach ($data as $key => $value) {
            if (\is_array($value) && $depth > 1) {
                $clean[$key] = self::cleanData($value, $depth - 1);
            } elseif (\is_scalar($value)) {
                $clean[$key] = self::cleanText($value);
            }
        }

        return $clean;
    }
}

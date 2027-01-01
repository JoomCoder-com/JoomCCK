<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Form;

use JoomCoder\Component\Joomcck\Administrator\Structure\Arrangement;
use JoomCoder\Component\Joomcck\Administrator\Structure\Translations;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * Where the questions of a form are. It is stored as blocks inside each other, and checked here when it comes from
 * the form builder, from a file or from a program.
 */
class FormLayout
{
    /** Who may say when and for whom a record shows gets these, together in a box of their own. */
    public const PUBLISHING = ['state', 'access', 'featured', 'publish_up', 'publish_down', 'language'];

    /** Only asked where somebody put them, also in the main form. */
    public const ON_WISH = ['featured_down', 'created_by', 'alias', 'metadesc', 'keywords', 'robots'];

    private const MOST_BLOCKS = 500;

    private const DEEPEST = 10;

    /** For one question. */
    private const MOST_RULES = 50;

    public function __construct(private readonly BlockKinds $kinds)
    {
    }

    /** @return array<string, BlockKind> The blocks that can be used here */
    final public function kinds(): array
    {
        return array_filter($this->kinds->all(), fn (BlockKind $kind) => \in_array($this->use(), $kind->uses, true));
    }

    /** What it arranges, one of the kinds of Arrangement. */
    protected function use(): string
    {
        return Arrangement::FORM;
    }

    /**
     * The blocks with everything in its place. The main form has every question nobody took out, so a new field comes
     * by itself, where the others end. Other forms have what somebody put there, and always a title.
     *
     * @param string[] $paths The questions there are, in the usual order
     *
     * @return array[]
     */
    public function complete(Arrangement $form, array $paths): array
    {
        $placed  = self::placed($form->blocks);
        $missing = array_values(array_diff($paths, $placed, $form->isMain() ? [...$form->unused, ...self::ON_WISH] : array_diff($paths, ['title'])));

        if ($missing === ['title'] && !$form->isMain()) {
            return [self::question('title'), ...$form->blocks];
        }

        $blocks  = self::add($form->blocks, array_values(array_diff($missing, self::PUBLISHING)));
        $publish = array_values(array_intersect($missing, self::PUBLISHING));

        if ($publish === []) {
            return $blocks;
        }

        $rows = array_map(static fn (array $some) => ['is' => 'row', 'blocks' => array_map(self::question(...), $some)], array_chunk($publish, 3));
        $last = array_key_last($blocks);
        $box  = ['is' => 'box', 'props' => ['title' => 'COM_JOOMCCK_FORM_PUBLISHING'], 'blocks' => $rows];

        // Below steps it would show in each of them.
        if ($last !== null && $blocks[$last]['is'] === 'steps' && $blocks[$last]['blocks'] !== []) {
            $blocks[$last]['blocks'][array_key_last($blocks[$last]['blocks'])]['blocks'][] = $box;

            return $blocks;
        }

        return [...$blocks, $box];
    }

    /**
     * The form as this person gets it. A block with nothing left in it is gone.
     *
     * @param array<string, Input>    $inputs  What they are asked, by path
     * @param callable(string): mixed $valueOf What is stored, for conditions about questions they are not asked
     * @param callable(string): string|null $textOf The same as words, for questions that are filled in with it
     *
     * @return array<int, Block|Input>
     */
    public function draw(Arrangement $form, array $inputs, callable $valueOf, bool $isNew, ?callable $textOf = null): array
    {
        $blocks = $this->complete($form, array_keys($inputs));
        $left   = array_intersect_key($inputs, array_flip(self::placed($blocks)));

        // A question that is certainly not shown counts as not answered, which can settle others.
        do {
            $asked   = $left;
            $isAsked = static fn (string $path): bool => isset($asked[$path]);
            $isGone  = static fn (string $path): bool => isset($inputs[$path]) && !isset($asked[$path]) && \in_array($path, self::placed($blocks), true);
            $answer  = static fn (string $path): mixed => $isGone($path) ? null : $valueOf($path);
            $words   = static fn (string $path): array => $textOf === null || $isGone($path) ? ['', false] : $textOf($path);
            $made    = [];

            foreach ($asked as $path => $input) {
                $input = $this->refined($inputs[$path], (array) ($form->inputs[$path] ?? []), $isAsked, $answer, $words);

                if ($input === null) {
                    unset($left[$path]);
                } else {
                    $made[$path] = $input;
                }
            }
        } while (\count($left) < \count($asked));

        return $this->parts($blocks, $made, $isAsked, $answer, $isNew);
    }

    /**
     * What the builder sent, as it is stored.
     *
     * @param string[] $paths     The questions this type has
     * @param string[] $alwaysAsk Those that can't be taken out
     * @param bool     $withKeys  For a preview: with the name the builder has for each block
     * @param array<string, Input> $inputs    The questions people can be asked now, by path
     *
     * @return array{blocks: array[], inputs: array<string, array>, unused: string[]}
     *
     * @throws InvalidLayout With what is wrong, by the key of the block and the name of the setting
     */
    public function read(array $sent, array $paths, array $alwaysAsk = ['title'], bool $withKeys = false, array $inputs = []): array
    {
        $errors = [];
        $count  = 0;
        $free   = array_fill_keys($paths, true);
        $blocks = $this->readBlocks((array) ($sent['blocks'] ?? []), $paths, $free, $errors, $count, 1);

        $changes = [];

        foreach ($paths as $path) {
            $change = \is_array($sent['inputs'][$path] ?? null) ? $this->readChange($path, $sent['inputs'][$path], $paths, \in_array($path, $alwaysAsk, true), $errors, $inputs) : [];

            if ($change !== []) {
                $changes[$path] = $change;
            }
        }

        if ($errors !== []) {
            throw new InvalidLayout($errors);
        }

        $unused = array_filter((array) ($sent['unused'] ?? []), 'is_string');

        // As it comes back from the database: only texts, numbers and lists.
        return json_decode(json_encode([
            'blocks' => $withKeys ? $blocks : self::withoutKeys($blocks),
            'inputs' => $changes,
            'unused' => array_values(array_intersect($unused, array_diff(array_keys($free), $alwaysAsk))),
        ], JSON_THROW_ON_ERROR), true);
    }

    /** What can be changed about a question in one form. The conditions have an editor of their own. */
    public function questionSettings(Input $input, bool $isAlwaysAsked): Form
    {
        $parts = [
            Input::text('label')->label(Text::_('COM_JOOMCCK_QUESTION_LABEL'))->placeholder($input->labelText())->max(255)->inLanguages(),
            Input::textarea('help', 2)->label(Text::_('COM_JOOMCCK_QUESTION_HELP'))->placeholder($input->helpText())->max(2000)->inLanguages(),
        ];

        if (\in_array($input->is, ['text', 'textarea', 'email', 'link', 'number'], true)) {
            $parts[] = Input::text('placeholder')->label(Text::_('COM_JOOMCCK_QUESTION_PLACEHOLDER'))->help(Text::_('COM_JOOMCCK_QUESTION_PLACEHOLDER_DESC'))->max(255)->inLanguages();
        }

        if (!$isAlwaysAsked) {
            $parts[] = Input::menu('required')->label(Text::_('COM_JOOMCCK_QUESTION_REQUIRED'))->required()->options([
                'same' => Text::_($input->isAlwaysRequired() ? 'COM_JOOMCCK_QUESTION_SAME_YES' : 'COM_JOOMCCK_QUESTION_SAME_NO'),
                '1'    => Text::_('JYES'),
                '0'    => Text::_('JNO'),
                'when' => Text::_('COM_JOOMCCK_QUESTION_WHEN'),
            ])->default('same');
        }

        $parts[] = Input::menu('lock')->label(Text::_('COM_JOOMCCK_QUESTION_LOCK'))->help(Text::_('COM_JOOMCCK_QUESTION_LOCK_DESC'))->options([
            ''       => Text::_('JYES'),
            '1'      => Text::_('COM_JOOMCCK_QUESTION_LOCK_SHOWN'),
            'hidden' => Text::_('COM_JOOMCCK_QUESTION_LOCK_HIDDEN'),
            'when'   => Text::_('COM_JOOMCCK_QUESTION_LOCK_WHEN'),
        ])->default('');

        return new Form(...$parts);
    }

    /** @return array<string, string> The names of language texts in an arrangement, with what they say here */
    public static function wordsIn(array $layout): array
    {
        $found = [];
        array_walk_recursive($layout, static function (mixed $text) use (&$found): void {
            if (\is_string($text) && ($words = Translations::words($text)) !== $text) {
                $found[$text] = $words;
            }
        });

        return $found;
    }

    /** @return array<string, array> The languages there are texts in, by their tag */
    public static function languagesIn(array $layout): array
    {
        $found = [];

        foreach ($layout as $name => $part) {
            if (\is_array($part)) {
                $found += $name === Translations::KEY ? array_fill_keys(array_keys($part), []) : self::languagesIn($part);
            }
        }

        return $found;
    }

    /**
     * A stored arrangement without the rules about these questions, for a file: their answers are numbers that mean
     * something else on another site.
     *
     * @param array{blocks: array[], inputs: array<string, array>, unused: string[]} $layout
     * @param string[]                                                               $paths
     */
    public static function withoutRulesAbout(array $layout, array $paths): array
    {
        $isAbout = static fn (mixed $rule): bool => \is_array($rule) && array_intersect(Condition::pathsIn($rule), $paths) !== [];
        $clean   = static function (array $of) use (&$clean, $isAbout): array {
            foreach (['when', 'required', 'lock'] as $name) {
                if ($isAbout($of[$name] ?? null)) {
                    unset($of[$name]);
                }
            }

            foreach (['fill', 'only'] as $name) {
                if (isset($of[$name])) {
                    $of[$name] = array_values(array_filter($of[$name], static fn (array $rule) => !$isAbout($rule['when'] ?? null)));
                }
            }

            return (isset($of['blocks']) ? ['blocks' => array_map($clean, $of['blocks'])] : []) + $of;
        };
        $inputs = array_map($clean, $layout['inputs']);

        foreach (array_intersect($paths, array_keys($inputs)) as $path) {
            unset($inputs[$path]['fill'], $inputs[$path]['only']);
        }

        return ['blocks' => array_map($clean, $layout['blocks']), 'inputs' => array_filter($inputs)] + $layout;
    }

    /**
     * A stored arrangement after a question got another path.
     *
     * @param array{blocks: array[], inputs: array<string, array>, unused: string[]} $layout
     */
    public static function renamed(array $layout, string $from, string $to): array
    {
        $change = static function (array $of) use (&$change, $from, $to): array {
            foreach ($of as $name => $value) {
                $of[$name] = match (true) {
                    \is_array($value) && \in_array($name, ['when', 'required', 'lock'], true) => Condition::renamed($value, $from, $to),
                    \is_array($value) && \in_array($name, ['fill', 'only'], true)             => array_map($change, $value),
                    \is_string($value) && $name === 'value'                                      => Filling::renamed($value, $from, $to),
                    default                                                                      => $value,
                };
            }

            return $of;
        };
        $blocks = static function (array $list) use (&$blocks, $change, $from, $to): array {
            return array_map(static function (array $block) use ($blocks, $change, $from, $to): array {
                if (($block['path'] ?? null) === $from) {
                    return ['path' => $to] + $block;
                }

                return (isset($block['blocks']) ? ['blocks' => $blocks($block['blocks'])] : []) + $change($block);
            }, $list);
        };
        $inputs = array_map($change, $layout['inputs']);

        if (isset($inputs[$from])) {
            $inputs[$to] = $inputs[$from];
            unset($inputs[$from]);
        }

        return [
            'blocks' => $blocks($layout['blocks']),
            'inputs' => $inputs,
            'unused' => array_map(static fn (string $path) => $path === $from ? $to : $path, $layout['unused']),
        ];
    }

    /** @return string[] Every question a stored arrangement is about, also in its rules */
    public static function pathsIn(array $layout): array
    {
        $paths = [...self::placed($layout['blocks']), ...array_keys($layout['inputs']), ...$layout['unused']];
        $look  = static function (array $of) use (&$look, &$paths): void {
            foreach ($of as $name => $value) {
                if (\in_array($name, ['when', 'required', 'lock'], true) && \is_array($value)) {
                    array_push($paths, ...Condition::pathsIn($value));
                } elseif (\is_array($value)) {
                    $look($value);
                }
            }
        };
        $look([$layout['blocks'], $layout['inputs']]);

        return array_values(array_unique($paths));
    }

    /** @return string[] The questions in these blocks */
    public static function placed(array $blocks): array
    {
        $paths = [];

        foreach ($blocks as $block) {
            if (($block['is'] ?? '') === 'input') {
                $paths[] = (string) ($block['path'] ?? '');
            } else {
                array_push($paths, ...self::placed((array) ($block['blocks'] ?? [])));
            }
        }

        return $paths;
    }

    private static function withoutKeys(array $blocks): array
    {
        return array_map(static function (array $block): array {
            unset($block['key']);

            return isset($block['blocks']) ? ['blocks' => self::withoutKeys($block['blocks'])] + $block : $block;
        }, $blocks);
    }

    protected static function question(string $path): array
    {
        return ['is' => 'input', 'path' => $path];
    }

    /**
     * Puts questions where the others end: into the last box or page with one, or into a new box.
     *
     * @param string[] $paths
     * @param string[] $last  What stays behind them
     */
    protected static function add(array $blocks, array $paths, array $last = [...self::PUBLISHING, ...self::ON_WISH]): array
    {
        if ($paths === []) {
            return $blocks;
        }

        $new = array_map(self::question(...), $paths);

        foreach (array_reverse(array_keys($blocks)) as $i) {
            $block = $blocks[$i];

            if (array_diff(self::placed([$block]), $last) === []) {
                continue;
            }

            if (\in_array($block['is'], ['tabs', 'steps'], true)) {
                $blocks[$i]['blocks'] = self::add($block['blocks'], $paths, $last);
            } elseif (\in_array($block['is'], ['box', 'fold', 'page'], true)) {
                $blocks[$i]['blocks'] = [...$block['blocks'], ...$new];
            } else {
                array_splice($blocks, $i + 1, 0, $new);
            }

            return $blocks;
        }

        return [['is' => 'box', 'blocks' => $new], ...$blocks];
    }

    /**
     * @param array<string, Input> $inputs Those that are placed are taken out
     *
     * @return array<int, Block|Input>
     */
    private function parts(array $blocks, array &$inputs, callable $isAsked, callable $valueOf, bool $isNew): array
    {
        $parts = [];

        foreach ($blocks as $block) {
            if ($block['is'] === 'input') {
                if (isset($inputs[$block['path']])) {
                    $parts[] = $inputs[$block['path']];
                    unset($inputs[$block['path']]);
                }

                continue;
            }

            $kind     = $this->kinds()[$block['is']] ?? null;
            $when     = Condition::from($block['when'] ?? null, Condition::pathsIn($block['when'] ?? null))?->settled($isAsked, $valueOf) ?? true;
            $inside   = (array) ($block['blocks'] ?? []);

            // Without its plugin a block has no look of its own, but the questions in it are still asked.
            if ($kind === null) {
                $kind   = $this->kinds()['column'];
                $block  = ['props' => []] + $block;
                $inside = array_map(static fn (array $child) => $child['is'] === 'page' ? ['is' => 'box'] + $child : $child, $inside);
            }

            $children = $when === false ? [] : $this->parts($inside, $inputs, $isAsked, $valueOf, $isNew);

            if ($when === false || ($kind->holds !== BlockKind::NOTHING && $children === [])) {
                continue;
            }

            $props = array_map(static fn (mixed $value) => \is_string($value) ? Translations::words($value) : $value, array_diff_key(Translations::of((array) ($block['props'] ?? [])), [Translations::KEY => 0]));
            $made  = new Block($kind->name, $kind->draw($props), $kind->holds === BlockKind::NOTHING ? null : $children);

            // In a record that exists everything is answered already: people go straight to what they want to change.
            if ($kind->name === 'steps' && !$isNew) {
                $made->with('free', true);
            }

            $made->named((string) ($block['key'] ?? ''));
            $parts[] = $when instanceof Condition ? $made->showWhen($when) : $made;
        }

        return $parts;
    }

    /** @return Input|null Null when it is certain that nobody has to be asked */
    protected function refined(Input $input, array $change, callable $isAsked, callable $valueOf, callable $textOf): ?Input
    {
        $input  = $input->at($input->path());
        $change = Translations::of($change);
        // True and false when it is certain already.
        $left  = static fn (mixed $rule): Condition|bool => \is_bool($rule) || $rule === null ? $rule ?? true
            : (Condition::from($rule, Condition::pathsIn($rule))?->settled($isAsked, $valueOf) ?? true);

        foreach (['label', 'help', 'placeholder'] as $text) {
            if (($change[$text] ?? '') !== '') {
                $input->$text(Translations::words($change[$text]));
            }
        }

        if (isset($change['required'])) {
            $input->required($left($change['required']));
        }

        if (($change['lock'] ?? null) === 'hidden') {
            $input->concealed();
        } elseif (isset($change['lock'])) {
            $input->locked($left($change['lock']));
        }

        foreach ($change['fill'] ?? [] as $rule) {
            if (($when = $left($rule['when'] ?? null)) !== false) {
                $filling = \is_array($rule['value']) || $input->choices() !== null
                    ? Filling::choices($rule['value'])
                    : Filling::text(Translations::words($rule['value']))->settled($isAsked, $textOf);
                $input->fillWith($filling, $when === true ? null : $when);
            }
        }

        foreach ($change['only'] ?? [] as $rule) {
            if (($when = $left($rule['when'] ?? null)) !== false) {
                $input->offer($rule['options'], $when === true ? null : $when);
            }
        }

        $shown = $left($change['when'] ?? null);

        if ($shown instanceof Condition) {
            $input->showWhen($shown);
        }

        return $shown === false ? null : $input;
    }

    /**
     * @param array<string, true>            $free   Questions that are not placed yet
     * @param array<string, string[]>        $errors
     * @param string                         $in     The kind of block around these
     */
    private function readBlocks(array $sent, array $paths, array &$free, array &$errors, int &$count, int $depth, string $in = ''): array
    {
        $blocks  = [];
        $inPages = $in !== '' && ($this->kinds()[$in] ?? null)?->holds === BlockKind::PAGES;

        foreach (array_filter($sent, 'is_array') as $block) {
            $is  = \is_string($block['is'] ?? null) ? $block['is'] : '';
            $key = \is_string($block['key'] ?? null) ? $block['key'] : '';

            if (++$count > self::MOST_BLOCKS || $depth > self::DEEPEST) {
                $errors[''] = [Text::_('COM_JOOMCCK_LAYOUT_TOO_LARGE')];
                break;
            }

            if ($is === 'input') {
                // A field that was deleted in the meantime is no mistake, and nothing is asked twice.
                if (!$inPages && isset($free[$block['path'] ?? ''])) {
                    unset($free[$block['path']]);
                    $blocks[] = self::question($block['path']);
                }

                continue;
            }

            $kind = $this->kinds()[$is] ?? null;

            if ($kind === null) {
                $errors[$key . '.is'] = [Text::sprintf('COM_JOOMCCK_LAYOUT_UNKNOWN', $is)];
                continue;
            }

            if (($is === 'page') !== $inPages) {
                $errors[$key . '.is'] = [Text::_('COM_JOOMCCK_LAYOUT_PAGE')];
                continue;
            }

            // One way through the form: steps inside something else, or twice, would have two.
            if ($is === 'steps' && ($depth > 1 || array_filter($blocks, static fn (array $other) => $other['is'] === 'steps') !== [])) {
                $errors[$key . '.is'] = [Text::_('COM_JOOMCCK_LAYOUT_STEPS')];
                continue;
            }

            $answers = $kind->form()->change(\is_array($block['props'] ?? null) ? $block['props'] : []);

            foreach ($answers->errors() as $path => $texts) {
                $errors[$key . '.' . $path] = $texts;
            }

            $when = $this->readCondition($block['when'] ?? null, $paths, $key, $errors);

            $blocks[] = array_filter([
                'key'   => $key,
                'is'    => $is,
                'props' => array_filter($answers->all(), static fn (mixed $value) => $value !== '' && $value !== 0 && $value !== []),
                'when'  => $when,
            ]) + ($kind->holds === BlockKind::NOTHING ? [] : [
                'blocks' => $this->readBlocks((array) ($block['blocks'] ?? []), $paths, $free, $errors, $count, $depth + 1, $is),
            ]);
        }

        return $blocks;
    }

    /** @param array<string, Input> $inputs */
    protected function readChange(string $path, array $sent, array $paths, bool $isAlwaysAsked, array &$errors, array $inputs): array
    {
        // As it is stored, and so as it is in a file: yes, no, or the rule itself.
        $sent = match (true) {
            \is_bool($sent['required'] ?? null)  => ['required' => $sent['required'] ? '1' : '0'],
            \is_array($sent['required'] ?? null) => ['required' => 'when', 'required_when' => $sent['required']],
            default                              => [],
        } + match (true) {
            ($sent['lock'] ?? null) === true => ['lock' => '1'],
            \is_array($sent['lock'] ?? null) => ['lock' => 'when', 'lock_when' => $sent['lock']],
            default                          => [],
        } + $sent;

        $answers  = $this->change(new SettingsForm($this->questionSettings(Input::text($path), $isAlwaysAsked), [], Translations::KEY), $sent);
        $required = $answers->get('required');

        foreach ($answers->errors() as $name => $texts) {
            $errors[$path . '.' . $name] = $texts;
        }

        $change = Translations::written(array_intersect_key($answers->all(), ['label' => 0, 'help' => 0, 'placeholder' => 0, Translations::KEY => 0]));
        $others = array_values(array_diff($paths, [$path]));

        if ($answers->get('lock') === 'when') {
            $change['lock'] = $this->readCondition($sent['lock_when'] ?? null, $others, $path, $errors, 'lock_when', true);
        } elseif ($answers->get('lock') !== '') {
            $change['lock'] = $answers->get('lock') === 'hidden' ? 'hidden' : true;
        }

        $change += array_filter([
            'fill' => $this->readRules($sent, $path, 'fill', $others, $errors, fn (array $rule) => $this->readFilling($rule['value'] ?? null, $inputs[$path] ?? null, array_intersect_key($inputs, array_flip($others)))),
            'only' => $this->readRules($sent, $path, 'only', $others, $errors, static fn (array $rule) => self::readChoices($rule['options'] ?? null, $inputs[$path] ?? null)),
        ]);

        if ($isAlwaysAsked) {
            return array_filter($change, static fn (mixed $value) => $value !== null);
        }

        if ($required === 'when') {
            $change['required'] = $this->readCondition($sent['required_when'] ?? null, $others, $path, $errors, 'required_when', true);
        } elseif ($required !== 'same') {
            $change['required'] = $required === '1';
        }

        return array_filter($change + ['when' => $this->readCondition($sent['when'] ?? null, $others, $path, $errors)], static fn (mixed $value) => $value !== null);
    }

    /** What was sent about one question, without what has an editor of its own. */
    protected function change(SettingsForm $settings, array $sent): Answers
    {
        return $settings->change(array_filter($sent, 'is_string') + array_filter([Translations::KEY => $sent[Translations::KEY] ?? null], 'is_array'));
    }

    /**
     * Rules that each have a condition of their own.
     *
     * @param callable(array): (array|string) $read What the rule says, or what is wrong with it
     */
    protected function readRules(array $sent, string $path, string $name, array $others, array &$errors, callable $read): array
    {
        $rules = [];

        foreach (\array_slice(array_values(array_filter((array) ($sent[$name] ?? []), 'is_array')), 0, self::MOST_RULES) as $i => $rule) {
            $content = $read($rule);
            $when    = $this->readCondition($rule['when'] ?? null, $others, $path, $errors, $name . '.' . $i . '.when');

            if (\is_string($content)) {
                $errors[$path . '.' . $name . '.' . $i] = [$content];
            } else {
                $rules[] = $content + ($when === null ? [] : ['when' => $when]);
            }
        }

        return $rules;
    }

    /** @param array<string, Input> $others The questions whose answers can stand in a text */
    private function readFilling(mixed $value, ?Input $input, array $others): array|string
    {
        if ($input?->fillsWith() === 'choice') {
            $choices = self::readChoices($value, $input);

            return \is_string($choices) ? $choices : ['value' => $input->isMultiple() ? $choices['options'] : $choices['options'][0]];
        }

        $text = \is_string($value) ? mb_substr(Input::textarea()->clean($value), 0, 1000) : '';

        if ($text === '' || $input?->fillsWith() === '') {
            return Text::_('COM_JOOMCCK_LAYOUT_FILL');
        }

        foreach (Filling::pathsIn($text) as $path) {
            // Without an input it is a question that is switched off now.
            if (!isset($others[$path]) || !$others[$path]->hasText()) {
                return Text::sprintf('COM_JOOMCCK_LAYOUT_FILL_UNKNOWN', '{' . $path . '}');
            }
        }

        return ['value' => $text];
    }

    /** @return array{options: string[]}|string */
    protected static function readChoices(mixed $sent, ?Input $input): array|string
    {
        $values = array_values(array_unique(array_map('strval', array_filter((array) $sent, 'is_scalar'))));
        $known  = $input?->choices();
        $values = $known === null ? array_filter($values, 'strlen') : array_values(array_intersect($values, array_diff(array_column($known, 'value'), [''])));

        return $values === [] ? Text::_('COM_JOOMCCK_LAYOUT_CHOICES') : ['options' => \array_slice($values, 0, 1000)];
    }

    /** @param string $key The block or question it belongs to */
    protected function readCondition(mixed $sent, array $paths, string $key, array &$errors, string $name = 'when', bool $isNeeded = false): ?Condition
    {
        if (!$isNeeded && ($sent === null || $sent === [] || $sent === '')) {
            return null;
        }

        $condition = Condition::from($sent, $paths);

        if ($condition === null) {
            $errors[$key . '.' . $name] = [Text::_('COM_JOOMCCK_LAYOUT_CONDITION')];
        }

        return $condition;
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Form;

use JoomCoder\Component\Joomcck\Administrator\Structure\FormDefinition;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * Where the questions of a form are. It is stored as blocks inside each other, and checked here when it comes from
 * the form builder, from a file or from a program.
 */
final class FormLayout
{
    /** Who may publish gets these, together in a box of their own. */
    public const PUBLISHING = ['state', 'access', 'featured'];

    private const MOST_BLOCKS = 500;

    private const DEEPEST = 10;

    public function __construct(private readonly BlockKinds $kinds)
    {
    }

    /**
     * The blocks with everything in its place. The main form has every question nobody took out, so a new field comes
     * by itself, where the others end. Other forms have what somebody put there, and always a title.
     *
     * @param string[] $paths The questions there are, in the usual order
     *
     * @return array[]
     */
    public function complete(FormDefinition $form, array $paths): array
    {
        $placed  = self::placed($form->blocks);
        $missing = array_values(array_diff($paths, $placed, $form->isMain() ? $form->unused : array_diff($paths, ['title'])));

        if ($missing === ['title'] && !$form->isMain()) {
            return [self::question('title'), ...$form->blocks];
        }

        $blocks  = self::add($form->blocks, array_values(array_diff($missing, self::PUBLISHING)));
        $publish = array_values(array_intersect($missing, self::PUBLISHING));

        if ($publish === []) {
            return $blocks;
        }

        $row  = ['is' => 'row', 'blocks' => array_map(self::question(...), $publish)];
        $last = array_key_last($blocks);
        $box  = ['is' => 'box', 'props' => ['title' => 'COM_JOOMCCK_FORM_PUBLISHING'], 'blocks' => [$row]];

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
     *
     * @return array<int, Block|Input>
     */
    public function draw(FormDefinition $form, array $inputs, callable $valueOf, bool $isNew): array
    {
        $blocks = $this->complete($form, array_keys($inputs));
        $left   = array_intersect_key($inputs, array_flip(self::placed($blocks)));

        // A question that is certainly not shown counts as not answered, which can settle others.
        do {
            $asked   = $left;
            $isAsked = static fn (string $path): bool => isset($asked[$path]);
            $answer  = static fn (string $path): mixed => isset($inputs[$path]) && !isset($asked[$path]) && \in_array($path, self::placed($blocks), true) ? null : $valueOf($path);
            $made    = [];

            foreach ($asked as $path => $input) {
                $input = $this->refined($inputs[$path], (array) ($form->inputs[$path] ?? []), $isAsked, $answer);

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
     *
     * @return array{blocks: array[], inputs: array<string, array>, unused: string[]}
     *
     * @throws InvalidLayout With what is wrong, by the key of the block and the name of the setting
     */
    public function read(array $sent, array $paths, array $alwaysAsk = ['title'], bool $withKeys = false): array
    {
        $errors = [];
        $count  = 0;
        $free   = array_fill_keys($paths, true);
        $blocks = $this->readBlocks((array) ($sent['blocks'] ?? []), $paths, $free, $errors, $count, 1);

        $inputs = [];

        foreach ($paths as $path) {
            $change = \is_array($sent['inputs'][$path] ?? null) ? $this->readChange($path, $sent['inputs'][$path], $paths, \in_array($path, $alwaysAsk, true), $errors) : [];

            if ($change !== []) {
                $inputs[$path] = $change;
            }
        }

        if ($errors !== []) {
            throw new InvalidLayout($errors);
        }

        $unused = array_filter((array) ($sent['unused'] ?? []), 'is_string');

        // As it comes back from the database: only texts, numbers and lists.
        return json_decode(json_encode([
            'blocks' => $withKeys ? $blocks : self::withoutKeys($blocks),
            'inputs' => $inputs,
            'unused' => array_values(array_intersect($unused, array_diff(array_keys($free), $alwaysAsk))),
        ], JSON_THROW_ON_ERROR), true);
    }

    /** What can be changed about a question in one form. The conditions have an editor of their own. */
    public function questionSettings(Input $input, bool $isAlwaysAsked): Form
    {
        $parts = [
            Input::text('label')->label(Text::_('COM_JOOMCCK_QUESTION_LABEL'))->placeholder($input->labelText())->max(255),
            Input::textarea('help', 2)->label(Text::_('COM_JOOMCCK_QUESTION_HELP'))->placeholder($input->helpText())->max(2000),
        ];

        if (\in_array($input->is, ['text', 'textarea', 'email', 'link', 'number'], true)) {
            $parts[] = Input::text('placeholder')->label(Text::_('COM_JOOMCCK_QUESTION_PLACEHOLDER'))->help(Text::_('COM_JOOMCCK_QUESTION_PLACEHOLDER_DESC'))->max(255);
        }

        if (!$isAlwaysAsked) {
            $parts[] = Input::menu('required')->label(Text::_('COM_JOOMCCK_QUESTION_REQUIRED'))->required()->options([
                'same' => Text::_($input->isAlwaysRequired() ? 'COM_JOOMCCK_QUESTION_SAME_YES' : 'COM_JOOMCCK_QUESTION_SAME_NO'),
                '1'    => Text::_('JYES'),
                '0'    => Text::_('JNO'),
                'when' => Text::_('COM_JOOMCCK_QUESTION_WHEN'),
            ])->default('same');
        }

        return new Form(...$parts);
    }

    /** A text somebody typed into the builder; the name of a language text becomes that text. */
    public static function words(string $text): string
    {
        return preg_match('/^[A-Z][A-Z0-9]*(_[A-Z0-9]+)+$/', $text) === 1 ? Text::_($text) : $text;
    }

    /** @return array<string, string> The names of language texts in an arrangement, with what they say here */
    public static function wordsIn(array $layout): array
    {
        $found = [];
        array_walk_recursive($layout, static function (mixed $text) use (&$found): void {
            if (\is_string($text) && ($words = self::words($text)) !== $text) {
                $found[$text] = $words;
            }
        });

        return $found;
    }

    /**
     * A stored arrangement after a question got another path.
     *
     * @param array{blocks: array[], inputs: array<string, array>, unused: string[]} $layout
     */
    public static function renamed(array $layout, string $from, string $to): array
    {
        $rules  = static fn (array $of): array => array_map(
            static fn (mixed $value, string $name) => \is_array($value) && \in_array($name, ['when', 'required'], true) ? Condition::renamed($value, $from, $to) : $value,
            $of,
            array_keys($of)
        );
        $change = static fn (array $of): array => array_combine(array_keys($of), $rules($of));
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

    private static function question(string $path): array
    {
        return ['is' => 'input', 'path' => $path];
    }

    /**
     * Puts questions where the others end: into the last box or page with one, or into a new box.
     *
     * @param string[] $paths
     */
    private static function add(array $blocks, array $paths): array
    {
        if ($paths === []) {
            return $blocks;
        }

        $new = array_map(self::question(...), $paths);

        foreach (array_reverse(array_keys($blocks)) as $i) {
            $block = $blocks[$i];

            if (array_diff(self::placed([$block]), self::PUBLISHING) === []) {
                continue;
            }

            if (\in_array($block['is'], ['tabs', 'steps'], true)) {
                $blocks[$i]['blocks'] = self::add($block['blocks'], $paths);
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

            $kind     = $this->kinds->get($block['is']);
            $when     = Condition::from($block['when'] ?? null, self::pathsOf($block['when'] ?? null))?->settled($isAsked, $valueOf) ?? true;
            $inside   = (array) ($block['blocks'] ?? []);

            // Without its plugin a block has no look of its own, but the questions in it are still asked.
            if ($kind === null) {
                $kind   = $this->kinds->get('column');
                $block  = ['props' => []] + $block;
                $inside = array_map(static fn (array $child) => $child['is'] === 'page' ? ['is' => 'box'] + $child : $child, $inside);
            }

            $children = $when === false ? [] : $this->parts($inside, $inputs, $isAsked, $valueOf, $isNew);

            if ($when === false || ($kind->holds !== BlockKind::NOTHING && $children === [])) {
                continue;
            }

            $props = array_map(static fn (mixed $value) => \is_string($value) ? self::words($value) : $value, (array) ($block['props'] ?? []));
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
    private function refined(Input $input, array $change, callable $isAsked, callable $valueOf): ?Input
    {
        $input = $input->at($input->path());

        foreach (['label', 'help', 'placeholder'] as $text) {
            if (($change[$text] ?? '') !== '') {
                $input->$text(self::words($change[$text]));
            }
        }

        if (isset($change['required'])) {
            $required = \is_bool($change['required']) ? $change['required']
                : (Condition::from($change['required'], self::pathsOf($change['required']))?->settled($isAsked, $valueOf) ?? true);
            $input->required($required);
        }

        $shown = Condition::from($change['when'] ?? null, self::pathsOf($change['when'] ?? null))?->settled($isAsked, $valueOf) ?? true;

        if ($shown instanceof Condition) {
            $input->showWhen($shown);
        }

        return $shown === false ? null : $input;
    }

    /** @return string[] The questions a stored condition is about; it was checked when it was stored */
    private static function pathsOf(mixed $rule): array
    {
        if (!\is_array($rule)) {
            return [];
        }

        return \in_array($rule[0] ?? '', ['all', 'any'], true)
            ? array_merge([], ...array_map(self::pathsOf(...), \array_slice($rule, 1)))
            : array_filter([$rule[1] ?? null], 'is_string');
    }

    /**
     * @param array<string, true>            $free   Questions that are not placed yet
     * @param array<string, string[]>        $errors
     * @param string                         $in     The kind of block around these
     */
    private function readBlocks(array $sent, array $paths, array &$free, array &$errors, int &$count, int $depth, string $in = ''): array
    {
        $blocks  = [];
        $inPages = $in !== '' && $this->kinds->get($in)?->holds === BlockKind::PAGES;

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

            $kind = $this->kinds->get($is);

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

    private function readChange(string $path, array $sent, array $paths, bool $isAlwaysAsked, array &$errors): array
    {
        // As it is stored, and so as it is in a file: yes, no, or the rule itself.
        $sent = match (true) {
            \is_bool($sent['required'] ?? null)  => ['required' => $sent['required'] ? '1' : '0'],
            \is_array($sent['required'] ?? null) => ['required' => 'when', 'required_when' => $sent['required']],
            default                              => [],
        } + $sent;

        $answers  = (new SettingsForm($this->questionSettings(Input::text($path), $isAlwaysAsked)))->change(array_filter($sent, 'is_string'));
        $required = $answers->get('required');

        foreach ($answers->errors() as $name => $texts) {
            $errors[$path . '.' . $name] = $texts;
        }

        $change = array_filter(array_intersect_key($answers->all(), ['label' => 0, 'help' => 0, 'placeholder' => 0]), 'strlen');
        $others = array_values(array_diff($paths, [$path]));

        if ($isAlwaysAsked) {
            return $change;
        }

        if ($required === 'when') {
            $change['required'] = $this->readCondition($sent['required_when'] ?? null, $others, $path, $errors, 'required_when', true);
        } elseif ($required !== 'same') {
            $change['required'] = $required === '1';
        }

        return array_filter($change + ['when' => $this->readCondition($sent['when'] ?? null, $others, $path, $errors)], static fn (mixed $value) => $value !== null);
    }

    /** @param string $key The block or question it belongs to */
    private function readCondition(mixed $sent, array $paths, string $key, array &$errors, string $name = 'when', bool $isNeeded = false): ?Condition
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

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Filter;

use JoomCoder\Component\Joomcck\Administrator\Form\BlockKinds;
use JoomCoder\Component\Joomcck\Administrator\Form\Form;
use JoomCoder\Component\Joomcck\Administrator\Form\FormLayout;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Form\SettingsForm;
use JoomCoder\Component\Joomcck\Administrator\Structure\Arrangement;
use JoomCoder\Component\Joomcck\Administrator\Structure\Translations;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** Where the filters of a set are, and what is different about each of them there. */
final class FilterLayout extends FormLayout
{
    /** What each kind of filter looks like when nobody says it. */
    private const LOOKS = [Filter::TEXT => 'text', Filter::CHOICE => 'select', Filter::RANGE => 'range', 'rating' => 'stars'];

    /** @param array<string, array{label: string, for?: string[]}> $looks Every look there is, by name: see LayoutRenderer::styles() */
    public function __construct(BlockKinds $kinds, private readonly array $looks)
    {
        parent::__construct($kinds);
    }

    /**
     * The main set has the words, every field with a filter, and the order; a new field comes by itself, before the
     * order. The rest is there for whoever puts it in. Other sets have what somebody put there.
     */
    public function complete(Arrangement $form, array $paths): array
    {
        if (!$form->isMain()) {
            return $form->blocks;
        }

        $placed  = self::placed($form->blocks);
        $missing = array_values(array_diff(array_filter($paths, self::isUsual(...)), $placed, $form->unused));

        return array_diff($placed, ['sort']) === []
            ? [...array_map(self::question(...), array_diff($missing, ['sort'])), ...$form->blocks, ...array_map(self::question(...), array_intersect($missing, ['sort']))]
            : self::add($form->blocks, $missing, ['sort']);
    }

    /** What can be changed about a filter in one set. The conditions have an editor of their own. */
    public function questionSettings(Input $input, bool $isAlwaysAsked): Form
    {
        $kind  = $input->prop('kind', '');
        $parts = [
            Input::text('label')->label(Text::_('COM_JOOMCCK_QUESTION_LABEL'))->placeholder($input->labelText())->max(255)->inLanguages(),
            Input::toggle('bare')->label(Text::_('COM_JOOMCCK_FILTER_BARE'))->help(Text::_('COM_JOOMCCK_FILTER_BARE_DESC')),
            Input::textarea('help', 2)->label(Text::_('COM_JOOMCCK_QUESTION_HELP'))->max(2000)->inLanguages(),
        ];

        if ($kind === Filter::TEXT || $kind === '') {
            $parts[] = Input::text('placeholder')->label(Text::_('COM_JOOMCCK_QUESTION_PLACEHOLDER'))->help(Text::_('COM_JOOMCCK_QUESTION_PLACEHOLDER_DESC'))->max(255)->inLanguages();
        }

        $looks = array_map(
            static fn (array $look) => $look['label'],
            array_filter($this->looks, static fn (array $look) => $kind === '' || array_intersect([$kind, $input->path()], $look['for'] ?? [Filter::CHOICE]) !== [])
        );

        if (\count($looks) > 1) {
            $parts[] = Input::menu('look')->label(Text::_('COM_JOOMCCK_FILTER_LOOK'))->required()->options($looks)->default(self::usualLook($input) ?: array_key_first($looks));
        }

        if (($kind === Filter::CHOICE || $kind === '') && !$input->prop('single')) {
            $parts[] = Input::toggle('several')->label(Text::_('COM_JOOMCCK_FILTER_SEVERAL'));

            if ($input->prop('many') || $kind === '') {
                $parts[] = Input::menu('match')->label(Text::_('COM_JOOMCCK_FILTER_MATCH'))->required()->showWhen('several', 1)->options([
                    'any' => Text::_('COM_JOOMCCK_FILTER_MATCH_ANY'),
                    'all' => Text::_('COM_JOOMCCK_FILTER_MATCH_ALL'),
                ])->default($input->prop('match', 'any'));
            }
        }

        return new Form(...$parts);
    }

    protected function use(): string
    {
        return Arrangement::FILTERS;
    }

    protected function readChange(string $path, array $sent, array $paths, bool $isAlwaysAsked, array &$errors, array $inputs): array
    {
        $input = $inputs[$path] ?? Input::text($path);

        foreach (['several', 'bare'] as $name) {
            if (\is_scalar($sent[$name] ?? null)) {
                $sent[$name] = (string) (int) $sent[$name];
            }
        }

        $settings = new SettingsForm($this->questionSettings($input, false), [], Translations::KEY);
        $answers  = $this->change($settings, $sent);
        $others   = array_values(array_diff($paths, [$path]));

        foreach ($answers->errors() as $name => $texts) {
            $errors[$path . '.' . $name] = $texts;
        }

        // Only what is not as usual, so that a better usual look comes to everybody who chose none.
        $change = array_filter(
            array_map('strval', array_filter($answers->all(), 'is_scalar')),
            static fn (string $value, string $name) => $value !== '' && $value !== (string) $settings->value($name),
            ARRAY_FILTER_USE_BOTH
        );

        return array_filter([
            ...array_replace($change, array_map('intval', array_intersect_key($change, ['several' => 0, 'bare' => 0]))),
            Translations::KEY => $answers->get(Translations::KEY),
            'only' => $this->readRules($sent, $path, 'only', $others, $errors, static fn (array $rule) => self::readChoices($rule['options'] ?? null, $inputs[$path] ?? null)),
            'when' => $this->readCondition($sent['when'] ?? null, $others, $path, $errors),
        ]);
    }

    protected function refined(Input $input, array $change, callable $isAsked, callable $valueOf, callable $textOf): ?Input
    {
        $kind = $input->prop('kind', '');
        $look = (string) ($change['look'] ?? '');
        // A look that is gone, for example with its template, is no reason to lose the filter.
        $look = isset($this->looks[$look]) ? $look : self::usualLook($input);

        return parent::refined($input, $change, $isAsked, $valueOf, $textOf)
            ?->look($look)
            ->multiple($kind === Filter::CHOICE && !$input->prop('single') && (int) ($change['several'] ?? 0) === 1)
            ->with('match', $change['match'] ?? $input->prop('match', 'any'))
            ->with('bare', (int) ($change['bare'] ?? 0) === 1)
            ->with('chose_look', ($change['look'] ?? '') !== '');
    }

    private static function usualLook(Input $input): string
    {
        return self::LOOKS[$input->path()] ?? self::LOOKS[$input->prop('kind', '')] ?? '';
    }

    private static function isUsual(string $path): bool
    {
        return \in_array($path, ['search', 'sort'], true) || (str_starts_with($path, 'fields.') && !str_contains($path, ','));
    }
}

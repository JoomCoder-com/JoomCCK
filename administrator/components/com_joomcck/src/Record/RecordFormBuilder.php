<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Access\Policy;
use JoomCoder\Component\Joomcck\Administrator\Fields\FieldRegistry;
use JoomCoder\Component\Joomcck\Administrator\Form\Form;
use JoomCoder\Component\Joomcck\Administrator\Form\FormLayout;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Form\SpamCheck;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Arrangement;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use JoomCoder\Component\Joomcck\Administrator\Structure\TypeDefinition;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** Builds the form of a record, holding only what this person may fill in. */
final class RecordFormBuilder
{
    /** These are drawn by Joomla together with a page, so they can't come later. */
    private const DRAWN = ['editor', 'media', 'captcha', 'hidden'];

    public function __construct(
        private readonly StructureRepository $structure,
        private readonly FieldRegistry $registry,
        private readonly Policy $policy,
        private readonly CategoryChoice $categories,
        private readonly TagChoice $tags,
        private readonly FormLayout $layout,
        private readonly RecordFinder $finder
    ) {
    }

    /**
     * @param Arrangement $form       Which form of the type; see FormChoice
     * @param int            $categoryId The category a new record was started from
     */
    public function build(AppDefinition $app, TypeDefinition $type, Arrangement $form, ?Record $record, User $user, int $categoryId = 0): Form
    {
        $values = ['title' => $record->title ?? '', 'version' => (string) ($record->version ?? '')];
        $inputs = ['title' => $this->titleInput()];

        if (($categories = $this->categoryInput($app, $type, $record, $user, $categoryId)) !== null) {
            [$inputs['categories'], $values['categories']] = $categories;
        }

        foreach ($this->editableFields($type, $user, $record === null) as $field) {
            $inputs['fields.' . $field->name] = $this->fieldInput($field);
            $values['fields'][$field->name]   = $this->registry->get($field->fieldType)->toForm($record?->value($field->name) ?? [], $field);
        }

        if ($this->policy->can($user, Ability::TagRecord, $app, $type, $record)) {
            $inputs['tags'] = $this->tagInput($type);
            $values['tags'] = array_map(static fn (Tag $tag) => $tag->title, $record->tags ?? []);
        }

        if ($this->policy->can($user, Ability::ChangeState, $app)) {
            $inputs += $this->publishing($record, $user);
            $values += self::published($type, $record);
        }

        // A rule also counts when it is about an answer this person may not see. Only what comes of it gets to them.
        $hidden = $record === null ? [] : $this->finder->hiddenAnswers($record, $user);
        $stored = fn (string $path): mixed => $this->stored($path, $type, $record, $values, $hidden);
        $textOf = fn (string $path): array => [
            ($inputs[$path] ?? $this->inputOf($path, $type))?->textOf($stored($path)) ?? '',
            isset($hidden[substr($path, \strlen('fields.'))]) && str_starts_with($path, 'fields.'),
        ];
        $blocks = $this->layout->draw($form, $inputs, $stored, $record === null, $textOf);

        // The category a new record was started from counts, also in a form that does not ask for it.
        if ($record === null && !empty($values['categories']) && (new Form(...$blocks))->input('categories') === null) {
            $blocks[]             = Input::hidden('categories');
            $values['categories'] = ((array) $values['categories'])[0];
        }

        $blocks[] = Input::hidden('version');

        if ($record === null && $user->guest && SpamCheck::isOn()) {
            $blocks[] = Input::make('captcha', 'captcha')->label(Text::_('JGLOBAL_CAPTCHA'));
        }

        $made = (new Form(...$blocks))->fill($values);

        return $record === null ? $made->prefill() : $made;
    }

    /**
     * The questions this person can answer one by one, where people read the answer. The rules of the form can still
     * say no for one record.
     *
     * @param Arrangement $form The form this person changes records with
     *
     * @return array<string, Input> By path
     */
    public function single(TypeDefinition $type, Arrangement $form, User $user): array
    {
        if ($type->params->get('change_in', 'record') === 'none') {
            return [];
        }

        $inputs = ['title' => $this->titleInput()];

        foreach ($this->editableFields($type, $user, false) as $field) {
            $inputs['fields.' . $field->name] = $this->fieldInput($field);
        }

        $asked = array_flip(FormLayout::placed($this->layout->complete($form, array_keys($inputs))));

        return array_filter(
            array_intersect_key($inputs, $asked),
            static fn (Input $input, string $path) => !\in_array($input->is, self::DRAWN, true)
                && !\in_array($form->inputs[$path]['lock'] ?? false, [true, 'hidden'], true),
            ARRAY_FILTER_USE_BOTH
        );
    }

    /** The question about a field or the title, also when this person is not asked. */
    private function inputOf(string $path, TypeDefinition $type): ?Input
    {
        foreach ($this->structure->fieldsOf($type->id) as $field) {
            if ('fields.' . $field->name === $path) {
                return $this->registry->get($field->fieldType) !== null ? $this->fieldInput($field) : null;
            }
        }

        return $path === 'title' ? $this->titleInput() : null;
    }

    /**
     * All questions a type has, whoever may answer them: for the people who build its forms.
     *
     * @return array<string, Input> In the usual order
     */
    public function questions(?AppDefinition $app, TypeDefinition $type): array
    {
        $inputs = ['title' => $this->titleInput()];
        $tree   = $app !== null && (int) $type->params->get('category_access', 1) !== 0 ? $this->structure->categories($app->id) : null;

        if ($tree !== null && !$tree->isEmpty()) {
            $options = [];

            foreach ($tree->all() as $id => $category) {
                $options[] = ['value' => (string) $id, 'text' => $category->title, 'level' => $tree->level($id)];
            }

            $inputs['categories'] = $this->categoryChoice($type, $this->categories->most($type) !== 1)->options($options, true)->required($this->categories->isRequired($type));
        }

        foreach ($this->structure->fieldsOf($type->id) as $field) {
            if ($field->state === 1 && $this->registry->get($field->fieldType) !== null) {
                $inputs['fields.' . $field->name] = $this->fieldInput($field);
            }
        }

        if ((int) $type->params->get('tags_access', 0) !== 0) {
            $inputs['tags'] = $this->tagInput($type);
        }

        return $inputs + $this->publishing(null, null);
    }

    /** A new record in a form as it is being built. Every question is in it, whoever may answer it. */
    public function draft(Arrangement $form, ?AppDefinition $app, TypeDefinition $type): Form
    {
        $blocks = $this->layout->draw($form, $this->questions($app, $type), static fn () => null, true);

        return (new Form(...$blocks))->fill(self::published($type))->prefill();
    }

    /** @return array<string, string> The answers about publishing, for a new record those it starts with */
    public static function published(TypeDefinition $type, ?Record $record = null): array
    {
        return [
            'state'    => (string) ($record->state ?? 1),
            'featured' => (string) (int) ($record->featured ?? false),
            'access'   => (string) ($record->access ?? $type->params->get('default_access', 1)),
        ];
    }

    public function fieldInput(FieldDefinition $field): Input
    {
        return $this->registry->get($field->fieldType)->input($field)
            ->at('fields.' . $field->name)
            ->from($field->name, $field->fieldType)
            ->label($field->label)
            ->help($field->description)
            ->required($field->required);
    }

    /** @return FieldDefinition[] */
    public function editableFields(TypeDefinition $type, User $user, bool $isNew): array
    {
        return array_values(array_filter(
            $this->structure->fieldsOf($type->id),
            fn (FieldDefinition $field) => $this->registry->get($field->fieldType) !== null
                && $this->policy->canEditField($user, $field, $isNew)
        ));
    }

    private function titleInput(): Input
    {
        return Input::text('title')->label(Text::_('JGLOBAL_TITLE'))->required()->max(255);
    }

    private function tagInput(TypeDefinition $type): Input
    {
        $most = $this->tags->most($type);

        return Input::words('tags')->label(Text::_('COM_JOOMCCK_TAGS'))->with('most', $most)
            ->help($most > 0 ? Text::plural('COM_JOOMCCK_TAGS_MAX', $most) : '');
    }

    /**
     * @param User|null $user Whose view levels are offered, or null for all of them
     *
     * @return array<string, Input>
     */
    private function publishing(?Record $record, ?User $user): array
    {
        $states = ['1' => Text::_('JPUBLISHED'), '0' => Text::_('JUNPUBLISHED'), '2' => Text::_('JARCHIVED')]
            + ($record?->state === -2 ? ['-2' => Text::_('JTRASHED')] : []);
        // You can only give a view level you have yourself.
        $levels = array_filter(
            HTMLHelper::_('access.assetgroups'),
            fn (object $level) => $user === null || $this->policy->inLevel($user, (int) $level->value) || (int) $level->value === $record?->access
        );

        return [
            'state'    => Input::choice('state')->label(Text::_('JSTATUS'))->look('select')->required()->options($states),
            'access'   => Input::choice('access')->label(Text::_('JFIELD_ACCESS_LABEL'))->look('select')->required()
                ->options(array_column($levels, 'text', 'value')),
            'featured' => Input::yesNo('featured')->label(Text::_('JFEATURED'))->required(),
        ];
    }

    /**
     * The answer to a question this person is not asked, for conditions about it.
     *
     * @param array<string, mixed>    $values What the form starts with
     * @param array<string, string[]> $hidden The answers of fields this person may not see, by their name
     */
    private function stored(string $path, TypeDefinition $type, ?Record $record, array $values, array $hidden): mixed
    {
        if (!str_starts_with($path, 'fields.')) {
            return $values[$path] ?? match ($path) {
                'categories' => array_map('strval', $record->categoryIds ?? []),
                'tags'       => array_map(static fn (Tag $tag) => $tag->title, $record->tags ?? []),
                'state', 'access' => (string) ($record->$path ?? ''),
                'featured'   => (string) (int) ($record->featured ?? false),
                default      => null,
            };
        }

        foreach ($this->structure->fieldsOf($type->id) as $field) {
            if ('fields.' . $field->name === $path) {
                return $this->registry->get($field->fieldType)?->toForm($hidden[$field->name] ?? $record?->value($field->name) ?? [], $field);
            }
        }

        return null;
    }

    /** @return array{Input, string|string[]}|null The input, and what is chosen at the start */
    private function categoryInput(AppDefinition $app, TypeDefinition $type, ?Record $record, User $user, int $categoryId): ?array
    {
        $open   = $this->categories->open($app, $type, $user);
        $chosen = $record->categoryIds ?? array_values(array_intersect([$categoryId], array_keys($open)));

        if (!$this->categories->isAsked($app, $type, $user)) {
            return $record === null && $open !== [] ? [Input::hidden('categories'), (string) ($chosen[0] ?? '')] : null;
        }

        $tree    = $this->policy->viewableCategories($user, $app);
        $most    = $this->categories->most($type);
        $many    = $most !== 1 || \count($chosen) > 1;
        $showAll = (int) $type->params->get('categories_closed', 0) === 1;
        $choices = [];

        // A closed category that has open ones below it is shown too: without it nobody knows where they belong.
        foreach (array_keys($open + array_fill_keys($chosen, true)) as $id) {
            foreach ($tree->trail($id) as $category) {
                $choices[$category->id] = isset($open[$category->id]) || \in_array($category->id, $chosen, true);
            }
        }

        if ($choices === [] && !$showAll) {
            return null;
        }

        $options = [];

        foreach ($tree->all() as $id => $category) {
            if (isset($choices[$id]) || $showAll) {
                $options[] = ['value' => (string) $id, 'text' => $category->title, 'level' => $tree->level($id), 'closed' => !($choices[$id] ?? false)];
            }
        }

        $input = $this->categoryChoice($type, $many)
            ->required($open !== [] && $this->categories->isRequired($type))
            // CategoryChoice knows which of them this person can take.
            ->options($options, true);

        return [$input, $many ? array_map('strval', $chosen) : (string) ($chosen[0] ?? '')];
    }

    private function categoryChoice(TypeDefinition $type, bool $many): Input
    {
        $most = $this->categories->most($type);

        return Input::choice('categories')
            ->label(Text::_($many ? 'COM_JOOMCCK_CATEGORIES' : 'JCATEGORY'))
            ->help($many && $most > 0 ? Text::plural('COM_JOOMCCK_CATEGORIES_MAX', $most) : '')
            ->look($many ? 'search' : 'select')
            ->multiple($many)
            ->with('most', $most);
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Api;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldRegistry;
use JoomCoder\Component\Joomcck\Administrator\Form\BlockKind;
use JoomCoder\Component\Joomcck\Administrator\Form\BlockKinds;
use JoomCoder\Component\Joomcck\Administrator\Form\Form;
use JoomCoder\Component\Joomcck\Administrator\Form\FormLayout;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Form\InvalidLayout;
use JoomCoder\Component\Joomcck\Administrator\Form\SettingsForm;
use JoomCoder\Component\Joomcck\Administrator\Layout\ScriptOverrides;
use JoomCoder\Component\Joomcck\Administrator\Record\RecordFormBuilder;
use JoomCoder\Component\Joomcck\Administrator\Settings\FormSettings;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\FormDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Names;
use JoomCoder\Component\Joomcck\Administrator\Structure\TypeDefinition;
use Joomla\CMS\Helper\UserGroupsHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** The forms of a content type, for the form builder. */
final class FormActions extends Actions
{
    /** Without an answer to these no record can be saved, or people could not find it again. */
    private const ALWAYS = ['title'];

    /** Everything the builder needs to change a form. */
    public function get(array $input, User $user): array
    {
        [$type, $form]  = $this->subject($input);
        $apps           = array_values(array_filter(array_map($this->structure()->app(...), $this->structure()->appsWith($type->id))));
        $inputs         = $this->container->get(RecordFormBuilder::class)->questions($apps[0] ?? null, $type);
        $layout         = $this->container->get(FormLayout::class);
        $blocks         = $layout->complete($form, $this->paths($type, $inputs));

        return [
            'type'      => ['id' => $type->id, 'title' => $type->title],
            'title'     => $form->isMain() ? Text::_('COM_JOOMCCK_FORM_MAIN') : $form->title,
            'alias'     => $form->alias,
            'isMain'    => $form->isMain(),
            'isChanged' => $form->id > 0,
            'version'   => self::version($form),
            'settings'  => $this->settings($form),
            'layout'    => ['blocks' => $blocks, 'inputs' => (object) $form->inputs],
            'words'     => (object) FormLayout::wordsIn([$blocks, $form->inputs]),
            'questions' => $this->describe($type, $inputs, $layout),
            'kinds'     => array_values(array_map(static fn (BlockKind $kind) => [
                'name'  => $kind->name,
                'title' => $kind->title,
                'icon'  => $kind->icon,
                'holds' => $kind->holds,
                'form'  => $kind->settings === [] ? null : $kind->form(),
            ], $this->container->get(BlockKinds::class)->all())),
            'apps'      => array_map(static fn (AppDefinition $app) => ['id' => $app->id, 'title' => $app->title, 'alias' => $app->alias], $apps),
        ];
    }

    /** The form as the website will show it, before it is saved. Every question is in it, whoever may answer it. */
    public function draw(array $input, User $user): array
    {
        [$type, $form] = $this->subject($input);
        $appId         = (int) ($input['appId'] ?? 0);
        $app           = $appId > 0 && \in_array($type->id, $this->structure()->app($appId)?->typeIds ?? [], true) ? $this->structure()->app($appId) : null;
        $inputs        = $this->container->get(RecordFormBuilder::class)->questions($app, $type);
        $layout        = $this->container->get(FormLayout::class);
        $sent          = (array) ($input['layout'] ?? []);
        $read          = $this->read($sent, $type, $inputs, true);
        $draft         = $form->arranged($read['blocks'], $read['inputs'], $read['unused']);
        $drawn         = (new Form(...$layout->draw($draft, $inputs, static fn () => null, true)))->fill(RecordFormBuilder::published($type))->prefill();
        $scripts       = $this->container->get(ScriptOverrides::class);

        return [
            'form'    => $drawn,
            'parts'   => (object) $scripts->parts($app),
            'scripts' => (object) $this->scripts($scripts, $app, $type, $drawn),
        ];
    }

    public function add(array $input, User $user): array
    {
        $type  = $this->type($input);
        $title = trim((string) (\is_string($input['title'] ?? null) ? $input['title'] : ''));

        if ($title === '') {
            throw ApiError::inForm(422, ['title' => [Text::sprintf('COM_JOOMCCK_ERROR_REQUIRED', Text::_('JGLOBAL_TITLE'))]]);
        }

        $from   = $this->structure()->form($type->id, \is_string($input['from'] ?? null) ? $input['from'] : '');
        $inputs = $this->container->get(RecordFormBuilder::class)->questions($this->anyApp($type), $type);
        $blocks = $from !== null
            ? $this->container->get(FormLayout::class)->complete($from, $this->paths($type, $inputs))
            : [['is' => 'box', 'blocks' => [['is' => 'input', 'path' => 'title']]]];
        $form   = new FormDefinition(0, $type->id, $title, '', 1, $blocks, $from->inputs ?? [], [], new Registry());
        $data   = $this->checked($this->settings($form), ['title' => $title, 'state' => '1', 'params' => ['by_link' => '1']], $user, true);

        return $this->write($form, $type, $data, ['blocks' => $blocks, 'inputs' => $form->inputs, 'unused' => []], $user);
    }

    public function save(array $input, User $user): array
    {
        [$type, $form] = $this->subject($input);
        $seen          = $input['version'] ?? null;

        // Somebody who had it open before the last change would undo that without seeing it.
        if ($seen !== null && $seen !== self::version($form)) {
            throw new ApiError(409, Text::_('COM_JOOMCCK_ERROR_FORM_CHANGED'));
        }

        $data   = $this->checked($this->settings($form), (array) ($input['values'] ?? []), $user, $form->id === 0);
        $inputs = $this->container->get(RecordFormBuilder::class)->questions($this->anyApp($type), $type);
        $layout = \is_array($input['layout'] ?? null)
            ? $this->read($input['layout'], $type, $inputs)
            : ['blocks' => $form->blocks, 'inputs' => $form->inputs, 'unused' => $form->unused];

        return $this->write($form, $type, $data, $layout, $user);
    }

    /** The order in which they are tried; the main form comes last by itself. */
    public function order(array $input, User $user): array
    {
        $type  = $this->type($input);
        $ids   = array_map('intval', array_filter((array) ($input['ids'] ?? []), 'is_scalar'));
        $known = array_filter(array_column($this->structure()->formsOf($type->id), 'id'));

        foreach (array_values(array_unique(array_intersect($ids, $known))) as $ordering => $id) {
            $row = (object) ['id' => $id, 'ordering' => $ordering + 1];
            $this->db->updateObject('#__joomcck_forms', $row, 'id');
        }

        $this->structure()->reset();

        return ['ok' => true];
    }

    /** Takes a form away. Of the main form, only what was changed. */
    public function delete(array $input, User $user): array
    {
        [$type, $form] = $this->subject($input);

        if ($form->id > 0) {
            $id    = $form->id;
            $query = $this->db->createQuery()
                ->delete($this->db->quoteName('#__joomcck_forms'))
                ->where($this->db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER);
            $this->db->setQuery($query)->execute();
            $this->structure()->reset();
        }

        return ['ok' => true];
    }

    /** @return array[] The forms of a type for its list, the main form first */
    public function rows(int $typeId): array
    {
        return array_map(static fn (FormDefinition $form) => [
            'id'     => $form->id,
            'alias'  => $form->alias,
            'title'  => $form->isMain() ? Text::_('COM_JOOMCCK_FORM_MAIN') : $form->title,
            'isMain' => $form->isMain(),
            'state'  => $form->state,
            'uses'   => (string) $form->params->get('uses', ''),
            'byLink' => (int) $form->params->get('by_link', 0) === 1,
        ], $this->structure()->formsOf($typeId));
    }

    /**
     * The form of a file, made by export().
     *
     * @return string|null A user group this site does not have. The form stays unpublished then, until someone looks at it.
     */
    public function import(int $typeId, array $form, User $user): ?string
    {
        $type   = $this->structure()->type($typeId);
        $ids    = array_flip(array_map(static fn (object $group) => (string) $group->title, UserGroupsHelper::getInstance()->getAll()));
        $named  = array_filter((array) ($form['params']['groups'] ?? []), 'is_string');
        $strange = array_values(array_diff($named, array_keys($ids)))[0] ?? null;

        $form['params'] = [
            'groups' => array_values(array_map('strval', array_intersect_key($ids, array_flip($named)))),
            'apps'   => [],
        ] + (\is_array($form['params'] ?? null) ? $form['params'] : []);
        $form['state'] = (string) ($strange === null ? (int) ($form['state'] ?? 1) : 0);

        $inputs = $this->container->get(RecordFormBuilder::class)->questions(null, $type);
        $layout = $this->read((array) ($form['layout'] ?? []), $type, $inputs);
        $blank  = ($form['alias'] ?? '') === FormDefinition::MAIN
            ? FormDefinition::main($type->id)
            : new FormDefinition(0, $type->id, '', '', 1, [], [], [], new Registry());

        $this->write($blank, $type, $this->checked($this->settings($blank), array_diff_key($form, ['layout' => 0]), $user, true), $layout, $user);

        return $strange;
    }

    private function write(FormDefinition $form, TypeDefinition $type, array $data, array $layout, User $user): array
    {
        $row            = $this->row('Form', $form->id);
        $data          += ['title' => '', 'alias' => ''];
        $data['alias']  = $form->isMain() ? FormDefinition::MAIN : $this->freeAlias($type->id, $data['alias'] ?: $form->alias, $data['title'], $form->id);
        $data['layout'] = json_encode($layout, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $data['type_id'] = $type->id;

        if ($form->id === 0) {
            $data['ordering'] = \count($this->structure()->formsOf($type->id));
        }

        $this->store($row, $data, $user);

        return ['alias' => $data['alias'], 'version' => self::version($this->structure()->form($type->id, $data['alias']))];
    }

    /** Another one after every change. */
    private static function version(FormDefinition $form): string
    {
        return md5(json_encode([$form->title, $form->alias, $form->state, $form->blocks, $form->inputs, $form->unused, $form->params]));
    }

    /** After a question got another path: every form asks it where it did. */
    public function rename(int $typeId, string $from, string $to): void
    {
        foreach ($this->structure()->formsOf($typeId) as $form) {
            if ($form->id > 0) {
                $layout = FormLayout::renamed(['blocks' => $form->blocks, 'inputs' => $form->inputs, 'unused' => $form->unused], $from, $to);
                $row    = (object) ['id' => $form->id, 'layout' => json_encode($layout, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)];
                $this->db->updateObject('#__joomcck_forms', $row, 'id');
            }
        }

        $this->structure()->reset();
    }

    /**
     * The forms of a type for a file, without those that are only for other Apps. The groups are named, since their
     * numbers differ from site to site; rules about categories and view levels, and pictures that only this site has,
     * stay here.
     *
     * @return array[]
     */
    public function export(TypeDefinition $type, int $appId): array
    {
        $groups  = array_map(static fn (object $group) => $group->title, UserGroupsHelper::getInstance()->getAll());
        $portable = static function (array $blocks) use (&$portable): array {
            $kept = array_filter($blocks, static fn (array $block) => $block['is'] !== 'picture' || preg_match('~^https?://~i', $block['props']['picture']['imagefile'] ?? '') === 1);

            return array_values(array_map(static fn (array $block) => isset($block['blocks']) ? ['blocks' => $portable($block['blocks'])] + $block : $block, $kept));
        };
        $forms = array_filter($this->structure()->formsOf($type->id), static function (FormDefinition $form) use ($appId): bool {
            $apps = (array) $form->params->get('apps', []);

            return $form->id > 0 && ($apps === [] || \in_array($appId, array_map('intval', $apps), true));
        });

        return array_values(array_map(static fn (FormDefinition $form) => [
            'alias'  => $form->alias,
            'title'  => $form->title,
            'state'  => $form->state,
            'params' => [
                'apps'   => [],
                'groups' => array_values(array_intersect_key($groups, array_flip(array_map('intval', (array) $form->params->get('groups', []))))),
            ] + $form->params->toArray(),
            'layout' => FormLayout::withoutRulesAbout(['blocks' => $portable($form->blocks), 'inputs' => $form->inputs, 'unused' => $form->unused], ['categories', 'access']),
        ], $forms));
    }

    /** @return array{TypeDefinition, FormDefinition} */
    private function subject(array $input): array
    {
        $type  = $this->type($input);
        $alias = \is_string($input['alias'] ?? null) ? $input['alias'] : FormDefinition::MAIN;

        return [$type, $this->structure()->form($type->id, $alias) ?? throw new ApiError(404, Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'))];
    }

    private function type(array $input): TypeDefinition
    {
        return $this->structure()->type((int) ($input['typeId'] ?? 0)) ?? throw new ApiError(404, Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'));
    }

    private function anyApp(TypeDefinition $type): ?AppDefinition
    {
        $ids = $this->structure()->appsWith($type->id);

        return $ids === [] ? null : $this->structure()->app($ids[0]);
    }

    private function settings(FormDefinition $form): SettingsForm
    {
        return new SettingsForm(
            $this->container->get(FormSettings::class)->form($form),
            $form->id > 0 ? ['title' => $form->title, 'alias' => $form->alias, 'state' => $form->state, 'params' => $form->params->toArray()] : []
        );
    }

    private function read(array $sent, TypeDefinition $type, array $inputs, bool $withKeys = false): array
    {
        try {
            return $this->container->get(FormLayout::class)->read($sent, $this->paths($type, $inputs), self::ALWAYS, $withKeys, $inputs);
        } catch (InvalidLayout $error) {
            throw ApiError::inForm(422, $error->errors);
        }
    }

    /**
     * What a form of this type can ask. Also what nobody sees now, such as a field that is unpublished or tags that are
     * off: its place is kept for when it comes back.
     *
     * @param array<string, Input> $inputs
     *
     * @return string[]
     */
    private function paths(TypeDefinition $type, array $inputs): array
    {
        $fields = array_map(static fn (object $field) => 'fields.' . $field->name, $this->structure()->fieldsOf($type->id));

        return array_values(array_filter(
            ['title', 'categories', ...$fields, 'tags', ...FormLayout::PUBLISHING],
            static fn (string $path) => isset($inputs[$path]) || str_contains($path, '.') || \in_array($path, ['categories', 'tags'], true)
        ));
    }

    /**
     * @param array<string, Input> $inputs
     *
     * @return array[] What the builder shows of each question
     */
    private function describe(TypeDefinition $type, array $inputs, FormLayout $layout): array
    {
        $registry = $this->container->get(FieldRegistry::class);
        $fields   = [];

        foreach ($this->structure()->fieldsOf($type->id) as $field) {
            $fields['fields.' . $field->name] = $field;
        }

        $icons  = ['title' => 'heading', 'categories' => 'folder-tree', 'tags' => 'tags', 'state' => 'toggle-on', 'access' => 'lock', 'featured' => 'star'];
        $titles = ['categories' => Text::_('COM_JOOMCCK_CATEGORIES'), 'tags' => Text::_('COM_JOOMCCK_TAGS')];

        return array_map(static function (string $path) use ($inputs, $fields, $registry, $layout, $icons, $titles): array {
            $input = $inputs[$path] ?? null;
            $field = $fields[$path] ?? null;
            $kind  = $field ? $registry->get($field->fieldType) : null;

            return [
                'path'       => $path,
                'label'      => $input?->labelText() ?? ($field ? Text::_($field->label) : $titles[$path]),
                'kind'       => $kind?->title() ?? ($field->fieldType ?? ''),
                'icon'       => $icons[$path] ?? $kind?->icon() ?? 'triangle-exclamation',
                'isOn'       => $input !== null,
                'isRequired' => $input?->isAlwaysRequired() ?? false,
                'isAlways'   => \in_array($path, self::ALWAYS, true),
                'answers'    => match (true) {
                    $input === null                                                 => 'any',
                    $input->choices() !== null                                      => 'choice',
                    $input->is === 'number'                                         => 'number',
                    \in_array($input->is, ['text', 'email', 'textarea', 'words'], true) => 'text',
                    default                                                         => 'any',
                },
                'choices'    => $input?->choices() ?? [],
                'isMultiple' => $input?->isMultiple() ?? false,
                'fillsWith'  => $input?->fillsWith() ?? '',
                'hasText'    => $input?->hasText() ?? false,
                'form'       => $layout->questionSettings($input ?? Input::text($path), \in_array($path, self::ALWAYS, true)),
            ];
        }, $this->paths($type, $inputs));
    }

    /** @return array<string, string> Path of an input => the own script that draws it */
    private function scripts(ScriptOverrides $scripts, ?AppDefinition $app, TypeDefinition $type, Form $form): array
    {
        $kinds = [];

        foreach ($this->structure()->fieldsOf($type->id) as $field) {
            $kinds['fields.' . $field->name] = [$field->name, $field->fieldType];
        }

        return array_filter(array_map(
            static fn (Input $input) => $scripts->input($app, $input->is, ...($kinds[$input->path()] ?? [])) ?: ScriptOverrides::module($input),
            $form->inputs
        ), 'strlen');
    }

    private function freeAlias(int $typeId, string $wanted, string $title, int $id): string
    {
        // The main form is there, and keeps its name, also while nobody has changed it.
        $taken = array_column(array_filter($this->structure()->formsOf($typeId), static fn (FormDefinition $form) => $form->isMain() || $form->id !== $id), 'alias');

        return Names::alias(mb_substr($wanted, 0, 60), mb_substr($title, 0, 60), static fn (string $alias) => \in_array($alias, $taken, true));
    }
}

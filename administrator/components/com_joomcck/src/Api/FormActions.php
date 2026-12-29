<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Api;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldRegistry;
use JoomCoder\Component\Joomcck\Administrator\Form\Filling;
use JoomCoder\Component\Joomcck\Administrator\Form\Form;
use JoomCoder\Component\Joomcck\Administrator\Form\FormLayout;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Form\SettingsForm;
use JoomCoder\Component\Joomcck\Administrator\Layout\ScriptOverrides;
use JoomCoder\Component\Joomcck\Administrator\Record\AfterSaving;
use JoomCoder\Component\Joomcck\Administrator\Record\RecordFormBuilder;
use JoomCoder\Component\Joomcck\Administrator\Settings\FormSettings;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Arrangement;
use JoomCoder\Component\Joomcck\Administrator\Structure\TypeDefinition;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** The forms of a content type, for the builder. */
final class FormActions extends ArrangementActions
{
    /** People could not find a record without a title again. */
    protected const ALWAYS = ['title'];

    /** Everything the builder needs to change a form. */
    public function get(array $input, User $user): array
    {
        $form   = $this->one($input);
        $type   = $this->structure()->type($form->subjectId);
        $inputs = $this->questions($type->id);

        return [
            'subject' => ['id' => $type->id, 'title' => $type->title],
            'apps'    => array_map(static fn (AppDefinition $app) => ['id' => $app->id, 'title' => $app->title, 'alias' => $app->alias], $this->apps($type->id)),
        ] + $this->builder($form, $this->describe($type, $inputs), $inputs);
    }

    /** The form as the website will show it, before it is saved. Every question is in it, whoever may answer it. */
    public function draw(array $input, User $user): array
    {
        $form    = $this->one($input);
        $type    = $this->structure()->type($form->subjectId);
        $appId   = (int) ($input['appId'] ?? 0);
        $app     = $appId > 0 && \in_array($type->id, $this->structure()->app($appId)?->typeIds ?? [], true) ? $this->structure()->app($appId) : null;
        $inputs  = $this->container->get(RecordFormBuilder::class)->questions($app, $type);
        $read    = $this->read($type->id, (array) ($input['layout'] ?? []), true);
        $draft   = $form->arranged($read['blocks'], $read['inputs'], $read['unused']);
        $drawn   = (new Form(...$this->layout($type->id)->draw($draft, $inputs, static fn () => null, true)))->fill(RecordFormBuilder::published($type))->prefill();
        $scripts = $this->container->get(ScriptOverrides::class);

        return [
            'form'    => $drawn,
            'parts'   => (object) $scripts->parts($app),
            'scripts' => (object) $this->scripts($scripts, $app, $type, $drawn),
        ];
    }

    /** After a question got another path: every form asks it where it did. */
    public function rename(int $typeId, string $from, string $to): void
    {
        foreach ($this->structure()->formsOf($typeId) as $form) {
            if ($form->id > 0) {
                $texts = array_map(
                    static fn (mixed $text) => Filling::renamed((string) $text, $from, $to),
                    array_intersect_key($form->params->toArray(), array_flip(AfterSaving::TEXTS))
                );
                $this->rewrite($form, FormLayout::renamed(self::stored($form), $from, $to), $texts);
            }
        }

        $this->structure()->reset();
    }

    /** @return array[] The forms of a type for a file, without those that are only for other Apps */
    public function export(int $typeId, int $appId): array
    {
        $forms = array_filter($this->structure()->formsOf($typeId), static function (Arrangement $form) use ($appId): bool {
            $apps = (array) $form->params->get('apps', []);

            return $form->id > 0 && ($apps === [] || \in_array($appId, array_map('intval', $apps), true));
        });

        return array_values(array_map(fn (Arrangement $form) => $this->portable($form, ['categories', 'access']), $forms));
    }

    protected function kind(): string
    {
        return Arrangement::FORM;
    }

    protected function subjectId(array $input): int
    {
        return $this->structure()->type((int) ($input['typeId'] ?? 0))?->id ?? throw new ApiError(404, Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'));
    }

    protected function questions(int $subjectId): array
    {
        return $this->container->get(RecordFormBuilder::class)->questions($this->apps($subjectId)[0] ?? null, $this->structure()->type($subjectId));
    }

    protected function paths(int $subjectId, array $inputs, array $blocks): array
    {
        $fields = array_map(static fn (object $field) => 'fields.' . $field->name, $this->structure()->fieldsOf($subjectId));

        return array_values(array_filter(
            ['title', 'categories', ...$fields, 'tags', ...FormLayout::PUBLISHING],
            static fn (string $path) => isset($inputs[$path]) || str_contains($path, '.') || \in_array($path, ['categories', 'tags'], true)
        ));
    }

    protected function layout(int $subjectId): FormLayout
    {
        return $this->container->get(FormLayout::class);
    }

    protected function settings(Arrangement $one): SettingsForm
    {
        return new SettingsForm($this->container->get(FormSettings::class)->form($one), self::values($one));
    }

    protected function start(): array
    {
        return [
            'blocks' => [['is' => 'box', 'blocks' => [['is' => 'input', 'path' => 'title']]]],
            // Nobody gets it before somebody says who.
            'values' => ['params' => ['by_link' => '1']],
        ];
    }

    protected function mainTitle(): string
    {
        return Text::_('COM_JOOMCCK_FORM_MAIN');
    }

    protected function about(Arrangement $one): array
    {
        return ['uses' => (string) $one->params->get('uses', ''), 'byLink' => (int) $one->params->get('by_link', 0) === 1];
    }

    /** The numbers of Apps mean nothing on another site, and its people are others. */
    protected function ownParams(array $params): array
    {
        return ['apps' => [], 'mail_to' => []] + $params;
    }

    /** @return AppDefinition[] */
    private function apps(int $typeId): array
    {
        return array_values(array_filter(array_map($this->structure()->app(...), $this->structure()->appsWith($typeId))));
    }

    /**
     * @param array<string, Input> $inputs
     *
     * @return array[] What the builder shows of each question
     */
    private function describe(TypeDefinition $type, array $inputs): array
    {
        $registry = $this->container->get(FieldRegistry::class);
        $fields   = [];

        foreach ($this->structure()->fieldsOf($type->id) as $field) {
            $fields['fields.' . $field->name] = $field;
        }

        $icons  = ['title' => 'heading', 'categories' => 'folder-tree', 'tags' => 'tags', 'state' => 'toggle-on', 'access' => 'lock', 'featured' => 'star'];
        $titles = ['categories' => Text::_('COM_JOOMCCK_CATEGORIES'), 'tags' => Text::_('COM_JOOMCCK_TAGS')];

        $layout = $this->layout($type->id);

        return array_map(function (string $path) use ($inputs, $fields, $registry, $icons, $titles, $layout): array {
            $field = $fields[$path] ?? null;
            $kind  = $field ? $registry->get($field->fieldType) : null;

            return $this->question(
                $layout,
                $path,
                $inputs[$path] ?? null,
                $field ? Text::_($field->label) : $titles[$path] ?? '',
                $kind?->title() ?? $field->fieldType ?? '',
                $icons[$path] ?? $kind?->icon() ?? 'triangle-exclamation'
            );
        }, $this->paths($type->id, $inputs, []));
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
}

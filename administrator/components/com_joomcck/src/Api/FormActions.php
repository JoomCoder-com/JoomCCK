<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Api;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldRegistry;
use JoomCoder\Component\Joomcck\Administrator\Form\Filling;
use JoomCoder\Component\Joomcck\Administrator\Form\FormLayout;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Form\SettingsForm;
use JoomCoder\Component\Joomcck\Administrator\Record\AfterSaving;
use JoomCoder\Component\Joomcck\Administrator\Record\RecordFormBuilder;
use JoomCoder\Component\Joomcck\Administrator\Settings\FormSettings;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Arrangement;
use JoomCoder\Component\Joomcck\Administrator\Structure\Translations;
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

    /** After a question got another path: every form asks it where it did. */
    public function rename(int $typeId, string $from, string $to): void
    {
        foreach ($this->structure()->formsOf($typeId) as $form) {
            if ($form->id > 0) {
                $texts = array_intersect_key($form->params->toArray(), array_flip([...AfterSaving::TEXTS, Translations::KEY]));
                array_walk_recursive($texts, static function (mixed &$text) use ($from, $to): void {
                    $text = Filling::renamed((string) $text, $from, $to);
                });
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

        return array_values(array_map(fn (Arrangement $form) => $this->portable($form, ['categories', 'access', 'created_by']), $forms));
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
            ['title', 'categories', ...$fields, 'tags', ...FormLayout::PUBLISHING, ...FormLayout::ON_WISH],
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

        $icons  = [
            'title'        => 'heading', 'categories' => 'folder-tree', 'tags' => 'tags', 'state' => 'toggle-on', 'access' => 'lock', 'featured' => 'star',
            'publish_up'   => 'calendar', 'publish_down' => 'calendar-xmark', 'language' => 'globe', 'featured_down' => 'calendar-xmark',
            'created_by'   => 'user', 'alias' => 'link', 'metadesc' => 'file-lines', 'keywords' => 'key', 'robots' => 'magnifying-glass',
        ];
        $titles = ['categories' => Text::_('COM_JOOMCCK_CATEGORIES'), 'tags' => Text::_('COM_JOOMCCK_TAGS')];

        $layout = $this->layout($type->id);

        return array_map(function (string $path) use ($inputs, $fields, $registry, $icons, $titles, $layout): array {
            $field = $fields[$path] ?? null;
            $kind  = $field ? $registry->get($field->fieldType) : null;

            return $this->question(
                $layout,
                $path,
                $inputs[$path] ?? null,
                $field ? $field->label : $titles[$path] ?? '',
                $kind?->title() ?? $field->fieldType ?? '',
                $icons[$path] ?? $kind?->icon() ?? 'triangle-exclamation'
            );
        }, $this->paths($type->id, $inputs, []));
    }
}

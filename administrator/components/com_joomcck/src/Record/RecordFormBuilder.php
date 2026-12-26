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
use JoomCoder\Component\Joomcck\Administrator\Fields\FileField;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use JoomCoder\Component\Joomcck\Administrator\Structure\TypeDefinition;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormFactoryInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** Builds the Joomla form of a record, holding only what this person may fill in. */
final class RecordFormBuilder
{
    public function __construct(
        private readonly FormFactoryInterface $forms,
        private readonly StructureRepository $structure,
        private readonly FieldRegistry $registry,
        private readonly Policy $policy,
        private readonly CategoryChoice $categories,
        private readonly TagChoice $tags
    ) {
    }

    /** @param int $categoryId The category a new record was started from */
    public function build(AppDefinition $app, TypeDefinition $type, ?Record $record, User $user, int $categoryId = 0): Form
    {
        $form = $this->forms->createForm('com_joomcck.record', ['control' => 'jform']);
        $form->loadFile(JPATH_ADMINISTRATOR . '/components/com_joomcck/forms/record.xml');

        if (!$this->policy->can($user, Ability::ChangeState, $app)) {
            foreach (['state', 'featured', 'access'] as $name) {
                $form->removeField($name);
            }
        }

        if ($record === null && $user->guest) {
            $form->load('<form><fieldset name="captcha"><field name="captcha" type="captcha" label="JGLOBAL_CAPTCHA"'
                . ' validate="captcha" namespace="com_joomcck" /></fieldset></form>');
        }

        $data = ['access' => (int) $type->params->get('default_access', 1), 'fields' => []];

        if ($record !== null) {
            $data = [
                'title'    => $record->title,
                'state'    => $record->state,
                'featured' => (int) $record->featured,
                'access'   => $record->access,
                'version'  => $record->version,
                'fields'   => [],
            ];
        }

        $data['categories'] = $this->addCategories($form, $app, $type, $record, $user, $categoryId);

        if ($this->policy->can($user, Ability::TagRecord, $app, $type, $record)) {
            $data['tags'] = array_map(static fn (Tag $tag) => $tag->title, $record->tags ?? []);
            $this->addTags($form, $app, $type, $record);
        }

        $xml  = new \SimpleXMLElement('<form><fields name="fields"><fieldset name="content" addfieldprefix="JoomCoder\Component\Joomcck\Site\Field"/></fields></form>');
        $node = $xml->fields->fieldset;

        foreach ($this->editableFields($type, $user, $record === null) as $field) {
            $plugin = $this->registry->get($field->fieldType);
            $this->addNode($node->addChild('field'), $plugin->input($field) + [
                'name'        => $field->name,
                'label'       => $field->label,
                'description' => $field->description,
            ] + ($field->required ? ['required' => 'true'] : []) + ($plugin instanceof FileField ? [
                // Its uploads go to the server before the form does, so it has to know where they belong.
                'app_id'    => (string) $app->id,
                'type_id'   => (string) $type->id,
                'field_id'  => (string) $field->id,
                'record_id' => (string) ($record->id ?? 0),
            ] : []), $plugin->options($field));

            if ($record !== null) {
                $data['fields'][$field->name] = $plugin->toForm($record->value($field->name), $field);
            }
        }

        $form->load($xml);
        $form->bind($data);

        return $form;
    }

    /** @return int|string|int[] What is chosen at the start: '' for nothing */
    private function addCategories(Form $form, AppDefinition $app, TypeDefinition $type, ?Record $record, User $user, int $categoryId): int|string|array
    {
        $open   = $this->categories->open($app, $type, $user);
        $chosen = $record->categoryIds ?? array_values(array_intersect([$categoryId], array_keys($open)));

        if (!$this->categories->isAsked($app, $type, $user)) {
            if ($record === null && $open !== []) {
                $form->load('<form><fieldset name="categories"><field name="categories" type="hidden" filter="integer" /></fieldset></form>');
            }

            return $chosen[0] ?? '';
        }

        $tree     = $this->policy->viewableCategories($user, $app);
        $most     = $this->categories->most($type);
        $many     = $most !== 1 || \count($chosen) > 1;
        $required = $open !== [] && $this->categories->isRequired($type);
        $showAll  = (int) $type->params->get('categories_closed', 0) === 1;
        $choices  = [];

        // A closed category that has open ones below it is shown too: without it nobody knows where they belong.
        foreach (array_keys($open + array_fill_keys($chosen, true)) as $id) {
            foreach ($tree->trail($id) as $category) {
                $choices[$category->id] = isset($open[$category->id]) || \in_array($category->id, $chosen, true);
            }
        }

        if ($choices === [] && !$showAll) {
            return [];
        }

        $xml  = new \SimpleXMLElement('<form><fieldset name="categories"/></form>');
        $node = $xml->fieldset->addChild('field');
        $this->addNode($node, [
            'name'        => 'categories',
            'type'        => 'list',
            'label'       => $many ? 'COM_JOOMCCK_CATEGORIES' : 'JCATEGORY',
            'description' => $many && $most > 0 ? Text::plural('COM_JOOMCCK_CATEGORIES_MAX', $most) : '',
            'layout'      => 'joomla.form.field.list-fancy-select',
        ] + ($many ? ['multiple' => 'true'] : []) + ($required ? ['required' => 'true'] : []), $many ? [] : ['' => Text::_('JOPTION_SELECT_CATEGORY')]);

        foreach ($tree->all() as $id => $category) {
            if (isset($choices[$id]) || $showAll) {
                $option    = $node->addChild('option');
                $option[0] = str_repeat('- ', $tree->level($id)) . $category->title;
                $option->addAttribute('value', (string) $id);

                if (!($choices[$id] ?? false)) {
                    $option->addAttribute('disabled', 'true');
                }
            }
        }

        $form->load($xml);

        return $many ? $chosen : ($chosen[0] ?? '');
    }

    private function addTags(Form $form, AppDefinition $app, TypeDefinition $type, ?Record $record): void
    {
        $xml  = new \SimpleXMLElement('<form><fieldset name="tags" addfieldprefix="JoomCoder\Component\Joomcck\Site\Field"/></form>');
        $most = $this->tags->most($type);
        $this->addNode($xml->fieldset->addChild('field'), [
            'name'        => 'tags',
            'type'        => 'tags',
            'label'       => 'COM_JOOMCCK_TAGS',
            'description' => $most > 0 ? Text::plural('COM_JOOMCCK_TAGS_MAX', $most) : '',
            'multiple'    => 'true',
            'app_id'      => (string) $app->id,
            'type_id'     => (string) $type->id,
            'record_id'   => (string) ($record->id ?? 0),
        ], []);
        $form->load($xml);
    }

    /**
     * A repeatable field sends a list of rows. Joomla's filter stops with an error on anything else, so what is
     * not a row is left out.
     *
     * @param array<string, mixed> $input
     */
    public function rowsOnly(Form $form, array $input): array
    {
        foreach ($form->getGroup('fields') as $field) {
            if (strtolower($field->type) === 'subform' && isset($input['fields'][$field->fieldname])) {
                $input['fields'][$field->fieldname] = array_filter((array) $input['fields'][$field->fieldname], 'is_array');
            }
        }

        return $input;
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

    /**
     * SimpleXML escapes attribute values itself, and option texts once "&" is handled.
     *
     * @param array<string, string> $attributes
     * @param array<string, string> $options
     */
    private function addNode(\SimpleXMLElement $node, array $attributes, array $options): void
    {
        foreach ($attributes as $name => $value) {
            $node->addAttribute($name, (string) $value);
        }

        foreach ($options as $value => $label) {
            $option    = $node->addChild('option');
            $option[0] = (string) $label;
            $option->addAttribute('value', (string) $value);
        }
    }
}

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
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use JoomCoder\Component\Joomcck\Administrator\Structure\TypeDefinition;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormFactoryInterface;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** Builds the Joomla form of a record, holding only what this person may fill in. */
final class RecordFormBuilder
{
    public function __construct(
        private readonly FormFactoryInterface $forms,
        private readonly StructureRepository $structure,
        private readonly FieldRegistry $registry,
        private readonly Policy $policy
    ) {
    }

    public function build(AppDefinition $app, TypeDefinition $type, ?Record $record, User $user): Form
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

        $xml  = new \SimpleXMLElement('<form><fields name="fields"><fieldset name="content"/></fields></form>');
        $node = $xml->fields->fieldset;

        foreach ($this->editableFields($type, $user, $record === null) as $field) {
            $plugin = $this->registry->get($field->fieldType);
            $this->addNode($node->addChild('field'), $plugin->input($field) + [
                'name'        => $field->name,
                'label'       => $field->label,
                'description' => $field->description,
            ] + ($field->required ? ['required' => 'true'] : []), $plugin->options($field));

            if ($record !== null) {
                $data['fields'][$field->name] = $plugin->toForm($record->value($field->name), $field);
            }
        }

        $form->load($xml);
        $form->bind($data);

        return $form;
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

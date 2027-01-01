<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

use JoomCoder\Component\Joomcck\Administrator\Access\Policy;
use JoomCoder\Component\Joomcck\Administrator\Fields\FieldRegistry;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** The answers of a record for the texts somebody typed: "Concert in {fields.city}". */
final class AnswerTexts
{
    public function __construct(private readonly FieldRegistry $registry, private readonly Policy $policy)
    {
    }

    /**
     * @param string              $path      "fields.city"; anything else is empty
     * @param StructureRepository $structure Says what the options are called: in the language of the page, or as they were typed
     * @param User|null           $reader    Only gets answers they may see; nobody means the owner of the website
     */
    public function of(string $path, Record $record, StructureRepository $structure, ?User $reader): string
    {
        $fields = array_column($structure->fieldsOf($record->typeId), null, 'name');
        $field  = str_starts_with($path, 'fields.') ? $fields[substr($path, \strlen('fields.'))] ?? null : null;

        return $field === null || ($reader !== null && !$this->policy->canViewField($reader, $field))
            ? ''
            : implode(', ', $this->registry->get($field->fieldType)?->asText($record->value($field->name), $field) ?? []);
    }
}

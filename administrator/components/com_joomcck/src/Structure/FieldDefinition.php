<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Structure;

use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** One field of a content type, as its owner set it up. */
final class FieldDefinition
{
    public function __construct(
        public readonly int $id,
        public readonly int $typeId,
        public readonly string $name,
        public readonly string $label,
        public readonly string $description,
        public readonly string $fieldType,
        public readonly int $state,
        public readonly bool $required,
        public readonly bool $showList,
        public readonly bool $showRecord,
        public readonly bool $searchable,
        public readonly bool $filterable,
        public readonly bool $sortable,
        public readonly int $accessView,
        public readonly int $accessSubmit,
        public readonly int $accessEdit,
        public readonly Registry $params
    ) {
    }

    /**
     * One of several questions inside this field, as a field of its own. Who may see and answer it is up to this one.
     *
     * @param array<string, mixed> $params
     */
    public function part(string $name, string $label, string $description, string $fieldType, bool $required, array $params): self
    {
        return new self(
            $this->id,
            $this->typeId,
            $name,
            $label,
            $description,
            $fieldType,
            $this->state,
            $required,
            $this->showList,
            $this->showRecord,
            false,
            false,
            false,
            $this->accessView,
            $this->accessSubmit,
            $this->accessEdit,
            new Registry($params)
        );
    }
}

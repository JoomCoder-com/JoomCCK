<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Structure;

use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** A form of a content type: which questions it has, where they are, and who fills it in. */
final class FormDefinition
{
    /** The alias of the form every type has. It asks for everything, unless somebody took a question out. */
    public const MAIN = 'main';

    /**
     * @param int     $id     0 for a main form nobody has changed yet
     * @param array[] $blocks Blocks inside each other, as {"is", "props", "when", "blocks"}, and questions as
     *                        {"is": "input", "path"}. Nothing for the usual order.
     * @param array   $inputs Path => what is different here: label, help, placeholder, required, when
     * @param array   $unused Paths somebody took out of the main form
     */
    public function __construct(
        public readonly int $id,
        public readonly int $typeId,
        public readonly string $title,
        public readonly string $alias,
        public readonly int $state,
        public readonly array $blocks,
        public readonly array $inputs,
        public readonly array $unused,
        public readonly Registry $params
    ) {
    }

    public static function main(int $typeId): self
    {
        return new self(0, $typeId, '', self::MAIN, 1, [], [], [], new Registry());
    }

    public function isMain(): bool
    {
        return $this->alias === self::MAIN;
    }

    /** The same form with another arrangement. */
    public function arranged(array $blocks, array $inputs, array $unused): self
    {
        return new self($this->id, $this->typeId, $this->title, $this->alias, $this->state, $blocks, $inputs, $unused, $this->params);
    }
}

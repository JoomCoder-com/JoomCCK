<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Structure;

use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * What people arranged in the builder: a form of a content type, or a set of filters of an App. It says which questions
 * there are, where they stand, and who gets it.
 */
final class Arrangement
{
    /** The alias of the one that is always there. It has everything, unless somebody took a question out. */
    public const MAIN = 'main';

    /** The kinds, and what the number of their subject is: a content type, an App */
    public const FORM    = 'form';
    public const FILTERS = 'filters';

    /**
     * @param int     $id     0 for a main one nobody has changed yet
     * @param array[] $blocks Blocks inside each other, as {"is", "props", "when", "blocks"}, and questions as
     *                        {"is": "input", "path"}. Nothing for the usual order.
     * @param array   $inputs Path => what is different here: label, help, placeholder, when and more
     * @param array   $unused Paths somebody took out of the main one
     */
    public function __construct(
        public readonly int $id,
        public readonly string $kind,
        public readonly int $subjectId,
        public readonly string $title,
        public readonly string $alias,
        public readonly int $state,
        public readonly array $blocks,
        public readonly array $inputs,
        public readonly array $unused,
        public readonly Registry $params
    ) {
    }

    /** @param string $alias Without one it is the main one */
    public static function blank(string $kind, int $subjectId, string $title = '', string $alias = self::MAIN): self
    {
        return new self(0, $kind, $subjectId, $title, $alias, 1, [], [], [], new Registry());
    }

    /** Its title, or a text in its settings, for who reads it now. What is in the blocks is translated when they are drawn. */
    public function text(string $name = 'title'): string
    {
        $params = $this->params->toArray();
        $texts  = Translations::of(['title' => $this->title, 'params' => $params, Translations::KEY => $params[Translations::KEY] ?? []]);

        return Translations::words((string) ($name === 'title' ? $texts['title'] : $texts['params'][$name] ?? ''));
    }

    /**
     * The rows of a list in its settings, for who reads them now. Names of language texts become those texts.
     *
     * @return array<int, array<string, mixed>>
     */
    public function rows(string $name): array
    {
        $rows = array_filter((array) (Translations::of([$name => $this->params->toArray()[$name] ?? []])[$name]), 'is_array');

        return array_values(array_map(static fn (array $row) => array_map(static fn (mixed $one) => \is_string($one) ? Translations::words($one) : $one, $row), $rows));
    }

    public function isMain(): bool
    {
        return $this->alias === self::MAIN;
    }

    /** The same with everything in another place. */
    public function arranged(array $blocks, array $inputs, array $unused): self
    {
        return new self($this->id, $this->kind, $this->subjectId, $this->title, $this->alias, $this->state, $blocks, $inputs, $unused, $this->params);
    }
}

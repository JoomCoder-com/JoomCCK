<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Structure;

use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

final class AppDefinition
{
    /** @param int[] $typeIds */
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly string $alias,
        public readonly string $description,
        public readonly int $state,
        public readonly int $access,
        public readonly Registry $params,
        public readonly array $typeIds,
        /** The App package it was made from, or ''. Never taken from a form. */
        public readonly string $package = ''
    ) {
    }
}

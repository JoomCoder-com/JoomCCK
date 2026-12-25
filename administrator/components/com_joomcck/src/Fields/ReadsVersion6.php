<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Fields;

use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * A field type that takes over fields of JoomCCK 6 during an upgrade. Fields nobody takes over are kept as
 * they are: their old settings and values stay stored, and can be converted later.
 */
interface ReadsVersion6
{
    /** @return string[] The names of the version 6 field types this one replaces, for example "digits". */
    public function version6Types(): array;

    /**
     * What differs from the usual: "params" with the settings of this type and, if the old field had more
     * rules of its own, "access_view". Null when this type cannot do what that field did.
     *
     * @param Registry $old The "params" part of the old settings
     *
     * @return array{params?: array<string, mixed>, access_view?: int}|null
     */
    public function version6Field(string $type, Registry $old): ?array;

    /**
     * What version 6 stored, as the values normalise() would give. Put null for a part that cannot be kept:
     * the owner is told which records to look at.
     *
     * @return array<int, string|null>
     */
    public function version6Values(mixed $stored, Registry $old): array;
}

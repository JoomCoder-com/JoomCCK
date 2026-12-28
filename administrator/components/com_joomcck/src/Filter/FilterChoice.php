<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Filter;

use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Arrangement;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** Which sets of filters somebody gets. It is about what a page shows: what people can filter by is up to FilterList. */
final class FilterChoice
{
    public function __construct(private readonly StructureRepository $structure)
    {
    }

    /**
     * The sets at one place of a list, in their order.
     *
     * @param string $place      "above", "start" or "end"
     * @param bool   $isCategory The page of a category, and not the start page of the App
     *
     * @return Arrangement[]
     */
    public function at(string $place, AppDefinition $app, bool $isCategory, User $user): array
    {
        return array_values(array_filter(
            $this->structure->filterSetsOf($app->id),
            fn (Arrangement $set) => $this->isFor($set, $user)
                && $set->params->get('place', 'above') === $place
                && \in_array((string) $set->params->get('pages', ''), ['', $isCategory ? 'category' : 'home'], true)
        ));
    }

    /** The set with this alias, wherever it is shown, or null when this person does not get it. */
    public function named(string $alias, AppDefinition $app, User $user): ?Arrangement
    {
        $set = $this->structure->filterSet($app->id, $alias);

        return $set !== null && $this->isFor($set, $user) ? $set : null;
    }

    private function isFor(Arrangement $set, User $user): bool
    {
        $groups = array_map('intval', (array) $set->params->get('groups', []));

        return $set->state === 1 && ($groups === [] || array_intersect($groups, $user->getAuthorisedGroups()) !== []);
    }
}

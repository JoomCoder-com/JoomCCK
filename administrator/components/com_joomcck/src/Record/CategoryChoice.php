<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

use JoomCoder\Component\Joomcck\Administrator\Access\Policy;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Category;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use JoomCoder\Component\Joomcck\Administrator\Structure\TypeDefinition;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Which categories a person may put a record in. The form offers them, and saving checks them again. */
final class CategoryChoice
{
    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly StructureRepository $structure,
        private readonly Policy $policy
    ) {
    }

    /** Does the form ask this person for a category? */
    public function isAsked(AppDefinition $app, TypeDefinition $type, User $user): bool
    {
        return $this->policy->inLevel($user, (int) $type->params->get('category_access', 1))
            && !$this->policy->viewableCategories($user, $app)->isEmpty();
    }

    /** How many categories a record of this type can have; 0 for as many as people like. */
    public function most(TypeDefinition $type): int
    {
        return max(0, (int) $type->params->get('categories_max', 1));
    }

    public function isRequired(TypeDefinition $type): bool
    {
        return (int) $type->params->get('category_required', 1) === 1;
    }

    /** @return array<int, Category> Categories that take new records of this type */
    public function open(AppDefinition $app, TypeDefinition $type, User $user): array
    {
        $limit = (string) $type->params->get('categories_limit', '');
        $named = $limit === '' ? [] : $this->named($app, $type);

        return array_filter(
            $this->policy->viewableCategories($user, $app)->all(),
            static function (Category $category) use ($type, $limit, $named): bool {
                $types = array_filter((array) $category->setting('types', []));

                return (int) $category->setting('submission', 1) === 1
                    && ($types === [] || \in_array($type->id, array_map('intval', $types), true))
                    && ($limit === '' || isset($named[$category->id]) === ($limit === 'only'));
            }
        );
    }

    /** Can this person add a record from here? A form that asks for a category in vain helps nobody. */
    public function canStart(AppDefinition $app, TypeDefinition $type, User $user, int $categoryId): bool
    {
        $open = $this->open($app, $type, $user);

        return match (true) {
            $categoryId > 0 => isset($open[$categoryId]),
            default         => $open === [] || !$this->isRequired($type) || $this->isAsked($app, $type, $user),
        };
    }

    /**
     * The categories a record will have, the main one first. What the person cannot see or did not get to choose
     * stays as it is.
     *
     * @param mixed $input    What came from the form
     * @param bool  $isInForm Does the form they used have the question?
     *
     * @return int[]
     */
    public function check(AppDefinition $app, TypeDefinition $type, ?Record $record, mixed $input, User $user, bool $isInForm = true): array
    {
        $stored = $record !== null ? $this->stored($record->id) : [];
        $asked  = $isInForm && $this->isAsked($app, $type, $user);
        $open   = $this->open($app, $type, $user);
        $seen   = $record?->categoryIds ?? [];
        $wanted = array_map('intval', array_filter((array) $input, 'is_scalar'));
        $wanted = array_values(array_unique(array_filter($wanted)));

        if (!$asked && $record !== null) {
            return $stored;
        }

        // Who may not choose gets the category the form was opened from.
        if (!$asked) {
            $wanted = \array_slice(array_values(array_intersect($wanted, array_keys($open))), 0, 1);
        }

        if (array_diff($wanted, array_keys($open), $seen) !== []) {
            throw new InvalidRecord(['categories' => Text::_('COM_JOOMCCK_ERROR_CATEGORY')]);
        }

        // A category the person cannot see stays, and is enough.
        if ($wanted === [] && $open !== [] && array_diff($stored, $seen) === [] && $this->isRequired($type)) {
            throw new InvalidRecord(['categories' => Text::sprintf('COM_JOOMCCK_ERROR_REQUIRED', Text::_('JCATEGORY'))]);
        }

        $most = $this->most($type);

        // More than allowed is fine only when somebody else, or an older setting, allowed it.
        if ($most > 0 && \count($wanted) > $most && array_diff($wanted, $seen) !== []) {
            throw new InvalidRecord(['categories' => Text::plural('COM_JOOMCCK_ERROR_CATEGORIES_MAX', $most)]);
        }

        // A form sends them in the order of the tree: the main category stays the main category.
        return [
            ...array_intersect($seen, $wanted),
            ...array_diff($wanted, $seen),
            ...array_diff($stored, $seen, $wanted),
        ];
    }

    /** @return int[] Also those this person cannot see */
    private function stored(int $recordId): array
    {
        return array_map('intval', $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName('category_id'))
                ->from($this->db->quoteName('#__joomcck_record_categories'))
                ->where($this->db->quoteName('record_id') . ' = ' . $recordId)
                ->order($this->db->quoteName('ordering'))
        )->loadColumn() ?: []);
    }

    /** @return array<int, true> The categories the setting of the type names */
    private function named(AppDefinition $app, TypeDefinition $type): array
    {
        $ids = array_map('intval', array_filter((array) $type->params->get('categories_list', []), 'is_scalar'));

        if ((int) $type->params->get('categories_below', 1) === 1) {
            $tree = $this->structure->categories($app->id);
            $ids  = array_merge([], ...array_map(static fn (int $id) => $tree->below($id), $ids));
        }

        return array_fill_keys($ids, true);
    }
}

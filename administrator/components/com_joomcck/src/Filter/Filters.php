<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Filter;

use JoomCoder\Component\Joomcck\Administrator\Access\Policy;
use JoomCoder\Component\Joomcck\Administrator\Fields\FieldRegistry;
use JoomCoder\Component\Joomcck\Administrator\Fields\Storage;
use JoomCoder\Component\Joomcck\Administrator\Record\CommentRules;
use JoomCoder\Component\Joomcck\Administrator\Record\RecordFinder;
use JoomCoder\Component\Joomcck\Administrator\Record\Tag;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Category;
use JoomCoder\Component\Joomcck\Administrator\Structure\CategoryTree;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use JoomCoder\Component\Joomcck\Administrator\Structure\TypeDefinition;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** Knows what the lists of an App can be narrowed by. */
final class Filters
{
    /** A menu with more tags helps nobody. */
    private const TAGS = 500;

    public function __construct(
        private readonly StructureRepository $structure,
        private readonly FieldRegistry $registry,
        private readonly Policy $policy,
        private readonly RecordFinder $finder
    ) {
    }

    /**
     * What this person can use: only fields they may see, and only those with a filter.
     *
     * @param Category|null $within Only categories below this one, for a page that lists nothing else
     */
    public function of(AppDefinition $app, User $user, ?Category $within = null): FilterList
    {
        return $this->list($app, $user, $this->finder->viewableFields($app, $user), $within);
    }

    /** What a set of filters of this App can have, whoever may use it. Only for people who build Apps. */
    public function everything(AppDefinition $app, User $user): FilterList
    {
        $fields = array_merge([], ...array_map($this->structure->fieldsOf(...), $app->typeIds));

        return $this->list($app, $user, array_filter($fields, static fn (FieldDefinition $field) => $field->state === 1));
    }

    /** The categories this person can open, in the language of the page. */
    public function categories(AppDefinition $app, User $user): CategoryTree
    {
        $tree = $this->policy->viewableCategories($user, $app);
        $cms  = Factory::getApplication();

        if (!$cms->isClient('site') || !Multilanguage::isEnabled()) {
            return $tree;
        }

        $here = $cms->getLanguage()->getTag();

        return $tree->only(static fn (Category $category) => \in_array($category->language, ['*', $here], true));
    }

    /** Do the ratings of a content type show somewhere? */
    public function isRated(?TypeDefinition $type): bool
    {
        return (int) $type?->params->get('rating_access', 0) !== 0;
    }

    /** Does a content type have comments of JoomCCK? */
    public function isCommented(?TypeDefinition $type): bool
    {
        return CommentRules::of($type)->areOn();
    }

    /** @param FieldDefinition[] $fields */
    private function list(AppDefinition $app, User $user, array $fields, ?Category $within = null): FilterList
    {
        $tree    = $this->categories($app, $user);
        $below   = $within === null ? [] : array_diff($tree->below($within->id), [$within->id]);
        $tree    = $within === null ? $tree : $tree->only(static fn (Category $category) => \in_array($category->id, $below, true));
        $types   = array_filter(array_map($this->structure->type(...), $app->typeIds));
        $isRated = $app->params->get('show_rating', 'both') !== 'none' && array_filter($types, $this->isRated(...)) !== [];
        $isCommented = $app->params->get('show_comments', 'both') !== 'none' && array_filter($types, $this->isCommented(...)) !== [];
        $fields  = array_values(array_filter($fields, fn (FieldDefinition $field) => $this->registry->get($field->fieldType) !== null));
        $byName  = [];

        foreach ($fields as $field) {
            if ($field->filterable && $this->registry->get($field->fieldType)->filterKind($field) !== '') {
                $byName[$field->name][] = $field;
            }
        }

        $filters = ['search' => new Filter('search', Filter::TEXT, Text::_('COM_JOOMCCK_SEARCH'), 'magnifying-glass', 'search')];

        foreach ($byName as $name => $same) {
            $filters['fields.' . $name] = $this->ofFields('fields.' . $name, $same);
        }

        if (!$tree->isEmpty()) {
            $filters['category'] = new Filter('category', Filter::CHOICE, Text::_('COM_JOOMCCK_FILTER_CATEGORY'), 'folder-tree', find: static fn (?array $ids) => self::categoryChoices($tree, $ids));
        }

        if (array_filter($types, fn (TypeDefinition $type) => $this->policy->canViewTags($user, $type)) !== []) {
            $filters['tag'] = new Filter('tag', Filter::CHOICE, Text::_('COM_JOOMCCK_FILTER_TAG'), 'tags', isMany: true, match: 'all', find: fn (?array $ids) => $this->tagChoices($app, $user, $ids));
        }

        if ($isRated) {
            $filters['rating'] = new Filter('rating', Filter::CHOICE, Text::_('COM_JOOMCCK_FILTER_RATING'), 'star', isSingle: true, find: static fn () => array_map(
                static fn (int $stars) => ['value' => (string) $stars, 'text' => Text::plural('COM_JOOMCCK_N_STARS_UP', $stars)],
                [4, 3, 2, 1]
            ));
        }

        $filters['sort'] = new Filter('sort', Filter::CHOICE, Text::_('COM_JOOMCCK_SORT'), 'arrow-down-wide-short', isSingle: true, find: static fn () => self::sorts($fields, [...($isRated ? ['rating'] : []), ...($isCommented ? ['comments'] : [])]));

        return new FilterList($filters, fn (string $path, array $names) => $this->combine($path, $names, $byName));
    }

    /**
     * One filter for several fields. Only fields of the same kind can share one.
     *
     * @param string[]                          $names
     * @param array<string, FieldDefinition[]>  $byName
     */
    private function combine(string $path, array $names, array $byName): ?Filter
    {
        $fields = array_merge([], ...array_map(static fn (string $name) => $byName[$name] ?? [], $names));

        return $fields === [] ? null : $this->ofFields($path, $fields);
    }

    /** @param FieldDefinition[] $fields Of one or several names; those of another kind than the first are left out */
    private function ofFields(string $path, array $fields): Filter
    {
        $kindOf  = fn (FieldDefinition $field): array => [$this->registry->get($field->fieldType)->filterKind($field), $this->registry->get($field->fieldType)->storage() === Storage::Number];
        $kind    = $kindOf($fields[0]);
        $fields  = array_values(array_filter($fields, static fn (FieldDefinition $field) => $kindOf($field) === $kind));
        $plugins = array_map(fn (FieldDefinition $field) => $this->registry->get($field->fieldType), $fields);
        $labels  = array_unique(array_map(static fn (FieldDefinition $field) => $field->label, $fields));
        $options = [];

        foreach ($kind[0] === 'options' ? $fields : [] as $i => $field) {
            $options += $plugins[$i]->options($field);
        }

        return new Filter(
            $path,
            ['text' => Filter::TEXT, 'options' => Filter::CHOICE, 'range' => Filter::RANGE][$kind[0]] ?? Filter::TEXT,
            implode(', ', $labels),
            $plugins[0]->icon(),
            match (true) {
                $kind[0] !== 'range' => 'text',
                $kind[1]             => 'number',
                default              => 'date',
            },
            $fields,
            array_filter($fields, static fn (FieldDefinition $field, int $i) => $plugins[$i]->isMultiple($field), ARRAY_FILTER_USE_BOTH) !== [],
            find: static fn () => array_map(
                static fn (int|string $value, string $text) => ['value' => (string) $value, 'text' => $text],
                array_keys($options),
                array_values($options)
            )
        );
    }

    private static function categoryChoices(CategoryTree $tree, ?array $ids): array
    {
        return array_values(array_map(static fn (Category $category) => [
            'value' => (string) $category->id,
            'text'  => $category->title,
            'level' => $tree->level($category->id),
            'word'  => $category->id . '-' . $category->alias,
        ], array_filter($tree->all(), static fn (Category $category) => $ids === null || \in_array((string) $category->id, $ids, true))));
    }

    /** By title. With ids only these, also when nobody has them. */
    private function tagChoices(AppDefinition $app, User $user, ?array $ids): array
    {
        $tags = $this->finder->tags($app, $user, $ids, limit: self::TAGS);
        usort($tags, static fn (Tag $a, Tag $b) => strnatcasecmp($a->title, $b->title));

        return array_map(static fn (Tag $tag) => ['value' => (string) $tag->id, 'text' => $tag->title, 'word' => $tag->slug()], $tags);
    }

    /**
     * @param FieldDefinition[] $fields
     * @param string[]          $more   What not every list can be sorted by
     */
    private static function sorts(array $fields, array $more): array
    {
        $sorts = [];

        foreach (['newest', 'oldest', 'title', ...$more] as $name) {
            $sorts[$name] = Text::_('COM_JOOMCCK_SORT_' . strtoupper($name));
        }

        foreach ($fields as $field) {
            if ($field->sortable) {
                $sorts += [
                    $field->name . '.asc'  => Text::sprintf('COM_JOOMCCK_SORT_ASC', $field->label),
                    $field->name . '.desc' => Text::sprintf('COM_JOOMCCK_SORT_DESC', $field->label),
                ];
            }
        }

        return array_map(static fn (string $value, string $text) => ['value' => $value, 'text' => $text], array_keys($sorts), $sorts);
    }
}

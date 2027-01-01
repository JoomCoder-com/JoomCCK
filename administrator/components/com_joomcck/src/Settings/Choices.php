<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Settings;

use JoomCoder\Component\Joomcck\Administrator\Layout\LayoutRenderer;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use Joomla\CMS\Helper\UserGroupsHelper;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** What can be chosen in more than one of the settings forms, as value => text. */
final class Choices
{
    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly StructureRepository $structure,
        private readonly LayoutRenderer $layouts
    ) {
    }

    /** @return array<int, string> */
    public function states(bool $withOld = false): array
    {
        return [1 => Text::_('JPUBLISHED'), 0 => Text::_('JUNPUBLISHED')] + ($withOld ? [2 => Text::_('JARCHIVED'), -2 => Text::_('JTRASHED')] : []);
    }

    /** Where something shows. */
    public function places(): array
    {
        return [
            'both'   => Text::_('COM_JOOMCCK_SHOW_BOTH'),
            'list'   => Text::_('COM_JOOMCCK_SHOW_LIST'),
            'record' => Text::_('COM_JOOMCCK_SHOW_RECORD'),
            'none'   => Text::_('JHIDE'),
        ];
    }

    public function styles(AppDefinition $app, string $kind): array
    {
        return array_column($this->layouts->styles($app, $kind), 'label', 'name');
    }

    /** @return array<int, string> Every content type of the website */
    public function types(): array
    {
        return $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName(['id', 'title']))
                ->from($this->db->quoteName('#__joomcck_types'))
                ->order($this->db->quoteName('title'))
        )->loadAssocList('id', 'title') ?: [];
    }

    /**
     * The orders a list can have: those of every record, and the sortable fields of these types.
     *
     * @param int[] $typeIds
     */
    public function sorts(array $typeIds): array
    {
        $sorts = [];

        foreach (['newest', 'oldest', 'title', 'rating', 'comments'] as $name) {
            $sorts[$name] = Text::_('COM_JOOMCCK_SORT_' . strtoupper($name));
        }

        foreach ($typeIds as $typeId) {
            foreach ($this->structure->fieldsOf($typeId) as $field) {
                if ($field->sortable && $field->state === 1 && !isset($sorts[$field->name . '.asc'])) {
                    $sorts[$field->name . '.asc']  = Text::sprintf('COM_JOOMCCK_SORT_ASC', $field->label);
                    $sorts[$field->name . '.desc'] = Text::sprintf('COM_JOOMCCK_SORT_DESC', $field->label);
                }
            }
        }

        return $sorts;
    }

    /** @return array[] The user groups as a tree */
    public function groups(): array
    {
        return array_values(array_map(static fn (object $group) => [
            'value' => (string) $group->id,
            'text'  => $group->title,
            'level' => (int) $group->level,
        ], UserGroupsHelper::getInstance()->getAll()));
    }
}

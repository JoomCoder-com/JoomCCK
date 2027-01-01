<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Migration;

use Joomla\CMS\Access\Access;
use Joomla\CMS\Access\Rules;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\Table\Asset;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/**
 * Version 6 said with view levels who looks after everybody's records; version 7 uses Joomla's permissions.
 * The groups of those levels get the permissions of the App, and groups that would now get more than before
 * are denied. Joomla locks its table for this, so it cannot be part of a transaction.
 */
final class PermissionStep implements Step
{
    private Levels $levels;

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly MVCFactoryInterface $mvc,
        private readonly Version6 $source,
        private readonly Notes $notes
    ) {
    }

    public function total(): int
    {
        return $this->source->count('sections');
    }

    public function inTransaction(): bool
    {
        return false;
    }

    public function next(int $lastId): ?array
    {
        $section = $this->source->after('sections', $lastId, 1)[0] ?? null;

        if ($section === null) {
            return null;
        }

        $this->levels = new Levels($this->db);

        if ($lastId === 0) {
            $this->managers();
        }

        $this->app($section);

        return ['lastId' => (int) $section->id, 'done' => 1];
    }

    /** The people version 6 let into its management pages. */
    private function managers(): void
    {
        $params = ComponentHelper::getParams('com_joomcck');
        $groups = $this->levels->groups((int) $params->get('moderator_group', 0));

        if ((int) $params->get('moderator', 0) > 0) {
            $this->notes->add('main_moderator', '', '#' . (int) $params->get('moderator'));
        }

        $asset = new Asset($this->db);

        if ($groups === [] || !$asset->loadByName('com_joomcck')) {
            return;
        }

        $rules = new Rules($asset->rules);

        foreach (['core.manage', 'joomcck.structure', 'joomcck.tags', 'joomcck.comments'] as $action) {
            $rules->mergeAction($action, array_fill_keys($groups, 1));
        }

        $asset->rules = (string) $rules;
        $asset->store();
    }

    private function app(object $section): void
    {
        $title     = trim((string) $section->name) ?: '#' . $section->id;
        $moderate  = $edit = $comments = [];
        $all       = array_column($this->source->all('types'), 'params', 'id');

        foreach (array_filter((array) Version6::params($section->params)->get('general.type', []), 'is_scalar') as $typeId) {
            if (isset($all[$typeId])) {
                $type       = Version6::params($all[$typeId]);
                $moderators = $this->levels->groups((int) $type->get('properties.item_can_moderate', 3));
                $moderate[] = $moderators;
                $edit[]     = array_unique([...$moderators, ...$this->levels->groups((int) $type->get('submission.can_edit', -1))]);
                // Comments had a level of their own, where there were any.
                $comments[] = $type->get('comments.comments') === 'core' ? $this->levels->groups((int) $type->get('comments.comments_access_moderate', 0)) : $moderators;
            }
        }

        $moderate = $this->common($moderate, $title);
        $edit     = $this->common($edit, $title);
        // The people of the management pages had all comments there.
        $comments = [...$this->common($comments, $title), ...$this->levels->groups((int) ComponentHelper::getParams('com_joomcck')->get('moderator_group', 0))];

        foreach ($this->source->all('moderators') as $moderator) {
            if ((int) $moderator->section_id === (int) $section->id) {
                $this->notes->add('moderators', $title, '#' . $moderator->user_id);
            }
        }

        $table = $this->mvc->createTable('App', 'Administrator');

        if ($table->load((int) $section->id)) {
            $table->setRules($this->rules(['core.edit' => $edit, 'core.edit.state' => $moderate, 'core.delete' => $moderate, 'joomcck.comments' => $comments], $title));
            $table->saveAsset();
        }
    }

    /**
     * Permissions belong to the App now, not to each content type: only who had the right for all of them keeps it.
     *
     * @param int[][] $perType
     *
     * @return int[]
     */
    private function common(array $perType, string $title): array
    {
        if ($perType === []) {
            return [];
        }

        $common = array_values(array_intersect(...[...$perType, $perType[0]]));

        foreach ($perType as $groups) {
            if (\count($groups) !== \count($common)) {
                $this->notes->add('rights_differ', $title);

                break;
            }
        }

        return $common;
    }

    /** @param array<string, int[]> $wanted Action => the groups that had this right */
    private function rules(array $wanted, string $title): Rules
    {
        Access::clearStatics();
        $rules = [];

        foreach ($wanted as $action => $groups) {
            $rules[$action] = [];

            foreach (array_keys($this->levels->tree()) as $group) {
                if (Access::checkGroup($group, 'core.admin')) {
                    continue;
                }

                $above = array_intersect_key($rules[$action], array_flip($this->levels->ancestors($group)));
                $usual = Access::checkGroup($group, $action, 'com_joomcck');
                $now   = $usual === false || \in_array(0, $above, true) ? false : ($usual || $above !== [] ? true : null);
                $had   = \in_array($group, $groups, true);

                if ($had && $now !== false && $action === 'core.edit.state') {
                    $this->notes->add('right_given', $title, $this->groupTitle($group));
                }

                if ($had && $now === null) {
                    $rules[$action][$group] = 1;
                } elseif ($had && $now === false) {
                    $this->notes->add('right_lost', $title, $this->groupTitle($group));
                } elseif (!$had && $now === true) {
                    $rules[$action][$group] = 0;
                    $this->notes->add('right_closed', $title, $this->groupTitle($group));
                }
            }
        }

        return new Rules($rules);
    }

    private function groupTitle(int $group): string
    {
        return (string) $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName('title'))
                ->from($this->db->quoteName('#__usergroups'))
                ->where($this->db->quoteName('id') . ' = ' . $group)
        )->loadResult();
    }
}

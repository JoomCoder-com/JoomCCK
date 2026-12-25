<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Access;

use JoomCoder\Component\Joomcck\Administrator\Record\Record;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\TypeDefinition;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/**
 * The only place that decides who may do what, for the site, the admin app and every later API.
 * Anything it is not sure about is refused.
 */
final class Policy
{
    private const ASSET = 'com_joomcck';

    public function can(
        User $user,
        Ability $ability,
        ?AppDefinition $app = null,
        ?TypeDefinition $type = null,
        ?Record $record = null
    ): bool {
        if ($ability === Ability::ManageStructure) {
            return $user->authorise('core.manage', self::ASSET) && $user->authorise('joomcck.structure', self::ASSET);
        }

        if ($ability === Ability::ManageRecords) {
            return $user->authorise('core.manage', self::ASSET);
        }

        // Everything else happens inside an App the person can open.
        if ($app === null || !$this->canOpen($user, $app)) {
            return false;
        }

        if ($record !== null && $record->appId !== $app->id) {
            return false;
        }

        $asset = self::ASSET . '.app.' . $app->id;

        return match ($ability) {
            Ability::ViewApp      => true,
            Ability::CreateRecord => $type !== null
                && $type->state === 1
                && \in_array($type->id, $app->typeIds, true)
                && $this->inLevel($user, (int) $type->params->get('submit_access', 2))
                && $user->authorise('core.create', $asset),
            Ability::EditRecord   => $record !== null && ($user->authorise('core.edit', $asset)
                || ($this->owns($user, $record) && $user->authorise('core.edit.own', $asset))),
            Ability::ChangeState  => $user->authorise('core.edit.state', $asset),
            Ability::DeleteRecord => $record !== null && $user->authorise('core.delete', $asset),
            default               => false,
        };
    }

    public function demand(
        User $user,
        Ability $ability,
        ?AppDefinition $app = null,
        ?TypeDefinition $type = null,
        ?Record $record = null
    ): void {
        if (!$this->can($user, $ability, $app, $type, $record)) {
            throw new AccessDenied();
        }
    }

    public function canViewField(User $user, FieldDefinition $field): bool
    {
        return $field->state === 1 && $this->inLevel($user, $field->accessView);
    }

    /** A field nobody may see is never offered for editing: its form would show the stored value. */
    public function canEditField(User $user, FieldDefinition $field): bool
    {
        return $this->canViewField($user, $field) && $this->inLevel($user, $field->accessEdit);
    }

    public function inLevel(User $user, int $level): bool
    {
        return $user->authorise('core.admin') || \in_array($level, $this->levels($user), true);
    }

    /** @return int[] */
    public function levels(User $user): array
    {
        return array_values(array_unique(array_map('intval', $user->getAuthorisedViewLevels())));
    }

    private function canOpen(User $user, AppDefinition $app): bool
    {
        return ($app->state === 1 && $this->inLevel($user, $app->access))
            || $this->can($user, Ability::ManageStructure);
    }

    /** Guests share the user id 0, so nobody owns a guest's record. */
    private function owns(User $user, Record $record): bool
    {
        return (int) $user->id > 0 && $record->createdBy === (int) $user->id;
    }
}

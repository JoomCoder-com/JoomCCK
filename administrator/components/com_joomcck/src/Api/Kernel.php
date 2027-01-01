<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Api;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Access\AccessDenied;
use JoomCoder\Component\Joomcck\Administrator\Access\Policy;
use JoomCoder\Component\Joomcck\Administrator\Record\InvalidRecord;
use Joomla\CMS\User\User;
use Joomla\DI\Container;

\defined('_JEXEC') or die;

/**
 * Runs the actions of the management app. An action exists only if it is in this list, and the list
 * names the ability it needs, reads included. The site and the backend use the same list.
 */
final class Kernel
{
    /** @var array<string, array{Ability, class-string, string}> */
    public const ACTIONS = [
        'apps.list'     => [Ability::ManageRecords, AppActions::class, 'list'],
        'apps.get'      => [Ability::ManageStructure, AppActions::class, 'get'],
        'apps.save'     => [Ability::ManageStructure, AppActions::class, 'save'],
        'apps.create'   => [Ability::ManageStructure, BlueprintActions::class, 'create'],
        'apps.import'   => [Ability::ManageStructure, BlueprintActions::class, 'import'],
        'apps.export'   => [Ability::ManageStructure, BlueprintActions::class, 'export'],
        'packages.list' => [Ability::ManageStructure, BlueprintActions::class, 'packages'],
        'categories.list'   => [Ability::ManageStructure, CategoryActions::class, 'list'],
        'categories.get'    => [Ability::ManageStructure, CategoryActions::class, 'get'],
        'categories.save'   => [Ability::ManageStructure, CategoryActions::class, 'save'],
        'categories.add'    => [Ability::ManageStructure, CategoryActions::class, 'add'],
        'categories.move'   => [Ability::ManageStructure, CategoryActions::class, 'move'],
        'categories.state'  => [Ability::ManageStructure, CategoryActions::class, 'state'],
        'categories.delete' => [Ability::ManageStructure, CategoryActions::class, 'delete'],
        'types.list'    => [Ability::ManageStructure, TypeActions::class, 'list'],
        'types.get'     => [Ability::ManageStructure, TypeActions::class, 'get'],
        'types.save'    => [Ability::ManageStructure, TypeActions::class, 'save'],
        'fields.types'  => [Ability::ManageStructure, FieldActions::class, 'types'],
        'fields.get'    => [Ability::ManageStructure, FieldActions::class, 'get'],
        'fields.save'   => [Ability::ManageStructure, FieldActions::class, 'save'],
        'fields.order'  => [Ability::ManageStructure, FieldActions::class, 'order'],
        'forms.get'     => [Ability::ManageStructure, FormActions::class, 'get'],
        'forms.draw'    => [Ability::ManageStructure, FormActions::class, 'draw'],
        'forms.add'     => [Ability::ManageStructure, FormActions::class, 'add'],
        'forms.save'    => [Ability::ManageStructure, FormActions::class, 'save'],
        'forms.order'   => [Ability::ManageStructure, FormActions::class, 'order'],
        'forms.delete'  => [Ability::ManageStructure, FormActions::class, 'delete'],
        'filters.get'     => [Ability::ManageStructure, FilterActions::class, 'get'],
        'filters.draw'    => [Ability::ManageStructure, FilterActions::class, 'draw'],
        'filters.combine' => [Ability::ManageStructure, FilterActions::class, 'combine'],
        'filters.add'     => [Ability::ManageStructure, FilterActions::class, 'add'],
        'filters.save'    => [Ability::ManageStructure, FilterActions::class, 'save'],
        'filters.order'   => [Ability::ManageStructure, FilterActions::class, 'order'],
        'filters.delete'  => [Ability::ManageStructure, FilterActions::class, 'delete'],
        'themes.list'   => [Ability::ManageStructure, ThemeActions::class, 'list'],
        'themes.get'    => [Ability::ManageStructure, ThemeActions::class, 'get'],
        'themes.draw'   => [Ability::ManageStructure, ThemeActions::class, 'draw'],
        'themes.add'    => [Ability::ManageStructure, ThemeActions::class, 'add'],
        'themes.save'   => [Ability::ManageStructure, ThemeActions::class, 'save'],
        'themes.delete' => [Ability::ManageStructure, ThemeActions::class, 'delete'],
        'themes.export' => [Ability::ManageStructure, ThemeActions::class, 'export'],
        'themes.import' => [Ability::ManageStructure, ThemeActions::class, 'import'],
        'records.list'  => [Ability::ManageRecords, RecordActions::class, 'list'],
        'records.state' => [Ability::ManageRecords, RecordActions::class, 'state'],
        'tags.list'     => [Ability::ManageTags, TagActions::class, 'list'],
        'tags.add'      => [Ability::ManageTags, TagActions::class, 'add'],
        'tags.rename'   => [Ability::ManageTags, TagActions::class, 'rename'],
        'tags.merge'    => [Ability::ManageTags, TagActions::class, 'merge'],
        'tags.delete'   => [Ability::ManageTags, TagActions::class, 'delete'],
        'comments.list'   => [Ability::ManageComments, CommentActions::class, 'list'],
        'comments.state'  => [Ability::ManageComments, CommentActions::class, 'state'],
        'comments.delete' => [Ability::ManageComments, CommentActions::class, 'delete'],
        'ratings.list'   => [Ability::ManageComments, RatingActions::class, 'list'],
        'ratings.delete' => [Ability::ManageComments, RatingActions::class, 'delete'],
        'upgrade.status'  => [Ability::Upgrade, UpgradeActions::class, 'status'],
        'upgrade.run'     => [Ability::Upgrade, UpgradeActions::class, 'run'],
        'upgrade.undo'    => [Ability::Upgrade, UpgradeActions::class, 'undo'],
        'upgrade.convert' => [Ability::Upgrade, UpgradeActions::class, 'convert'],
    ];

    public function __construct(private readonly Container $container, private readonly Policy $policy)
    {
    }

    public function run(string $action, array $data, User $user): mixed
    {
        if (!isset(self::ACTIONS[$action])) {
            throw new ApiError(404, 'Unknown action');
        }

        [$ability, $class, $method] = self::ACTIONS[$action];

        try {
            $this->policy->demand($user, $ability);

            return (new $class($this->container))->$method($data, $user);
        } catch (AccessDenied $error) {
            throw new ApiError(403, $error->getMessage());
        } catch (\InvalidArgumentException $error) {
            throw new ApiError(400, $error->getMessage());
        } catch (InvalidRecord $error) {
            throw new ApiError(422, $error->messages[0] ?? '', $error->messages);
        }
    }
}

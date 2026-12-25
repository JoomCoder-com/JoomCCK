<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Api;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Access\Policy;
use JoomCoder\Component\Joomcck\Administrator\Record\Criteria;
use JoomCoder\Component\Joomcck\Administrator\Record\Record;
use JoomCoder\Component\Joomcck\Administrator\Record\RecordFinder;
use JoomCoder\Component\Joomcck\Administrator\Record\RecordSaver;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

final class RecordActions extends Actions
{
    public function list(array $input, User $user): array
    {
        $app = $this->structure()->app((int) ($input['appId'] ?? 0));

        if ($app === null) {
            throw new ApiError(404, Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'));
        }

        $state  = $input['state'] ?? null;
        $result = $this->container->get(RecordFinder::class)->search($app, $user, new Criteria(
            search: \is_string($input['search'] ?? null) ? $input['search'] : '',
            start: (int) ($input['start'] ?? 0),
            limit: 20,
            states: \in_array($state, [1, 0, 2, -2], true) ? [$state] : null
        ));
        $policy = $this->container->get(Policy::class);

        return [
            'total' => $result['total'],
            'items' => array_map(fn (Record $record) => [
                'id'        => $record->id,
                'title'     => $record->title,
                'state'     => $record->state,
                'featured'  => $record->featured,
                'type'      => $this->structure()->type($record->typeId)?->title,
                'created'   => $record->created,
                'canState'  => $policy->can($user, Ability::ChangeState, $app, null, $record),
                'canDelete' => $policy->can($user, Ability::DeleteRecord, $app, null, $record),
            ], $result['items']),
        ];
    }

    public function state(array $input, User $user): array
    {
        $record = $this->container->get(RecordFinder::class)->find((int) ($input['id'] ?? 0), $user);

        if ($record === null) {
            throw new ApiError(404, Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'));
        }

        $state = (int) ($input['state'] ?? 99);
        $this->container->get(RecordSaver::class)->setState($this->structure()->app($record->appId), $record, $state, $user);

        return ['id' => $record->id, 'state' => $state];
    }
}

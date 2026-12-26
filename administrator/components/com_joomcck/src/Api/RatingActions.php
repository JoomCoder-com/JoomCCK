<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Api;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Record\Ratings;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** All ratings, for the people who moderate in an App. Each of them sees the ratings of these Apps only. */
final class RatingActions extends Actions
{
    public function list(array $input, User $user): array
    {
        $page = $this->ratings()->page(
            $this->moderatedApps($user),
            \is_string($input['search'] ?? null) ? $input['search'] : '',
            (int) ($input['start'] ?? 0),
            50
        );

        return [
            'total' => $page['total'],
            'items' => array_map(fn (object $row) => [
                'id'     => (int) $row->id,
                'record' => ['id' => (int) $row->record_id, 'title' => (string) $row->title],
                'app'    => $this->structure()->app((int) $row->app_id)->title ?? '',
                'line'   => $this->lineOf((int) $row->type_id, (string) $row->line),
                'stars'  => (int) $row->value / 20,
                'person' => $row->name ?? Text::_((int) $row->user_id > 0 ? 'COM_JOOMCCK_PERSON_GONE' : 'COM_JOOMCCK_GUEST'),
                'date'   => HTMLHelper::_('date', $row->created, Text::_('DATE_FORMAT_LC5')),
            ], $page['items']),
        ];
    }

    public function delete(array $input, User $user): array
    {
        $ids = array_map('intval', array_filter((array) ($input['ids'] ?? []), 'is_scalar'));
        $this->ratings()->delete($ids, $this->moderatedApps($user));

        return ['ids' => $ids];
    }

    private function lineOf(int $typeId, string $key): string
    {
        $type = $this->structure()->type($typeId);

        return $type === null ? $key : Ratings::lines($type->params)[$key] ?? $key;
    }

    private function ratings(): Ratings
    {
        return $this->container->get(Ratings::class);
    }
}

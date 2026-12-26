<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Api;

use JoomCoder\Component\Joomcck\Administrator\Record\Tag;
use JoomCoder\Component\Joomcck\Administrator\Record\TagStore;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** For the people who manage tags: the tags of every App together. */
final class TagActions extends Actions
{
    public function list(array $input, User $user): array
    {
        $page = $this->tags()->page(
            \is_string($input['search'] ?? null) ? $input['search'] : '',
            \is_string($input['sort'] ?? null) ? $input['sort'] : 'title',
            (bool) ($input['unused'] ?? false),
            (int) ($input['start'] ?? 0),
            50
        );

        return [
            'total' => $page['total'],
            'items' => array_map(
                static fn (Tag $tag) => ['id' => $tag->id, 'title' => $tag->title, 'hits' => $tag->hits, 'records' => $tag->records],
                $page['items']
            ),
        ];
    }

    /** One tag per line. Those that exist already stay as they are. */
    public function add(array $input, User $user): array
    {
        $titles = \is_string($input['titles'] ?? null) ? explode("\n", mb_substr($input['titles'], 0, 20000)) : [];
        $titles = TagStore::titles($titles);
        $new    = array_diff_key($titles, $this->tags()->find($titles));

        if ($titles === []) {
            throw new ApiError(422, Text::_('COM_JOOMCCK_ERROR_TAG_EMPTY'));
        }

        $this->transaction(function () use ($new, $user): void {
            foreach ($new as $title) {
                $this->tags()->make($title, (int) $user->id);
            }
        });

        return ['added' => \count($new)];
    }

    public function rename(array $input, User $user): array
    {
        $id    = $this->known($input['id'] ?? 0);
        $title = \is_string($input['title'] ?? null) ? TagStore::title($input['title']) : '';

        if ($title === '') {
            throw new ApiError(422, Text::_('COM_JOOMCCK_ERROR_TAG_EMPTY'));
        }

        if (!$this->tags()->rename($id, $title)) {
            throw new ApiError(422, Text::_('COM_JOOMCCK_ERROR_TAG_TAKEN'));
        }

        return ['id' => $id, 'title' => $title];
    }

    public function merge(array $input, User $user): array
    {
        $into = $this->known($input['into'] ?? 0);
        $this->tags()->merge($this->ids($input), $into);

        return ['id' => $into];
    }

    public function delete(array $input, User $user): array
    {
        $ids = $this->ids($input);
        $this->tags()->delete($ids);

        return ['ids' => $ids];
    }

    /** @return int[] */
    private function ids(array $input): array
    {
        return array_values(array_filter(array_map('intval', array_filter((array) ($input['ids'] ?? []), 'is_scalar')), static fn (int $id) => $id > 0));
    }

    private function known(mixed $id): int
    {
        if (!\is_scalar($id) || !$this->tags()->exists((int) $id)) {
            throw new ApiError(404, Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'));
        }

        return (int) $id;
    }

    private function tags(): TagStore
    {
        return $this->container->get(TagStore::class);
    }
}

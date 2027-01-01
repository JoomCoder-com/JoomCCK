<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Api;

use JoomCoder\Component\Joomcck\Administrator\Fields\PlainText;
use JoomCoder\Component\Joomcck\Administrator\Record\Comment;
use JoomCoder\Component\Joomcck\Administrator\Record\CommentFinder;
use JoomCoder\Component\Joomcck\Administrator\Record\CommentSaver;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** All comments, for the people who moderate in an App. Each of them sees the comments of these Apps only. */
final class CommentActions extends Actions
{
    public function list(array $input, User $user): array
    {
        $page = $this->container->get(CommentFinder::class)->inApps(
            $this->moderatedApps($user),
            ['hidden' => Comment::HIDDEN, 'published' => Comment::PUBLISHED][\is_string($input['state'] ?? null) ? $input['state'] : ''] ?? null,
            \is_string($input['search'] ?? null) ? $input['search'] : '',
            (int) ($input['start'] ?? 0),
            50
        );

        return [
            'total'  => $page['total'],
            'hidden' => $page['hidden'],
            'items'  => array_map(fn (object $row) => [
                'id'          => (int) $row->id,
                'record'      => ['id' => (int) $row->record_id, 'title' => (string) $row->title],
                'app'         => $this->structure()->app((int) $row->app_id)->title ?? '',
                'isPublished' => (int) $row->state === Comment::PUBLISHED,
                'isPrivate'   => (bool) $row->private,
                'person'      => (int) $row->user_id > 0 ? $row->account ?? Text::_('COM_JOOMCCK_PERSON_GONE') : (string) $row->name,
                'email'       => (string) $row->email,
                'text'        => mb_strimwidth(PlainText::fromHtml((string) $row->text), 0, 500, '…'),
                'files'       => array_column($row->files, 'name'),
                'date'        => HTMLHelper::_('date', $row->created, Text::_('DATE_FORMAT_LC5')),
            ], $page['items']),
        ];
    }

    public function state(array $input, User $user): array
    {
        return $this->moderate($input, ($input['publish'] ?? null) === true ? 'publish' : 'hide', $user);
    }

    public function delete(array $input, User $user): array
    {
        return $this->moderate($input, 'delete', $user);
    }

    private function moderate(array $input, string $what, User $user): array
    {
        $ids = array_map('intval', array_filter((array) ($input['ids'] ?? []), 'is_scalar'));
        $this->container->get(CommentSaver::class)->moderate($ids, $what, $this->moderatedApps($user), $user);

        return ['ids' => $ids];
    }
}

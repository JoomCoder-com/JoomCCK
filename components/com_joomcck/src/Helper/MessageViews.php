<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Helper;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Activity\FollowKind;
use JoomCoder\Component\Joomcck\Administrator\Activity\ToldMessage;
use JoomCoder\Component\Joomcck\Administrator\Extension\JoomcckComponent;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Pagination\Pagination;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** What the layouts "messages" get as $displayData['page']: the messages of one person, what they follow, and their settings. */
final class MessageViews
{
    private const LIMIT = 20;

    /** @var array{total: int, items: array}|null */
    private ?array $found = null;

    /** @param string $shown "all", "new", "following" or "settings" */
    public function __construct(
        private readonly JoomcckComponent $component,
        private readonly User $user,
        public readonly string $shown,
        public readonly int $start
    ) {
    }

    public function render(string $layout, array $data = []): string
    {
        return $this->component->layouts()->render($layout, ['page' => $this] + $data);
    }

    /** @return array<string, string> Name => title */
    public function tabs(): array
    {
        $new = $this->unread();

        return [
            'all'       => Text::_('COM_JOOMCCK_MESSAGES_ALL'),
            'new'       => $new > 0 ? Text::sprintf('COM_JOOMCCK_MESSAGES_NEW_N', $new) : Text::_('COM_JOOMCCK_MESSAGES_NEW'),
            'following' => Text::_('COM_JOOMCCK_MESSAGES_FOLLOWING'),
            'settings'  => Text::_('COM_JOOMCCK_MESSAGES_SETTINGS'),
        ];
    }

    public function url(string $shown): string
    {
        return RouteHelper::messages($shown === 'all' ? [] : ['show' => $shown]);
    }

    public function unread(): int
    {
        return $this->component->messages()->unread((int) $this->user->id);
    }

    /** @return ToldMessage[] */
    public function messages(): array
    {
        $this->found ??= $this->component->messages()->page((int) $this->user->id, $this->shown === 'new', $this->start, self::LIMIT);

        return $this->component->messageReader()->tell($this->found['items'], $this->user);
    }

    /** @return array<int, array{id: int, kind: string, title: string, app: string, url: string, isOn: bool}> "title" is empty when it is not there any more */
    public function followed(): array
    {
        $follows     = $this->component->follows();
        $this->found = $follows->of($this->user, $this->start, self::LIMIT);
        $structure   = $this->component->structure();
        $people      = $this->component->people()->names(array_column(array_filter($this->found['items'], static fn (object $row) => $row->kind === FollowKind::Author->value), 'target_id'));

        return array_map(function (object $row) use ($structure, $people): array {
            $app                   = $structure->app((int) $row->app_id);
            [$title, $url, $isTop] = $app === null ? ['', '', true] : $this->place($app, FollowKind::from($row->kind), (int) $row->target_id, $people);

            return ['id' => (int) $row->id, 'kind' => (string) $row->kind, 'title' => $title, 'app' => $isTop ? '' : $app->title, 'url' => $url, 'isOn' => !(int) $row->muted];
        }, $this->found['items']);
    }

    /** More pages of what was asked for last, or '' when there is only one. */
    public function pages(): string
    {
        $pagination = new Pagination($this->found['total'] ?? 0, $this->start, self::LIMIT);

        foreach (array_filter(['show' => $this->shown === 'all' ? '' : $this->shown]) as $name => $value) {
            $pagination->setAdditionalUrlParam($name, $value);
        }

        return $pagination->pagesTotal > 1 ? $pagination->getPagesLinks() : '';
    }

    /** The form with the settings. */
    public function form(): FormPage
    {
        return (new FormPage($this->component, $this->user, null, $this->component->messageForm()->build($this->user), 'message.save', [], ''))->withButton(Text::_('JSAVE'), false);
    }

    /**
     * What a person can still see of it.
     *
     * @param array<int, string> $people
     *
     * @return array{string, string, bool} Title, address, and whether it is an App
     */
    private function place(AppDefinition $app, FollowKind $kind, int $id, array $people): array
    {
        $policy = $this->component->policy();

        if (!$policy->can($this->user, Ability::ViewApp, $app)) {
            return ['', '', true];
        }

        $what = match ($kind) {
            FollowKind::Category => $policy->viewableCategories($this->user, $app)->get($id),
            FollowKind::Record   => $this->component->finder()->find($id, $this->user),
            default              => null,
        };

        return match (true) {
            $kind === FollowKind::App    => [$app->title, RouteHelper::records($app), true],
            $kind === FollowKind::Author => [$people[$id] ?? '', '', false],
            $what === null               => ['', '', true],
            $kind === FollowKind::Record => [$what->title, RouteHelper::record($what, $app), false],
            default                      => [$what->title, RouteHelper::category($what, $app), false],
        };
    }
}

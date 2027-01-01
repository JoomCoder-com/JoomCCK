<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Controller;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Access\AccessDenied;
use JoomCoder\Component\Joomcck\Administrator\Activity\FollowKind;
use JoomCoder\Component\Joomcck\Administrator\Record\Record;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Category;
use JoomCoder\Component\Joomcck\Site\Helper\RouteHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;

\defined('_JEXEC') or die;

/** Following an App, a category, a record or its author. It works for the script of the page, and for a plain form without one. */
class FollowController extends BaseController
{
    use AnswersJson;

    public function set(): void
    {
        $isScript = $this->input->getCmd('format', '') === 'json';
        $wanted   = $this->input->post->getInt('on', 0) === 1;
        $work     = function () use ($wanted): array {
            [$kind, $app, $what] = $this->subject();
            $follows             = $this->app->bootComponent('com_joomcck')->follows();
            $follows->set($this->app->getIdentity(), $app, $kind, $what, $wanted);

            return [$kind, $app, $what];
        };
        $text = static fn (FollowKind $kind) => Text::_($wanted ? 'COM_JOOMCCK_FOLLOWED_' . strtoupper($kind->value) : 'COM_JOOMCCK_UNFOLLOWED');

        if ($isScript) {
            $this->demandToken();
            [$kind] = $this->attempt($work);
            $this->answer(200, ['data' => ['isOn' => $wanted, 'text' => $text($kind)]]);
        }

        $this->checkToken();
        [$kind, $app, $what] = $work();

        $this->setRedirect(match (true) {
            $what instanceof Record   => RouteHelper::record($what, $app),
            $what instanceof Category => RouteHelper::category($what, $app),
            default                   => RouteHelper::records($app),
        }, $text($kind));
    }

    /**
     * What the request names, when this person can see it. An author is named by one of their records, so nobody finds
     * out which accounts there are.
     *
     * @return array{FollowKind, AppDefinition, Record|Category|null}
     */
    private function subject(): array
    {
        $component = $this->app->bootComponent('com_joomcck');
        $user      = $this->app->getIdentity();
        $id        = $this->input->post->getInt('id', 0);
        $kind      = FollowKind::tryFrom($this->input->post->getCmd('kind', '')) ?? throw self::notFound();

        if ($user->guest) {
            throw new AccessDenied();
        }

        $what = match ($kind) {
            FollowKind::App      => null,
            FollowKind::Category => $component->structure()->category($id) ?? throw self::notFound(),
            default              => $component->finder()->find($id, $user) ?? throw self::notFound(),
        };
        $app = $component->structure()->app($what->appId ?? $id);

        if (
            $app === null || !$component->policy()->can($user, Ability::ViewApp, $app)
            || ($what instanceof Category && $component->policy()->viewableCategories($user, $app)->get($what->id) === null)
        ) {
            throw self::notFound();
        }

        return [$kind, $app, $what];
    }

    private static function notFound(): \RuntimeException
    {
        return new \RuntimeException(Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'), 404);
    }
}

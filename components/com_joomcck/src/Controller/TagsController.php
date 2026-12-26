<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Controller;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Record\Tag;
use Joomla\CMS\MVC\Controller\BaseController;

\defined('_JEXEC') or die;

class TagsController extends BaseController
{
    /** Tags with the typed letters in them, for people who may tag this record or add one here. */
    public function suggest(): void
    {
        $component = $this->app->bootComponent('com_joomcck');
        $user      = $this->app->getIdentity();
        $id        = $this->input->getInt('id', 0);
        $record    = $id > 0 ? $component->finder()->find($id, $user) : null;
        $app       = $component->structure()->app($record->appId ?? $this->input->getInt('app_id', 0));
        $type      = $component->structure()->type($record->typeId ?? $this->input->getInt('type_id', 0));
        $may       = $component->policy()->can($user, Ability::TagRecord, $app, $type, $record)
            && ($record !== null || ($id === 0 && $component->policy()->can($user, Ability::CreateRecord, $app, $type)));

        $tags = $may ? $component->tagChoice()->offer($app, $user, $this->input->getString('like', '')) : [];

        $this->app->setHeader('status', $may ? '200' : '403', true);
        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->setHeader('Cache-Control', 'no-store', true);
        $this->app->sendHeaders();
        echo json_encode(array_map(static fn (Tag $tag) => ['value' => $tag->title, 'text' => $tag->title], $tags), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        $this->app->close();
    }
}

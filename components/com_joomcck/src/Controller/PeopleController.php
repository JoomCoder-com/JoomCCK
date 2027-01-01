<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Controller;

use Joomla\CMS\MVC\Controller\BaseController;

\defined('_JEXEC') or die;

class PeopleController extends BaseController
{
    /** People with the typed letters in their name, for those who may say whose record it is. */
    public function suggest(): void
    {
        $component = $this->app->bootComponent('com_joomcck');
        $app       = $component->structure()->app($this->input->getInt('app_id', 0));
        $like      = trim($this->input->getString('like', ''));
        $may       = $app !== null && $component->policy()->canSet($this->app->getIdentity(), 'created_by', $app, null);
        $found     = [];

        foreach ($may && $like !== '' ? $component->people()->find($like) : [] as $id => $name) {
            $found[] = ['value' => (string) $id, 'text' => $name];
        }

        $this->app->setHeader('status', $may ? '200' : '403', true);
        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->setHeader('Cache-Control', 'no-store', true);
        $this->app->sendHeaders();
        echo json_encode($found, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        $this->app->close();
    }
}

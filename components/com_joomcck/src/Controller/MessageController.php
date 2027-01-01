<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Controller;

use JoomCoder\Component\Joomcck\Administrator\Access\AccessDenied;
use JoomCoder\Component\Joomcck\Administrator\Record\InvalidRecord;
use JoomCoder\Component\Joomcck\Site\Helper\RouteHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;

\defined('_JEXEC') or die;

/** What people do with their own messages. Every task is about who is logged in, and nobody else can be named. */
class MessageController extends BaseController
{
    use AnswersJson;

    /** Marks one message as read, or all of them. */
    public function read(): void
    {
        $this->app->bootComponent('com_joomcck')->messages()->read($this->person(), $this->input->post->getUint('id', 0));
        $this->back('COM_JOOMCCK_MESSAGES_READ');
    }

    /** Deletes one message, or all that are read. */
    public function remove(): void
    {
        $this->app->bootComponent('com_joomcck')->messages()->remove($this->person(), $this->input->post->getUint('id', 0));
        $this->back('COM_JOOMCCK_MESSAGES_REMOVED');
    }

    /** Takes something off the list of what they follow. */
    public function forget(): void
    {
        $this->app->bootComponent('com_joomcck')->follows()->forget($this->person(), $this->input->post->getUint('id', 0));
        $this->back('COM_JOOMCCK_FOLLOW_REMOVED', ['show' => 'following']);
    }

    /** Takes the form in which they say what they want to hear. */
    public function save(): void
    {
        $this->demandToken();
        $this->attempt(function (): never {
            $user = $this->app->getIdentity();

            if ($user->guest) {
                throw new AccessDenied();
            }

            try {
                $this->app->bootComponent('com_joomcck')->messageForm()->save((array) json_decode($this->input->post->get('data', '', 'raw'), true, 8), $user);
            } catch (InvalidRecord $error) {
                $this->answer(422, ['errors' => $error->errors]);
            }

            $this->app->enqueueMessage(Text::_('COM_JOOMCCK_MESSAGES_SAVED'));
            $this->keepMessages();
            $this->answer(200, ['data' => ['url' => RouteHelper::messages(['show' => 'settings'])]]);
        });
    }

    private function person(): int
    {
        $this->checkToken();
        $user = $this->app->getIdentity();

        return $user->guest ? throw new AccessDenied() : (int) $user->id;
    }

    /** To the same page of the list. */
    private function back(string $text, array $query = []): void
    {
        $this->setRedirect(RouteHelper::messages($query + array_filter([
            'show'  => $this->input->post->getCmd('show', '') === 'new' ? 'new' : '',
            'start' => $this->input->post->getUint('start', 0),
        ])), Text::_($text));
    }
}

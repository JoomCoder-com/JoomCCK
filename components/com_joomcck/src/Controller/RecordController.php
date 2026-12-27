<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Controller;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Access\AccessDenied;
use JoomCoder\Component\Joomcck\Administrator\Record\InvalidRecord;
use JoomCoder\Component\Joomcck\Site\Helper\RouteHelper;
use JoomCoder\Component\Joomcck\Site\Model\FormModel;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Session\Session;

\defined('_JEXEC') or die;

class RecordController extends BaseController
{
    use AnswersJson;

    /** Takes the form of a record. Whatever goes wrong, the page stays, with all that was typed. */
    public function save(): void
    {
        if (!$this->checkToken('post', false)) {
            // Often only the session is over: with the new token the form tries once more.
            $this->answer(403, ['errors' => ['' => [Text::_('JINVALID_TOKEN_NOTICE')]], 'token' => Session::getFormToken()]);
        }

        /** @var FormModel $model */
        $model  = $this->getModel('Form', 'Site');
        $post   = $this->input->post;
        $record = null;

        try {
            [$app, $type, $record] = $model->getSubject();

            $component = $this->app->bootComponent('com_joomcck');
            $input     = (array) json_decode($post->get('data', '', 'raw'), true, 16);
            $id        = $component->saver()->save($app, $type, $record, ['captcha' => $post->get('captcha', '', 'raw')] + $input, $this->app->getIdentity(), $model->getWanted());
        } catch (InvalidRecord $error) {
            // They see the message about a newer version now, so the next save counts.
            $this->answer(422, ['errors' => $error->errors] + (isset($error->errors['version']) ? ['version' => (string) $record?->version] : []));
        } catch (AccessDenied) {
            $this->answer(403, ['errors' => ['' => [Text::_($this->app->getIdentity()->guest ? 'COM_JOOMCCK_ERROR_SESSION' : 'JERROR_ALERTNOAUTHOR')]]]);
        } catch (\Throwable $error) {
            Log::add('record.save: ' . $error->getMessage() . ' in ' . $error->getFile() . ':' . $error->getLine(), Log::ERROR, 'com_joomcck');
            $this->answer($error->getCode() === 404 ? 404 : 500, ['errors' => ['' => [Text::_($error->getCode() === 404 ? 'COM_JOOMCCK_ERROR_NOT_FOUND' : 'COM_JOOMCCK_ERROR_SERVER')]]]);
        }

        $saved = $component->finder()->find($id, $this->app->getIdentity());

        // Joomla shows the message on the next page.
        $this->app->enqueueMessage(Text::_($saved?->state === 1 ? 'COM_JOOMCCK_SAVED' : 'COM_JOOMCCK_SAVED_REVIEW'));
        $this->app->getSession()->set('application.queue', $this->app->getMessageQueue());
        $this->answer(200, ['data' => ['id' => $id, 'url' => $saved ? RouteHelper::record($saved, $app) : RouteHelper::records($app)]]);
    }

    /** Adds tags on the page of a record, or takes one away. */
    public function tags(): void
    {
        $this->checkToken();

        $component = $this->app->bootComponent('com_joomcck');
        $user      = $this->app->getIdentity();
        $record    = $component->finder()->find($this->input->post->getInt('id', 0), $user);

        if ($record === null) {
            throw new \RuntimeException(Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'), 404);
        }

        $app    = $component->structure()->app($record->appId);
        $remove = $this->input->post->getInt('remove', 0);

        try {
            // The button "remove" only removes: a tag that is typed in but not added yet is not meant.
            $component->saver()->changeTags($app, $record, $remove > 0 ? [] : $this->input->post->get('tags', [], 'array'), [$remove], $user);
            $this->setMessage(Text::_('COM_JOOMCCK_TAGS_SAVED'));
        } catch (InvalidRecord $error) {
            $this->setMessage(implode(' ', $error->messages), 'error');
        }

        $this->setRedirect(RouteHelper::record($record, $app));
    }

    /** Takes the stars of this person for a record, or takes them back. */
    public function rate(): void
    {
        $this->checkToken();

        $component = $this->app->bootComponent('com_joomcck');
        $user      = $this->app->getIdentity();
        $record    = $component->finder()->find($this->input->post->getInt('id', 0), $user);

        if ($record === null) {
            throw new \RuntimeException(Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'), 404);
        }

        $app = $component->structure()->app($record->appId);

        try {
            if ($this->input->post->getInt('remove', 0) === 1) {
                $component->ratings()->withdraw($app, $record, $user);
                $this->setMessage(Text::_('COM_JOOMCCK_RATE_REMOVED'));
            } else {
                $component->ratings()->rate($app, $record, $this->input->post->get('stars', [], 'array'), $user);
                $this->setMessage(Text::_('COM_JOOMCCK_RATED'));
            }
        } catch (InvalidRecord $error) {
            $this->setMessage(implode(' ', $error->messages), 'error');
        }

        $this->setRedirect(RouteHelper::record($record, $app));
    }

    public function trash(): void
    {
        $this->checkToken();

        $component = $this->app->bootComponent('com_joomcck');
        $user      = $this->app->getIdentity();
        $record    = $component->finder()->find($this->input->post->getInt('id', 0), $user);

        if ($record === null) {
            throw new \RuntimeException(Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'), 404);
        }

        $app = $component->structure()->app($record->appId);
        $component->policy()->demand($user, Ability::DeleteRecord, $app, null, $record);
        $component->saver()->setState($app, $record, -2, $user);

        $this->setRedirect(RouteHelper::records($app), Text::_('COM_JOOMCCK_TRASHED'));
    }
}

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
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Arrangement;
use JoomCoder\Component\Joomcck\Administrator\Structure\TypeDefinition;
use JoomCoder\Component\Joomcck\Site\Helper\RouteHelper;
use JoomCoder\Component\Joomcck\Site\Model\FormModel;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;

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
            $form      = $model->getDefinition();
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

        $user   = $this->app->getIdentity();
        $saved  = $component->finder()->find($id, $user);
        $stored = $component->finder()->stored($id);
        $link   = Uri::getInstance()->toString(['scheme', 'host', 'port']) . RouteHelper::record($stored, $app);
        $own    = $component->afterSaving()->message($form, $app, $stored, $user, $link);
        $isSeen = $saved?->state === 1;

        // Joomla shows the messages on the next page.
        $this->app->enqueueMessage($own ?: Text::_($isSeen ? 'COM_JOOMCCK_SAVED' : 'COM_JOOMCCK_SAVED_REVIEW'));

        if ($own !== '' && !$isSeen) {
            $this->app->enqueueMessage(Text::_('COM_JOOMCCK_SAVED_WAITS'));
        }

        $component->afterSaving()->mail($form, $app, $stored, $record === null, $user, $link);
        $this->app->getSession()->set('application.queue', $this->app->getMessageQueue());
        $this->answer(200, ['data' => ['id' => $id, 'url' => $this->next($form, $app, $type, $record === null) ?: ($saved ? RouteHelper::record($saved, $app) : RouteHelper::records($app))]]);
    }

    /** Where the form sends people who saved it, or '' for the page of the record. */
    private function next(Arrangement $form, AppDefinition $app, TypeDefinition $type, bool $isNew): string
    {
        $post = $this->input->post;
        $from = base64_decode($post->get('return', '', 'base64'), true);

        return match ((string) $form->params->get('after', '')) {
            'list'  => RouteHelper::records($app),
            'again' => $isNew ? RouteHelper::form($app, $type->id, categoryId: $post->getInt('category_id', 0), form: $this->input->getCmd('form', '')) : '',
            // It comes from the browser: only pages of this website count.
            'back'  => $from && Uri::isInternal($from) ? $from : '',
            'url'   => Route::_((string) $form->params->get('after_url', ''), false),
            default => '',
        };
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

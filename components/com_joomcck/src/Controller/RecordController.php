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
use JoomCoder\Component\Joomcck\Administrator\Record\Preview;
use JoomCoder\Component\Joomcck\Administrator\Record\Record;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Arrangement;
use JoomCoder\Component\Joomcck\Administrator\Structure\TypeDefinition;
use JoomCoder\Component\Joomcck\Site\Helper\FormPage;
use JoomCoder\Component\Joomcck\Site\Helper\RouteHelper;
use JoomCoder\Component\Joomcck\Site\Model\FormModel;
use JoomCoder\Component\Joomcck\Site\Model\RecordModel;
use Joomla\CMS\HTML\HTMLHelper;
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
        $component = $this->app->bootComponent('com_joomcck');
        $user      = $this->app->getIdentity();

        // The button that was pressed, when it is not the usual one
        $then = $this->input->post->getCmd('then', '');

        [$app, $type, $record, $form, $id] = $this->take(function (AppDefinition $app, TypeDefinition $type, ?Record $record, Arrangement $form, array $input) use ($component, $user, $then): int {
            $id = $then === 'copy' && $record !== null
                ? $component->saver()->copy($app, $type, $record, $input, $user, $form->alias)
                : $component->saver()->save($app, $type, $record, $input, $user, $form->alias);
            $component->drafts()->drop($app, $type, $record, $form, $user);

            return $id;
        });

        $saved  = $component->finder()->find($id, $user);
        $stored = $component->finder()->stored($id);
        $link   = Uri::getInstance()->toString(['scheme', 'host', 'port']) . RouteHelper::record($stored, $app);
        $own    = $component->afterSaving()->message($form, $app, $stored, $user, $link);
        $isSeen = $saved?->state === 1;
        $isNew  = $record === null || $id !== $record->id;
        $text   = $isNew && $record !== null ? 'COM_JOOMCCK_COPIED' : 'COM_JOOMCCK_SAVED';

        // Joomla shows the messages on the next page.
        $this->app->enqueueMessage($own ?: Text::_($isSeen ? $text : 'COM_JOOMCCK_SAVED_REVIEW'));

        if ($own !== '' && !$isSeen) {
            $this->app->enqueueMessage(Text::_('COM_JOOMCCK_SAVED_WAITS'));
        }

        $component->afterSaving()->mail($form, $app, $stored, $isNew, $user, $link);
        $this->app->getSession()->set('application.queue', $this->app->getMessageQueue());
        $this->answer(200, ['data' => ['id' => $id, 'url' => ($this->go($then, $app, $type, $stored) ?: $this->next($form, $app, $type, $isNew)) ?: ($saved ? RouteHelper::record($saved, $app) : RouteHelper::records($app))]]);
    }

    /** Keeps what is filled in now until it is saved, or forgets it. Nothing is checked, and only this person gets it back. */
    public function draft(): void
    {
        $drafts = $this->app->bootComponent('com_joomcck')->drafts();
        $user   = $this->app->getIdentity();

        $this->take(function (AppDefinition $app, TypeDefinition $type, ?Record $record, Arrangement $form, array $input, FormModel $model) use ($drafts, $user): void {
            if ($this->input->post->getInt('drop', 0) === 1) {
                $drafts->drop($app, $type, $record, $form, $user);
                $this->answer(200, ['data' => '']);
            }

            if ($drafts->areKept($type, $user)) {
                $drafts->keep($app, $type, $record, $form, $model->getForm(), $input, $user);
            } else {
                throw new AccessDenied();
            }
        });

        // The time as the rest of the website shows it, not by the clock of the computer.
        $this->answer(200, ['data' => Text::sprintf('COM_JOOMCCK_DRAFT_KEPT', HTMLHelper::_('date', 'now', Text::_('COM_JOOMCCK_TIME_FORMAT')))]);
    }

    /** One question about a record, to be answered where people read the answer. */
    public function question(): void
    {
        $this->attempt(function (): void {
            /** @var FormModel $model */
            $model                 = $this->getModel('Form', 'Site');
            [$app, $type, $record] = $model->getSubject();
            $component             = $this->app->bootComponent('com_joomcck');
            $user                  = $this->app->getIdentity();
            $path                  = $this->input->getString('path', '');
            $question              = $record ? $component->saver()->question($app, $type, $record, $path, $user) : throw new AccessDenied();
            $page                  = FormPage::ofRecord($component, $user, $app, $type, $record, $question, '', '', ['path' => $path], 'record.change');

            $this->answer(200, ['data' => [
                'title'   => $record->title,
                'path'    => $path,
                'note'    => $record->state === 1 && $component->saver()->needsApproval($app, $type, $user) ? Text::_('COM_JOOMCCK_CHANGE_WAITS') : '',
                'page'    => $page->settings(),
                // Two texts of the dialog around it
                'more'    => Text::_('COM_JOOMCCK_CHANGE_MORE'),
                'unsaved' => Text::_('COM_JOOMCCK_CHANGE_UNSAVED'),
            ]]);
        });
    }

    /** Takes the answer to it. */
    public function change(): void
    {
        $component = $this->app->bootComponent('com_joomcck');
        $user      = $this->app->getIdentity();
        $path      = $this->input->post->getString('path', '');

        [$app, , $record, $form, $isChanged] = $this->take(static fn (AppDefinition $app, TypeDefinition $type, ?Record $record, Arrangement $form, array $input): bool => $record !== null
            ? $component->saver()->change($app, $type, $record, $path, $input, $user)
            : throw new AccessDenied());

        $saved = $component->finder()->find($record->id, $user);

        if ($isChanged) {
            $stored = $component->finder()->stored($record->id);
            $link   = Uri::getInstance()->toString(['scheme', 'host', 'port']) . RouteHelper::record($stored, $app);
            $component->afterSaving()->mail($form, $app, $stored, false, $user, $link);
        }

        $waits = $record->state === 1 && $saved?->state !== 1;
        $this->answer(200, ['data' => [
            'text' => Text::_($waits ? 'COM_JOOMCCK_SAVED_REVIEW' : 'COM_JOOMCCK_SAVED'),
            // The page they are on is gone for them when they can't see the record any more.
            'url'  => $saved === null ? RouteHelper::records($app) : '',
        ]]);
    }

    /** The page the record would have, as a page without menus and modules. Nothing is saved. */
    public function preview(): void
    {
        $saver = $this->app->bootComponent('com_joomcck')->saver();
        $user  = $this->app->getIdentity();

        $preview = $this->take(static fn (AppDefinition $app, TypeDefinition $type, ?Record $record, Arrangement $form, array $input): Preview => (int) $type->params->get('preview', 1) === 1
            ? $saver->preview($app, $type, $record, $input, $user, $form->alias)
            : throw new AccessDenied())[4];

        /** @var RecordModel $model */
        $model = $this->getModel('Record', 'Site');
        $model->showPreview($preview);

        $view           = $this->getView('Record', 'html');
        $view->document = $this->app->getDocument();
        $view->setModel($model, true);
        $this->app->setHeader('Cache-Control', 'no-store', true);
        $view->display();
    }

    /**
     * Gives what a form sent to some work, and answers for it when that is refused.
     *
     * @param callable(AppDefinition, TypeDefinition, ?Record, Arrangement, array, FormModel): mixed $work
     *
     * @return array{AppDefinition, TypeDefinition, ?Record, Arrangement, mixed} The last one is what the work returned
     */
    private function take(callable $work): array
    {
        if (!$this->checkToken('post', false)) {
            // Often only the session is over: with the new token the form tries once more.
            $this->answer(403, ['errors' => ['' => [Text::_('JINVALID_TOKEN_NOTICE')]], 'token' => Session::getFormToken()]);
        }

        return $this->attempt(function () use ($work): array {
            /** @var FormModel $model */
            $model                 = $this->getModel('Form', 'Site');
            $post                  = $this->input->post;
            [$app, $type, $record] = $model->getSubject();
            $form                  = $model->getDefinition();
            $input                 = ['captcha' => $post->get('captcha', '', 'raw')] + (array) json_decode($post->get('data', '', 'raw'), true, 16);

            try {
                return [$app, $type, $record, $form, $work($app, $type, $record, $form, $input, $model)];
            } catch (InvalidRecord $error) {
                // They see the message about a newer version now, so the next save counts.
                $this->answer(422, ['errors' => $error->errors] + (isset($error->errors['version']) ? ['version' => (string) $record?->version] : []));
            }
        });
    }

    /** Does some work for a script on the page, and tells it what went wrong. */
    private function attempt(callable $work): mixed
    {
        try {
            return $work();
        } catch (AccessDenied) {
            $this->answer(403, ['errors' => ['' => [Text::_($this->app->getIdentity()->guest ? 'COM_JOOMCCK_ERROR_SESSION' : 'JERROR_ALERTNOAUTHOR')]]]);
        } catch (\LengthException) {
            $this->answer(413, ['errors' => ['' => [Text::_('COM_JOOMCCK_FORM_FAILED')]]]);
        } catch (\Throwable $error) {
            Log::add('A form of a record: ' . $error->getMessage() . ' in ' . $error->getFile() . ':' . $error->getLine(), Log::ERROR, 'com_joomcck');
            $this->answer($error->getCode() === 404 ? 404 : 500, ['errors' => ['' => [Text::_($error->getCode() === 404 ? 'COM_JOOMCCK_ERROR_NOT_FOUND' : 'COM_JOOMCCK_ERROR_SERVER')]]]);
        }
    }

    /** Where a button leads, or '' when it does not say, or when this person can't go there. */
    private function go(string $then, AppDefinition $app, TypeDefinition $type, Record $saved): string
    {
        $policy = $this->app->bootComponent('com_joomcck')->policy();
        $user   = $this->app->getIdentity();

        return match (true) {
            // A copy is made to be changed.
            \in_array($then, ['stay', 'copy'], true) && $policy->can($user, Ability::EditRecord, $app, $type, $saved) => RouteHelper::form($app, $type->id, $saved->id, form: $this->formFor($app, $type, false)),
            $then === 'another' && $policy->can($user, Ability::CreateRecord, $app, $type)                            => $this->nextNew($app, $type),
            default                                                                                                  => '',
        };
    }

    /** The empty form once more */
    private function nextNew(AppDefinition $app, TypeDefinition $type): string
    {
        return RouteHelper::form($app, $type->id, categoryId: $this->input->post->getInt('category_id', 0), form: $this->formFor($app, $type, true));
    }

    private function formFor(AppDefinition $app, TypeDefinition $type, bool $isNew): string
    {
        return $this->app->bootComponent('com_joomcck')->formChoice()->again($app, $type, $isNew, $this->app->getIdentity(), $this->input->getCmd('form', ''));
    }

    /** Where the form sends people who saved it, or '' for the page of the record. */
    private function next(Arrangement $form, AppDefinition $app, TypeDefinition $type, bool $isNew): string
    {
        $post = $this->input->post;
        $from = base64_decode($post->get('return', '', 'base64'), true);

        return match ((string) $form->params->get('after', '')) {
            'list'  => RouteHelper::records($app),
            'again' => $isNew ? $this->nextNew($app, $type) : '',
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

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Controller;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Record\InvalidRecord;
use JoomCoder\Component\Joomcck\Site\Helper\RouteHelper;
use JoomCoder\Component\Joomcck\Site\Model\FormModel;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;

\defined('_JEXEC') or die;

class RecordController extends BaseController
{
    public function save(): void
    {
        $this->checkToken();

        /** @var FormModel $model */
        $model                 = $this->getModel('Form', 'Site');
        [$app, $type, $record] = $model->getSubject();
        $component             = $this->app->bootComponent('com_joomcck');
        $input                 = $this->input->post->get('jform', [], 'array');
        $key                   = FormModel::stateKey($app->id, $type->id, $record?->id ?? 0);

        try {
            $id = $component->saver()->save($app, $type, $record, $input, $this->app->getIdentity());
        } catch (InvalidRecord $error) {
            foreach ($error->messages as $message) {
                $this->app->enqueueMessage($message, 'error');
            }

            $this->app->setUserState($key, $input);
            $this->setRedirect(RouteHelper::form($app, $type->id, $record?->id ?? 0));

            return;
        }

        $this->app->setUserState($key, null);
        $saved = $component->finder()->find($id, $this->app->getIdentity());

        $this->setRedirect(
            $saved ? RouteHelper::record($saved, $app) : RouteHelper::records($app),
            Text::_($saved?->state === 1 ? 'COM_JOOMCCK_SAVED' : 'COM_JOOMCCK_SAVED_REVIEW')
        );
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

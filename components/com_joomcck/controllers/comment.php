<?php
/**
 * Joomcck by joomcoder
 * a component for Joomla! 1.7 - 2.5 CMS (http://www.joomla.org)
 * Author Website: https://www.joomcoder.com/
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

defined('_JEXEC') or die();
jimport('mint.mvc.controller.form');
class JoomcckControllerComment extends MControllerForm
{

	public function __construct($config = array())
	{
		parent::__construct($config);

		if(!$this->input)
		{
			$this->input = \Joomla\CMS\Factory::getApplication()->input;
		}
	}
	public function save($key = null, $urlVar = null)
	{

		$this->view_list = 'record';
		$this->view_item = 'record';

		$form = $this->input->post->get('jform', array(), 'array');
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
		$id   = (int) ($form['id'] ?? 0);

		// An existing comment always keeps its record, parent and author: take them from the
		// stored row, never from the request.
		$stored = NULL;
		if ($id)
		{
			$stored = $this->_loadStoredComment($id);
			if (!$stored)
			{
				throw new Exception(\Joomla\CMS\Language\Text::_('JLIB_APPLICATION_ERROR_SAVE_NOT_PERMITTED'), 403);
			}
			$form['record_id'] = $stored->record_id;
		}

		$record = MModelBase::getInstance('Record', 'JoomcckModel')->getItem((int) ($form['record_id'] ?? 0));
		if (empty($record->id))
		{
			throw new Exception(\Joomla\CMS\Language\Text::_('JLIB_APPLICATION_ERROR_SAVE_NOT_PERMITTED'), 403);
		}
		$section = MModelBase::getInstance('Section', 'JoomcckModel')->getItem($record->section_id);
		$type = MModelBase::getInstance('Form', 'JoomcckModel')->getRecordType($record->type_id);

		CEmeraldHelper::allowType('comment', $type, $user->id, $section, true, '', $record->user_id);

		$form = $this->_sanitizeData($form, $stored, $record, $type, $section);
		$this->input->post->set('jform', $form);
		$this->input->set('jform', $form);

		if (!empty($form['id']) || $this->input->getCmd('view') == 'comment')
		{
			$this->view_list = 'comment';
			$this->view_item = 'comment';
			$this->input->set('id', $form['id']);
		}
		else
			$this->input->set('id', 0);

		parent::save($key, $urlVar);
	}

	public function postSaveHook(MModelBase $model, $validData = array())
	{

		$record = \Joomla\CMS\Table\Table::getInstance('Record', 'JoomcckTable');
		$record->load($validData['record_id']);
		$validData['record'] = $record->getProperties();

		if ($this->input->getInt('is_new'))
		{
			CEventsHelper::notify('record', CEventsHelper::_COMMENT_NEW, $validData['record_id'], $this->input->getInt('section_id'), $this->input->getInt('cat_id'), $model->getState('comment.id'), 0, $validData);
			ATlog::log($record, ATlog::COM_NEW, $model->getState('comment.id'));

			$type = ItemsStore::getType($record->type_id);
			if($model->getState()->get('comment.id') && $type->params->get('comments.comments_approve_public', 0) == 1)
			{
				$table = $model->getTable();
				$table->load($model->getState()->get('comment.id'));
				$table->published = 0;
				$table->store();
			}

			//CEmeraldHelper::countLimit('type', 'comment', $type, \Joomla\CMS\Factory::getApplication()->getIdentity()->get('id'));
		}
		else if ($this->input->getInt('is_edited'))
		{
			CEventsHelper::notify('record', CEventsHelper::_COMMENT_EDITED, $validData['record_id'], $this->input->getInt('section_id'), $this->input->getInt('cat_id'), $model->getState('comment.id'), 0, $validData);
			ATlog::log($record, ATlog::COM_EDIT, $model->getState('comment.id'));
		}
		else
		{
			if ($validData['parent_id'])
			{
				$comment = \Joomla\CMS\Table\Table::getInstance('Cobcomments', 'JoomcckTable');
				$comment->load($validData['parent_id']);

				if ($comment->user_id)
				{
					CEventsHelper::notify('record', CEventsHelper::_COMMENT_REPLY, $validData['record_id'], $this->input->getInt('section_id'), $this->input->getInt('cat_id'), $validData['parent_id'], 0, $validData, 2, $comment->user_id);
				}
			}
			ATlog::log($record, ATlog::COM_NEW, $model->getState('comment.id'));
		}

		if (isset($validData['subscribe']))
		{
			CSubscriptionsHelper::subscribe_record($validData['record_id']);
		}


		$model_record = MModelBase::getInstance('Record', 'JoomcckModel');
		$model_record->onComment($validData['record_id']);

		// close popup and reoad page after reply/edit comment
		if($this->input->getCmd('view') == 'comment')
		{
			// The dialog is an iziModal iframe (Joomcck.editComment); reloading the parent closes it.
			// Opened on its own, reload() would post the comment again in a loop: go to the record.
			$recordUrl = \Joomla\CMS\Router\Route::_(Url::record((int) $validData['record_id']), FALSE);
			echo '<script type="text/javascript">if (window.parent !== window) { parent.window.location.reload(); }'
				. ' else { window.location.replace(' . json_encode($recordUrl) . '); }</script>';
			\Joomla\CMS\Factory::getApplication()->close();
		}
	}

	public function cancel($key = null)
	{
		$this->view_list = 'records';
		parent::cancel($key);
	}

	/**
	 * A new comment (or reply) may be posted by anyone the record's type lets comment.
	 */
	protected function allowAdd($data = array())
	{
		$form   = $this->input->post->get('jform', array(), 'array');
		$record = ItemsStore::getRecord((int) ($data['record_id'] ?? $form['record_id'] ?? 0));

		if (empty($record->id))
		{
			return FALSE;
		}

		$type = ItemsStore::getType($record->type_id);
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		if (!$type->params->get('comments.comments'))
		{
			return FALSE;
		}

		// The record itself must be visible to the commenter.
		if (!in_array($record->access, $user->getAuthorisedViewLevels())
			&& !($record->user_id && $record->user_id == $user->get('id'))
			&& !MECAccess::allowCommentModer($type, $record))
		{
			return FALSE;
		}

		if (!($record->params instanceof \Joomla\Registry\Registry))
		{
			$record         = clone $record;
			$record->params = new \Joomla\Registry\Registry($record->params);
		}

		return (bool) MECAccess::allowCommentPost($type, $record);
	}

	/**
	 * An existing comment may only be changed by its author (when the type allows authors to
	 * edit) or by a comment moderator. Same rules as JoomcckModelComment::_prepareComent().
	 */
	protected function allowEdit($data = array(), $key = 'id')
	{
		$comment = $this->_loadStoredComment((int) ($data[$key] ?? 0));

		if (!$comment)
		{
			return FALSE;
		}

		return $this->_canEditComment($comment);
	}

	private function _canEditComment($comment)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
		$type = ItemsStore::getType($comment->type_id ?: ItemsStore::getRecord($comment->record_id)->type_id);

		if (MECAccess::allowCommentModer($type, $comment->record_id))
		{
			return TRUE;
		}

		if ($comment->user_id > 0 && $comment->user_id == $user->get('id')
			&& ($type->params->get('comments.comments_comment_author_edit') || $type->params->get('comments.comments_approve_author')))
		{
			return TRUE;
		}

		return FALSE;
	}

	private function _loadStoredComment($id)
	{
		if ($id <= 1)
		{
			// 0 = new, 1 = the tree root, which is never a real comment.
			return NULL;
		}

		$table = \Joomla\CMS\Table\Table::getInstance('Cobcomments', 'JoomcckTable');

		return $table->load($id) && $table->record_id ? $table : NULL;
	}

	/**
	 * Remove or overwrite everything in the posted form that the user may not set.
	 */
	private function _sanitizeData(array $form, $stored, $record, $type, $section)
	{
		$user   = \Joomla\CMS\Factory::getApplication()->getIdentity();
		$levels = $user->getAuthorisedViewLevels();
		$moder  = MECAccess::allowCommentModer($type, $record);

		// Set by the table, never by the request.
		unset($form['ip'], $form['published'], $form['langs'], $form['root_id'], $form['level'],
			$form['lft'], $form['rgt'], $form['rate'], $form['rate_num'], $form['attach_hit'],
			$form['type_id'], $form['section_id']);

		if (!in_array($type->params->get('comments.comments_access_access'), $levels))
		{
			unset($form['access']);
		}

		if (!in_array($type->params->get('comments.comments_private'), $levels))
		{
			unset($form['private']);
		}

		if ($stored)
		{
			$form['id']        = (int) $stored->id;
			$form['record_id'] = (int) $stored->record_id;
			$form['parent_id'] = (int) $stored->parent_id;
			$form['user_id']   = (int) $stored->user_id;

			// The author shown on a comment only changes when a moderator edits it.
			if (!$moder)
			{
				$form['name']  = $stored->name;
				$form['email'] = $stored->email;
			}

			return $form;
		}

		$form['id']      = 0;
		$form['user_id'] = (int) $user->get('id');

		if ($user->get('id'))
		{
			$form['name']  = CCommunityHelper::getName($user->get('id'), $section, array('nohtml' => 1));
			$form['email'] = $user->get('email');
		}

		// A reply must hang under a comment of the same record.
		$parent_id = (int) ($form['parent_id'] ?? 1);
		if ($parent_id > 1)
		{
			$parent = $this->_loadStoredComment($parent_id);
			if (!$parent || $parent->record_id != $record->id)
			{
				$parent_id = 1;
			}
		}
		$form['parent_id'] = $parent_id < 1 ? 1 : $parent_id;

		return $form;
	}

	protected function getRedirectToItemAppend($recordId = null, $urlVar = 'id')
	{
		return $this->getRedirectToListAppend($recordId = null, $urlVar = 'id');
	}

	protected function getRedirectToListAppend($recordId = null, $urlVar = 'id')
	{

		$tmpl = $this->input->getCmd('tmpl');
		$post_jform = $this->input->get('jform', array(), 'array');
		$record_id = $post_jform['record_id'];
		//		$secton_id		= $this->input->getCmd('section_id');
		$itemId = $this->input->getInt('Itemid');
		$append = '';

		if ($this->view_item == 'comment')
		{
			$append .= '&id=' . $post_jform['id'];
			$append .= '&record_id=' . $post_jform['record_id'];
		}
		else
		{
			$append .= '&id=' . $post_jform['record_id'];
		}

		if ($tmpl)
		{
			$append .= '&tmpl=' . $tmpl;
		}

		//		if ($type_id) {
		//			$append .= '&type_id='.$type_id;
		//		}
		//
		//		if ($secton_id) {
		//			$append .= '&section_id='.$secton_id;
		//		}


// 		if ($record_id)
// 		{
// 			$append .= '&id=' . $record_id;
// 		}

		if ($itemId)
		{
			$append .= '&Itemid=' . $itemId;
		}

		return $append;
	}

}

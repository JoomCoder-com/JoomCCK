<?php
/**
 * Joomcck by joomcoder
 * a component for Joomla! 1.7 - 2.5 CMS (http://www.joomla.org)
 * Author Website: https://www.joomcoder.com/
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license   GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

use Joomla\CMS\Factory;

defined('_JEXEC') or die();
jimport('mint.mvc.controller.form');
class JoomcckControllerForm extends MControllerForm
{

    /*public function getModel($name = '', $prefix = '', $config = array('ignore_request' => true))
    {
        if (empty($name))
        {
            $name = $this->context;
        }

        return parent::getModel($name, $prefix, $config);
    }*/

    public function __construct($config = array())
	{
		parent::__construct($config);

		if(!$this->input)
		{
			$this->input = \Joomla\CMS\Factory::getApplication()->input;
		}
	}

	public function save($key = NULL, $urlVar = NULL)
	{
		$this->view_list = 'records';

		$record  = $this->input->post->get('jform', array(), 'array');
		$user    = \Joomla\CMS\Factory::getApplication()->getIdentity();

		// The row that gets saved is the one named by the request's "id" (see
		// MControllerForm::save()). An existing record keeps its section and type.
		$record['id'] = $this->input->getInt('id');
		if($record['id'])
		{
			$stored = ItemsStore::getRecord($record['id']);
			if(empty($stored->id))
			{
				throw new Exception(\Joomla\CMS\Language\Text::_('JLIB_APPLICATION_ERROR_SAVE_NOT_PERMITTED'), 403);
			}
			$record['section_id'] = $stored->section_id;
			$record['type_id']    = $stored->type_id;
		}

		// A copy takes over the files of the record it is made from, so only someone who may edit
		// that record can copy it.
		if($this->getTask() == 'save2copy' && (!$record['id'] || !$this->allowEdit($record)))
		{
			throw new Exception(\Joomla\CMS\Language\Text::_('JLIB_APPLICATION_ERROR_SAVE_NOT_PERMITTED'), 403);
		}

		$section = ItemsStore::getSection($record['section_id']);
		$this->input->set('section_id', $section->id);
		$type = ItemsStore::getType($record['type_id']);
		$this->input->set('type_id', $type->id);
		$user_id = $user->get('id', @$record['user_id']);

		if($record['id'])
		{
			CEmeraldHelper::allowType('edit', $type, $user_id, $section, TRUE,
				'index.php?option=com_joomcck&view=form&id=' . $record['id'], @$record['user_id'], FALSE);
			$this->text_prefix = $type->params->get('submission.save_msg', 'JLIB_APPLICATION');
		}
		else
		{
			CEmeraldHelper::allowType('submit', $type, $user_id, $section, TRUE,
				'index.php?option=com_joomcck&view=form&section_id=' . $section->id . '&type_id=' . $type->id, @$record['user_id'], FALSE);
			$this->text_prefix = $type->params->get('submission.submit_msg', 'JLIB_APPLICATION');
		}

		$app = \Joomla\CMS\Factory::getApplication();
		if(!$app->getUserState('com_joomcck.edit.form.id'))
		{
			$app->setUserState('com_joomcck.edit.form.id', $record['id']);
		}

		$record = $this->_removeForbiddenFields($record, $type);
		$this->input->post->set('jform', $record);
		$this->input->set('jform', $record);

		$dispatcher = Factory::getApplication();
		\Joomla\CMS\Plugin\PluginHelper::importPlugin('mint');
		$dispatcher->triggerEvent('onBeforeArticleSaved', array(($record['id'] == 0), $record, $section, $type));

		parent::save($key, $urlVar);
	}

	public function postSaveHook(MModelBase $model, $validData = array())
	{
		$db           = \Joomla\CMS\Factory::getDbo();
		$user         = \Joomla\CMS\Factory::getApplication()->getIdentity();
		$fileds_model = MModelBase::getInstance('Fields', 'JoomcckModel');
		$record_id    = $model->getState('form.id');
		$table        = \Joomla\CMS\Table\Table::getInstance('Record_values', 'JoomcckTable');

		$type    = ItemsStore::getType($validData['type_id']);
		$section = ItemsStore::getSection($validData['section_id']);

		$record = \Joomla\CMS\Table\Table::getInstance('Record', 'JoomcckTable');
		$record->load($record_id);

		$fields = $fileds_model->getFormFields($validData['type_id'], $record_id, FALSE, json_decode($record->fields, TRUE));
		$method = (!empty($validData['id']) ? 'edit' : 'submit');
		$isnew  = empty($validData['id']);

		if(!$user->get('id') && $type->params->get('submission.public_edit'))
		{
			// This guest just saved the record, so the redirect may carry its edit key.
			$this->guestKeyAllowed = TRUE;
			$url = Url::edit($record_id . '&access_key=' . $record->access_key);

			Factory::getApplication()->enqueueMessage( \Joomla\CMS\Language\Text::sprintf('CEDITRECORDLINKALERT', \Joomla\CMS\HTML\HTMLHelper::link($url, \Joomla\CMS\Language\Text::_('CEDITLINK'))), 'warning');
		}

		// Delete values of fields that are deleted.
		/*
		$saved_fields = json_decode($record->fields, TRUE);
		$intersect = array_diff_key($saved_fields, $fields);
		if(!empty($intersect))
		{
			foreach($intersect AS $field_id => $field_data)
			{
				unset($saved_fields[$field_id]);
			}
			$record->fields = json_encode($saved_fields);
		}
		*/


		foreach($fields as $key => $field)
		{
			if($isnew)
			{
				// check if field is email and no user to send edit link
				if($field->type == 'email' && !$user->get('id') && $field->value && $type->params->get('submission.public_edit'))
				{
					$config  = \Joomla\CMS\Factory::getConfig();
					$subject = \Joomla\CMS\Mail\MailHelper::cleanSubject(\Joomla\CMS\Language\Text::sprintf('CEDITRECORDEMAIL', $type->name, $section->name));
					$body    = \Joomla\CMS\Mail\MailHelper::cleanBody(\Joomla\CMS\Language\Text::sprintf('CEDITREORDBODY', $type->name, $section->name, $config->get('sitename'),
						preg_replace('/\/$/iU', '', \Joomla\CMS\Uri\Uri::root(TRUE)) . $url));
					$mailer  = \Joomla\CMS\Factory::getMailer();
					$mailer->sendMail($config->get('mailfrom'), $config->get('fromname'),
						\Joomla\CMS\Mail\MailHelper::cleanAddress($field->value), $subject, $body);
					//JError::raiseNotice(100, $subject.$body);
				}

				if(!in_array($field->params->get('core.field_submit_access'), $user->getAuthorisedViewLevels()))
				{
					unset($fields[$key]);
					continue;
				}
			}
			else
			{
				if(!in_array($field->params->get('core.field_edit_access'), $user->getAuthorisedViewLevels()))
				{
					unset($fields[$key]);
					continue;
				}
			}

			if(!CEmeraldHelper::allowField($method, $field, $user->id, $section, $record, true, false))
			{
				if($field->params->get('emerald.field_' . $method . '_subscription'))
				{
					unset($fields[$key]);
					continue;
				}
			}

			$ids[] = $field->id;
		}

		$table->clean($record_id, $ids);

		// if it isNew record valid data haven't id put it in as new_id to get record id in onStoreValues
		// but why not to put it to ID and not check anything in store value?
		$validData['id'] = $record_id;

		foreach($fields as $field)
		{
			$values = $field->onStoreValues($validData, $record);
			settype($values, 'array');

			foreach($values as $key => $value)
			{
				$table->store_value($value, $key, $record, $field);
				$table->reset();
				$table->id = NULL;
			}

			if($values)
			{
				CEmeraldHelper::countLimit('field', $method, $field, $record);
			}
		}


		$categories = json_decode($record->categories, TRUE);
		if($categories)
		{
			settype($categories, 'array');

			$table_cat      = \Joomla\CMS\Table\Table::getInstance('CobCategory', 'JoomcckTable');
			$table_category = \Joomla\CMS\Table\Table::getInstance('Record_category', 'JoomcckTable');

			$cids = array();
			foreach($categories as $key => $category)
			{
				$table_cat->load($key);

				$array = array(
					'catid'      => $key,
					'section_id' => $record->section_id,
					'record_id'  => $record_id
				);
				$table_category->load($array);

				if(!$table_category->id)
				{
					$array['published']  = $table_cat->published;
					$array['access']     = $table_cat->access;
					$array['id']         = NULL;

					$table_category->save($array);
				}
				else
				{
					$table_category->published = $table_cat->published;
					$table_category->access = $table_cat->access;
					$table_category->store();
				}

				$cids[] = $key;

				$table_category->reset();
				$table_category->id = NULL;
			}

			if($cids)
			{
				$sql = 'DELETE FROM #__js_res_record_category WHERE record_id = ' . (int) $record_id . ' AND catid NOT IN (' . implode(',', \Joomla\Utilities\ArrayHelper::toInteger($cids)) . ')';
				$db->setQuery($sql);
				$db->execute();
			}
		}

		
		if(isset($validData['tags']) && $validData['tags'] != '')
		{
            $tag_table     = \Joomla\CMS\Table\Table::getInstance('Tags', 'JoomcckTable');
            $taghist_table = \Joomla\CMS\Table\Table::getInstance('Taghistory', 'JoomcckTable');

            $out = $data = $rtags = $tag_ids = [];

            $data['record_id']  = $record_id;
            $data['section_id'] = $validData['section_id'];
            $data['user_id']    = (int)@$validData['user_id'];

            $i = 0;
            foreach($validData['tags'] as $tag)
            {
                if(empty($tag))
                {
                    continue;
                }

                if($type->params->get('general.item_tags_max', 25) && $i > $type->params->get('general.item_tags_max', 25))
                {
                    break;
                }

                if(!preg_match("/^[0-9]*$/", $tag))
                {
                    $tag_table->reset();
                    $tag_table->id = NULL;
                    $tag_table->load(array(
                        'tag' => $tag
                    ));
                    if(!$tag_table->id)
                    {
                        $tag_table->save(array(
                            'tag' => $tag
                        ));
                    }
                    $tag = $tag_table->id;
                }


                $data['tag_id'] = $out[] = $tag;
                $taghist_table->reset();
                $taghist_table->id = NULL;
                $taghist_table->load($data);
                if(!$taghist_table->id)
                {
                    $taghist_table->save($data);
                }
                $tag_ids[] = $tag;
                $i++;
            }
            if(count($tag_ids)) {
                
                $sql = 'SELECT id, tag FROM #__js_res_tags WHERE id IN (' . implode(',', $tag_ids) . ')';
                $db->setQuery($sql);
                $rtags = $db->loadAssocList('id', 'tag');

                $sql = 'DELETE FROM #__js_res_tags_history WHERE record_id = ' . $record_id . ' AND tag_id NOT IN (' . implode(',', $tag_ids) . ')';
                $db->setQuery($sql);
                $db->execute();
            }

            $record->tags = count($rtags) ? json_encode($rtags) : '';
        }


		$posts = array();
		if($section->params->get('personalize.personalize') && $section->params->get('personalize.post_anywhere'))
		{
			$posts = $this->input->get('wheretopost', array(), 'array');
			if($posts)
			{
				$sql = "DELETE FROM `#__js_res_record_repost` WHERE record_id = $record_id AND is_reposted = 0";
				$db->setQuery($sql);
				$db->execute();

				$data = array('record_id' => $record_id, 'ctime' => \Joomla\CMS\Factory::getDate()->toSql(), 'is_reposted' => 0);
				foreach($posts as $pid)
				{
					$data['host_id'] = $pid;

					$post_table = \Joomla\CMS\Table\Table::getInstance('Reposts', 'JoomcckTable');
					$post_table->save($data);
					$post_table->reset();
				}
			}
			$sql = "SELECT host_id FROM `#__js_res_record_repost` WHERE record_id = " . (int) $record_id;
			$db->setQuery($sql);
			$posts = $db->loadColumn();
		}

		$record->repostedby = json_encode($posts);


		if($type->params->get('audit.versioning'))
		{
			$record->store();
			$versions = \Joomla\CMS\Table\Table::getInstance('Audit_versions', 'JoomcckTable');
			$version  = $versions->snapshot($validData['id'], $type);

			$record->version = $version;
		}

		if($record->parent_id && $type->params->get('properties.rate_access') == -1)
		{
			$query = "SELECT COUNT(*) as total, SUM(votes_result) / COUNT(*) AS rating
                FROM #__js_res_record WHERE parent_id = " . (int) $record->parent_id . " AND parent = 'com_joomcck'";
			$db->setQuery($query);
			$new = $db->loadObject();

			$query = "UPDATE #__js_res_record SET votes_result = " . (int)$new->rating . ",  votes = " . (int)$new->total . "
                WHERE id = " . (int) $record->parent_id;
			$db->setQuery($query);
			$db->execute();
		}

		if(!$isnew)
		{
			CEventsHelper::notify('record', CEventsHelper::_RECORD_EDITED, $validData['id'], $validData['section_id'], 0, 0, 0, $record->getProperties());
			ATlog::log($record, ATlog::REC_EDIT);

			// If joomcck article is acting lice a comment we have to add event alert that new comment has been added
			if($record->parent_id && $record->parent == 'com_joomcck')
			{
				$parent = ItemsStore::getRecord($record->parent_id);
				CEventsHelper::notify('record', CEventsHelper::_COMMENT_EDITED, $parent->id, $parent->section_id, 0, 0, 0, get_class_vars($parent));
			}
		}
		else
		{

			if($record->published == 1)
			{
				CEventsHelper::notify('category', CEventsHelper::_RECORD_NEW, $validData['id'], $validData['section_id'], 0, 0, 0, $record->getProperties());
			}
			else
			{
				CEventsHelper::notify('category', CEventsHelper::_RECORD_WAIT_APPROVE, $validData['id'], $validData['section_id'], 0, 0, 0, $record->getProperties());
			}

			ATlog::log($record, ATlog::REC_NEW);

			// event on parent or child added
			if($this->input->getInt('fand') && $this->input->getInt('field_id'))
			{
				$field = \Joomla\CMS\Table\Table::getInstance('Field', 'JoomcckTable');
				$field->load($this->input->getInt('field_id'));
				$field->params = new \Joomla\Registry\Registry($field->params);

				$fand = \Joomla\CMS\Table\Table::getInstance('Record', 'JoomcckTable');
				$fand->load($this->input->getInt('fand'));

				$fand->added = $record;
				$data        = $fand->getProperties();

				CEventsHelper::notify('record', $field->field_type . '_new', $fand->id, $fand->section_id, 0, 0, $this->input->getInt('field_id'), $data, $field->params->get('params.notify_add'));
			}

			CSubscriptionsHelper::auto_subscribe($record, $validData['section_id']);

			// If joomcck article is acting lice a comment we have to add event alert that new comment has been added
			if($record->parent_id && $record->parent == 'com_joomcck')
			{
				$parent = ItemsStore::getRecord($record->parent_id);
				CEventsHelper::notify('record', CEventsHelper::_COMMENT_NEW, $parent->id, $parent->section_id, 0, 0, 0, get_class_vars($parent));

				$model_record = \Joomla\CMS\MVC\Model\BaseDatabaseModel::getInstance('Record', 'JoomcckModel');
				$model_record->onComment($record->parent_id, false);

				/*$db->setQuery("SELECT COUNT(id) FROM `#__js_res_record` WHERE parent_id = {$record->parent_id} AND parent = 'com_joomcck' AND published = 1");
				$parent->comments = $db->loadResult();
				$parent->mtime = \Joomla\CMS\Date\Date::getInstance()->toSql();*/
			}
		}

		$record->index();


		CEmeraldHelper::countLimit('type', $method, $type, $record);
		CSubscriptionsHelper::subscribe_record($record);

		$dispatcher = Factory::getApplication();
		\Joomla\CMS\Plugin\PluginHelper::importPlugin('mint');
		$dispatcher->triggerEvent('onAfterArticleSaved', array($isnew, $record, $fields, $section, $type));

		if($this->getTask() == 'save')
		{
			switch($type->params->get('submission.redirect'))
			{
				case 1:
					$url = \Joomla\CMS\Router\Route::_(Url::records($section->id), FALSE);
					break;

				case 2:
					$url = \Joomla\CMS\Router\Route::_(Url::record($record_id), FALSE);
					break;

				case 3:
					$url = $type->params->get('submission.redirect_url');
					$url = str_replace(array('[ID]', '[USER_ID]', '[AUTHOR_ID]'), array($record->id, $user->get('id'), $record->user_id), $url);
					break;
			}

			$ret = Url::get_back('return');
			if(!\Joomla\CMS\Uri\Uri::isInternal($ret))
			{
				$ret = '';
			}
			$type = $model->getRecordType($this->input->getInt('type_id'));

			if(($record->parent_id || $type->params->get('submission.redirect') == 1 || $this->input->get('fand') || !$isnew) && $ret)
			{
				$url = $ret;
			}

			$this->setRedirect($url);
		}
	}

	public function cancel($key = NULL)
	{
		$return = Url::get_back('return');

		if($return)
		{
			$result = parent::cancel($key);
			$this->setRedirect($return);

			return $result;
		}
		else
		{
			$this->view_list = 'records';
			parent::cancel($key);
		}
	}

	/**
	 * True once this request proved it may use the record's access_key (a guest editing with
	 * a valid key, or a guest whose own submission was just saved).
	 */
	private $guestKeyAllowed = FALSE;

	/**
	 * Same rule as the submission form (views/form/view.html.php): the type's submission level
	 * or a section moderator allowed to add records, and a type the section accepts.
	 */
	protected function allowAdd($data = array(), $key = 'id')
	{
		$form    = $this->input->post->get('jform', array(), 'array');
		$section = ItemsStore::getSection((int) ($data['section_id'] ?? $form['section_id'] ?? $this->input->getInt('section_id')));
		$type    = ItemsStore::getType((int) ($data['type_id'] ?? $form['type_id'] ?? $this->input->getInt('type_id')));
		$user    = \Joomla\CMS\Factory::getApplication()->getIdentity();

		if(empty($section->id) || empty($type->id))
		{
			return FALSE;
		}

		if(!in_array($type->id, (array) $section->params->get('general.type')))
		{
			return FALSE;
		}

		return in_array($type->params->get('submission.submission'), $user->getAuthorisedViewLevels())
			|| MECAccess::allowNew($type, $section);
	}

	protected function allowEdit($data = array(), $key = 'id')
	{
		$record = ItemsStore::getRecord((int) ($data[$key] ?? 0));

		if(empty($record->id))
		{
			return FALSE;
		}

		$type = ItemsStore::getType($record->type_id);

		// Guest edit link: public_edit on and the record's own access key in the request.
		if(MECAccess::hasEditKey($record, $type))
		{
			$this->guestKeyAllowed = TRUE;

			return TRUE;
		}

		return (bool) MECAccess::allowEdit($record, $type, ItemsStore::getSection($record->section_id));
	}

	/**
	 * Keep only the posted core fields the user may set. They follow the same per-field
	 * access levels as the submission form (tmpl_core.form_show_<field>, see
	 * views/form/view.html.php); a removed field keeps its stored value, or its default for
	 * a new record.
	 */
	private function _removeForbiddenFields(array $record, $type)
	{
		$levels      = \Joomla\CMS\Factory::getApplication()->getIdentity()->getAuthorisedViewLevels();
		$type_params = clone $type->params;
		$tmpl_params = CTmpl::prepareTemplate('default_form_', 'properties.tmpl_articleform', $type_params);

		$may_set = function ($show) use ($levels, $tmpl_params) {
			return $show == 1 || ($show && $show == $tmpl_params->get('submission.submission')) || in_array($show, $levels);
		};

		$core = array('ctime', 'extime', 'ftime', 'langs', 'hidden', 'votes', 'votes_result', 'hits', 'ip',
			'featured', 'user_id', 'archive', 'access', 'published');
		foreach($core as $field)
		{
			if(!$may_set($tmpl_params->get('tmpl_core.form_show_' . $field)))
			{
				unset($record[$field]);
			}
		}

		$meta = array('meta_descr' => 'meta_descr', 'meta_key' => 'meta_key', 'meta_index' => 'meta_robots', 'alias' => 'alias');
		foreach($meta as $field => $setting)
		{
			if(!in_array($tmpl_params->get('tmpl_core.form_show_' . $setting), $levels))
			{
				unset($record[$field]);
			}
		}

		// Never set from a form.
		unset($record['access_key'], $record['asset_id'], $record['checked_out'], $record['checked_out_time'],
			$record['mtime'], $record['ip']);

		return $record;
	}

	protected function getRedirectTolistAppend()
	{


		$post  = $this->input->get('jform', array(), 'array');
		$modal = $this->input->getInt('modal');

		$secton_id   = $this->input->getCmd('section_id', $post['section_id']);
		$category_id = $this->input->getCmd('cat_id', @$post['category'][0]);

		$append = '';

		if($secton_id)
		{
			$append .= '&section_id=' . $secton_id;
		}

		if($this->getTask() != 'cancel' && $category_id)
		{
			$append .= '&cat_id=' . $category_id;
		}

		if($modal)
		{
			$append .= '&modal=' . $modal;
		}

		return $append;

	}

	protected function getRedirectToItemAppend($recordId = NULL, $urlVar = 'id')
	{
		$append = '';

		if($recordId)
		{
			$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
			// Only hand the edit key back to a guest who already proved they may use it.
			if(!$user->get('id') && $recordId && $this->guestKeyAllowed)
			{
				$record = ItemsStore::getRecord($recordId);
				$append .= '&access_key=' . $record->access_key;
			}

			if($recordId)
			{
				$append .= '&' . $urlVar . '=' . $recordId;
			}
		}
		else
		{
			if($this->input->getInt('type_id'))
			{
				$append .= '&type_id=' . $this->input->getInt('type_id');
			}

			if($this->input->getInt('section_id'))
			{
				$append .= "&section_id=" . $this->input->getInt('section_id');
			}


			$post = $this->input->get('category');

			if($this->input->get('cat_id', @$post[0]))
			{
				$append .= '&cat_id=' . $this->input->get('cat_id', @$post[0]);
			}
		}

		if($this->input->getInt('modal'))
		{
			$append .= '&modal=' . $this->input->getInt('modal');
		}
		
		if($this->input->getInt('fand'))
		{
			$append .= '&fand=' . $this->input->getInt('fand');
		}
		
		if($this->input->getInt('field_id'))
		{
			$append .= '&field_id=' . $this->input->getInt('field_id');
		}

		if($this->input->getInt('parent_id'))
		{
			$append .= '&parent_id=' . $this->input->getInt('parent_id');
		}

		if($this->input->getInt('Itemid'))
		{
			$append .= '&Itemid=' . $this->input->getInt('Itemid');
		}

		if($this->input->get('tmpl'))
		{
			$append .= '&tmpl=' . $this->input->get('tmpl');
		}

		$append .= '&return=' . $this->input->getBase64('return');

		return $append;
	}

	protected function getReturnPage()
	{
		$return = urldecode($this->input->getBase64('return'));

		if(empty($return) || !\Joomla\CMS\Uri\Uri::isInternal(JoomcckFilter::base64($return)))
		{
			return \Joomla\CMS\Uri\Uri::base();
		}
		else
		{
			return JoomcckFilter::base64($return);
		}
	}
}
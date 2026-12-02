<?php
/**
 * Joomcck by joomcoder
 * a component for Joomla! 1.7 - 2.5 CMS (http://www.joomla.org)
 * Author Website: https://www.joomcoder.com/
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license   GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

use Joomla\CMS\Language\Text;

defined('_JEXEC') or die();

jimport('mint.mvc.controller.admin');

require_once JPATH_LIBRARIES.'/mint/forms/formhelper.php';

class JoomcckControllerAjax extends MControllerAdmin
{

	public function __construct($config = array())
	{
		parent::__construct($config);

		if(!$this->input)
		{
			$this->input = \Joomla\CMS\Factory::getApplication()->input;
		}
	}

	/**
	 * Enforce an anti-CSRF token on state-changing AJAX tasks before dispatch.
	 * Read-only / asset tasks (e.g. mainJS, get_notifications, *_filter, category_*)
	 * are intentionally omitted and stay token-free. The token is carried by the
	 * server-rendered request URLs that trigger these tasks (their views/helpers and
	 * main.js append Session::getFormToken()). `remove_log` has no in-component UI
	 * caller, so enforcing the token here breaks no legitimate flow while closing the
	 * CSRF vector against a logged-in admin. Per-method login/ACL checks remain in
	 * force on top of this.
	 */
	public function execute($task)
	{
		$writeTasks = array(
			'status', 'remove_tag', 'add_tags', 'mark_notification', 'remove_notification',
			'remove_notification_by', 'repost', 'follow', 'bookmark', 'followsection',
			'followuser', 'followcat', 'followallsection', 'unfollowallsection', 'removeucicon',
			'remove_log',
		);

		if(in_array(strtolower((string) $task), $writeTasks, true) && !\Joomla\CMS\Session\Session::checkToken('request'))
		{
			AjaxHelper::error(Text::_('JINVALID_TOKEN'));

			return;
		}

		return parent::execute($task);
	}

	public function usermention()
	{
		$db    = \Joomla\CMS\Factory::getDbo();
		$input = \Joomla\CMS\Factory::getApplication()->input;

		if($input->get('id'))
		{
			$db->setQuery('SELECT params FROM `#__js_res_fields` WHERE id = ' . $input->getInt('id'));
			$params = new \Joomla\Registry\Registry($db->loadResult());
			if(!$params->get('params.mention'))
			{
				return;
			}
		}

		$searchTerm = $db->quote('%' . $db->escape($input->getString('q', ''), true) . '%', false);
		$query = $db->getQuery(true)
			->select($db->quoteName(['name', 'username']))
			->from($db->quoteName('#__users'))
			->where($db->quoteName('username') . ' LIKE ' . $searchTerm . ' OR ' . $db->quoteName('name') . ' LIKE ' . $searchTerm);
		$db->setQuery($query);
		$list = $db->loadObjectList();

		$out = array();
		foreach($list AS $user)
		{
			$out[] = $user;
		}

		header('Content-Type: application/json');
		echo json_encode($out);
		\Joomla\CMS\Factory::getApplication()->close();
	}

	public function icons()
	{
		$dir = realpath(JPATH_ROOT . '/' . $this->input->getPath('dir'));

		$out = array();
		if($dir === false || strpos($dir, realpath(JPATH_ROOT)) !== 0)
		{
			AjaxHelper::send($out);
			return;
		}

		if(is_dir($dir))
		{
			if($dh = opendir($dir))
			{
				while(($file = readdir($dh)) !== FALSE)
				{
					$ext = strtolower(substr($file, strrpos($file, '.') + 1));
					if($ext == 'png' || $ext == 'gif')
					{
						$out[] = $file;
					}
				}
				closedir($dh);
			}
		}

		AjaxHelper::send($out);
	}

	/**
	 * Upload a custom icon pack (a .zip of images) into a folder under media/com_joomcck/icons/ so it
	 * appears in the matching folderlist/mjiconpack selector. Returns the new pack name as JSON.
	 *
	 * Security: requires com_joomcck manage rights + a valid CSRF token; the target is confined to
	 * media/com_joomcck/icons/ via realpath; every entry is flattened to its basename (no zip-slip)
	 * and must be a whitelisted image type; size and file-count are capped.
	 */
	public function uploadIconPack()
	{
		$app  = \Joomla\CMS\Factory::getApplication();
		$user = $app->getIdentity();

		if(!$user->get('id') || !$user->authorise('core.manage', 'com_joomcck'))
		{
			AjaxHelper::error(Text::_('JERROR_ALERTNOAUTHOR'));
			return;
		}

		if(!\Joomla\CMS\Session\Session::checkToken('post'))
		{
			AjaxHelper::error(Text::_('JINVALID_TOKEN'));
			return;
		}

		// Target directory must live under media/com_joomcck/icons/ and physically resolve there.
		$directory = trim(str_replace('\\', '/', $this->input->post->getString('directory', '')), '/');
		$relBase   = 'media/com_joomcck/icons/';
		$absBase   = realpath(JPATH_ROOT . '/' . $relBase);
		$absDir    = realpath(JPATH_ROOT . '/' . $directory);

		if(strpos($directory, $relBase) !== 0 || $absBase === false || $absDir === false || strpos($absDir, $absBase) !== 0)
		{
			AjaxHelper::error(Text::_('X_ICONPACK_BADDIR'));
			return;
		}

		// Sanitize the destination folder (pack) name.
		$pack = preg_replace('/[^A-Za-z0-9_-]/', '', $this->input->post->getString('name', ''));
		if($pack === '')
		{
			AjaxHelper::error(Text::_('X_ICONPACK_NONAME'));
			return;
		}

		$file = $this->input->files->get('pack');
		if(empty($file) || empty($file['tmp_name']) || !empty($file['error']))
		{
			AjaxHelper::error(Text::_('X_ICONPACK_NOFILE'));
			return;
		}
		if($file['size'] > 5 * 1024 * 1024)
		{
			AjaxHelper::error(Text::_('X_ICONPACK_TOOBIG'));
			return;
		}
		if(strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'zip')
		{
			AjaxHelper::error(Text::_('X_ICONPACK_NOTZIP'));
			return;
		}

		$allowed = array('png', 'gif', 'jpg', 'jpeg', 'webp', 'svg');

		$zip = new \ZipArchive();
		if($zip->open($file['tmp_name']) !== true)
		{
			AjaxHelper::error(Text::_('X_ICONPACK_BADZIP'));
			return;
		}

		$target = $absDir . DIRECTORY_SEPARATOR . $pack;
		\Joomla\Filesystem\Folder::create($target);

		$written  = 0;
		$maxFiles = 50;
		for($i = 0; $i < $zip->numFiles && $written < $maxFiles; $i++)
		{
			$entry = $zip->getNameIndex($i);
			if($entry === false || substr($entry, -1) === '/')
			{
				continue;
			}

			// Flatten to the basename only: a crafted path can never escape the target folder.
			$name = basename(str_replace('\\', '/', $entry));
			$ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
			if(!in_array($ext, $allowed, true))
			{
				continue;
			}

			$content = $zip->getFromIndex($i);
			if($content === false)
			{
				continue;
			}

			\Joomla\Filesystem\File::write($target . DIRECTORY_SEPARATOR . $name, $content);
			$written++;
		}
		$zip->close();

		if($written === 0)
		{
			\Joomla\Filesystem\Folder::delete($target);
			AjaxHelper::error(Text::_('X_ICONPACK_NOIMAGES'));
			return;
		}

		// Bookmark/follow buttons toggle between two states, so both icons must be present.
		if(strpos($directory, '/bookmarks') !== false || strpos($directory, '/follow') !== false)
		{
			if(!self::iconExists($target, 'state0') || !self::iconExists($target, 'state1'))
			{
				\Joomla\Filesystem\Folder::delete($target);
				AjaxHelper::error(Text::_('X_ICONPACK_NEEDSTATES'));
				return;
			}
		}

		AjaxHelper::send($pack);
	}

	private static function iconExists($dir, $base)
	{
		foreach(array('png', 'gif', 'jpg', 'jpeg', 'webp', 'svg') as $ext)
		{
			if(is_file($dir . DIRECTORY_SEPARATOR . $base . '.' . $ext))
			{
				return true;
			}
		}

		return false;
	}

	public function mainJS()
	{
		//$this->input->set('view', 'assets');
		//$this->input->set('layout', 'mainjs');

		header('content-type: application/javascript');
		// main.js embeds a per-session CSRF token in its AJAX URLs; prevent the
		// browser from serving a stale copy with an expired token.
		header('Cache-Control: no-cache, no-store, must-revalidate');

		include JPATH_ROOT . '/components/com_joomcck/library/js/main.js';

		\Joomla\CMS\Factory::getApplication()->close();
	}

	public function trackcomment()
	{
		$record_id = $this->input->getInt('record_id');

		if(!$record_id)
		{
			return;
		}

		$record = ItemsStore::getRecord($record_id);

		// Only the Disqus comment callback (library/js/main.js trackComment) uses this, on a
		// record the visitor can see.
		if(empty($record->id) || !$this->_canSeeRecord($record)
			|| ItemsStore::getType($record->type_id)->params->get('comments.comments') != 'disqus')
		{
			\Joomla\CMS\Factory::getApplication()->close();
		}

		CEventsHelper::notify('record', CEventsHelper::_COMMENT_NEW, $record->id, $record->section_id, 0, 0, 0, array());

		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
		if($user->get('id'))
		{
			CSubscriptionsHelper::subscribe_record($record);
		}
		\Joomla\CMS\Factory::getApplication()->close();
	}

	public function checkuser()
	{
		$user = $this->input->get('user');

		if(!$user)
		{
			AjaxHelper::error(Text::_('AJAX_ENTERUSERNAMEOREMAILORID'));
		}

		$user_id = 0;
		if(preg_match("/^[0-9]*$/iU", $user))
		{
			$user_id = \Joomla\CMS\Factory::getUser($user)->get('id');
		}

		$db = \Joomla\CMS\Factory::getDbo();

		if(\Joomla\CMS\Mail\MailHelper::isEmailAddress($user))
		{
			$db->setQuery("SELECT id FROM #__users WHERE email = " . $db->quote($user));
			$user_id = $db->loadResult();
		}

		if(!$user_id)
		{
			$db->setQuery("SELECT id FROM #__users WHERE username = " . $db->quote($user));
			$user_id = $db->loadResult();
		}

		if(!$user_id)
		{
			$db->setQuery("SELECT id FROM #__users WHERE name = " . $db->quote($user));
			$user_id = $db->loadResult();
		}

		if(!$user_id)
		{
			AjaxHelper::error(Text::_('AJAX_USERNOTFOUND'));
		}

		AjaxHelper::send($user_id);
	}

	public function status()
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
		if(!$user->get('id'))
		{
			AjaxHelper::error(Text::_('AJAX_PLEASELOGIN'));
		}

		$order = \Joomla\CMS\Table\Table::getInstance('Sales', 'JoomcckTable');
		$order->load($this->input->getInt('order_id'));

		if(!$order->id)
		{
			AjaxHelper::error(Text::_('AJAX_CANNOTLOADORDER'));
		}

		$record = ItemsStore::getRecord($order->record_id);

		$user         = \Joomla\CMS\Factory::getApplication()->getIdentity();
		$orders_model = MModelBase::getInstance('Orders', 'JoomcckModel');

		if(!in_array($order->section_id, MECAccess::allowChangeSaleStatus($user)) && !$orders_model->isSuperUser($user->get('id')) && !($user->get('id') == $record->user_id))
		{
			AjaxHelper::error(Text::_('AJAX_CANNOTCHANGESTATUS'));
		}

		$order->status = $this->input->getInt('status');
		$order->store();

		\Joomla\CMS\Table\Table::addIncludePath(JPATH_COMPONENT_ADMINISTRATOR . 'tables/field.php');
		$field = \Joomla\CMS\Table\Table::getInstance('Field', 'JoomcckTable');
		$field->load($order->field_id);
		$field->params = new \Joomla\Registry\Registry($field->params);

		if($field->params->get('params.order_updated'))
		{
			CEventsHelper::notify('record', 'order_updated', $order->record_id, $order->section_id, 0, 0, $order->field_id, $order, 2, $order->user_id);
		}

		AjaxHelper::send(NULL);
	}

	public function unfollowallsection()
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
		if(!$user->get('id'))
		{
			AjaxHelper::error(Text::_('AJAX_PLEASELOGIN'));
		}

		$db = \Joomla\CMS\Factory::getDbo();
		$db->setQuery("DELETE FROM #__js_res_subscribe WHERE section_id = " . $this->input->getInt('section_id') . " AND user_id = " . $user->get('id'));
		if($db->execute())
		{
			AjaxHelper::send($db->getAffectedRows(), 'rows');
		}
		AjaxHelper::error(Text::_('Error'));
	}

	public function followallsection()
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
		if(!$user->get('id'))
		{
			AjaxHelper::error(Text::_('AJAX_PLEASELOGIN'));
		}

		$db = \Joomla\CMS\Factory::getDbo();
		$db->setQuery("SELECT id FROM #__js_res_record WHERE section_id = " . $this->input->getInt('section_id') . " AND (user_id = " . $user->get('id') . " OR access IN(" . implode(',', $user->getAuthorisedViewLevels()) . "))");
		$list = $db->loadColumn();

		$data  = array(
			'user_id'    => $user->get('id'),
			'type'       => 'record',
			'section_id' => $this->input->getInt('section_id')
		);
		$table = \Joomla\CMS\Table\Table::getInstance('Subscribe', 'JoomcckTable');
		$i     = 0;
		foreach($list as $id)
		{
			$data['ref_id'] = $id;
			$table->load($data);
			if(!$table->id)
			{
				$table->save($data);
				$i++;
			}
			$table->reset();
			$table->id = NULL;
		}

		AjaxHelper::send($i, 'rows');
	}

	public function followsection()
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
		if(!$user->get('id'))
		{
			AjaxHelper::error(Text::_('AJAX_PLEASELOGIN'));
		}

		$data = array(
			'user_id'    => $user->get('id'),
			'type'       => 'section',
			'ref_id'     => $this->input->getInt('section_id'),
			'section_id' => $this->input->getInt('section_id')
		);

		$table = \Joomla\CMS\Table\Table::getInstance('Subscribe', 'JoomcckTable');
		$table->load($data);

		if($table->id)
		{
			$state = 1;
			$text  = Text::_('CSECFOLLOW');
			$table->delete();
		}
		else
		{
			$state = 0;
			$text  = Text::_('CFOLLOWINGSECION');
			$table->save($data);
		}

		$out = array(
			'success' => 1,
			'state'   => $state,
			'title'   => $text,
			'name'    => ItemsStore::getSection($this->input->getInt('section_id'))->name
		);
		echo json_encode($out);
		\Joomla\CMS\Factory::getApplication()->close();
	}

	public function followcat()
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
		if(!$user->get('id'))
		{
			AjaxHelper::error(Text::_('AJAX_PLEASELOGIN'));
		}

		$sdata  = array(
			'user_id'    => $user->get('id'),
			'type'       => 'category',
			'ref_id'     => $this->input->getInt('cat_id'),
			'section_id' => $this->input->getInt('section_id')
		);
		$stable = \Joomla\CMS\Table\Table::getInstance('Subscribe', 'JoomcckTable');
		$stable->load($sdata);

		$table = \Joomla\CMS\Table\Table::getInstance('Subscribecat', 'JoomcckTable');
		$data  = array(
			'user_id'    => $user->get('id'),
			'cat_id'     => $this->input->getInt('cat_id'),
			'section_id' => $this->input->getInt('section_id')
		);
		$table->load($data);

		$state = 0;
		if(!empty($stable->id))
		{
			$state = 1;
		}
		if(!empty($table->id))
		{
			$state = 1;
		}
		if(!empty($table->id) && !empty($table->exclude))
		{
			$state = 0;
		}

		if($table->id)
		{
			$table->exclude = $state;
			$table->store();
		}
		else
		{
			$data['exclude'] = $state;
			$table->save($data);
		}
		$text = $state == 0 ? Text::_('CCATFOLLOWING') : Text::_('CCATFOLLOW');

		$out = array(
			'success' => 1,
			'state'   => $state,
			'title'   => $text,
			'name'    => ItemsStore::getCategory($this->input->getInt('cat_id'))->title
		);

		echo json_encode($out);

		if(empty($stable->id))
		{
			$stable->save($sdata);
		}

		\Joomla\CMS\Factory::getApplication()->close();
	}

	public function followuser()
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
		if(!$user->get('id'))
		{
			AjaxHelper::error(Text::_('AJAX_PLEASELOGIN'));
		}

		$sdata  = array(
			'user_id'    => $user->get('id'),
			'type'       => 'user',
			'ref_id'     => $this->input->getInt('user_id'),
			'section_id' => $this->input->getInt('section_id')
		);
		$stable = \Joomla\CMS\Table\Table::getInstance('Subscribe', 'JoomcckTable');
		$stable->load($sdata);

		$table = \Joomla\CMS\Table\Table::getInstance('Subscribeuser', 'JoomcckTable');
		$data  = array(
			'user_id'    => $user->get('id'),
			'u_id'       => $this->input->getInt('user_id'),
			'section_id' => $this->input->getInt('section_id')
		);
		$table->load($data);

		$state = 0;
		if(!empty($stable->id))
		{
			$state = 1;
		}
		if(!empty($table->id))
		{
			$state = 1;
		}
		if(!empty($table->id) && !empty($table->exclude))
		{
			$state = 0;
		}

		if($table->id)
		{
			$table->exclude = $state;
			$table->store();
		}
		else
		{
			$data['exclude'] = $state;
			$table->save($data);
		}
		$text  = $state == 0 ?
			Text::sprintf('CUSERFOLLOWING', CCommunityHelper::getName($this->input->getInt('user_id'), $this->input->getInt('section_id'), array('nohtml' => 1))) :
			Text::sprintf('CUSERFOLLOW', CCommunityHelper::getName($this->input->getInt('user_id'), $this->input->getInt('section_id'), array('nohtml' => 1)));
		$text2 = Text::sprintf('CUSERUNFOLLOW', CCommunityHelper::getName($this->input->getInt('user_id'), $this->input->getInt('section_id'), array(
			'nohtml' => 1
		)));

		$out = array(
			'success' => 1,
			'state'   => $state,
			'title'   => $text,
			'title2'  => $text2,
			'name'    => CCommunityHelper::getName($this->input->getInt('user_id'), $this->input->getInt('section_id'), array(
				'nohtml' => 1
			))
		);
		echo json_encode($out);

		if(empty($stable->id))
		{
			$stable->save($sdata);
		}

		\Joomla\CMS\Factory::getApplication()->close();
	}

	public function follow()
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
		if(!$user->get('id'))
		{
			AjaxHelper::error(Text::_('AJAX_PLEASELOGIN'));
		}

		$record = \Joomla\CMS\Table\Table::getInstance('Record', 'JoomcckTable');
		$record->load($this->input->getInt('record_id'));

		$data = array(
			'user_id'    => $user->get('id'),
			'type'       => 'record',
			'ref_id'     => $this->input->getInt('record_id'),
			'section_id' => $record->section_id
		);

		$table = \Joomla\CMS\Table\Table::getInstance('Subscribe', 'JoomcckTable');
		$table->load($data);

		if($table->id)
		{
			$state = 0;
			$text  = Text::_('CMSG_CLICKTOFOLLOW');
			$table->delete();
		}
		else
		{
			$state = 1;
			$text  = Text::_('CMSG_CLICKTOUNFOLLOW');
			$table->save($data);
		}

		$record->onFollow();

		$out = array(
			'success' => 1,
			'state'   => $state,
			'title'   => $text,
			'rtitle'  => $record->title
		);
		echo json_encode($out);
		\Joomla\CMS\Factory::getApplication()->close();
	}

	public function compareclean()
	{
		$app = \Joomla\CMS\Factory::getApplication();

		$scope = "compare";
		if($app->input->get('section_id'))
		{
			$scope .= ".set" . $app->input->get('section_id');
		}

		$app->setUserState($scope, NULL);

		AjaxHelper::send(1);
	}

	public function compare()
	{
		$rid = $this->input->getInt('record_id');
		$sid = $this->input->getInt('section_id');

		$app  = \Joomla\CMS\Factory::getApplication();
		$list = $app->getUserState("compare.set{$sid}");
		ArrayHelper::clean_r($list);

		$record = \Joomla\CMS\Table\Table::getInstance('Record', 'JoomcckTable');
		$record->load($rid);

		$type = ItemsStore::getType($record->type_id);

		if(!$type->params->get('properties.item_compare'))
		{
			AjaxHelper::error(Text::_('AJAX_COMPARENOTALLOED'));
		}

		if(count($list) >= $type->params->get('properties.item_compare'))
		{
			AjaxHelper::error(Text::sprintf('AJAX_COMPARELIMIT', $type->params->get('properties.item_compare')));
		}

		$list[] = $rid;
		$app->setUserState("compare.set{$sid}", $list);

		AjaxHelper::send(count($list));
	}

	public function repost()
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
		if(!$user->get('id'))
		{
			AjaxHelper::error(Text::_('AJAX_PLEASELOGIN'));
		}

		$record = \Joomla\CMS\Table\Table::getInstance('Record', 'JoomcckTable');
		$record->load($this->input->getInt('record_id'));
		if(!$record->id || !$this->_canSeeRecord($record))
		{
			AjaxHelper::error(Text::_('JERROR_ALERTNOAUTHOR'));
		}

		$data  = array(
			'host_id'   => $user->get('id'),
			'record_id' => $this->input->getInt('record_id')
		);
		$table = \Joomla\CMS\Table\Table::getInstance('Reposts', 'JoomcckTable');
		$table->load($data);

		if(!$table->id)
		{
			$data['ctime']       = \Joomla\CMS\Factory::getDate()->toSql();
			$data['is_reposted'] = 1;
			$table->reset();
			$table->bind($data);
			if(!$table->store())
			{
				AjaxHelper::error(Text::_($table->getError()));
			}
			$record->onRepost();

			$record->data = $data;

			CEventsHelper::notify('record', CEventsHelper::_RECORD_REPOSTED, $this->input->getInt('record_id'), $this->input->getInt('section_id'), 0, 0, 0, $record, 2, $record->user_id);
		}

		$out = array(
			'success' => 1,
			'title'   => $record->title
		);
		echo json_encode($out);
		\Joomla\CMS\Factory::getApplication()->close();
	}

	public function bookmark()
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
		if(!$user->get('id'))
		{
			AjaxHelper::error(Text::_('AJAX_PLEASELOGIN'));
		}

		$record = \Joomla\CMS\Table\Table::getInstance('Record', 'JoomcckTable');
		$record->load($this->input->getInt('record_id'));

		$data  = array(
			'user_id'   => $user->get('id'),
			'record_id' => $this->input->getInt('record_id')
		);
		$table = \Joomla\CMS\Table\Table::getInstance('Favorites', 'JoomcckTable');
		$table->load($data);

		// Removing an existing bookmark is always fine; adding one needs a visible record.
		if(!$table->id && (!$record->id || !$this->_canSeeRecord($record)))
		{
			AjaxHelper::error(Text::_('JERROR_ALERTNOAUTHOR'));
		}

		if($table->id)
		{
			$table->delete();
			$state = 0;
			$text  = Text::_('CMSG_ADDBOOKMARK');
		}
		else
		{
			$data['section_id'] = $record->section_id;
			$data['ctime']      = \Joomla\CMS\Factory::getDate()->toSql();
			$data['type_id']    = $record->type_id;
			$table->reset();
			$table->bind($data);
			if(!$table->store())
			{
				AjaxHelper::error(Text::_($table->getError()));
			}
			$state = 1;
			$text  = Text::_('CMSG_REMOVEBOOKMARK');

			$data = $record->getProperties();

			CEventsHelper::notify('record', CEventsHelper::_RECORD_BOOKMARKED, $this->input->getInt('record_id'), $record->section_id, 0, 0, 0, $data);
		}

		$record->onBookmark();

		$out = array(
			'success' => 1,
			'state'   => $state,
			'title'   => $text,
			'rtitle'  => $record->title
		);
		echo json_encode($out);
		\Joomla\CMS\Factory::getApplication()->close();
	}

	public function removeucicon()
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
		if(!$user->get('id'))
		{
			AjaxHelper::error(Text::_('AJAX_PLEASELOGIN'));
			return;
		}

		$file     = $this->input->getCmd('file');
		$id       = $this->input->getInt('id');
		$fullpath = JPATH_ROOT . '/images/usercategories/' . $user->get('id') . DIRECTORY_SEPARATOR . $file;
		if(is_file($fullpath))
		{
			if(\Joomla\Filesystem\File::delete($fullpath))
			{
				$db = \Joomla\CMS\Factory::getDbo();
				$query = $db->getQuery(true)
					->update($db->quoteName('#__js_res_category_user'))
					->set($db->quoteName('icon') . ' = ' . $db->quote(''))
					->where($db->quoteName('id') . ' = ' . (int)$id)
					->where($db->quoteName('user_id') . ' = ' . (int) $user->get('id'));
				$db->setQuery($query);
				$db->execute();
				AjaxHelper::send(1);
			}
		}
		else
		{
			AjaxHelper::error(Text::_('CFILENOTEXISTS'));
		}
	}

	public function category_children()
	{
		$db      = \Joomla\CMS\Factory::getDbo();
		$parent  = $this->input->getInt('parent');
		$section = $this->input->getInt('section');

		$db->setQuery(
			"SELECT
				c.id,
				c.title,
				CONCAT(s.name, '/', c.path) AS path,
				c.params,
				c.section_id,
				s.name as section_name,
				(SELECT count(id)
					FROM `#__js_res_categories`
					WHERE parent_id = c.id
				)  as children
			FROM `#__js_res_categories` AS c
			LEFT JOIN `#__js_res_sections` AS s ON s.id = c.section_id
			WHERE c.published = 1
			AND c.section_id = " . (int)$section . "
			AND c.parent_id = " . (int)$parent . "
			ORDER BY c.lft ASC
		");

		$categories = $db->loadObjectList();

		foreach($categories as &$cat)
		{
			$cat->params = json_decode($cat->params);
			$cat->title  = htmlentities($cat->title, ENT_QUOTES, 'UTF-8');
			$cat->path   = htmlentities($cat->path, ENT_QUOTES, 'UTF-8');
		}

		header('Content-Type: application/json');
		echo json_encode($categories);
		\Joomla\CMS\Factory::getApplication()->close();
	}

	public function category_childs()
	{
		require_once JPATH_ROOT . '/components/com_joomcck/models/category.php';
		$cat_model  = new JoomcckModelCategory();
		$cats_model = MModelBase::getInstance('Categories', 'JoomcckModel');

		$db                    = \Joomla\CMS\Factory::getDbo();
		$level                 = $this->input->getInt('level');
		$category              = $cat_model->getItem($this->input->getInt('cat_id'));
		$cats_model->section   = $category->section_id;
		$cats_model->parent_id = $category->id;
		$allowedOrders = ['c.lft ASC', 'c.lft DESC', 'c.title ASC', 'c.title DESC', 'c.id ASC', 'c.id DESC'];
		$order = $this->input->getString('order', 'c.lft ASC');
		$cats_model->order     = in_array($order, $allowedOrders) ? $order : 'c.lft ASC';
		$cats_model->levels    = 1;
		$cats_model->all       = 0;
		$cats_model->nums      = 1;
		$categories            = $cats_model->getItems();

		AjaxHelper::send($categories);
	}

	public function category_filter()
	{
		$section_id = $this->input->getInt('section_id');
		$empty_cats = $this->input->getInt('empty_cats');

		$db = \Joomla\CMS\Factory::getDbo();

		$sql = $db->getQuery(TRUE);
		$sql->select('id, title, path, image, description, params');
		$sql->from('#__js_res_categories');
		$sql->where('published = 1');
		$sql->where('section_id = ' . $section_id);
		$db->setQuery($sql);

		$categories = $db->loadObjectList();

		if(!$empty_cats)
		{
			$section = ItemsStore::getSection($section_id);
			$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

			$sql = $db->getQuery(true);
			$sql->select('count(rc.catid) as num, rc.catid');
			$sql->from('#__js_res_record_category AS rc');
			$sql->where("rc.section_id = " . (int)$section->id);
			$sql->group('rc.catid');

			if($section->params->get('general.cat_mode'))
			{
				$sql2 = $db->getQuery(true);
				$sql2->select('r.id');
				$sql2->from('#__js_res_record AS r');
				if(CStatistics::hasUnPublished($section->id))
				{
					$sql2->where('r.published = 1');
				}
				$sql2->where('r.hidden = 0');
				$sql2->where('r.section_id = ' . $section->id);

				if(!in_array($section->params->get('general.show_restrict'), $user->getAuthorisedViewLevels()) && !MECAccess::allowRestricted($user, $section))
				{
					$sql2->where("(r.access IN(" . implode(',', $user->getAuthorisedViewLevels()) . ") OR r.user_id = " . $user->get('id') . ")");
				}

				if(!in_array($section->params->get('general.show_future_records'), $user->getAuthorisedViewLevels()))
				{
					$sql2->where("r.ctime < " . $db->quote(\Joomla\CMS\Factory::getDate()->toSql()));
				}

				if(!in_array($section->params->get('general.show_past_records'), $user->getAuthorisedViewLevels()))
				{
					$sql2->where("(r.extime = '0000-00-00 00:00:00' OR ISNULL(extime) OR r.extime > '" . \Joomla\CMS\Factory::getDate()->toSql() . "')");
				}

				if(!in_array($section->params->get('general.show_children'), $user->getAuthorisedViewLevels()))
				{
					$sql2->where("r.parent_id = 0");
				}

				if($section->params->get('general.lang_mode'))
				{
					$sql2->where('r.langs = ' . $db->quote(\Joomla\CMS\Factory::getLanguage()->getTag()));
				}

				$sql->where('rc.record_id IN (' . $sql2 . ')');
			}
			$db->setQuery($sql);

			$nums = $db->loadAssocList("catid", "num");
		}

		foreach($categories as $i => $cat)
		{
			if(!$empty_cats && !isset($nums[$cat->id]))
			{
				unset($categories[$i]);
				continue;
			}
			$params = new \Joomla\Registry\Registry($cat->params);
			if(!$params->get('submission'))
			{
				continue;
			}

			$html = '';

			if($cat->image)
			{
				$html .= '<img class="float-start img-polaroid" src="' . \Joomla\CMS\Uri\Uri::root(TRUE) . '/' . $cat->image . '" style="max-width:50px;" hspace="5" align="absmiddle">';
			}
			$html .= $cat->title;
			$html .= '<br><small>' . $cat->path . '</small>';

			if($cat->description)
			{
				$html .= '<br><small>' . substr(trim(strip_tags($cat->description)), 0, 200) . '</small>';
			}
			$html .= '<div class="clearfix"></div>';
			$out[] = array(
				"id" => $cat->id,
				"html" => $html,
				"text" => $cat->title
			);
		}

		AjaxHelper::send($out);
	}

	public function users_filter()
	{
		$section_id = $this->input->getInt('section_id');
		$section    = ItemsStore::getSection($section_id);
		$user       = \Joomla\CMS\Factory::getApplication()->getIdentity();

		$db = \Joomla\CMS\Factory::getDbo();

		$sql = $db->getQuery(TRUE);
		$authorMode = $section->params->get('personalize.author_mode', 'username');
		$allowedColumns = ['username', 'name', 'email'];
		if (!in_array($authorMode, $allowedColumns)) {
			$authorMode = 'username';
		}
		// This backs the public author-filter autocomplete (filters.filter_user
		// defaults to the Public view level), so guests must be able to use it.
		// Never expose author email addresses to anonymous visitors, though —
		// fall back to the public username label for guests.
		if ($authorMode === 'email' && !$user->get('id')) {
			$authorMode = 'username';
		}
		$sql->select($db->quoteName('id') . ', ' . $db->quoteName($authorMode) . ' AS text');
		$sql->from('#__users');
		$sql->where("id IN(SELECT user_id FROM #__js_res_record WHERE section_id = " . (int)$section->id . ")");

		$db->setQuery($sql);

		$users = $db->loadObjectList();

		foreach($users as $i => $user)
		{
            $users[$i]->suggest = '<img src="' . CCommunityHelper::getAvatar($user->id, 24, 24) . '" /> ' . $user->text;
		}

		AjaxHelper::send($users);
	}

	public function category_records()
	{
		$catid = $this->input->getInt('cat_id');
		$limit = $this->input->getInt('rec_limit');

		$db = \Joomla\CMS\Factory::getDbo();

		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		$sql = $db->getQuery(TRUE);
		// Only display columns: never access_key (the guest edit key), ip or raw field values.
		$sql->select($db->quoteName(array('id', 'title', 'alias', 'section_id', 'type_id', 'user_id', 'ctime',
			'mtime', 'extime', 'featured', 'hits', 'comments', 'votes', 'votes_result', 'favorite_num', 'categories', 'langs')));
		$sql->from('#__js_res_record');
		$sql->where('published = 1');
		$sql->where('hidden = 0');
		$sql->where('(access IN (' . implode(',', array_map('intval', $user->getAuthorisedViewLevels())) . ')'
			. ($user->get('id') ? ' OR user_id = ' . (int) $user->get('id') : '') . ')');
		$now = $db->quote(\Joomla\CMS\Factory::getDate()->toSql());
		$sql->where($db->quoteName('ctime') . ' < ' . $now);
		$sql->where('(' . $db->quoteName('extime') . ' = ' . $db->quote('0000-00-00 00:00:00') . ' OR ISNULL(' . $db->quoteName('extime') . ') OR ' . $db->quoteName('extime') . ' > ' . $now . ')');
		$sql->where($db->quoteName('id') . ' IN (SELECT record_id FROM ' . $db->quoteName('#__js_res_record_category') . ' WHERE ' . $db->quoteName('catid') . ' = ' . (int)$catid . ')');
		$db->setQuery($sql, 0, ($limit ? $limit + 1 : 0));
		$items = array();
		if($recs = $db->loadObjectList())
		{
			foreach($recs as $rec)
			{
				$rec->url = Url::record($rec);
				$items[]  = $rec;
			}
		}
		AjaxHelper::send($items);
	}

	public function tags_list()
	{
		$db    = \Joomla\CMS\Factory::getDbo();
		$query = $db->getQuery(TRUE);
		$query->select("tag as text, id"); // as html, tag as plain, tag as text");
		$query->from("#__js_res_tags");
		$db->setQuery($query);
		$list   = $db->loadObjectList();
		
		AjaxHelper::send($list);
	}

	public function tags_list_filter()
	{
        $db    = \Joomla\CMS\Factory::getDbo();
        $app = \Joomla\CMS\Factory::getApplication();
        
        $query = $db->getQuery(TRUE);
		$query->select("id, tag as text");
		$query->from(" #__js_res_tags ");
		$query->where("id IN (SELECT tag_id FROM #__js_res_tags_history AS th WHERE th.section_id = " . $app->input->getInt('section_id', 0) . ")");
		$db->setQuery($query);
		$list   = $db->loadObjectList();

		AjaxHelper::send($list);
	}

	public function remove_tag()
	{
		$tag_id = $this->input->getInt('tid');

		// don't allow null keys removing
		if(!$tag_id)
			die('Error');

		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		$access_record = \Joomla\CMS\Table\Table::getInstance('Record', 'JoomcckTable');
		$access_record->load($this->input->getInt('rid'));
		if(!$access_record->id)
		{
			AjaxHelper::error(Text::_('JERROR_ALERTNOAUTHOR'));
		}

		// Mirror the record-detail tag editor's own access gate (see
		// layouts/.../single/recordParts/tags.php): a user may add/remove tags only
		// if the type grants them item_can_add_tag / item_can_attach_tag, or they
		// moderate the section. This authorizes exactly who can see the editor —
		// closing the unauthenticated path without breaking community tagging.
		$access_type    = ItemsStore::getType($access_record->type_id);
		$access_section = ItemsStore::getSection($access_record->section_id);
		if(!(
			MECAccess::allowAccessAuthor($access_type, 'properties.item_can_add_tag', $access_record->user_id)
			|| MECAccess::allowAccessAuthor($access_type, 'properties.item_can_attach_tag', $access_record->user_id)
			|| MECAccess::allowUserModerate($user, $access_section, 'allow_tags')
		))
		{
			AjaxHelper::error(Text::_('JERROR_ALERTNOAUTHOR'));
		}


		$table  = \Joomla\CMS\Table\Table::getInstance('Taghistory', 'JoomcckTable');
		$table->load(array(
			'tag_id'    => $tag_id,
			'record_id' => $this->input->getInt('rid')
		));
		$table->delete();
		$record = \Joomla\CMS\Table\Table::getInstance('Record', 'JoomcckTable');
		$record->load($this->input->getInt('rid'));
		$rtags = ($record->tags != '') ? json_decode($record->tags, 1) : array();
		$new   = $rtags[$tag_id];
		unset($rtags[$tag_id]);
		$record->tags = json_encode($rtags);
        $record->store();

		$record->new = $new;
		ATlog::log($record, ATlog::REC_TAGDELETE);

		AjaxHelper::send(0);
	}

	public function add_tags()
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		$access_record = \Joomla\CMS\Table\Table::getInstance('Record', 'JoomcckTable');
		$access_record->load($this->input->getInt('rid'));
		if(!$access_record->id)
		{
			AjaxHelper::error(Text::_('JERROR_ALERTNOAUTHOR'));
		}

		// Mirror the record-detail tag editor's own access gate (see
		// layouts/.../single/recordParts/tags.php): a user may add/remove tags only
		// if the type grants them item_can_add_tag / item_can_attach_tag, or they
		// moderate the section. This authorizes exactly who can see the editor —
		// closing the unauthenticated path without breaking community tagging.
		$access_type    = ItemsStore::getType($access_record->type_id);
		$access_section = ItemsStore::getSection($access_record->section_id);
		if(!(
			MECAccess::allowAccessAuthor($access_type, 'properties.item_can_add_tag', $access_record->user_id)
			|| MECAccess::allowAccessAuthor($access_type, 'properties.item_can_attach_tag', $access_record->user_id)
			|| MECAccess::allowUserModerate($user, $access_section, 'allow_tags')
		))
		{
			AjaxHelper::error(Text::_('JERROR_ALERTNOAUTHOR'));
		}

		$tag_table     = \Joomla\CMS\Table\Table::getInstance('Tags', 'JoomcckTable');
		$taghist_table = \Joomla\CMS\Table\Table::getInstance('Taghistory', 'JoomcckTable');
        
		$record = \Joomla\CMS\Table\Table::getInstance('Record', 'JoomcckTable');
        $record->load($this->input->getInt('rid'));
        
		$tag_id  = $this->input->get('tid');
        $tag_text  = $this->input->get('text','','string');

        if(!preg_match("/^[0-9]*$/", $tag_id) || empty($tag_id))
        {
            $tag_table->reset();
            $tag_table->id = NULL;
            $tag_table->load(array(
                'tag' => $tag_text
            ));
            if(!$tag_table->id)
            {
                $tag_table->save(array(
                    'tag' => $tag_text
                ));
            }
            $tag_id = $tag_table->id;
        }
        
		$data = $new = [];
        
		$data['record_id']  = $record->id;
		$data['section_id'] = $record->section_id;
		$data['tag_id'] = $tag_id;
        
        $taghist_table->reset();
		$taghist_table->id = NULL;
		$taghist_table->load($data);
		if(!$taghist_table->id)
		{
            $data['user_id'] = $user->id;
			$taghist_table->save($data);
        }
        
        $rtags = ($record->tags != '') ? json_decode($record->tags, 1) : [];
		$rtags[$tag_id] = $tag_text;

		$record->tags = json_encode($rtags);
		$record->store();
        
        $data = $record->getProperties();

		$record->new = [$tag_id => $tag_text];
		ATlog::log($record, ATlog::REC_TAGNEW);

		CEventsHelper::notify('record', CEventsHelper::_RECORD_TAGGED, $record->id, $record->section_id, 0, 0, 0, $data);

		AjaxHelper::send([$tag_id => $tag_text]);
	}

	public function field_call()
	{
		$id = $this->input->getInt('field_id');
		if(!$id)
		{
			AjaxHelper::error(Text::_('AJAX_NOFIELDID'));
		}

		\Joomla\CMS\Table\Table::addIncludePath(JPATH_COMPONENT_ADMINISTRATOR . 'tables/field.php');
		$field_table = \Joomla\CMS\Table\Table::getInstance('Field', 'JoomcckTable');
		$field_table->load($id);

		$field     = $field_table->field_type;
		$func      = $this->input->get('func');
		$record_id = $this->input->getInt('record_id');
		$params    = $this->input->getArray();

		if(!$field)
		{
			AjaxHelper::error(Text::_('AJAX_NOFIELDNAME'));
		}

		if(!$func)
		{
			AjaxHelper::error(Text::_('AJAX_NOFUNCNAME'));
		}

		$field_path = JPATH_ROOT . '/components/com_joomcck/fields' . DIRECTORY_SEPARATOR . $field . DIRECTORY_SEPARATOR . $field . '.php';
		$classname  = 'JFormFieldC' . ucfirst($field);

		if($field == 'upload')
		{
			$field_path = JPATH_ROOT . '/components/com_joomcck/library/php/fields/joomcckupload.php';
			$classname  = 'CFormFieldUpload';
		}

		if(!is_file($field_path))
		{
			AjaxHelper::error(Text::_('AJAX_FIELDNOTFOUND' . $id));
		}

		require_once $field_path;

		$default = array();
		$record  = NULL;
		if($record_id)
		{
			$record_model = MModelBase::getInstance('Record', 'JoomcckModel');
			$record       = $record_model->getItem($record_id);
			if(!MECAccess::allowFieldCall($record, $field_table))
			{
				AjaxHelper::error(Text::_('JERROR_ALERTNOAUTHOR'));
			}
			$values       = json_decode($record->fields, TRUE);
			$default      = @$values[$id];
		}

		if(!class_exists($classname))
		{
			AjaxHelper::error(Text::_('CCLASSNOTFOUND'));
		}

		$fieldclass = new $classname($field_table, $default);

		if(!method_exists($fieldclass, $func))
		{
			AjaxHelper::error(Text::_('AJAX_METHODNOTFOUND'));
		}

		// GHSA-whf2-8p4w-v6xv: the field class decides whether $func may be reached
		// through this public dispatcher (blocks record-pipeline hooks by default).
		if(!$fieldclass->isDispatchable($func))
		{
			AjaxHelper::error(Text::_('JERROR_ALERTNOAUTHOR'));
		}

		$result = $fieldclass->$func($params, $record);

		if($fieldclass->getErrors())
		{
			AjaxHelper::error(Text::_($fieldclass->getError()));
		}

		AjaxHelper::send($result);

		\Joomla\CMS\Factory::getApplication()->close();
	}

	public function mark_notification()
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
		if(!$user->get('id'))
		{
			AjaxHelper::error(Text::_('AJAX_PLEASELOGIN'));
		}

		$id         = $this->input->get('id');
		$section_id = $this->input->getInt('section_id');
		$client     = $this->input->getInt('client', 'module');

		if($id == 'all')
		{
			$user  = \Joomla\CMS\Factory::getApplication()->getIdentity();
			$db    = \Joomla\CMS\Factory::getDbo();
			$query = $db->getQuery(TRUE);
			$query->update('#__js_res_notifications');
			if($client == 'component')
			{
				$query->set('state_new = 0');
			}

			$query->set('notified = 1');
			$query->where('user_id = ' . $user->id);
			if($section_id)
			{
				$query->where('ref_2 = ' . $section_id);
			}
			$db->setQuery($query);


			try {
				$db->execute();
			} catch (\RuntimeException $e) {
				AjaxHelper::error(\Joomla\CMS\Language\Text::_($e->getMessage()));
			}

		}
		else
		{

			$table = \Joomla\CMS\Table\Table::getInstance('Notificat', 'JoomcckTable');
			$table->load($id);

			if($table->id && $table->user_id != $user->get('id'))
			{
				AjaxHelper::error(Text::_('JERROR_ALERTNOAUTHOR'));
			}

			if($client == 'component')
			{
				$table->state_new = 0;
			}

			$table->notified = 1;


			try {
				$table->store();
			} catch (\RuntimeException $e) {
				AjaxHelper::error(Text::_($e->getMessage()));
			}

		}

		AjaxHelper::send(0);
	}

	public function remove_notification()
	{
		$section_id = $this->input->getInt('section_id');

		$user  = \Joomla\CMS\Factory::getApplication()->getIdentity();
		if(!$user->get('id'))
		{
			AjaxHelper::error(Text::_('AJAX_PLEASELOGIN'));
		}

		$db    = \Joomla\CMS\Factory::getDbo();
		$query = $db->getQuery(TRUE);
		$query->delete();
		$query->from($db->quoteName('#__js_res_notifications'));
		$query->where($db->quoteName('user_id') . ' = ' . (int)$user->id);
		if($section_id)
		{
			$query->where($db->quoteName('ref_2') . ' = ' . (int)$section_id);
		}
		if($this->input->getCmd('id') !== 'all')
		{
			$ids = $this->input->get('id', array(), 'array');
			$ids = \Joomla\Utilities\ArrayHelper::toInteger($ids);
			if(!empty($ids))
			{
				$query->where($db->quoteName('id') . ' IN (' . implode(', ', $ids) . ')');
			}
		}
		$db->setQuery($query);

		try {
			$db->execute();
		} catch (\RuntimeException $e) {
			AjaxHelper::error(Text::_($e->getMessage()));
		}

		AjaxHelper::send(0);
	}

	public function remove_notification_by()
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
		if(!$user->get('id'))
		{
			AjaxHelper::error(Text::_('AJAX_PLEASELOGIN'));
		}

		$type = $this->input->getCmd('type');
		$list = $this->input->get('list', array(), 'array');
		if(!count($list) && $type != 'read')
		{
			echo json_encode(
				array(
					'success' => '0'
				)
			);

			return;
		}
		$section_id = $this->input->getInt('section_id');
		$db         = \Joomla\CMS\Factory::getDbo();
		if($type == 'selected')
		{
			$ids = \Joomla\Utilities\ArrayHelper::toInteger($list);
		}
		else
		{
			$user  = \Joomla\CMS\Factory::getApplication()->getIdentity();
			$query = $db->getQuery(TRUE);
			$query->select($db->quoteName('id'));
			$query->from($db->quoteName('#__js_res_notifications'));
			$query->where($db->quoteName('user_id') . ' = ' . (int)$user->id);
			if($section_id)
			{
				$query->where($db->quoteName('ref_2') . ' = ' . (int)$section_id);
			}

			switch($type)
			{
				case 'event':
					$quotedList = array_map(function($v) use ($db) { return $db->quote($v); }, $list);
					$query->where($db->quoteName('type') . ' IN (' . implode(', ', $quotedList) . ')');
					break;
				case 'record':
					$intList = \Joomla\Utilities\ArrayHelper::toInteger($list);
					$query->where($db->quoteName('ref_1') . ' IN (' . implode(',', $intList) . ')');
					break;
				case 'section':
					$intList = \Joomla\Utilities\ArrayHelper::toInteger($list);
					$query->where($db->quoteName('ref_2') . ' IN (' . implode(',', $intList) . ')');
					break;
				case 'eventer':
					$intList = \Joomla\Utilities\ArrayHelper::toInteger($list);
					$query->where($db->quoteName('eventer') . ' IN (' . implode(',', $intList) . ')');
					break;
				case 'read':
					$query->where($db->quoteName('state_new') . ' = 0');
					break;
			}

			$db->setQuery($query);
			$ids = $db->loadColumn();
		}

		$ids = \Joomla\Utilities\ArrayHelper::toInteger($ids);
		if(empty($ids))
		{
			return;
		}

		$query = $db->getQuery(TRUE);
		$query->delete();
		$query->from($db->quoteName('#__js_res_notifications'));
		$query->where($db->quoteName('id') . ' IN (' . implode(', ', $ids) . ')');
		$query->where($db->quoteName('user_id') . ' = ' . (int)$user->id);
		$db->setQuery($query);


		try {
			$db->execute();
		} catch (\RuntimeException $e) {
			AjaxHelper::error(Text::_($e->getMessage()));
		}



		AjaxHelper::send($ids);
	}

	public function get_notifications()
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
		if(!$user->get('id'))
		{
			AjaxHelper::error(Text::_('AJAX_PLEASELOGIN'));
		}

		$ids        = $this->input->get('exist', array(0), 'array');
		$ids        = \Joomla\Utilities\ArrayHelper::toInteger($ids);
		// The notifications module sends a list (section_id[]=..); getInt() would turn it into 1.
		$section_id = array_filter(\Joomla\Utilities\ArrayHelper::toInteger((array) $this->input->get('section_id', array(), 'array')));
		$user       = \Joomla\CMS\Factory::getApplication()->getIdentity();
		$db         = \Joomla\CMS\Factory::getDbo();
		$query      = $db->getQuery(TRUE);

		$query->select('*');
		$query->from($db->quoteName('#__js_res_notifications'));
		$query->where($db->quoteName('user_id') . ' = ' . (int)$user->id);
		$query->where($db->quoteName('notified') . ' = 0');
		if($section_id)
		{
			$query->where($db->quoteName('ref_2') . ' IN (' . implode(',', $section_id) . ')');
		}
		if(!empty($ids))
		{
			$query->where($db->quoteName('id') . ' NOT IN (' . implode(', ', $ids) . ')');
		}
		$query->order($db->quoteName('ctime') . ' DESC');

		$limit = $this->input->getInt('notiflimit', 5);
		$db->setQuery($query, 0, $limit);


		try{
			$result = $db->loadObjectList();
		} catch (RangeException $e){

			AjaxHelper::error(Text::_($e->getMessage()));
			return " ";
		}

		$list = array();
		$k    = 0;

		foreach($result as $i => $item)
		{
			$list[$i]       = new stdClass();
			$list[$i]->id   = $item->id;
			$list[$i]->html = CEventsHelper::get_notification($item, FALSE);
		}

		AjaxHelper::send($list);
	}

	public function remove_log()
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
		if(!$user->get('id') || !MECAccess::isAdmin())
		{
			AjaxHelper::error(Text::_('JERROR_ALERTNOAUTHOR'));
		}

		$id = $this->input->getInt('id');

		$db    = \Joomla\CMS\Factory::getDbo();
		$query = $db->getQuery(TRUE);
		$query->delete();
		$query->from('#__js_res_audit_log');
		if(!is_array($id))
		{
			settype($id, 'array');
		}
		$query->where('id IN (' . implode(', ', $id) . ')');

		$db->setQuery($query);

		try {
			$db->execute();
		} catch (\RuntimeException $e) {
			AjaxHelper::error(Text::_($e->getMessage()));
		}


		AjaxHelper::send(0);
	}
	public function loadcommentparams()
	{
		$this->_requireAdminArea();
		$folder = $this->input->get('adp');

		if(!$folder)
		{
			exit();
		}

		$file = JPATH_ROOT. '/components/com_joomcck/library/php/comments'. DIRECTORY_SEPARATOR .$folder. DIRECTORY_SEPARATOR .$folder.'.xml';
		if(!is_file($file))
		{
			exit();
		}

		$form = new \Joomla\CMS\Form\Form('params', array(
			'control' => 'params'
		));

		$id = $this->input->getInt('type');

		$default = array();
		if($id)
		{
			$type = MModelBase::getInstance('CType', 'JoomcckModel')->getItem($id);
			$default = $type->params;
		}

		$form->loadFile($file);


		$out = MFormHelper::renderGroup($form, $default, 'comments');
		echo $out;
		\Joomla\CMS\Factory::getApplication()->close();
	}
	public function loadfieldparams()
	{
		$this->_requireAdminArea();
		$dir = $this->input->getString('dir');
		$value = $this->input->getCmd('value');
		$xml = \Joomla\Filesystem\Path::clean(JPATH_ROOT . $dir . DIRECTORY_SEPARATOR . str_replace('.php', '.xml', $value));

		$resolvedPath = realpath(dirname($xml));
		if($resolvedPath === false || strpos($resolvedPath, realpath(JPATH_ROOT)) !== 0)
		{
			\Joomla\CMS\Factory::getApplication()->close();
			return;
		}

		$form = '';

		$segments = explode('/', $dir);
		if(isset($segments[4])) {
			FieldHelper::loadLang($segments[4]);
		}
		if(is_file($xml)) {
			$form = MFormHelper::getFieldParams($xml, $this->input->get('fid'), str_replace('.php', '', $value));
		}

		echo $form;

		\Joomla\CMS\Factory::getApplication()->close();
	}
	public function loadfieldform()
	{
		$this->_requireAdminArea();

		echo MModelBase::getInstance('TField', 'JoomcckModel')->getFieldForm($this->input->get('field'));
		\Joomla\CMS\Factory::getApplication()->close();
	}

	public function loadcommerce()
	{
		$this->_requireAdminArea();
		$gateway = $this->input->get('gateway');
		if($gateway == '')
		{
			echo '';
			exit();
		}

		$field = MModelBase::getInstance('TField', 'JoomcckModel')->getItem($this->input->get('fid'));

		$gateway = preg_replace('/[^a-zA-Z0-9_-]/', '', $gateway);
		$xml = JPATH_ROOT . '/components/com_joomcck/gateways' . DIRECTORY_SEPARATOR . $gateway . DIRECTORY_SEPARATOR . $gateway . '.xml';
		if(! is_file($xml))
		{
			echo 'Gateway configuration not found';
		}
		$out = array();

		$form = new \Joomla\CMS\Form\Form('params', array(
			'control' => 'params'
		));

		$form->loadFile($xml);

		$out[] = MEFormHelper::renderGroup($form, ($field ? $field->params : array()), 'pay', FORM_STYLE_TABLE, FORM_SEPARATOR_NONE);

		echo implode(' ', $out);
		\Joomla\CMS\Factory::getApplication()->close();
	}

	public function loadpacksection()
	{
		$this->_requireAdminArea();
		echo MModelBase::getInstance('Packsection', 'JoomcckModel')->getSectionForm($this->input->get('id'));
		\Joomla\CMS\Factory::getApplication()->close();
	}

	public function loadsectiontypes()
	{
		$section_id = $this->input->getInt('section_id');
		$selected = $this->input->get('selected', array(), 'array');
		if(!$section_id)
		{
			echo '';
			\Joomla\CMS\Factory::getApplication()->close();
		}

		$section = ItemsStore::getSection($section_id);

		$params = new \Joomla\Registry\Registry($section->params);
		$db = \Joomla\CMS\Factory::getDbo();
		$query = $db->getQuery ( true );

		$query->select ( 'id, name' );
		$query->from ( '#__js_res_types' );
		$query->where ( 'published = 1' );
		$ids = implode(',', $params->get('general.type'));
		$query->where ( 'id IN (0'.($ids ? ','.$ids : '').')' );
		$db->setQuery($query);
		$list = $db->loadObjectList();
		if(empty($list))
		{
			echo '';
			\Joomla\CMS\Factory::getApplication()->close();
		}
		foreach ($list as $val)
		{
			$types[] = \Joomla\CMS\HTML\HTMLHelper::_('select.option', $val->id, $val->name);
		}

		echo \Joomla\CMS\HTML\HTMLHelper::_('select.options', $types, 'value', 'text', $selected);
		\Joomla\CMS\Factory::getApplication()->close();
	}

	/**
	 * For the forms of the admin screens (field, type, pack and payment settings), which
	 * show saved settings including payment gateway secrets.
	 */
	/**
	 * A published record in one of the user's access levels, or their own record.
	 */
	private function _canSeeRecord($record)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		if($record->user_id > 0 && $record->user_id == $user->get('id'))
		{
			return TRUE;
		}

		return $record->published == 1 && in_array($record->access, $user->getAuthorisedViewLevels());
	}

	private function _requireAdminArea()
	{
		if(!MECAccess::isAdminArea())
		{
			throw new Exception(\Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR'), 403);
		}
	}
}

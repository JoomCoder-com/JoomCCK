<?php
/**
 * Joomcck by joomcoder
 * a component for Joomla! 1.7 - 2.5 CMS (http://www.joomla.org)
 * Author Website: https://www.joomcoder.com/
 *
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license   GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

use Joomla\CMS\Factory;

defined('_JEXEC') or die();

class MECAccess
{
	public static function allowCommentPost($type, $item)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		if(self::allowCommentModer($type, $item))
		{
			return TRUE;
		}
		if(in_array($item->params->get('comments.comments_access_post', $type->params->get('comments.comments_access_post')), $user->getAuthorisedViewLevels()))
		{
			return TRUE;
		}
		return FALSE;
	}
	public static function allowCommentModer($type, $item, $section = NULL)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();


		if(in_array($type->params->get('comments.comments_access_moderate'), $user->getAuthorisedViewLevels()))
		{
			return TRUE;

		}

		if($type->params->get('comments.comments_approve_author'))
		{
			if(!is_object($item) && (is_int($item) || is_string($item)))
			{
				$item = ItemsStore::getRecord($item);
			}

			if(!empty($item->user_id)  && $item->user_id == $user->get('id'))
			{
				return TRUE;
			}
		}

		return FALSE;
	}
	public static function allowAccessAuthor($type, $access, $author_id = NULL)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
		if(in_array($type->params->get($access), $user->getAuthorisedViewLevels())) {
			return TRUE;
		}

		if(in_array($type->params->get('properties.item_can_moderate'), $user->getAuthorisedViewLevels())) {
			return TRUE;
		}

		if($author_id === NULL) {
			$author_id = $user->get('id');
		}

		if($author_id && $user->get('id') && ($type->params->get($access) == -1) && ($author_id == $user->get('id'))) {
			return TRUE;
		}

		return FALSE;
	}

	public static function allowDepost($record, $type, $section)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		if(!$section->params->get('personalize.personalize')) {
			return NULL;
		}

		if(!$section->params->get('personalize.post_anywhere')) {
			return NULL;
		}

		if(!$record->repostedby) {
			return NULL;
		}

		if(!is_array($record->repostedby)) {
			$record->repostedby = (array)json_decode($record->repostedby, TRUE);
		}

		if(in_array($user->get('id'), $record->repostedby) && $user->get('id')) {
			return TRUE;
		}

		return FALSE;
	}

	public static function allowUserMenu($u, $type, $section)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		// Is me
		if($user->get('id') && $user->get('id') == $u->get('id')) {
			return TRUE;
		}

		if(self::allowUserModerate($user, $section, 'allow_restricted')) {
			return TRUE;
		}

		$access = CUsrHelper::getOption($u, 'sections.' . $section->id . '.who_view_' . $type, 'all');

		if($access == 'all') {
			return TRUE;
		}

		if($access == 'subscribed' && CUsrHelper::is_follower($u->get('id'), $user->get('id'), $section)) {
			return TRUE;
		}

		return FALSE;
	}

	public static function allowViewSales($user)
	{
		$out = array();
		$sections = self::getModeratorSections($user);
		foreach($sections AS $id => $params) {
			if(!empty($params->allow_sales)) {
				$out[] = $id;
			}
		}

		return $out;
	}

	public static function allowChangeSaleStatus($user)
	{
		$out = array();
		$sections = self::getModeratorSections($user);
		foreach($sections AS $id => $params) {
			if(!empty($params->allow_sales_status)) {
				$out[] = $id;
			}
		}

		return $out;
	}

	public static function allowNewSales($user)
	{
		$out = array();
		$sections = self::getModeratorSections($user);
		foreach($sections AS $id => $params) {
			if(!empty($params->allow_sales_add)) {
				$out[] = $id;
			}
		}

		return $out;
	}

	public static function allowNew($type, $section)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		if(in_array($type->params->get('properties.item_can_moderate'), $user->getAuthorisedViewLevels())) {
			return TRUE;
		}
		if(self::allowUserModerate($user, $section, 'allow_new_record')) {
			return TRUE;
		}

		return FALSE;
	}

	public static function allowRestore($record, $type = NULL, $section = NULL)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		$type = ItemsStore::getType($record->type_id);
		$section = ItemsStore::getSection($record->section_id);

		if(!$type->params->get('audit.versioning')) {
			return FALSE;
		}

		if(in_array($type->params->get('properties.item_can_moderate'), $user->getAuthorisedViewLevels())) {
			return TRUE;
		}
		if(self::allowUserModerate($user, $section, 'allow_restore')) {
			return TRUE;
		}

		return FALSE;
	}

	public static function allowAuditLog($section)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		if(self::allowUserModerate($user, $section, 'allow_audit_log')) {
			return TRUE;
		}

		return FALSE;
	}

	public static function allowCompare($record, $type, $section)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		if(!$type->params->get('audit.versioning')) {
			return FALSE;
		}

		if(in_array($type->params->get('properties.item_can_moderate'), $user->getAuthorisedViewLevels())) {
			return TRUE;
		}
		if(self::allowUserModerate($user, $section, 'allow_compare')) {
			return TRUE;
		}

		return FALSE;
	}

	public static function allowRollback($record, $type, $section)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		if(!$type->params->get('audit.versioning')) {
			return FALSE;
		}

		if(in_array($type->params->get('properties.item_can_moderate'), $user->getAuthorisedViewLevels())) {
			return TRUE;
		}
		if(self::allowUserModerate($user, $section, 'allow_rollback')) {
			return TRUE;
		}

		return FALSE;
	}


	public static function allowFeatured($record, $type, $section)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		if(in_array($type->params->get('properties.item_can_moderate'), $user->getAuthorisedViewLevels())) {
			return TRUE;
		}

		$subscr = $type->params->get('emerald.type_feature_subscription');
		ArrayHelper::clean_r($subscr);
		if(
			$subscr &&
			$record->user_id &&
			($record->user_id == $user->get('id')) &&
			($record->featured == 0 || ($record->featured == 1 && in_array($type->params->get('emerald.type_feature_unfeature', 2), $user->getAuthorisedViewLevels())))
		) {
			return TRUE;
		}

		if(self::allowUserModerate($user, $section, 'allow_featured', $record->categories)) {
			return TRUE;
		}

		return FALSE;
	}

	public static function allowExtend($record, $type, $section)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		if(!$record->extime || strpos((string) $record->extime, '0000-00-00') === 0) {
			return FALSE;
		}
		if(!is_object($record->extime)) {
			$record->extime = \Joomla\CMS\Factory::getDate($record->extime);
		}

		if($record->extime->toUnix() > time()) {
			return FALSE;
		}

		if(in_array($type->params->get('properties.item_can_moderate'), $user->getAuthorisedViewLevels())) {
			return TRUE;
		}
		if($type->params->get('properties.allow_extend') && $record->user_id && ($record->user_id == $user->get('id'))) {
			if(CEmeraldHelper::allowType('extend', $type, $record->user_id, $section)) {
				return TRUE;
			}
		}
		if(self::allowUserModerate($user, $section, 'allow_extend', $record->categories)) {
			return TRUE;
		}

		return FALSE;
	}

	public static function allowHide($record, $type, $section)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		if($type->params->get('properties.allow_hide') && $record->user_id && ($record->user_id == $user->get('id'))) {
			return TRUE;
		}

		return FALSE;
	}

	public static function allowPublish($record, $type, $section)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		if(in_array($type->params->get('properties.item_can_moderate'), $user->getAuthorisedViewLevels())) {
			return TRUE;
		}
		if(self::allowUserModerate($user, $section, 'allow_publish', (array)@$record->categories)) {
			return TRUE;
		}

		return FALSE;
	}

	public static function allowArchive($record, $type, $section)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		if(in_array($type->params->get('properties.item_can_moderate'), $user->getAuthorisedViewLevels())) {
			return TRUE;
		}
		if($type->params->get('properties.allow_archive') && $record->user_id && ($record->user_id == $user->get('id'))) {
			return TRUE;
		}
		if(self::allowUserModerate($user, $section, 'allow_archive', $record->categories)) {
			return TRUE;
		}

		return FALSE;
	}

	public static function allowCommentBlock($record, $type, $section)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		if(!$type->params->get('comments.comments')) {
			return FALSE;
		}

		if(in_array($type->params->get('properties.item_can_moderate'), $user->getAuthorisedViewLevels())) {
			return TRUE;
		}
		if($type->params->get('comments.comments_author_block') && $record->user_id && ($record->user_id == $user->get('id'))) {
			return TRUE;
		}
		if(self::allowUserModerate($user, $section, 'allow_disable_comments', $record->categories)) {
			return TRUE;
		}

		return FALSE;
	}

	public static function allowDelete($record, $type, $section)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		if(in_array($type->params->get('properties.item_can_moderate'), $user->getAuthorisedViewLevels())) {
			return TRUE;
		}
		if($type->params->get('properties.item_delete') && $record->user_id && ($record->user_id == $user->get('id'))) {
			return TRUE;
		}
		if(self::allowUserModerate($user, $section, 'allow_delete', $record->categories)) {
			return TRUE;
		}

		return FALSE;
	}

	public static function allowEdit($record, $type, $section)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
		$app = \Joomla\CMS\Factory::getApplication();

		if(in_array($type->params->get('properties.item_can_moderate'), $user->getAuthorisedViewLevels())) {
			return TRUE;
		}

		if(in_array($type->params->get('submission.can_edit', -1), $user->getAuthorisedViewLevels())) {
			return TRUE;
		}

		if($type->params->get('properties.item_edit') && $record->user_id && ($record->user_id == $user->get('id'))) {
			return TRUE;
		}

		if($type->params->get('submission.can_edit', -1) === 0) {
			return FALSE;
		}

		if(self::allowUserModerate($user, $section, 'allow_edit', $record->categories)) {
			return TRUE;
		}


		if($app->input->get('task') == 'edit') {
			if($record->id &&
				($type->params->get('submission.public_edit') &&
					$app->input->get('access_key') == $record->access_key)
			) {
				return TRUE;
			} else {
				Factory::getApplication()->enqueueMessage(\Joomla\CMS\Language\Text::_('E_ERRSCNOPERMEDITEND'),'warning');
				$modal = '';
				if($app->input->getInt('modal', FALSE)) {
					$modal = '&tmpl=component&modal=1';
				}
				$app->redirect(\Joomla\CMS\Router\Route::_('index.php?option=com_users&return=' . Url::back() . $modal));
			}
		}


		return FALSE;
	}

	public static function allowModerate($record, $type, $section)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		if(self::allowUserModerate($user, $section, 'allow_moderators')) {
			return TRUE;
		}
	}

	public static function allowRestricted($user, $section)
	{
		if(empty($user))
		{
			$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
		}

		return self::allowUserModerate($user, $section, 'allow_restricted');
	}

	public static function allowCheckin($section)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		return self::allowUserModerate($user, $section, 'allow_checkin');
	}

	public static function getModeratorSections($user)
	{
		$out = array();

		$moderators = self::_getmoderators();
		$list = $moderators->get($user->get('id'));
		settype($list, 'array');

		return $list;
	}

	public static function allowUserModerate($user, $section, $type, $category = array())
	{
		$params = \Joomla\CMS\Component\ComponentHelper::getParams('com_joomcck');
		if($params->get('moderator', -1) == $user->get('id')) {
			return TRUE;
		}

		if(self::getModeratorProperty($user->get('id'), $section->id, $type)) {
			if(self::_ccategorylimited($user->get('id'), $section, $category) == TRUE) {
				return FALSE;
			}

			return TRUE;
		}

		return FALSE;
	}

	public static function getModeratorRestrictedCategories($user_id, $section)
	{
		static $out = array();

		$key = $user_id . '-' . $section->id;

		if(isset($out[$key])) {
			return $out[$key];
		}

		$moder = self::getModeratorProperty($user_id, $section->id);

		if(empty($moder->category)) {
			return $out[$key] = array();
		}

		$cats = $moder->category;
		ArrayHelper::clean_r($cats, TRUE);
		$cats = \Joomla\Utilities\ArrayHelper::toInteger($cats);


		if(!$cats) {
			return $out[$key] = array();
		}

		if($moder->category_limit_mode == 1) {
			$cats = self::_getsubcats($cats, $section);
		}

		if($moder->allow == 1 && $cats) {
			$cats = self::_invertcats($cats, $section);
		}

		return $out[$key] = $cats;
	}

	private static function _ccategorylimited($user_id, $section, $cat_id = array())
	{
		if(!$cat_id) {
			return FALSE;
		}

		if(!is_array($cat_id)) {
			$cat_id = json_decode($cat_id, TRUE);
		}

		$cat_id = array_keys($cat_id);

		ArrayHelper::clean_r($cat_id, TRUE);
		$cat_id = \Joomla\Utilities\ArrayHelper::toInteger($cat_id);

		if(!$cat_id) {
			return FALSE;
		}

		$cats = self::getModeratorRestrictedCategories($user_id, $section);

		if(empty($cats)) {
			return FALSE;
		}

		foreach($cat_id AS $cat) {
			if(in_array((int)$cat, $cats)) {
				return TRUE;
			}
		}

		return FALSE;
	}

	public static function _invertcats($cats, $section)
	{
		static $out = array();

		$key = implode('-', $cats);

		if(isset($out[$key])) {
			return $out[$key];
		}

		$db = \Joomla\CMS\Factory::getDbo();
		$sql = "SELECT id FROM #__js_res_categories WHERE id NOT IN (" . implode(',', \Joomla\Utilities\ArrayHelper::toInteger($cats)) . ") AND section_id = " . (int) $section->id;
		$db->setQuery($sql);
		$cats = $db->loadColumn();
		ArrayHelper::clean_r($cats);
		$cats = \Joomla\Utilities\ArrayHelper::toInteger($cats);

		$out[$key] = $cats;

		return $out[$key];
	}

	public static function _getsubcats($cats, $section)
	{
		static $out = array();

		$key = implode('-', $cats);

		if(isset($out[$key])) {
			return $out[$key];
		}

		$db = \Joomla\CMS\Factory::getDbo();
		$query = $db->getQuery(TRUE);

		$query->select("c.id");
		$query->from('#__js_res_categories AS c');
		$query->where('c.section_id = ' . (int) $section->id);
		$query->where('c.published = 1');

		foreach($cats as $cat) {
			$parent = self::_getlftrgt($cat);
			$where[] = sprintf("c.lft BETWEEN %d AND %d", $parent->lft, $parent->rgt);
		}

		$query->where("((" . implode(') OR (', $where) . "))");

		$db->setQuery($query);
		$add_cats = $db->loadColumn();
		$cats = array_merge($cats, $add_cats);
		$cats = array_unique($cats);

		ArrayHelper::clean_r($cats);
		$cats = \Joomla\Utilities\ArrayHelper::toInteger($cats);

		$out[$key] = $cats;

		return $out[$key];
	}

	public static function _getlftrgt($cat_id)
	{
		static $out = array();

		if(isset($out[$cat_id])) {
			return $out[$cat_id];
		}

		$db = \Joomla\CMS\Factory::getDbo();

		$sql = "SELECT level, lft, rgt FROM #__js_res_categories WHERE id = " . (int) $cat_id;
		$db->setQuery($sql);
		$parent = $db->loadObject();
		$out[$cat_id] = $parent;

		return $out[$cat_id];
	}

	public static function isModerator($user_id, $section_id = 0)
	{
		$params = \Joomla\CMS\Component\ComponentHelper::getParams('com_joomcck');
		if($params->get('moderator', -1) == $user_id) {
			return TRUE;
		}

		return (boolean)self::getModeratorProperty($user_id, $section_id, 'allow_moderators');

	}
	public static function isAdmin($user_id = NULL)
	{
		$params = \Joomla\CMS\Component\ComponentHelper::getParams('com_joomcck');

		if(!$user_id)
		{
			$user_id = \Joomla\CMS\Factory::getApplication()->getIdentity()->get('id');
		}

		if($params->get('moderator', -1) == $user_id)
		{
			return TRUE;
		}

		if(in_array($params->get('moderator_group'), \Joomla\CMS\Factory::getUser($user_id)->getAuthorisedViewLevels()))
		{
			return TRUE;
		}

		return FALSE;
	}

	/**
	 * May the current user read this record outside its own page (downloads, field calls, comments,
	 * comment feed, version pages)? Same rules as the record page (views/record/view.html.php), and
	 * anyone who may edit the record can read it.
	 */
	public static function allowRecordView($record, $type, $section)
	{
		if(empty($record->id) || empty($type->id) || empty($section->id))
		{
			return FALSE;
		}

		$user       = \Joomla\CMS\Factory::getApplication()->getIdentity();
		$levels     = $user->getAuthorisedViewLevels();
		$owner      = $record->user_id > 0 && $record->user_id == $user->get('id');
		$restricted = self::allowRestricted($user, $section);

		if(self::allowEdit($record, $type, $section))
		{
			return TRUE;
		}

		if($type->published == 0 || $section->published == 0 || !$section->params->get('general.status', 1))
		{
			return FALSE;
		}

		if(!$restricted && !in_array($section->access, $levels))
		{
			return FALSE;
		}

		if(!self::allowRecordCategories($record, $section))
		{
			return FALSE;
		}

		if(!$restricted && !$owner && !in_array(self::recordAccess($record, $type), $levels) && !self::isParentAuthor($record->parent_id, $record->parent))
		{
			return FALSE;
		}

		if($record->hidden == 1 && !$owner)
		{
			return FALSE;
		}

		if($record->published != 1 && !$restricted && !$owner)
		{
			return FALSE;
		}

		if(self::isExpired($record) && !$restricted && !in_array($section->params->get('general.show_past_records'), $levels))
		{
			return FALSE;
		}

		$future = \Joomla\CMS\Factory::getDate($record->ctime)->toUnix() > \Joomla\CMS\Factory::getDate()->toUnix();

		return !$future || $restricted || $owner || in_array($section->params->get('general.show_future_records'), $levels);
	}

	/**
	 * Records of older versions have a zero date instead of NULL when they never expire.
	 */
	public static function isExpired($record)
	{
		return $record->extime && strpos((string) $record->extime, '0000-00-00') !== 0
			&& \Joomla\CMS\Factory::getDate($record->extime)->toUnix() < \Joomla\CMS\Factory::getDate()->toUnix();
	}

	/**
	 * The access level of a record. A type can have another level for expired records: it counts from
	 * the expiry date on, and is stored in the record at the first visit after it (exalert = 1).
	 */
	public static function recordAccess($record, $type)
	{
		$expired = (int) $type->params->get('properties.item_expire_access');

		return $expired && !$record->exalert && self::isExpired($record) ? $expired : $record->access;
	}

	/**
	 * Are all categories of this record in the access levels of the current user? Its author and
	 * moderators who see restricted records need not have them.
	 */
	public static function allowRecordCategories($record, $section)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		if(!$record->categories || self::allowRestricted($user, $section)
			|| ($record->user_id > 0 && $record->user_id == $user->get('id')))
		{
			return TRUE;
		}

		$categories = is_string($record->categories) ? json_decode($record->categories, TRUE) : $record->categories;

		foreach(array_filter(array_keys((array) $categories)) as $id)
		{
			if(!in_array(ItemsStore::getCategory($id)->access, $user->getAuthorisedViewLevels()))
			{
				return FALSE;
			}
		}

		return TRUE;
	}

	/**
	 * Is the current user the author of this JoomCCK parent record? Read from the database:
	 * the author's id must never be taken from the request.
	 */
	public static function isParentAuthor($parent_id, $parent = 'com_joomcck')
	{
		$user_id = (int) \Joomla\CMS\Factory::getApplication()->getIdentity()->get('id');

		if(!$user_id || !(int) $parent_id || $parent != 'com_joomcck')
		{
			return FALSE;
		}

		return self::_recordAuthor($parent_id) === $user_id;
	}

	/**
	 * Does a relation field open this record to the current user ("Show related restricted
	 * articles for author of relation")? The field must be a published child field with that
	 * option on, and the record must really be linked through it to a record of the user.
	 *
	 * @param   int  $record_id   the restricted record
	 * @param   int  $field_id    the child field that holds the relation
	 * @param   int  $related_id  the related record, or 0 for any record of the user
	 */
	public static function allowRelatedView($record_id, $field_id, $related_id = 0)
	{
		$record_id  = (int) $record_id;
		$field_id   = (int) $field_id;
		$related_id = (int) $related_id;
		$user_id    = (int) \Joomla\CMS\Factory::getApplication()->getIdentity()->get('id');

		if(!$user_id || !$record_id || !self::isRelatedFieldOpen($field_id))
		{
			return FALSE;
		}

		if($related_id && self::_recordAuthor($related_id) !== $user_id)
		{
			return FALSE;
		}

		// The child record holds the value, the parent's id is the value. The restricted record
		// may be on either side.
		$db    = \Joomla\CMS\Factory::getDbo();
		$sides = array(array('v.record_id', 'v.field_value'), array('v.field_value', 'v.record_id'));

		foreach($sides as $side)
		{
			$query = $db->getQuery(TRUE)
				->select('COUNT(*)')
				->from('#__js_res_record_values AS v')
				->join('INNER', '#__js_res_record AS r ON r.id = ' . $side[1])
				->where('v.field_id = ' . $field_id)
				->where($side[0] . ' = ' . $db->quote($record_id))
				->where('r.user_id = ' . $user_id);

			if($related_id)
			{
				$query->where('r.id = ' . $related_id);
			}

			$db->setQuery($query);

			if($db->loadResult())
			{
				return TRUE;
			}
		}

		return FALSE;
	}

	/**
	 * Is this a published child field that shows restricted related records to the author?
	 */
	public static function isRelatedFieldOpen($field_id)
	{
		$db = \Joomla\CMS\Factory::getDbo();
		$db->setQuery("SELECT params FROM #__js_res_fields WHERE id = " . (int) $field_id . " AND field_type = 'child' AND published = 1");
		$params = new \Joomla\Registry\Registry((string) $db->loadResult());

		return (bool) $params->get('params.show_relate');
	}

	private static function _recordAuthor($record_id)
	{
		$db = \Joomla\CMS\Factory::getDbo();
		$db->setQuery("SELECT user_id FROM #__js_res_record WHERE id = " . (int) $record_id);

		return (int) $db->loadResult();
	}

	/**
	 * Does the request carry the record's own edit key (the guest edit link)?
	 */
	public static function hasEditKey($record, $type)
	{
		$key = (string) \Joomla\CMS\Factory::getApplication()->input->get('access_key', '', 'raw');

		return $type->params->get('submission.public_edit') && $record->access_key && $key !== ''
			&& hash_equals((string) $record->access_key, $key);
	}

	/**
	 * May the current user add a comment to this record? The record must be visible to them
	 * and its type must let them comment.
	 */
	public static function allowCommentAdd($record)
	{
		if(empty($record->id))
		{
			return FALSE;
		}

		$type = ItemsStore::getType($record->type_id);

		if(!$type->params->get('comments.comments'))
		{
			return FALSE;
		}

		if(!self::allowCommentModer($type, $record)
			&& !self::allowRecordView($record, $type, ItemsStore::getSection($record->section_id)))
		{
			return FALSE;
		}

		if(!($record->params instanceof \Joomla\Registry\Registry))
		{
			$record         = clone $record;
			$record->params = new \Joomla\Registry\Registry($record->params);
		}

		return (bool) self::allowCommentPost($type, $record);
	}

	/**
	 * May the current user call a field's method for this record (ajax.field_call, field.call)?
	 * Only when they can see the record and that field, the same as on the record page, or
	 * they own or may edit the record.
	 */
	public static function allowFieldCall($record, $field_table)
	{
		if(empty($record->id))
		{
			return FALSE;
		}

		$user    = \Joomla\CMS\Factory::getApplication()->getIdentity();
		$levels  = $user->getAuthorisedViewLevels();
		$type    = ItemsStore::getType($record->type_id);
		$section = ItemsStore::getSection($record->section_id);
		$owner   = $record->user_id > 0 && $record->user_id == $user->get('id');
		$editor  = $owner || self::allowEdit($record, $type, $section);

		if(!$editor && !self::allowRecordView($record, $type, $section))
		{
			return FALSE;
		}

		$params = new \Joomla\Registry\Registry($field_table->params);
		$view   = $params->get('core.field_view_access');

		return $editor || $view === NULL || $view === '' || in_array($view, $levels);
	}

	/**
	 * May the current user use JoomCCK's admin screens and tasks? True in the administrator
	 * application (its entry point already requires core.manage), for the JoomCCK admin
	 * (isAdmin()), and for users with core.manage on com_joomcck.
	 */
	public static function isAdminArea()
	{
		$app  = \Joomla\CMS\Factory::getApplication();
		$user = $app->getIdentity();

		if($app->isClient('administrator'))
		{
			return TRUE;
		}

		if(!$user->get('id'))
		{
			return FALSE;
		}

		return self::isAdmin() || $user->authorise('core.manage', 'com_joomcck');
	}

	public static function getModeratorProperty($user_id, $section_id, $property = NULL)
	{
		$moderators = self::_getmoderators();

		return $moderators->get($user_id . '.' . $section_id . ($property ? '.' . $property : NULL));
	}

	private static function _getmoderators()
	{
		static $moderators = NULL;

		if(!$moderators) {
			$sql = 'SELECT id, user_id, section_id, params FROM #__js_res_moderators WHERE published = 1';
			$db = \Joomla\CMS\Factory::getDbo();
			$db->setQuery($sql);
			$result = $db->loadObjectList();
			foreach($result as $moder) {
				$moderators[$moder->user_id][$moder->section_id] = json_decode($moder->params, TRUE);
			}
			$moderators = new \Joomla\Registry\Registry($moderators);
		}

		return $moderators;
	}
	public static function getActions($aname = '', $categoryId = 0)
	{
		$user = \Joomla\CMS\Factory::getUser ();
		$result = new \Joomla\CMS\Object\CMSObject ();

		$assetName = 'com_joomcck';
		if($aname != '') $assetName .= '.' . $aname;
		if ($categoryId)
		{
			if($aname == '') $assetName .= '.category';
			$assetName .= '.' . ( int ) $categoryId;
		}
		/*  if (empty ( $categoryId )) {
			$assetName = 'com_joomcck';
		} else {
			$assetName = 'com_joomcck.category.' . ( int ) $categoryId;
		}*/

		$actions = array ('core.admin', 'core.manage', 'core.create', 'core.edit', 'core.edit.state', 'core.delete' );
		foreach ( $actions as $action )
		{
			$result->set ( $action, $user->authorise ( $action, $assetName ) );
		}

		return $result;
	}
}
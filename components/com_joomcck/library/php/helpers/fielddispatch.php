<?php
/**
 * Joomcck by joomcoder
 * a component for Joomla! 1.7 - 2.5 CMS (http://www.joomla.org)
 * Author Website: https://www.joomcoder.com/
 *
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license   GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Table;
use Joomla\Registry\Registry;

defined('_JEXEC') or die();

/**
 * Shared gate for the three public field-method dispatchers:
 *   - task=ajax.field_call   (controllers/ajax.php)       dispatcher key 'ajax'
 *   - task=field.call        (controllers/field.php)      dispatcher key 'call'
 *   - view=elements&layout=field (views/elements)         dispatcher key 'elements'
 *
 * Before GHSA-whf2-8p4w-v6xv / GHSA-q7w7-5mpg-ppvc / GHSA-3q68-fh9w-c9m9 each
 * dispatcher repeated its own (inconsistent) checks: ajax.field_call and
 * field.call called MECAccess::allowFieldCall() only when a record id was given,
 * view=elements called nothing at all, and every dispatcher let ANY public method
 * of the field class be invoked (a 6-name blacklist). This class centralises the
 * checks so all three behave the same and fail closed:
 *
 *   1. the field row must exist and be published;
 *   2. the method must exist, be public, non-magic, and not part of Joomla's
 *      own FormField API;
 *   3. the field class must explicitly allow the method for THIS dispatcher
 *      (strict per-dispatcher allow-list, empty = deny: CFormField::isDispatchable());
 *   4. with a record id, MECAccess::allowFieldCall() must pass (record visible to
 *      the caller and the field's view access level is one of theirs), except for the
 *      message of a payment provider about a published record; with no
 *      record in scope, the field's own view access level must admit the caller,
 *      so a record-less method cannot leak a restricted field's values.
 *
 * resolve() throws a \RuntimeException on any failure; each dispatcher catches it
 * and renders the message in its own error shape (JSON, exception, 403 page).
 */
class FieldDispatch
{
	/**
	 * Validate a dispatcher request and return the ready-to-use field object.
	 *
	 * @param   int     $field_id    the #__js_res_fields id
	 * @param   string  $func        the method name requested
	 * @param   int     $record_id   the record id, or 0/empty for none
	 * @param   string  $dispatcher  'ajax' | 'call' | 'elements'
	 *
	 * @return  array   ['fieldclass'=>CFormField, 'record'=>object|null,
	 *                   'field_table'=>Table, 'default'=>mixed]
	 *
	 * @throws  \RuntimeException
	 */
	public static function resolve($field_id, $func, $record_id, $dispatcher)
	{
		$field_id  = (int) $field_id;
		$record_id = (int) $record_id;
		$func      = (string) $func;

		if (!$field_id)
		{
			throw new \RuntimeException(Text::_('AJAX_NOFIELDID'), 400);
		}

		if ($func === '')
		{
			throw new \RuntimeException(Text::_('AJAX_NOFUNCNAME'), 400);
		}

		Table::addIncludePath(JPATH_COMPONENT_ADMINISTRATOR . 'tables/field.php');
		$field_table = Table::getInstance('Field', 'JoomcckTable');
		$field_table->load($field_id);

		if (!$field_table->id)
		{
			throw new \RuntimeException(Text::_('AJAX_NOFIELDID'), 404);
		}

		// A field an administrator has unpublished is not a public endpoint.
		if (property_exists($field_table, 'published') && (int) $field_table->published !== 1)
		{
			throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
		}

		$type       = $field_table->field_type;
		$field_path = JPATH_ROOT . '/components/com_joomcck/fields/' . $type . '/' . $type . '.php';
		$classname  = 'JFormFieldC' . ucfirst($type);

		if ($type === 'upload')
		{
			$field_path = JPATH_ROOT . '/components/com_joomcck/library/php/fields/joomcckupload.php';
			$classname  = 'CFormFieldUpload';
		}

		if (!is_file($field_path))
		{
			throw new \RuntimeException(Text::_('AJAX_FIELDNOTFOUND'), 404);
		}

		require_once $field_path;

		if (!class_exists($classname))
		{
			throw new \RuntimeException(Text::_('CCLASSNOTFOUND'), 500);
		}

		// Access gate, and the field value the method operates on.
		$record  = null;
		$default = array();

		if ($record_id)
		{
			$record_model = MModelBase::getInstance('Record', 'JoomcckModel');
			$record       = $record_model->getItem($record_id);

			// A payment provider is never signed in, and the record may be for members only: the
			// gateway checks the message itself.
			$payment = $dispatcher === 'call' && $func === 'onReceivePayment'
				&& !empty($record->id) && (int) $record->published === 1;

			if (!$payment && !MECAccess::allowFieldCall($record, $field_table))
			{
				throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
			}

			$values  = json_decode($record->fields, true);
			$default = isset($values[$field_id]) ? $values[$field_id] : array();
		}
		elseif (!self::fieldViewable($field_table))
		{
			throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
		}

		$fieldclass = new $classname($field_table, $default);

		// The method must be real, public, non-magic and not Joomla's FormField API
		// (getInput, renderField, setValue, __construct, ...).
		if (!self::methodCallable($fieldclass, $func))
		{
			throw new \RuntimeException(Text::_('AJAX_METHODNOTFOUND'), 404);
		}

		// The field class owns the final decision, per dispatcher. Deny by default.
		if (!$fieldclass->isDispatchable($func, $dispatcher))
		{
			throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
		}

		return array(
			'fieldclass'  => $fieldclass,
			'record'      => $record,
			'field_table' => $field_table,
			'default'     => $default,
		);
	}

	/**
	 * Does the current user's access let them view this field when no record is in
	 * scope? Mirrors the field half of MECAccess::allowFieldCall().
	 */
	protected static function fieldViewable($field_table)
	{
		$user   = \Joomla\CMS\Factory::getApplication()->getIdentity();
		$levels = $user->getAuthorisedViewLevels();
		$params = new Registry($field_table->params);
		$view   = $params->get('core.field_view_access');

		return $view === null || $view === '' || in_array($view, $levels);
	}

	/**
	 * True only for a real, public, non-static, non-magic method that JoomCCK
	 * declares (a field type or one of its JoomCCK bases), never one inherited from
	 * Joomla's FormField (getInput, renderField, setup, setValue, ...). The
	 * per-dispatcher allow-list is the authoritative control; this is defence in
	 * depth so the Joomla form-field API stays unreachable even if mis-listed.
	 */
	protected static function methodCallable($fieldclass, $func)
	{
		if (strncmp($func, '__', 2) === 0 || !method_exists($fieldclass, $func))
		{
			return false;
		}

		try
		{
			$ref = new \ReflectionMethod($fieldclass, $func);
		}
		catch (\ReflectionException $e)
		{
			return false;
		}

		if (!$ref->isPublic() || $ref->isStatic())
		{
			return false;
		}

		$declaring = $ref->getDeclaringClass()->getName();

		if ($declaring === \Joomla\CMS\Form\FormField::class)
		{
			return false;
		}

		return true;
	}

	/**
	 * CSRF check for field methods that change data. Joomcck.field_call_url
	 * (library/js/main.js) carries the session form token, so every front-end
	 * field call sends it in the query string; a POST body token is accepted too.
	 */
	public static function checkToken()
	{
		// Same test as Session::checkToken(), without its redirect to the home page
		// for a new session, so the caller gets a JSON error instead of a 303.
		$input = \Joomla\CMS\Factory::getApplication()->input;
		$token = \Joomla\CMS\Session\Session::getFormToken();

		return $input->get->get($token, '', 'alnum') !== '' || $input->post->get($token, '', 'alnum') !== '';
	}
}

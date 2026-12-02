<?php
/**
 * Joomcck by joomcoder
 * a component for Joomla! 1.7 - 2.5 CMS (http://www.joomla.org)
 * Author Website: https://www.joomcoder.com/
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license   GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

use Joomcck\Assets\Webassets\Webassets;
use Joomcck\Ui\Helpers\UiSystemHelper;

defined('_JEXEC') or die();

// load JoomCCK new library
require_once __DIR__ . '/libraries/vendor/autoload.php';

// init webassets
Webassets::init();

// Load Modern UI assets (DaisyUI + Tailwind) globally when enabled
UiSystemHelper::loadModernAssets();

// load JoomCCK API (will be replaced in future with Joomla API integration
require_once __DIR__ . '/api.php';


$params              = \Joomla\CMS\Component\ComponentHelper::getParams('com_joomcck');
$meta                = array();
$meta['description'] = $params->get('metadesc');
$meta['keywords']    = $params->get('metakey');
$meta['author']      = $params->get('author');
$meta['robots']      = $params->get('robots');
$meta['copyright']   = $params->get('rights');

MetaHelper::setMeta($meta);
HTMLFormatHelper::loadHead();
\Joomla\CMS\Factory::getApplication()->setUserState('skipers.all', array());

$session = \Joomla\CMS\Factory::getSession();
if(is_null($session->get('registry')))
{
	$session->set('registry', new \Joomla\Registry\Registry('session'));
}




// The admin entry point requires core.manage before any task runs. These controllers only
// serve the admin screens, so on the site they get the same gate as those screens (see the
// admin view check in JoomcckController::display()).
$joomcckTask = \Joomla\CMS\Factory::getApplication()->input->get('task', '', 'raw');
if (is_array($joomcckTask))
{
	$joomcckTask = (string) array_key_last($joomcckTask);
}
$joomcckTask = \Joomla\CMS\Filter\InputFilter::getInstance()->clean((string) $joomcckTask, 'cmd');
if (strpos($joomcckTask, '.') !== false)
{
	$adminControllers = array(
		'app', 'apps', 'auditlog', 'cat', 'cats', 'comm', 'comms', 'cpanel', 'ctype', 'ctypes',
		'group', 'groups', 'import', 'items', 'moderators', 'pack', 'packs', 'packsection',
		'packsections', 'section', 'sections', 'services', 'template', 'templates', 'tfield',
		'tfields', 'tools', 'votes',
	);
	$joomcckController = strtolower(strstr($joomcckTask, '.', true));

	if (in_array($joomcckController, $adminControllers, true) && !MECAccess::isAdminArea())
	{
		throw new \Exception(\Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR'), 403);
	}
}

$controller = MControllerBase::getInstance('Joomcck');
$controller->execute(\Joomla\CMS\Factory::getApplication()->input->get('task'));
$controller->redirect();

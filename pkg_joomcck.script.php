<?php
/**
 * @copyright	Copyright (c) 2013-2018 JoomCoder (http://www.joomcoder.com). All rights reserved.
 * @license		http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 */

use Joomla\CMS\Factory;

defined( '_JEXEC' ) or die( 'Restricted access' );


class pkg_joomcckInstallerScript
{

	public function preflight($type, $parent)
	{
		// Do not run on uninstall.
		if ($type === 'uninstall')
		{
			return true;
		}

		// Prevent users from installing this on Joomla 3
		if (version_compare(JVERSION, '3.999.999', 'le'))
		{
			$msg = "<p>This version of JoomCCK cannot run on Joomla 3. Kindly note that our site's Downloads page clearly indicates which version of our software is compatible with Joomla 3 and which version is compatible with Joomla 4.</p>";

			\Joomla\CMS\Log\Log::add($msg, \Joomla\CMS\Log\Log::WARNING, 'jerror');

			return false;
		}

		return true;
	}

	/**
	 * Runs right after any installation action is performed on the component.
	 *
	 * @param string $type - Type of PostFlight action. Possible values are:
	 *                           - * install
	 *                           - * update
	 *                           - * discover_install
	 * @param \stdClass $parent - Parent object calling object.
	 *
	 * @return void
	 */
	public function postflight($type, $parent)
	{
		if ($type !== 'uninstall')
		{
			$this->normalisePackageElement();
		}

		$app = Factory::getApplication();

		// don't enable plugins if action type is update
		if ($type == 'update' || $type == 'uninstall') return;


		$db = Factory::getDBO();

		$manifest = $parent->getManifest();

		// Enable Plugins and set Default plugin
		$plugins = array();

		foreach ($manifest->files->folder as $file) {
			$attributes = $file->attributes();

			if ($attributes['enable'] && $attributes['type'] == 'plugin' && $attributes['enable'] == '1') {
				$plugins[] = $db->quote($attributes['id']);
			}
		}

		$query = 'UPDATE #__extensions'
			. ' SET enabled = 1'
			. ' WHERE element IN (' . implode(', ', $plugins) . ') AND type =' . $db->q("plugin");
		$db->setQuery($query);
		if (!$db->execute()) {
			$application = Factory::getApplication();
			$application->enqueueMessage('Failed to Enable plugins som plugins', 'error');
		}

	}

	/**
	 * Up to 6.4.6 the package was called "JoomCCK". On Linux, Joomla then looks for its manifest as
	 * pkg_JoomCCK.xml while the file is pkg_joomcck.xml, so it could not be uninstalled.
	 *
	 * @return void
	 *
	 * @since  6.4.7
	 */
	private function normalisePackageElement()
	{
		try
		{
			$db    = Factory::getDbo();
			$query = $db->getQuery(true)
				->update($db->quoteName('#__extensions'))
				->set($db->quoteName('element') . ' = ' . $db->quote('pkg_joomcck'))
				->where($db->quoteName('type') . ' = ' . $db->quote('package'))
				->where('LOWER(' . $db->quoteName('element') . ') = ' . $db->quote('pkg_joomcck'));
			$db->setQuery($query)->execute();

			// On a case-insensitive file system both names are the same folder: delete the old one
			// only when the listing shows two folders.
			$packages = JPATH_MANIFESTS . '/packages';
			$entries  = is_dir($packages) ? (scandir($packages) ?: []) : [];

			if (in_array('JoomCCK', $entries, true) && in_array('joomcck', $entries, true))
			{
				\Joomla\Filesystem\Folder::delete($packages . '/JoomCCK');
			}
		}
		catch (\Throwable $e)
		{
			\Joomla\CMS\Log\Log::add('JoomCCK: could not fix the package name: ' . $e->getMessage(), \Joomla\CMS\Log\Log::WARNING, 'jerror');
		}
	}
}

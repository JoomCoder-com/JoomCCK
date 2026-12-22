<?php
/**
 * Joomcck by joomcoder
 * Author Website: https://www.joomcoder.com/
 *
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license   GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

namespace Joomcck\Formatter;

use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;

defined('_JEXEC') or die();

/**
 * Base for the mint formatter plugins: answers ?formatter=<name> on records/record views.
 */
abstract class FormatterPlugin extends CMSPlugin
{
	protected $autoloadLanguage = true;

	/** Value of the `formatter` URL parameter this plugin answers to. */
	protected string $format;

	/** Default template file name for both list and record. */
	protected string $defaultTemplate;

	protected string $listParam = 'tmpl_list';

	protected string $recordParam = 'tmpl_full';

	abstract protected function sendHeaders(): void;

	public function onListFormat($view)
	{
		$this->render($view, 'list', $this->listParam);
	}

	public function onRecordFormat($view)
	{
		$this->render($view, 'record', $this->recordParam);
	}

	protected function render($view, string $kind, string $param): void
	{
		$input = Factory::getApplication()->input;

		if ($input->get('formatter') !== $this->format)
		{
			return;
		}

		// Drop anything already buffered (notices, other extensions' output): it would corrupt JSON/XML/CSV.
		while (ob_get_level())
		{
			ob_end_clean();
		}

		$this->sendHeaders();

		$requested = $input->getCmd('template') ?: $this->params->get($param);
		$pluginDir = JPATH_PLUGINS . '/mint/formatter_' . $this->format;

		require FormatterHelper::template($pluginDir, $kind, $requested, $this->defaultTemplate);
	}
}

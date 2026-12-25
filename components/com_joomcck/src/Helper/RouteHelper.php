<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Helper;

use JoomCoder\Component\Joomcck\Administrator\Record\Record;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** Addresses of JoomCCK pages. With $xhtml = false they are ready for a redirect. */
final class RouteHelper
{
    public static function records(AppDefinition $app, bool $xhtml = false): string
    {
        return Route::_('index.php?option=com_joomcck&view=records&app_id=' . $app->id . ':' . $app->alias, $xhtml);
    }

    public static function record(Record $record, AppDefinition $app, bool $xhtml = false): string
    {
        return Route::_(
            'index.php?option=com_joomcck&view=record&id=' . $record->id . ':' . $record->alias
            . '&app_id=' . $app->id . ':' . $app->alias,
            $xhtml
        );
    }

    public static function form(AppDefinition $app, int $typeId, int $recordId = 0, bool $xhtml = false): string
    {
        return Route::_(
            'index.php?option=com_joomcck&view=form&app_id=' . $app->id . '&type_id=' . $typeId
            . ($recordId ? '&id=' . $recordId : ''),
            $xhtml
        );
    }
}

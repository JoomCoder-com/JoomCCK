<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Helper;

use JoomCoder\Component\Joomcck\Administrator\Record\Record;
use JoomCoder\Component\Joomcck\Administrator\Record\Tag;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Category;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** Addresses of JoomCCK pages. With $xhtml = false they are ready for a redirect. */
final class RouteHelper
{
    /** An address of the website, also when the backend, the command line or a scheduled task asks. */
    private static function to(string $url, bool $xhtml = false): string
    {
        return Route::link('site', $url, $xhtml);
    }

    /** What the person who is logged in is told. @param array<string, string> $query For example ['show' => 'new'] */
    public static function messages(array $query = []): string
    {
        return self::with(self::to('index.php?option=com_joomcck&view=messages'), $query);
    }

    public static function records(AppDefinition $app, bool $xhtml = false): string
    {
        return self::to('index.php?option=com_joomcck&view=records&app_id=' . $app->id . ':' . $app->alias, $xhtml);
    }

    /** The page of one set of filters, with what it finds. */
    public static function search(AppDefinition $app, string $set, bool $xhtml = false): string
    {
        return self::to('index.php?option=com_joomcck&view=search&app_id=' . $app->id . ':' . $app->alias . '&set=' . rawurlencode($set), $xhtml);
    }

    /** An address with more behind its question mark. @param array<string, mixed> $query */
    public static function with(string $url, array $query): string
    {
        return $query === [] ? $url : $url . (str_contains($url, '?') ? '&' : '?') . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    /** The records of an App that have this tag. */
    public static function tag(Tag $tag, AppDefinition $app, bool $xhtml = false): string
    {
        return self::to(
            'index.php?option=com_joomcck&view=records&app_id=' . $app->id . ':' . $app->alias . '&tag=' . rawurlencode($tag->slug()),
            $xhtml
        );
    }

    public static function category(Category $category, AppDefinition $app, bool $xhtml = false): string
    {
        return self::to(
            'index.php?option=com_joomcck&view=category&id=' . $category->id . ':' . $category->alias
            . '&app_id=' . $app->id . ':' . $app->alias,
            $xhtml
        );
    }

    public static function record(Record $record, AppDefinition $app, bool $xhtml = false): string
    {
        return self::to(
            'index.php?option=com_joomcck&view=record&id=' . $record->id . ':' . $record->alias
            . '&app_id=' . $app->id . ':' . $app->alias . ($record->categoryIds ? '&category_id=' . $record->categoryIds[0] : ''),
            $xhtml
        );
    }

    /**
     * The comments of a record, or one of them.
     *
     * @param array<string, int> $query  For example ['comment' => 12]: the page of the list that holds it
     */
    public static function comments(Record $record, AppDefinition $app, array $query = [], string $anchor = 'comments'): string
    {
        return self::with(self::record($record, $app), $query) . '#' . $anchor;
    }

    /** The newest comments of a record as RSS. With type=atom it is Atom. */
    public static function commentFeed(Record $record, AppDefinition $app): string
    {
        return self::with(self::record($record, $app), ['format' => 'feed', 'type' => 'rss']);
    }

    /** Where a script sends something, and gets JSON back. */
    public static function task(string $task): string
    {
        return self::to('index.php?option=com_joomcck&task=' . $task . '&format=json', false);
    }

    /** @param array<string, int|string> $what What the file controller needs, for example ['id' => 12] */
    public static function file(string $task, array $what, bool $xhtml = false): string
    {
        return self::to('index.php?option=com_joomcck&task=file.' . $task . '&' . http_build_query($what) . '&format=raw', $xhtml);
    }

    /**
     * @param int    $categoryId The category a new record is started from
     * @param string $form       The alias of a form that is only used through a link
     */
    public static function form(AppDefinition $app, int $typeId, int $recordId = 0, bool $xhtml = false, int $categoryId = 0, string $form = ''): string
    {
        return self::to(
            'index.php?option=com_joomcck&view=form&app_id=' . $app->id . '&type_id=' . $typeId
            . ($recordId ? '&id=' . $recordId : '') . ($categoryId && !$recordId ? '&category_id=' . $categoryId : '')
            . ($form !== '' ? '&form=' . rawurlencode($form) : ''),
            $xhtml
        );
    }
}

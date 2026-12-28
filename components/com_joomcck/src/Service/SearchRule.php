<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Service;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Component\Router\Rules\RulesInterface;

\defined('_JEXEC') or die;

/**
 * The menu item of a search page. A site can have several of them, one for each set of filters, and Joomla only
 * looks for the kind of page.
 */
final class SearchRule implements RulesInterface
{
    public function __construct(private readonly Router $router)
    {
    }

    public function preprocess(&$query): void
    {
        if (($query['view'] ?? '') !== 'search') {
            return;
        }

        unset($query['Itemid']);
        $here  = $this->router->app->getLanguage()->getTag();
        $items = $this->router->menu->getItems('component_id', (int) ComponentHelper::getComponent('com_joomcck')->id) ?: [];

        foreach ($items as $item) {
            if ($this->isSame($item, $query) && \in_array($item->language, ['', '*', $query['lang'] ?? $here], true)) {
                $query['Itemid'] = (int) $item->id;

                return;
            }
        }
    }

    public function build(&$query, &$segments): void
    {
        if (($query['view'] ?? '') === 'search' && ($item = $this->router->menu->getItem($query['Itemid'] ?? 0)) && $this->isSame($item, $query)) {
            unset($query['view'], $query['app_id'], $query['set']);
        }
    }

    public function parse(&$segments, &$vars): void
    {
    }

    private function isSame(object $item, array $query): bool
    {
        return $item->component === 'com_joomcck'
            && ($item->query['view'] ?? '') === 'search'
            && (int) ($item->query['app_id'] ?? 0) === (int) ($query['app_id'] ?? 0)
            && ($item->query['set'] ?? '') === ($query['set'] ?? '');
    }
}

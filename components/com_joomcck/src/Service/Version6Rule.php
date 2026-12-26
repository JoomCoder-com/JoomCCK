<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Service;

use Joomla\CMS\Component\Router\Rules\RulesInterface;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** Understands the addresses of JoomCCK 6, for example "items/34-blog" and "item/72-news/253-title". */
final class Version6Rule implements RulesInterface
{
    /**
     * The words of version 6: the first part of an address => what it shows, and where the number of the section
     * is. A site may have its own words: they are language overrides, so the keys stay the same.
     */
    private const WORDS = [
        'SEF_ITEMS'        => ['items', 'records', 1],
        'SEF_CATITEMS'     => ['category-items', 'category', 1],
        'SEF_USERCATEGORY' => ['user-category', 'records', 1],
        'SEF_CREATED'      => ['user-created-items', 'records', 1],
        'SEF_USERITEM'     => ['user-items', 'records', 2],
        'SEF_VWITEM'       => ['list', 'records', 2],
        'SEF_ITEM'         => ['item', 'record', 0],
        'SEF_USER_ITEM'    => ['user-item', 'record', 0],
        'SEF_FORM_ADD'     => ['submit', 'form', 1],
        'SEF_FORM_EDIT'    => ['edit', 'form', 0],
    ];

    public function preprocess(&$query): void
    {
    }

    public function build(&$query, &$segments): void
    {
    }

    public function parse(&$segments, &$vars): void
    {
        $parts = array_values($segments);

        if (\count($parts) < 2) {
            return;
        }

        foreach (self::WORDS as $key => [$usual, $view, $section]) {
            $own = Text::_($key);

            if ($parts[0] !== $usual && ($own === $key || urldecode($parts[0]) !== $own)) {
                continue;
            }

            $found = $section > 0 ? ['app_id' => (int) ($parts[$section] ?? 0)] : ['id' => (int) end($parts)];

            // The path of the category is between the section and its number.
            if ($view === 'category') {
                $found['id'] = (int) end($parts);
            }

            if ($view === 'form' && $section > 0) {
                $found['type_id'] = (int) ($parts[2] ?? 0);
            }

            // DisplayController sends the visitor on to the new address.
            $vars     = ['view' => $view, 'version6' => 1] + $found + $vars;
            $segments = [];

            return;
        }
    }
}

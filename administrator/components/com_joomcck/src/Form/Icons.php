<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Form;

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** Small pictures for a part of a form. They come from Font Awesome, which every Joomla has. */
final class Icons
{
    private const NAMES = [
        'house', 'building', 'location-dot', 'map', 'globe', 'user', 'users', 'address-card', 'phone', 'envelope', 'calendar-days', 'clock',
        'image', 'images', 'camera', 'video', 'music', 'microphone', 'file', 'file-lines', 'paperclip', 'download', 'link', 'tag', 'tags',
        'folder', 'list', 'star', 'heart', 'thumbs-up', 'comment', 'comments', 'bell', 'gear', 'wrench', 'key', 'lock', 'shield', 'eye',
        'magnifying-glass', 'chart-line', 'chart-pie', 'money-bill', 'credit-card', 'cart-shopping', 'gift', 'truck', 'car', 'plane', 'bicycle',
        'train', 'ship', 'utensils', 'mug-hot', 'bed', 'bath', 'couch', 'graduation-cap', 'book', 'briefcase', 'trophy', 'flag', 'fire', 'bolt',
        'leaf', 'tree', 'sun', 'snowflake', 'umbrella', 'paw', 'stethoscope', 'circle-info', 'circle-question', 'circle-check',
        'triangle-exclamation', 'pen', 'palette', 'lightbulb', 'code', 'laptop', 'mobile-screen', 'ruler-combined', 'weight-hanging',
        'scale-balanced', 'puzzle-piece', 'cube', 'box', 'swimming-pool', 'person-hiking', 'futbol', 'ticket', 'handshake', 'newspaper',
        'print', 'share-nodes',
    ];

    public static function input(string $name = 'icon'): Input
    {
        $names = self::NAMES;
        sort($names);

        return Input::choice($name)->label(Text::_('COM_JOOMCCK_BLOCK_ICON'))->look('search')->with('icons', true)
            ->options(array_combine($names, array_map(static fn (string $icon) => str_replace('-', ' ', $icon), $names)));
    }

    public static function has(string $icon): bool
    {
        return \in_array($icon, self::NAMES, true);
    }

    public static function html(mixed $icon): string
    {
        return \is_string($icon) && self::has($icon) ? '<span class="jcck-icon fa fa-' . $icon . '" aria-hidden="true"></span> ' : '';
    }

    /** @param array<int, Block|Input> $parts */
    public static function areIn(array $parts): bool
    {
        foreach ($parts as $part) {
            if ($part instanceof Block && (($part->props()['icon'] ?? '') !== '' || self::areIn($part->children))) {
                return true;
            }
        }

        return false;
    }
}

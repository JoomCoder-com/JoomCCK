<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Form;

\defined('_JEXEC') or die;

/** Something people can put into a form: a box, tabs, a text, or one of your own. */
final class BlockKind
{
    /** What it can hold: nothing, any other parts, or pages such as tabs */
    public const NOTHING = '';
    public const PARTS   = 'parts';
    public const PAGES   = 'pages';

    /**
     * @param string                              $name     The part of the theme that draws it: "box" for parts/box.js.
     *                                                      Yours starts with the name of your plugin: "recipes_notice"
     * @param string                              $icon     A name of Font Awesome, without "fa-"
     * @param Input[]                             $settings What can be set, by the name of the property
     * @param (\Closure(array): array)|null       $draw     Makes what the part gets from the settings, if that is not the same
     * @param string                              $module   The script that draws it, below the media folder:
     *                                                      "plg_joomcckapps_recipes/notice.js"
     */
    public function __construct(
        public readonly string $name,
        public readonly string $title,
        public readonly string $icon = 'cube',
        public readonly string $holds = self::NOTHING,
        public readonly array $settings = [],
        private readonly ?\Closure $draw = null,
        public readonly string $module = ''
    ) {
    }

    /** What is set, each time new: the inputs hold the answers of one block. */
    public function form(array $props = []): SettingsForm
    {
        return new SettingsForm(new Form(...$this->settings), $props);
    }

    /** @param array<string, mixed> $props As they are stored */
    public function draw(array $props): array
    {
        $props = $this->draw !== null ? ($this->draw)($props) : $props;

        return array_filter($props, static fn (mixed $value) => $value !== '' && $value !== null && $value !== []);
    }
}

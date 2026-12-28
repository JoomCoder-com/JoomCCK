<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Filter;

use JoomCoder\Component\Joomcck\Administrator\Form\BlockKinds;
use JoomCoder\Component\Joomcck\Administrator\Layout\LayoutRenderer;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;

\defined('_JEXEC') or die;

/** Makes the FilterLayout of an App: the looks filters can have come from us, its package and the templates. */
final class FilterLayouts
{
    /** @var array<int, FilterLayout> */
    private array $made = [];

    public function __construct(private readonly BlockKinds $kinds, private readonly LayoutRenderer $layouts)
    {
    }

    public function of(AppDefinition $app): FilterLayout
    {
        return $this->made[$app->id] ??= new FilterLayout($this->kinds, $this->layouts->styles($app, 'filters'));
    }
}

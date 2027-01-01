<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Form;

use JoomCoder\Component\Joomcck\Administrator\Structure\Arrangement;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\Event\DispatcherInterface;

\defined('_JEXEC') or die;

/** The blocks people can use in the builder: ours, and those of plugins. */
final class BlockKinds
{
    /** @var array<string, BlockKind>|null */
    private ?array $kinds = null;

    public function __construct(private readonly DispatcherInterface $dispatcher)
    {
    }

    /** @return array<string, BlockKind> */
    public function all(): array
    {
        if ($this->kinds === null) {
            PluginHelper::importPlugin('joomcck', null, true, $this->dispatcher);
            PluginHelper::importPlugin('joomcckapps', null, true, $this->dispatcher);

            $event = new RegisterBlocksEvent();
            $this->dispatcher->dispatch(RegisterBlocksEvent::NAME, $event);

            // Ours go first: a form of another website has to mean the same here.
            $this->kinds = self::core() + $event->kinds();
        }

        return $this->kinds;
    }

    public function get(string $name): ?BlockKind
    {
        return $this->all()[$name] ?? null;
    }

    /** @return array<string, BlockKind> */
    private static function core(): array
    {
        $title  = static fn (): Input => Input::text('title')->label(Text::_('JGLOBAL_TITLE'))->max(255)->inLanguages();
        $widths = ['' => 'COM_JOOMCCK_BLOCK_WIDTHS_SAME', '2-1' => '2 : 1', '1-2' => '1 : 2', '3-1' => '3 : 1', '1-3' => '1 : 3', '2-1-1' => '2 : 1 : 1', '1-2-1' => '1 : 2 : 1', '1-1-2' => '1 : 1 : 2'];
        $both   = [Arrangement::FORM, Arrangement::FILTERS];
        $kinds  = [
            new BlockKind('box', Text::_('COM_JOOMCCK_BLOCK_BOX'), 'square', BlockKind::PARTS, [$title(), Icons::input()], uses: $both),
            new BlockKind('row', Text::_('COM_JOOMCCK_BLOCK_ROW'), 'table-columns', BlockKind::PARTS, [
                Input::menu('widths')->label(Text::_('COM_JOOMCCK_BLOCK_WIDTHS'))->help(Text::_('COM_JOOMCCK_BLOCK_WIDTHS_DESC'))->options(array_map(Text::_(...), $widths))->default(''),
            ], uses: $both),
            new BlockKind('column', Text::_('COM_JOOMCCK_BLOCK_COLUMN'), 'grip-lines', BlockKind::PARTS, uses: $both),
            new BlockKind('tabs', Text::_('COM_JOOMCCK_BLOCK_TABS'), 'folder', BlockKind::PAGES),
            new BlockKind('steps', Text::_('COM_JOOMCCK_BLOCK_STEPS'), 'list-ol', BlockKind::PAGES),
            new BlockKind('page', Text::_('COM_JOOMCCK_BLOCK_PAGE'), 'file', BlockKind::PARTS, [$title()->required(), Icons::input()]),
            new BlockKind('fold', Text::_('COM_JOOMCCK_BLOCK_FOLD'), 'chevron-down', BlockKind::PARTS, [
                $title()->required(),
                Icons::input(),
                Input::toggle('open')->label(Text::_('COM_JOOMCCK_BLOCK_OPEN')),
            ], uses: $both),
            new BlockKind('text', Text::_('COM_JOOMCCK_BLOCK_TEXT'), 'align-left', BlockKind::NOTHING, [
                $title(),
                Input::textarea('html', 4)->label(Text::_('COM_JOOMCCK_BLOCK_TEXT'))->help(Text::_('COM_JOOMCCK_BLOCK_TEXT_DESC'))->filter('group-html')->inLanguages(),
            ], uses: $both),
            new BlockKind(
                'picture',
                Text::_('COM_JOOMCCK_BLOCK_PICTURE'),
                'image',
                BlockKind::NOTHING,
                [Input::media('picture', true)->label(Text::_('COM_JOOMCCK_BLOCK_PICTURE'))->inLanguages()],
                self::picture(...),
                uses: $both
            ),
            new BlockKind('line', Text::_('COM_JOOMCCK_BLOCK_LINE'), 'minus', uses: $both),
        ];

        return array_column($kinds, null, 'name');
    }

    private static function picture(array $props): array
    {
        $file = (string) ($props['picture']['imagefile'] ?? '');

        if ($file === '') {
            return [];
        }

        $address = HTMLHelper::_('cleanImageURL', $file)->url;

        if ((new CoreRule('address'))->check($address, new Answers()) !== null) {
            return [];
        }

        return [
            'src' => preg_match('~^(https?:)?//~i', $address) ? $address : Uri::root(true) . '/' . ltrim($address, '/'),
            'alt' => (string) ($props['picture']['alt_text'] ?? ''),
        ];
    }
}

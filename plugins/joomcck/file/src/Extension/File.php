<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Joomcck\File\Extension;

use JoomCoder\Component\Joomcck\Administrator\Fields\FileField;
use JoomCoder\Component\Joomcck\Administrator\Fields\ReadsVersion6;
use JoomCoder\Component\Joomcck\Administrator\Form\Block;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

final class File extends FileField implements ReadsVersion6
{
    public function icon(): string
    {
        return 'paperclip';
    }

    protected function usualEndings(): string
    {
        return 'pdf, doc, docx, xls, xlsx, ppt, pptx, odt, ods, odp, rtf, txt, csv, zip, jpg, jpeg, png';
    }

    public function settings(): array
    {
        $about = ['size' => Text::_('PLG_JOOMCCK_FILE_SIZE'), 'downloads' => Text::_('PLG_JOOMCCK_FILE_DOWNLOADS'), 'text' => Text::_('PLG_JOOMCCK_FILE_DESCRIPTION')];

        return [
            Block::box(Text::_('COM_JOOMCCK_TAB_SETTINGS'), ...array_values(parent::settings())),
            Block::box(
                Text::_('COM_JOOMCCK_TAB_LOOK'),
                Input::menu('click')->label(Text::_('PLG_JOOMCCK_FILE_CLICK'))->help(Text::_('PLG_JOOMCCK_FILE_CLICK_DESC'))->required()->options([
                    'save' => Text::_('PLG_JOOMCCK_FILE_SAVES'),
                    'open' => Text::_('PLG_JOOMCCK_FILE_OPENS'),
                    'tab'  => Text::_('PLG_JOOMCCK_FILE_OPENS_TAB'),
                ])->default('save'),
                Input::choice('in_list')->multiple()->label(Text::_('PLG_JOOMCCK_FILE_IN_LIST'))->options($about),
                Input::choice('in_record')->multiple()->label(Text::_('PLG_JOOMCCK_FILE_IN_RECORD'))->options($about)->default(['size', 'text']),
                Input::number('list_count')->label(Text::_('PLG_JOOMCCK_FILE_LIST_COUNT'))->help(Text::_('PLG_JOOMCCK_FILE_LIST_COUNT_DESC'))->min(0)->max(200)->default(3),
                Input::toggle('zip')->label(Text::_('COM_JOOMCCK_FILES_ZIP'))->help(Text::_('COM_JOOMCCK_FILES_ZIP_DESC'))
            ),
        ];
    }

    public function version6Types(): array
    {
        return ['uploads'];
    }

    public function version6Field(string $type, Registry $old): ?array
    {
        $shown = array_keys(array_filter(['size' => (int) $old->get('show_size', 1), 'downloads' => (int) $old->get('show_hit', 0), 'text' => (int) $old->get('show_descr', 0)]));

        return ['params' => $this->version6Upload($old) + [
            'click'      => match (true) {
                (int) $old->get('show_in_browser', 0) === 0 => 'save',
                // 0 and 1 were a new tab or window, 2 a box over the page.
                (int) $old->get('show_target', 0) === 3     => 'open',
                default                                     => 'tab',
            },
            'in_list'    => $shown,
            'in_record'  => $shown,
            'list_count' => max(0, (int) $old->get('list_limit', 5)),
        ]];
    }

    public function version6Values(mixed $stored, Registry $old): array
    {
        return $this->version6Files($stored);
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Joomcck\Gallery\Extension;

use JoomCoder\Component\Joomcck\Administrator\Fields\FileField;
use JoomCoder\Component\Joomcck\Administrator\Fields\ReadsVersion6;
use JoomCoder\Component\Joomcck\Administrator\Files\FileTypes;
use JoomCoder\Component\Joomcck\Administrator\Files\PictureSize;
use JoomCoder\Component\Joomcck\Administrator\Form\Block;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

final class Gallery extends FileField implements ReadsVersion6
{
    public function icon(): string
    {
        return 'images';
    }

    public function kind(): string
    {
        return FileTypes::PICTURE;
    }

    protected function usualEndings(): string
    {
        return 'jpg, jpeg, png, gif, webp, avif';
    }

    protected function usualSize(): int
    {
        return 10;
    }

    protected function usualDownload(): int
    {
        return 0;
    }

    public function settings(): array
    {
        $record = array_map(static fn (Input $input) => $input->showWhen('style', 'grid'), $this->sizeSettings('record', 320, 240, true));

        return [
            Block::box(Text::_('COM_JOOMCCK_TAB_SETTINGS'), ...[
                ...array_values($this->uploadSettings()),
                ...$this->listSettings(),
                Input::number('largest_width')->label(Text::_('PLG_JOOMCCK_GALLERY_LARGEST_WIDTH'))->help(Text::_('PLG_JOOMCCK_GALLERY_LARGEST_DESC'))->min(0)->max(20000)->default(0),
                Input::number('largest_height')->label(Text::_('PLG_JOOMCCK_GALLERY_LARGEST_HEIGHT'))->min(0)->max(20000)->default(0),
            ]),
            Block::box(
                Text::_('COM_JOOMCCK_TAB_LOOK'),
                Input::menu('style')->label(Text::_('PLG_JOOMCCK_GALLERY_STYLE'))->required()
                    ->options(['rows' => Text::_('PLG_JOOMCCK_GALLERY_ROWS'), 'grid' => Text::_('PLG_JOOMCCK_GALLERY_GRID')])->default('rows'),
                Input::number('row_height')->label(Text::_('PLG_JOOMCCK_GALLERY_ROW_HEIGHT'))->min(60)->max(1000)->default(220)->showWhen('style', 'rows'),
                Input::number('per_row')->label(Text::_('PLG_JOOMCCK_GALLERY_PER_ROW'))->help(Text::_('PLG_JOOMCCK_GALLERY_PER_ROW_DESC'))->min(0)->max(12)->default(0),
                Input::number('list_count')->label(Text::_('PLG_JOOMCCK_GALLERY_LIST_COUNT'))->min(1)->max(50)->default(1),
                Input::toggle('list_random')->label(Text::_('PLG_JOOMCCK_GALLERY_LIST_RANDOM')),
                Input::menu('list_click')->label(Text::_('PLG_JOOMCCK_GALLERY_LIST_CLICK'))->required()
                    ->options(['record' => Text::_('PLG_JOOMCCK_GALLERY_OPENS_RECORD'), 'gallery' => Text::_('PLG_JOOMCCK_GALLERY_OPENS_GALLERY')])->default('record'),
                Input::toggle('zip')->label(Text::_('COM_JOOMCCK_FILES_ZIP'))->help(Text::_('COM_JOOMCCK_FILES_ZIP_DESC'))
            ),
            Block::box(Text::_('COM_JOOMCCK_TAB_PICTURES'), ...[
                ...$this->sizeSettings('list', 640, 420, true),
                ...$record,
                ...$this->sizeSettings('large', 2000, 2000),
                $this->qualitySetting(),
            ]),
        ];
    }

    public function sizes(FieldDefinition $field): array
    {
        $params  = $field->params;
        $quality = (int) $params->get('quality', 82);
        $rows    = $params->get('style', 'rows') === 'rows';
        $height  = (int) $params->get('row_height', 220);

        return [
            new PictureSize('list', (int) $params->get('list_width', 640), (int) $params->get('list_height', 420), (int) $params->get('list_crop', 1) === 1, $quality),
            // In rows every picture keeps its shape, and grows up to this height to fill the row.
            $rows
                ? new PictureSize('record', 0, (int) round($height * 1.25), false, $quality)
                : new PictureSize('record', (int) $params->get('record_width', 320), (int) $params->get('record_height', 240), (int) $params->get('record_crop', 1) === 1, $quality),
            new PictureSize('large', (int) $params->get('large_width', 2000), (int) $params->get('large_height', 2000), false, $quality),
        ];
    }

    public function largest(FieldDefinition $field): ?PictureSize
    {
        $width  = (int) $field->params->get('largest_width', 0);
        $height = (int) $field->params->get('largest_height', 0);

        return $width + $height > 0 ? new PictureSize('original', $width, $height, false, 90) : null;
    }

    public function version6Types(): array
    {
        return ['gallery'];
    }

    public function version6Field(string $type, Registry $old): ?array
    {
        $number = static fn (string $name, int $default, int $most = 2560) => min($most, max(0, (int) $old->get($name, $default)));

        return ['params' => $this->version6Upload($old) + [
            'style'          => (string) $old->get('thumbs_resize_mode', '1') === '1' ? 'rows' : 'grid',
            'row_height'     => max(60, $number('max_height', 220, 1000) ?: 220),
            'per_row'        => $number('image_in_row', 0, 12),
            'largest_width'  => $number('original_width', 0, 20000),
            'largest_height' => $number('original_height', 0, 20000),
            'list_width'     => $number('thumbs_list_width', 640),
            'list_height'    => $number('thumbs_list_height', 420),
            'list_crop'      => (int) ((int) $old->get('thumbs_list_mode', 1) === 1),
            'list_random'    => (int) $old->get('thumbs_list_random', 0),
            'list_click'     => (int) $old->get('lightbox_click_list', 0) === 0 ? 'gallery' : 'record',
            'record_width'   => $number('thumbs_width', 320),
            'record_height'  => $number('thumbs_height', 240),
            'record_crop'    => (int) ((int) $old->get('thumbs_mode', 1) === 1),
            'large_width'    => $number('full_width', 2000),
            'large_height'   => $number('full_height', 2000),
            'quality'        => min(100, max(30, (int) $old->get('full_quality', 82))),
            'zip'            => (int) $old->get('download_all', 0),
        ]];
    }

    public function version6Values(mixed $stored, Registry $old): array
    {
        return $this->version6Files($stored);
    }
}

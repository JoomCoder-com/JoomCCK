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
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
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

    public function accessToDownload(FieldDefinition $field): int
    {
        return (int) $field->params->get('download_access', 0);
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

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Joomcck\Image\Extension;

use JoomCoder\Component\Joomcck\Administrator\Fields\FileField;
use JoomCoder\Component\Joomcck\Administrator\Fields\ReadsVersion6;
use JoomCoder\Component\Joomcck\Administrator\Files\FileTypes;
use JoomCoder\Component\Joomcck\Administrator\Files\MediaPicture;
use JoomCoder\Component\Joomcck\Administrator\Files\PictureSize;
use JoomCoder\Component\Joomcck\Administrator\Form\Block;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** One picture. An upload is stored as a file; any other is {"media": "images/...", "width": 1, "height": 1}. */
final class Image extends FileField implements ReadsVersion6
{
    public function icon(): string
    {
        return 'image';
    }

    public function kind(): string
    {
        return FileTypes::PICTURE;
    }

    protected function usualEndings(): string
    {
        return 'jpg, jpeg, png, gif, webp, avif';
    }

    public function most(FieldDefinition $field): int
    {
        return 1;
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
        $upload = $this->uploadSettings();

        return [
            Block::box(
                Text::_('COM_JOOMCCK_TAB_SETTINGS'),
                Input::menu('source')->label(Text::_('PLG_JOOMCCK_IMAGE_SOURCE'))->help(Text::_('PLG_JOOMCCK_IMAGE_SOURCE_DESC'))->required()->options([
                    'upload' => Text::_('PLG_JOOMCCK_IMAGE_UPLOAD'),
                    'media'  => Text::_('PLG_JOOMCCK_IMAGE_MEDIA'),
                    'folder' => Text::_('PLG_JOOMCCK_IMAGE_FOLDER'),
                ])->default('upload'),
                $upload['formats'],
                $upload['max_size']->showWhen('source', 'upload'),
                Input::text('directory')->label(Text::_('PLG_JOOMCCK_IMAGE_DIRECTORY'))->help(Text::_('PLG_JOOMCCK_IMAGE_DIRECTORY_DESC'))->max(190)->showWhen('source', 'media', 'folder'),
                Input::toggle('subfolders')->label(Text::_('PLG_JOOMCCK_IMAGE_SUBFOLDERS'))->showWhen('source', 'folder'),
                Input::toggle('titles')->label(Text::_('PLG_JOOMCCK_IMAGE_CAPTION'))->help(Text::_('PLG_JOOMCCK_IMAGE_CAPTION_DESC')),
                Input::media('standard')->label(Text::_('PLG_JOOMCCK_IMAGE_STANDARD'))->help(Text::_('PLG_JOOMCCK_IMAGE_STANDARD_DESC')),
                Input::choice('enlarge')->multiple()->label(Text::_('PLG_JOOMCCK_IMAGE_ENLARGE'))->help(Text::_('PLG_JOOMCCK_IMAGE_ENLARGE_DESC'))
                    ->options($this->places())->default(['record']),
                $upload['download_access']->showWhen('source', 'upload'),
                $upload['folder']->showWhen('source', 'upload')
            ),
            Block::box(Text::_('COM_JOOMCCK_TAB_PICTURES'), ...[
                ...$this->sizeSettings('list', 640, 420, true),
                ...$this->sizeSettings('record', 1200, 0, false),
                $this->qualitySetting(),
            ]),
        ];
    }

    public function sizes(FieldDefinition $field): array
    {
        $params  = $field->params;
        $quality = (int) $params->get('quality', 82);

        return [
            new PictureSize('list', (int) $params->get('list_width', 640), (int) $params->get('list_height', 420), (int) $params->get('list_crop', 1) === 1, $quality),
            new PictureSize('record', (int) $params->get('record_width', 1200), (int) $params->get('record_height', 0), (int) $params->get('record_crop', 0) === 1, $quality),
            new PictureSize('large', 0, 0, false, $quality),
        ];
    }

    public function standard(FieldDefinition $field): ?array
    {
        $row = MediaPicture::row((string) $field->params->get('standard', ''));

        return isset($row['width']) ? $row : null;
    }

    public function input(FieldDefinition $field): Input
    {
        return match ($this->source($field)) {
            'media'  => Input::media('', true)->with('folder', trim((string) $field->params->get('directory', ''), '/')),
            // A picture that was removed from the folder is still chosen: validate() says so.
            'folder' => Input::choice()->look('search')->options($this->options($field), true),
            default  => parent::input($field),
        };
    }

    public function options(FieldDefinition $field): array
    {
        return $this->source($field) === 'folder' ? MediaPicture::inFolder(
            (string) $field->params->get('directory', ''),
            (int) $field->params->get('subfolders', 0) === 1
        ) : [];
    }

    public function normalise(mixed $raw, FieldDefinition $field): array
    {
        $source = $this->source($field);

        if ($source === 'upload') {
            return \array_slice(parent::normalise($raw, $field), 0, 1);
        }

        $path = \is_array($raw) ? ($raw['imagefile'] ?? '') : $raw;
        $text = \is_array($raw) && \is_scalar($raw['alt_text'] ?? null) ? mb_substr(trim((string) $raw['alt_text']), 0, 190) : '';
        $row  = \is_scalar($path) ? MediaPicture::row((string) $path) : null;

        // Only the pictures of the list, not every picture of the website.
        if ($source === 'folder' && $row !== null && !isset($this->options($field)[$row['media']])) {
            $row = ['media' => $row['media']];
        }

        return $row === null ? [] : [$this->pack($row + ($text !== '' ? ['title' => $text] : []))];
    }

    public function validate(array $values, FieldDefinition $field): ?string
    {
        $row = $this->unpack($values[0] ?? '');

        if (isset($row['media']) && !isset($row['width'])) {
            return Text::_('PLG_JOOMCCK_IMAGE_NOT_FOUND');
        }

        return isset($row['media']) && !\in_array(FileTypes::of($row['media']), $this->endings($field), true)
            ? Text::sprintf('COM_JOOMCCK_FILE_ENDING', implode(', ', $this->endings($field))) : null;
    }

    public function toForm(array $values, FieldDefinition $field): mixed
    {
        $row = $this->unpack($values[0] ?? '');

        return match ($this->source($field)) {
            'media'  => ['imagefile' => $row['media'] ?? '', 'alt_text' => $row['title'] ?? ''],
            'folder' => $row['media'] ?? '',
            default  => isset($row['file']) ? [$row] : [],
        };
    }

    public function plainText(string $value): string
    {
        return trim(parent::plainText($value) . ' ' . basename((string) ($this->unpack($value)['media'] ?? '')));
    }

    private function source(FieldDefinition $field): string
    {
        $source = (string) $field->params->get('source', 'upload');

        return \in_array($source, ['media', 'folder'], true) ? $source : 'upload';
    }

    public function version6Types(): array
    {
        return ['image'];
    }

    public function version6Field(string $type, Registry $old): ?array
    {
        // In version 6 a number: 2 uploads, 1 the media manager, 0 a list of the files in a folder.
        $source    = ['2' => 'upload', '1' => 'media'][(string) $old->get('select_type', '0')] ?? 'folder';
        $directory = trim(strtr((string) $old->get('directory', ''), '\\', '/'), '/');
        $box       = static function (string $old6, string $new, string $mode) use ($old): array {
            // 0 was "original"; 4 looked at the width only, 5 at the height only, 1 cut off what did not fit.
            $resized = (string) $old->get($mode, '1') !== '0';
            $how     = (int) $old->get('thumbs_' . $old6 . 'mode', 6);

            return [
                $new . '_width'  => $resized && $how !== 5 ? min(2560, max(0, (int) $old->get('thumbs_' . $old6 . 'width', 0))) : 0,
                $new . '_height' => $resized && $how !== 4 ? min(2560, max(0, (int) $old->get('thumbs_' . $old6 . 'height', 0))) : 0,
                $new . '_crop'   => (int) ($resized && $how === 1),
            ];
        };

        return ['params' => [
            'source'     => $source,
            'formats'    => implode(', ', FileTypes::endings((string) $old->get('formats', ''), FileTypes::PICTURE)) ?: $this->usualEndings(),
            // The setting did not exist: version 6 took what the server took.
            'max_size'   => 20,
            'directory'  => preg_replace('#^' . preg_quote(MediaPicture::root(), '#') . '(/|$)#', '', $directory),
            'subfolders' => (int) $old->get('show_subfolders', 0),
            'titles'     => (int) $old->get('allow_caption', 0),
            'standard'   => (string) (MediaPicture::row((string) $old->get('default_img', ''))['media'] ?? ''),
            'enlarge'    => array_values(array_filter(['list', 'record'], static fn (string $place) => (int) $old->get($place === 'list' ? 'lightbox_list' : 'lightbox_full', 0) === 1)),
            'quality'    => min(100, max(30, (int) $old->get('thumbs_quality', 82))),
        ] + $box('list_', 'list', 'list_mode') + $box('', 'record', 'full_mode')];
    }

    /** {"image": "path", "realname": "...", "filename": "...", "image_title": "..."}, or only the path. */
    public function version6Values(mixed $stored, Registry $old): array
    {
        $stored = \is_object($stored) ? (array) $stored : $stored;
        $path   = \is_array($stored) ? ($stored['image'] ?? '') : $stored;

        if (!\is_scalar($path) || trim((string) $path) === '') {
            return [];
        }

        $words = array_filter(['title' => self::plainWords(\is_array($stored) ? ($stored['image_title'] ?? '') : '', 190)], 'strlen');
        $media = (string) $old->get('select_type', '0') === '2' ? null : MediaPicture::row((string) $path);

        if (isset($media['width'])) {
            return [$this->pack($media + $words)];
        }

        // An upload: the upgrade finds the file, and gives it to the record.
        return [$this->pack(['path' => (string) preg_replace('/#joomlaImage:.*$/', '', (string) $path)] + $words + array_filter([
            'name' => \is_array($stored) && \is_scalar($stored['realname'] ?? null) ? (string) $stored['realname'] : '',
        ], 'strlen'))];
    }

    /** The field was changed from uploads to the media manager: the form shows what the records have. */
    public function accept(Registry $settings, array $records): void
    {
        $rows = array_map($this->unpack(...), array_merge([], ...$records));

        if (array_column($rows, 'file') !== [] && array_column($rows, 'media') === []) {
            $settings->set('source', 'upload');
        }
    }
}

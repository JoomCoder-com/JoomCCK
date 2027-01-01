<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Fields;

use JoomCoder\Component\Joomcck\Administrator\Files\EndingsRule;
use JoomCoder\Component\Joomcck\Administrator\Files\FileTypes;
use JoomCoder\Component\Joomcck\Administrator\Files\PictureSize;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * The base of fields that hold uploaded files. Uploading, checking, storing, permissions and sending happen around
 * it; a field says which files it takes and how they look. One value is one file with what people wrote about it:
 * {"file": 12, "name": "plan.pdf", "size": 20480, "title": "", "text": ""}.
 */
abstract class FileField extends FieldType
{
    /** Even "as many as you like" ends somewhere. */
    private const MOST = 200;

    /** FileTypes::PICTURE, AUDIO or VIDEO; '' for any kind of file. */
    public function kind(): string
    {
        return '';
    }

    /** The file endings when the owner of the field chose none, for example "jpg, png". */
    abstract protected function usualEndings(): string;

    /** The largest file in megabytes, when the owner of the field chose nothing else. */
    protected function usualSize(): int
    {
        return 50;
    }

    /** The view level that can save the files themselves, when the owner of the field chose nothing else. */
    protected function usualDownload(): int
    {
        return 1;
    }

    public function fitsInGroup(): bool
    {
        return false;
    }

    /** @return string[] The endings people can upload */
    public function endings(FieldDefinition $field): array
    {
        return FileTypes::endings((string) $field->params->get('formats', ''), $this->kind())
            ?: FileTypes::endings($this->usualEndings(), $this->kind());
    }

    /** The most files of one record. */
    public function most(FieldDefinition $field): int
    {
        return min(self::MOST, max(0, (int) $field->params->get('max', 0)) ?: self::MOST);
    }

    public function mostBytes(FieldDefinition $field): int
    {
        return (int) (max(0.01, (float) $field->params->get('max_size', $this->usualSize())) * 1048576);
    }

    /** The view level of the people who can add a "file" or a "link". 1 is everybody who may fill in the field. */
    public function accessTo(string $what, FieldDefinition $field): int
    {
        return 1;
    }

    /** The view level of the people who can save the files themselves; 0 for nobody. */
    public function accessToDownload(FieldDefinition $field): int
    {
        return (int) $field->params->get('download_access', $this->usualDownload());
    }

    /** Can a value also be a link, for example to a film on another website? */
    public function takesLinks(FieldDefinition $field): bool
    {
        return false;
    }

    /** What to show for a record without a value, in the form of a value; null for nothing. */
    public function standard(FieldDefinition $field): ?array
    {
        return null;
    }

    final public function showsEmpty(FieldDefinition $field): bool
    {
        return $this->standard($field) !== null;
    }

    /** Does showing the field need the file itself, as a player does? */
    public function plays(): bool
    {
        return false;
    }

    /** @return PictureSize[] The sizes this field shows its pictures in */
    public function sizes(FieldDefinition $field): array
    {
        return [];
    }

    /** A larger picture is made smaller when it is uploaded; null keeps it as it is. */
    public function largest(FieldDefinition $field): ?PictureSize
    {
        return null;
    }

    final public function size(FieldDefinition $field, string $name): ?PictureSize
    {
        foreach ([...$this->sizes($field), new PictureSize('form', 160, 160, true)] as $size) {
            if ($size->name === $name) {
                return $size;
            }
        }

        return null;
    }

    public function storage(): Storage
    {
        return Storage::Data;
    }

    public function isMultiple(FieldDefinition $field): bool
    {
        return $this->most($field) > 1;
    }

    public function settings(): array
    {
        return [...$this->uploadSettings(), ...$this->listSettings()];
    }

    /** @return array<string, Input> What can be uploaded, by the name of the setting */
    final protected function uploadSettings(): array
    {
        return [
            'formats'         => Input::text('formats')->label(Text::_('COM_JOOMCCK_FILES_FORMATS'))->help(Text::_('COM_JOOMCCK_FILES_FORMATS_DESC'))
                ->max(500)->rule(new EndingsRule())->default($this->usualEndings()),
            'max_size'        => Input::number('max_size', 2)->label(Text::_('COM_JOOMCCK_FILES_MAX_SIZE'))->help(Text::_('COM_JOOMCCK_FILES_MAX_SIZE_DESC'))
                ->min(0.01)->max(20000)->default($this->usualSize()),
            'download_access' => Input::level('download_access', 0)->label(Text::_('COM_JOOMCCK_FILES_DOWNLOAD'))->help(Text::_('COM_JOOMCCK_FILES_DOWNLOAD_DESC'))
                ->default($this->usualDownload()),
            'folder'          => Input::text('folder')->label(Text::_('COM_JOOMCCK_FILES_FOLDER'))->help(Text::_('COM_JOOMCCK_FILES_FOLDER_DESC'))
                ->max(60)->rule('pattern', '^[A-Za-z0-9_-][A-Za-z0-9_.-]*$', Text::_('COM_JOOMCCK_FILES_FOLDER_WRONG')),
        ];
    }

    /** @return Input[] For fields with several files */
    final protected function listSettings(): array
    {
        $sorts = [];

        foreach (['manual', 'name', 'name_desc', 'newest', 'oldest', 'size', 'size_desc', 'hits_desc', 'hits'] as $sort) {
            $sorts[$sort] = Text::_('COM_JOOMCCK_FILES_SORT_' . strtoupper($sort));
        }

        return [
            Input::number('max')->label(Text::_('COM_JOOMCCK_FILES_MAX'))->help(Text::_('COM_JOOMCCK_FILES_MAX_DESC'))->min(0)->max(self::MOST)->default(0),
            Input::toggle('titles', true)->label(Text::_('COM_JOOMCCK_FILES_TITLES')),
            Input::toggle('texts')->label(Text::_('COM_JOOMCCK_FILES_TEXTS')),
            Input::menu('sort')->label(Text::_('COM_JOOMCCK_FILES_SORT'))->required()->options($sorts)->default('manual'),
            Input::toggle('author_removes', true)->label(Text::_('COM_JOOMCCK_FILES_AUTHOR_REMOVES'))->help(Text::_('COM_JOOMCCK_FILES_AUTHOR_REMOVES_DESC')),
        ];
    }

    /**
     * How large one of the sizes() is.
     *
     * @param string $size "list", "record" or "large"
     *
     * @return Input[]
     */
    final protected function sizeSettings(string $size, int $width, int $height, ?bool $isCut = null): array
    {
        $name = strtoupper($size);

        return [
            Input::number($size . '_width')->label(Text::_('COM_JOOMCCK_PICTURE_WIDTH_' . $name))->help(Text::_('COM_JOOMCCK_PICTURE_SIZE_DESC'))->min(0)->max(2560)->default($width),
            Input::number($size . '_height')->label(Text::_('COM_JOOMCCK_PICTURE_HEIGHT_' . $name))->min(0)->max(2560)->default($height),
            ...($isCut === null ? [] : [Input::toggle($size . '_crop', $isCut)->label(Text::_('COM_JOOMCCK_PICTURE_CROP_' . $name))->help(Text::_('COM_JOOMCCK_PICTURE_CROP_DESC'))]),
        ];
    }

    final protected function qualitySetting(): Input
    {
        return Input::number('quality')->label(Text::_('COM_JOOMCCK_PICTURE_QUALITY'))->help(Text::_('COM_JOOMCCK_PICTURE_QUALITY_DESC'))->min(30)->max(100)->default(82);
    }

    /** Where people find the links to save the files. */
    final protected function downloadsSetting(): Input
    {
        return Input::choice('downloads')->multiple()->label(Text::_('COM_JOOMCCK_FILES_DOWNLOADS'))->options($this->places());
    }

    /** @return array<string, string> */
    final protected function places(): array
    {
        return ['list' => Text::_('COM_JOOMCCK_PLACE_LIST'), 'record' => Text::_('COM_JOOMCCK_PLACE_RECORD')];
    }

    public function input(FieldDefinition $field): Input
    {
        return Input::files()
            ->with('most', $this->most($field))
            ->with('endings', $this->endings($field))
            ->with('bytes', $this->mostBytes($field))
            ->with('largest', FileTypes::sizeText($this->mostBytes($field)))
            ->with('titles', (int) $field->params->get('titles', 0) === 1)
            ->with('texts', (int) $field->params->get('texts', 0) === 1)
            ->with('moves', $this->isMultiple($field) && $field->params->get('sort', 'manual') === 'manual');
    }

    public function normalise(mixed $raw, FieldDefinition $field): array
    {
        $values = [];

        foreach (\is_array($raw) ? $raw : [] as $row) {
            $id = \is_array($row) && \is_scalar($row['file'] ?? null) ? (int) $row['file'] : 0;

            // The same file twice would belong to two places, and leaves both with the first one.
            if ($id > 0) {
                $values['f' . $id] ??= $this->pack(['file' => $id] + $this->words($row, $field));
            } elseif (\is_array($row) && ($link = $this->link($row, $field)) !== null) {
                $values[] = $this->pack($link + $this->words($row, $field));
            }
        }

        return array_values($values);
    }

    /** A row without a file, for fields that also take links. Null when it is not one. */
    protected function link(array $row, FieldDefinition $field): ?array
    {
        return null;
    }

    public function validate(array $values, FieldDefinition $field): ?string
    {
        return \count($values) > $this->most($field) ? Text::plural('COM_JOOMCCK_FILE_N_TOO_MANY', $this->most($field)) : null;
    }

    public function toForm(array $values, FieldDefinition $field): mixed
    {
        return array_map($this->unpack(...), $values);
    }

    /** What is searched: the words people wrote, and the name of the file. */
    public function plainText(string $value): string
    {
        $row = $this->unpack($value);

        return trim(implode(' ', array_filter([$row['title'] ?? '', $row['name'] ?? '', $row['text'] ?? ''], 'is_string')));
    }

    public function display(array $values, FieldDefinition $field): array
    {
        return array_map(function (string $value) {
            $row = $this->unpack($value);

            return (string) (($row['title'] ?? '') ?: ($row['name'] ?? $row['url'] ?? ''));
        }, $values);
    }

    /** @return array{title?: string, text?: string} What people wrote about the file, if the field asks for it */
    private function words(array $row, FieldDefinition $field): array
    {
        $words = [];

        foreach (['title' => ['titles', 190], 'text' => ['texts', 2000]] as $name => [$setting, $length]) {
            $text = \is_scalar($row[$name] ?? null) ? mb_substr(trim((string) $row[$name]), 0, $length) : '';

            if ($text !== '' && (int) $field->params->get($setting, 0) === 1) {
                $words[$name] = $text;
            }
        }

        return $words;
    }

    /** The settings all file fields of version 6 had in common. */
    final protected function version6Upload(Registry $old): array
    {
        [$by, $direction] = array_pad(explode(' ', (string) $old->get('sort', '0 ASC')), 2, 'ASC');
        $orders           = ['0' => ['name', 'name_desc'], '1' => ['size', 'size_desc'], '2' => ['hits', 'hits_desc'], '3' => ['oldest', 'newest']];

        return [
            'formats'         => implode(', ', FileTypes::endings((string) $old->get('file_formats', ''), $this->kind())) ?: $this->usualEndings(),
            'max'             => max(0, (int) $old->get('max_count', 0)),
            'max_size'        => max(0.01, (float) $old->get('max_size', 10) ?: 10),
            'titles'          => (int) $old->get('allow_edit_title', 0),
            'texts'           => (int) $old->get('allow_add_descr', 0),
            'sort'            => ($orders[$by] ?? $orders['0'])[$direction === 'DESC' ? 1 : 0],
            'author_removes'  => (int) $old->get('delete_access', 1) === 0 ? 0 : 1,
            'download_access' => (int) $old->get('allow_download', 1),
        ];
    }

    /**
     * The files in what version 6 stored: lists of {"id", "realname", ...}, below "files" in some fields. The
     * number stays; the upgrade adds what it finds in the file itself.
     *
     * @return string[]
     */
    final protected function version6Files(mixed $stored): array
    {
        $values = [];

        foreach ((array) ($stored['files'] ?? $stored) as $key => $file) {
            $file = \is_object($file) ? (array) $file : $file;

            if (is_numeric($key) && \is_array($file) && (int) ($file['id'] ?? 0) > 0) {
                $values[] = $this->pack(['file' => (int) $file['id']] + array_filter([
                    'title' => self::plainWords($file['title'] ?? '', 190),
                    'text'  => self::plainWords($file['description'] ?? '', 2000),
                ], 'strlen'));
            }
        }

        return $values;
    }

    /** Version 6 stored these texts with HTML entities. */
    final protected static function plainWords(mixed $text, int $length): string
    {
        return \is_scalar($text) ? mb_substr(trim(html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8')), 0, $length) : '';
    }

    /** Files that exist stay, however many there are. */
    public function accept(Registry $settings, array $records): void
    {
        $most = (int) $settings->get('max', 0);

        if ($most > 0) {
            $settings->set('max', min(self::MOST, max([$most, ...array_map('count', $records)])));
        }
    }
}

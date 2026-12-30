<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Helper;

use JoomCoder\Component\Joomcck\Administrator\Extension\JoomcckComponent;
use JoomCoder\Component\Joomcck\Administrator\Fields\FileField;
use JoomCoder\Component\Joomcck\Administrator\Files\FileTypes;
use JoomCoder\Component\Joomcck\Administrator\Files\Pictures;
use JoomCoder\Component\Joomcck\Administrator\Files\StoredFile;
use JoomCoder\Component\Joomcck\Administrator\Record\Record;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** Turns the stored values of a file field into what a layout shows to one person. */
final class FileViews
{
    public function __construct(
        private readonly JoomcckComponent $component,
        private readonly AppDefinition $app,
        private readonly User $user,
        private readonly bool $isPreview = false
    ) {
    }

    /** @return FileView[] */
    public function of(Record $record, FieldDefinition $field): array
    {
        $type = $this->component->fields()->get($field->fieldType);

        if (!$type instanceof FileField) {
            return [];
        }

        $rows   = array_map(static fn (string $value) => (array) json_decode($value, true), $record->value($field->name))
            ?: array_filter([$type->standard($field)]);
        $policy = $this->component->policy();
        $save   = $policy->canDownload($this->user, $type, $field, $this->app, $record);
        $public = $type->kind() === FileTypes::PICTURE && $policy->isPublic($this->user, $this->app, $field, $record);
        $sizes  = $type->kind() === FileTypes::PICTURE ? array_column($type->sizes($field), null, 'name') : [];
        $views  = [];

        if ($sizes !== []) {
            // For the viewer of large pictures, which any layout can use with data-jcck-view.
            array_map(static fn (string $key) => Text::script('COM_JOOMCCK_VIEWER_' . $key), ['CLOSE', 'LABEL', 'NEXT', 'OF', 'PREVIOUS', 'SAVE']);
        }

        foreach ($rows as $at => $row) {
            $views[] = $this->view($row, $at, $type, $field, $record, $save, $public, $sizes);
        }

        return $this->sort($views, (string) $field->params->get('sort', 'manual'));
    }

    public function picture(FileView $file, string $size, string $alt, string $class): string
    {
        $wanted = $file->sizes[$size] ?? null;

        if ($wanted === null) {
            return '';
        }

        [$width, $height] = $file->width > 0 ? $wanted->of($file->width, $file->height) : [0, 0];
        $sharp            = $file->copyEnding === Pictures::ending() && $wanted->hasDouble($file->width, $file->height);

        return '<img ' . \Joomla\Utilities\ArrayHelper::toString(array_map(
            static fn (string $value) => htmlspecialchars($value, ENT_QUOTES, 'UTF-8'),
            ['src' => $this->url($file, $size)]
            + ($sharp ? ['srcset' => $this->url($file, $size) . ' 1x, ' . $this->url($file, $size, 2) . ' 2x'] : [])
            + ($width > 0 ? ['width' => (string) $width, 'height' => (string) $height] : [])
            + ['alt' => $alt, 'loading' => 'lazy', 'decoding' => 'async']
            + ($class !== '' ? ['class' => $class] : [])
        ), '=', ' ') . '>';
    }

    /** The public copy when there is one; else the address that makes it, and asks for permission. */
    public function url(FileView $file, string $size, int $scale = 1): string
    {
        $wanted = $file->sizes[$size] ?? null;

        if ($wanted === null) {
            return '';
        }

        $path = $file->public ? $this->component->pictures()->published($file->key, $wanted, $scale, $file->copyEnding) : '';

        return $path !== '' ? Uri::root(true) . $path : $file->copyUrl . '&size=' . $size . ($scale > 1 ? '&scale=' . $scale : '');
    }

    public function zipUrl(Record $record, FieldDefinition $field): string
    {
        $type = $this->component->fields()->get($field->fieldType);

        return $type instanceof FileField && class_exists(\ZipArchive::class) && \count($record->value($field->name)) > 1
            && $this->component->policy()->canDownload($this->user, $type, $field, $this->app, $record)
            ? RouteHelper::file('zip', ['record' => $record->id, 'field' => $field->id]) : '';
    }

    private function view(array $row, int $at, FileField $type, FieldDefinition $field, Record $record, bool $save, bool $public, array $sizes): FileView
    {
        $id       = (int) ($row['file'] ?? 0);
        $media    = (string) ($row['media'] ?? '');
        $name     = (string) ($row['name'] ?? basename($media));
        $ext      = FileTypes::of($name);
        $pictures = $this->component->pictures();
        $isOne    = $sizes !== [] && ($id > 0 || $media !== '');

        return new FileView(
            id: $id,
            name: $name,
            title: (string) ($row['title'] ?? ''),
            text: (string) ($row['text'] ?? ''),
            ext: $ext,
            size: isset($row['size']) ? FileTypes::sizeText((int) $row['size']) : '',
            width: (int) ($row['width'] ?? 0),
            height: (int) ($row['height'] ?? 0),
            url: $id > 0 && ($save || $type->plays()) && FileTypes::opens($ext) ? RouteHelper::file('open', ['id' => $id]) : '',
            saveUrl: $id > 0 && $save ? RouteHelper::file('open', ['id' => $id, 'download' => 1]) : '',
            tags: array_filter((array) ($row['tags'] ?? []), 'is_string'),
            data: $row,
            key: !$isOne ? '' : ($id > 0 ? $pictures->keyOf($id) : $pictures->keyOfMedia($media)),
            copyEnding: ($row['animated'] ?? false) ? $ext : Pictures::ending(),
            copyUrl: match (true) {
                !$isOne          => '',
                $id > 0          => RouteHelper::file('picture', ['id' => $id]),
                // Not in a record yet, so nobody can ask for a copy of it: the picture itself.
                $this->isPreview => Uri::root(true) . '/' . implode('/', array_map('rawurlencode', explode('/', $media))) . '?',
                default          => RouteHelper::file('picture', ['record' => $record->id, 'field' => $field->id, 'at' => $at]),
            },
            // Pictures of the media manager are public files already.
            public: $public || $media !== '',
            sizes: $sizes
        );
    }

    /** @param FileView[] $files @return FileView[] */
    private function sort(array $files, string $order): array
    {
        $by = match ($order) {
            'name', 'name_desc' => static fn (FileView $a, FileView $b) => strnatcasecmp($a->label(), $b->label()),
            'size', 'size_desc' => static fn (FileView $a, FileView $b) => ($a->data['size'] ?? 0) <=> ($b->data['size'] ?? 0),
            'oldest', 'newest'  => static fn (FileView $a, FileView $b) => $a->id <=> $b->id,
            'hits', 'hits_desc' => $this->byHits($files),
            default             => null,
        };

        if ($by !== null && \count($files) > 1) {
            usort($files, \in_array($order, ['name_desc', 'size_desc', 'newest', 'hits_desc'], true) ? static fn ($a, $b) => $by($b, $a) : $by);
        }

        return $files;
    }

    /** @param FileView[] $files */
    private function byHits(array $files): \Closure
    {
        $hits = \count($files) < 2 ? [] : array_map(
            static fn (StoredFile $file) => $file->hits,
            $this->component->files()->many(array_map(static fn (FileView $file) => $file->id, $files))
        );

        return static fn (FileView $a, FileView $b) => ($hits[$a->id] ?? 0) <=> ($hits[$b->id] ?? 0);
    }
}

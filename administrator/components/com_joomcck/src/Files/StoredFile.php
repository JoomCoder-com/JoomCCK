<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Files;

\defined('_JEXEC') or die;

/** A row of #__joomcck_files. */
final class StoredFile
{
    /** @param array<string, mixed> $info What else was found in the file: "animated", "tags" */
    public function __construct(
        public readonly int $id,
        public readonly int $recordId,
        public readonly int $fieldId,
        public readonly FileState $state,
        public readonly string $name,
        public readonly string $ext,
        public readonly int $size,
        public readonly int $width,
        public readonly int $height,
        public readonly array $info,
        public readonly string $path,
        public readonly int $hits,
        public readonly int $createdBy,
        public readonly string $guest,
        /** The comment it came with; 0 for a file of a field */
        public readonly int $commentId = 0
    ) {
    }

    public static function fromRow(object $row): self
    {
        return new self(
            (int) $row->id,
            (int) $row->record_id,
            (int) $row->field_id,
            FileState::from((int) $row->state),
            (string) $row->name,
            (string) $row->ext,
            (int) $row->size,
            (int) $row->width,
            (int) $row->height,
            (array) json_decode((string) $row->info, true),
            (string) $row->path,
            (int) $row->hits,
            (int) $row->created_by,
            (string) $row->guest,
            (int) $row->comment_id
        );
    }

    /**
     * What a record keeps about the file, so a page needs no second look at this table. A file never changes
     * after its upload, so this can't get old.
     *
     * @return array<string, mixed>
     */
    public function facts(): array
    {
        return ['file' => $this->id, 'name' => $this->name, 'size' => $this->size]
            + ($this->width > 0 ? ['width' => $this->width, 'height' => $this->height] : [])
            + $this->info;
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Files;

use JoomCoder\Component\Joomcck\Administrator\Fields\FileField;
use JoomCoder\Component\Joomcck\Administrator\Record\CommentRules;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;

\defined('_JEXEC') or die;

/** What can be uploaded in one place: for a field of records, or with a comment. */
final class UploadRules
{
    /** @param string[] $endings */
    public function __construct(
        public readonly array $endings,
        public readonly int $bytes,
        /** 0 for a comment */
        public readonly int $fieldId = 0,
        public readonly string $folder = '',
        /** FileTypes::PICTURE, AUDIO or VIDEO; '' for any kind of file */
        public readonly string $kind = '',
        /** A larger picture is made smaller */
        public readonly ?PictureSize $largest = null
    ) {
    }

    public static function ofField(FileField $type, FieldDefinition $field): self
    {
        return new self(
            $type->endings($field),
            $type->mostBytes($field),
            $field->id,
            (string) $field->params->get('folder', ''),
            $type->kind(),
            $type->largest($field)
        );
    }

    public static function ofComments(CommentRules $rules): self
    {
        return new self(
            FileTypes::endings((string) $rules->get('files_formats')) ?: FileTypes::endings(CommentRules::DEFAULTS['files_formats']),
            (int) (max(0.01, (float) $rules->get('files_size')) * 1048576),
            folder: 'comments'
        );
    }

    /** Could this file have been uploaded here? Somebody could send one that was meant for another place. */
    public function takes(StoredFile $file): bool
    {
        return $file->fieldId === $this->fieldId && $file->size <= $this->bytes && \in_array($file->ext, $this->endings, true);
    }
}

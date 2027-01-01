<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Files;

use JoomCoder\Component\Joomcck\Administrator\Access\Policy;
use JoomCoder\Component\Joomcck\Administrator\Fields\FileField;
use JoomCoder\Component\Joomcck\Administrator\Record\InvalidRecord;
use JoomCoder\Component\Joomcck\Administrator\Record\Record;
use JoomCoder\Component\Joomcck\Administrator\Record\RecordFinder;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** What saving a record does with its files: which ones may be in it, whose they are, and when they go. */
final class RecordFiles
{
    public function __construct(
        private readonly FileStore $store,
        private readonly Pictures $pictures,
        private readonly RecordFinder $finder,
        private readonly Policy $policy
    ) {
    }

    /**
     * Checks every file and link of one field, and writes the facts of the file itself into the value: a form only
     * says which file it means.
     *
     * @param string[] $values From normalise()
     *
     * @return array{string[], string[]} The values, and what is wrong with them
     */
    public function check(FileField $type, FieldDefinition $field, array $values, ?Record $record, AppDefinition $app, User $user): array
    {
        $rows   = array_map(static fn (string $value) => (array) json_decode($value, true), $values);
        $before = array_map(static fn (string $value) => (array) json_decode($value, true), $record?->value($field->name) ?? []);
        $files  = $this->store->many(array_filter(array_column($rows, 'file')));
        $links  = array_column($before, 'url');
        $errors = [];

        foreach ($rows as $i => $row) {
            if (isset($row['file'])) {
                $file = $files[$row['file']] ?? null;

                if ($file === null || $file->fieldId !== $field->id || !$this->mayUse($file, $record, $user)) {
                    $errors[] = Text::_('COM_JOOMCCK_FILE_GONE');
                    continue;
                }

                // Uploading was allowed when it was sent. The facts replace anything of the same name in the form.
                $rows[$i] = $file->facts() + $row;
            } elseif (isset($row['url']) && !\in_array($row['url'], $links, true) && !$this->policy->inLevel($user, $type->accessTo('link', $field))) {
                $errors[] = Text::_('COM_JOOMCCK_FILE_NO_LINKS');
            }
        }

        $gone = array_diff(array_column($before, 'file'), array_column($rows, 'file'));

        if ($gone !== [] && (int) $field->params->get('author_removes', 1) === 0 && !$this->policy->looksAfter($user, $app)) {
            $errors[] = Text::_('COM_JOOMCCK_FILE_KEEP');
        }

        return [array_map(static fn (array $row) => json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), $rows), array_values(array_unique($errors))];
    }

    /**
     * The files of a form that this person can still use, for showing the form again.
     *
     * @param int[] $ids
     *
     * @return array<int, StoredFile>
     */
    public function usable(array $ids, int $fieldId, ?Record $record, User $user): array
    {
        return array_filter(
            $this->store->many($ids),
            fn (StoredFile $file) => $file->fieldId === $fieldId && $this->mayUse($file, $record, $user)
        );
    }

    /**
     * Gives a copy of a record its own files. Uploads that were not saved yet belong to nobody, so they can stay.
     *
     * @param array[] $rows The answer of the field, with the files of the record
     * @param bool    $may  Without the right to upload files here there are none in the copy
     *
     * @return array{array[], StoredFile[]} The answer with other files, and those files
     */
    public function copied(array $rows, int $fieldId, Record $record, User $user, bool $may): array
    {
        $files = array_filter($this->store->ofRecord($record->id), static fn (StoredFile $file) => $file->fieldId === $fieldId);
        $made  = [];

        foreach ($rows as $i => $row) {
            $file = \is_array($row) ? $files[(int) ($row['file'] ?? 0)] ?? null : null;

            if ($file !== null && !$may) {
                unset($rows[$i]);
            } elseif ($file !== null && ($copy = $this->store->copy($file, $user)) !== null) {
                $rows[$i]['file'] = $copy->id;
                $made[]           = $copy;
            }
        }

        return [array_values($rows), $made];
    }

    /** Nobody needs these after all. @param StoredFile[] $files */
    public function forget(array $files): void
    {
        array_walk($files, $this->store->delete(...));
    }

    /** Inside the transaction that saves the record. @param string[] $values What the field holds now */
    public function attach(int $recordId, int $fieldId, array $values): void
    {
        $ids  = array_values(array_filter(array_map(static fn (string $value) => (int) (json_decode($value, true)['file'] ?? 0), $values)));
        $have = array_keys(array_filter($this->store->ofRecord($recordId), static fn (StoredFile $file) => $file->fieldId === $fieldId));

        if (!$this->store->attach($recordId, $fieldId, array_diff($ids, $have), array_diff($have, $ids))) {
            throw new InvalidRecord([Text::_('COM_JOOMCCK_FILE_GONE')]);
        }
    }

    /** After the record was saved: removed files leave the disk, and copies of what is not public any more. */
    public function tidy(int $recordId): void
    {
        try {
            $files = $this->store->ofRecord($recordId);

            if ($files !== [] && !$this->isPublic($recordId)) {
                $this->pictures->withdraw(array_keys($files));
            }

            foreach ($this->store->ofRecord($recordId, FileState::Removed) + $this->store->leftovers() as $file) {
                $this->pictures->forget([$file->id]);
                $this->store->delete($file);
            }
        } catch (\Throwable $error) {
            // The record is saved. What is left here is found again at the next save.
            Log::add('Files of record ' . $recordId . ': ' . $error->getMessage(), Log::ERROR, 'com_joomcck');
        }
    }

    /** Can everybody see this record now, and is no end of that planned? */
    private function isPublic(int $recordId): bool
    {
        $record = $this->finder->find($recordId, new User());

        return $record !== null && $record->publishDown === null;
    }

    /** A file is used by the record it is in, or by the person who uploaded it and has not saved it yet. */
    private function mayUse(StoredFile $file, ?Record $record, User $user): bool
    {
        return match ($file->state) {
            FileState::Attached => $record !== null && $file->recordId === $record->id,
            FileState::Ready    => $this->store->isOwner($file, $user),
            default             => false,
        };
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Controller;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Access\AccessDenied;
use JoomCoder\Component\Joomcck\Administrator\Extension\JoomcckComponent;
use JoomCoder\Component\Joomcck\Administrator\Fields\FileField;
use JoomCoder\Component\Joomcck\Administrator\Files\FileSender;
use JoomCoder\Component\Joomcck\Administrator\Files\FileState;
use JoomCoder\Component\Joomcck\Administrator\Files\FileTypes;
use JoomCoder\Component\Joomcck\Administrator\Files\Pictures;
use JoomCoder\Component\Joomcck\Administrator\Files\StoredFile;
use JoomCoder\Component\Joomcck\Administrator\Files\UploadRefused;
use JoomCoder\Component\Joomcck\Administrator\Files\UploadRules;
use JoomCoder\Component\Joomcck\Administrator\Record\CommentRules;
use JoomCoder\Component\Joomcck\Administrator\Record\Record;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use JoomCoder\Component\Joomcck\Site\Model\FormModel;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/**
 * The only way in and out for uploaded files. Every request finds its record and field again and asks for
 * permission; a file that somebody may not see "does not exist".
 */
class FileController extends BaseController
{
    use AnswersJson;

    /** Takes in one part of a file for a field of the record form, or for a comment. */
    public function upload(): void
    {
        try {
            $this->answer(200, $this->receive());
        } catch (UploadRefused $refused) {
            $this->answer(422, ['error' => $refused->getMessage()]);
        } catch (AccessDenied) {
            $this->answer(403, ['error' => Text::_('JERROR_ALERTNOAUTHOR')]);
        } catch (\Throwable $error) {
            Log::add('file.upload: ' . $error->getMessage() . ' in ' . $error->getFile() . ':' . $error->getLine(), Log::ERROR, 'com_joomcck');
            $this->answer($error->getCode() === 404 ? 404 : 500, ['error' => Text::_($error->getCode() === 404 ? 'COM_JOOMCCK_ERROR_NOT_FOUND' : 'COM_JOOMCCK_ERROR_SERVER')]);
        }
    }

    /** Sends a file: to look at or to play, or with download=1 to save it. */
    public function open(): void
    {
        $component = $this->component();
        $file      = $component->files()->find($this->input->getInt('id', 0));

        if ($file !== null && $file->commentId > 0) {
            $this->openOfComment($file);
        }

        [$file, $type, $field, $record] = $this->wanted();

        $download  = $this->input->getInt('download', 0) === 1;
        $mayHave   = $record === null || $component->policy()->canDownload(
            $this->app->getIdentity(),
            $type,
            $field,
            $component->structure()->app($record->appId),
            $record
        );

        if (!$mayHave && ($download || !$type->plays() || !FileTypes::opens($file->ext))) {
            $this->refuse(403, 'COM_JOOMCCK_FILE_NO_DOWNLOAD');
        }

        // To play something is no download.
        if ($record !== null && ($download || !$type->plays())) {
            $this->countDownload($file);
        }

        $this->send($component->files()->pathOf($file), $file->name, $file->ext, !$download);
    }

    /** Whoever can read a comment can have its files. */
    private function openOfComment(StoredFile $file): never
    {
        $component = $this->component();
        $user      = $this->app->getIdentity();
        $record    = $file->state === FileState::Attached ? $component->finder()->find($file->recordId, $user) : null;
        $comment   = $record === null ? null : $component->comments()->find($component->structure()->app($record->appId), $record, $file->commentId, $user);

        if (!isset($comment->files[$file->id])) {
            $this->refuse(404);
        }

        $this->countDownload($file);
        $this->send($component->files()->pathOf($file), $file->name, $file->ext, $this->input->getInt('download', 0) !== 1);
    }

    /** A browser may ask for a file in many parts; only the first request is a download. */
    private function countDownload(StoredFile $file): void
    {
        if (!preg_match('/^bytes=[1-9]/', $this->input->server->getString('HTTP_RANGE', ''))) {
            $this->component()->files()->countDownload($file->id);
        }
    }

    /** Makes a smaller copy of a picture, if there is none yet, and sends it. */
    public function picture(): void
    {
        $component = $this->component();
        $id        = $this->input->getInt('id', 0);
        $scale     = $this->input->getInt('scale', 1) === 2 ? 2 : 1;

        if ($id > 0) {
            [$file, $type, $field, $record] = $this->wanted();

            $source = $component->files()->pathOf($file);
            $key    = $component->pictures()->keyOf($file->id);
            $ext    = ($file->info['animated'] ?? false) ? $file->ext : Pictures::ending();
            $public = $record !== null && $component->policy()->isPublic($this->app->getIdentity(), $component->structure()->app($record->appId), $field, $record);
        } else {
            [$row, $type, $field] = $this->wantedMedia();

            $source = JPATH_ROOT . '/' . $row['media'];
            $key    = $component->pictures()->keyOfMedia($row['media']);
            $ext    = ($row['animated'] ?? false) ? FileTypes::of($row['media']) : Pictures::ending();
            // Pictures of the media manager lie in a public folder already.
            $public = true;
        }

        $size = $type->size($field, $this->input->getCmd('size', ''));

        if ($type->kind() !== FileTypes::PICTURE || $size === null) {
            $this->refuse(404);
        }

        $path = $component->pictures()->copy($source, $key, $size, $scale, $ext, $public);

        if ($path === null) {
            // This server can't make copies. Whoever may see the picture gets it as it is.
            is_file($source) ? $this->send($source, basename($source), FileTypes::of($id > 0 ? $file->name : $source), true, 3600) : $this->refuse(404);
        }

        if ($public) {
            $this->app->redirect(Uri::root(true) . $component->pictures()->published($key, $size, $scale, $ext), 302);
        }

        $this->send($path, $size->name . '.' . $ext, $ext, true, 3600);
    }

    /** All files of one field as a ZIP file. */
    public function zip(): void
    {
        [$record, $field, $type] = $this->wantedField();

        $component = $this->component();
        $app       = $component->structure()->app($record->appId);

        if (!class_exists(\ZipArchive::class) || !$component->policy()->canDownload($this->app->getIdentity(), $type, $field, $app, $record)) {
            $this->refuse(403, 'COM_JOOMCCK_FILE_NO_DOWNLOAD');
        }

        $ids   = array_filter(array_map(static fn (string $value) => (int) (json_decode($value, true)['file'] ?? 0), $record->value($field->name)));
        $path  = tempnam($this->app->get('tmp_path', sys_get_temp_dir()), 'jcck');
        $zip   = new \ZipArchive();
        $names = [];
        $zip->open($path, \ZipArchive::OVERWRITE);

        foreach (array_intersect_key($component->files()->many($ids), $component->files()->ofRecord($record->id)) as $file) {
            $name = $file->name;

            for ($i = 2; isset($names[mb_strtolower($name)]); $i++) {
                $name = pathinfo($file->name, PATHINFO_FILENAME) . '-' . $i . '.' . $file->ext;
            }

            $names[mb_strtolower($name)] = true;
            $zip->addFile($component->files()->pathOf($file), $name);
            // Pictures, sound and films are packed already: doing it again only costs time.
            $zip->setCompressionName($name, FileTypes::kind($file->ext) === 'document' ? \ZipArchive::CM_DEFLATE : \ZipArchive::CM_STORE);
        }

        if ($names === [] || !$zip->close()) {
            @unlink($path);
            $this->refuse(404);
        }

        // It also goes when the visitor stops in the middle.
        register_shutdown_function(static fn () => @unlink($path));
        $this->send($path, ($record->alias ?: 'files') . '.zip', 'zip', false);
    }

    /** @return array{data: array<string, mixed>} */
    private function receive(): array
    {
        if ($this->input->getMethod() !== 'POST' || !hash_equals(Session::getFormToken(), (string) $this->input->server->get('HTTP_X_CSRF_TOKEN', '', 'alnum'))) {
            throw new UploadRefused(Text::_('JINVALID_TOKEN'));
        }

        $done = $this->component()->uploader()->receive(
            $this->input->getCmd('for', '') === 'comment' ? $this->rulesForComment() : $this->rulesForField(),
            $this->input->post->getString('name', ''),
            $this->input->post->getInt('size', 0),
            $this->input->post->getInt('file_id', 0),
            $this->input->post->getInt('offset', 0),
            $this->input->files->get('part', [], 'raw') ?: [],
            $this->app->getIdentity()
        );
        $file = $done['file'];

        return ['data' => ['id' => $file->id, 'received' => $done['received'], 'done' => $file->state === FileState::Ready, 'name' => $file->name]];
    }

    /** The same question as for the form itself: may this person fill in this field, when adding or changing this record? */
    private function rulesForField(): UploadRules
    {
        /** @var FormModel $model */
        $model             = $this->getModel('Form', 'Site');
        [, $type, $record] = $model->getSubject();
        $component         = $this->component();
        $user              = $this->app->getIdentity();
        $fieldId           = $this->input->getInt('field_id', 0);
        $fields            = $component->recordForms()->editableFields($type, $user, $record === null);
        $field             = array_values(array_filter($fields, static fn (FieldDefinition $field) => $field->id === $fieldId))[0] ?? null;
        $plugin            = $field ? $component->fields()->get($field->fieldType) : null;

        if (!$plugin instanceof FileField || !$component->policy()->inLevel($user, $plugin->accessTo('file', $field))) {
            throw new AccessDenied();
        }

        return UploadRules::ofField($plugin, $field);
    }

    /** May this person write a comment here with files, or change this one? */
    private function rulesForComment(): UploadRules
    {
        $component = $this->component();
        $user      = $this->app->getIdentity();
        $record    = $component->finder()->find($this->input->getInt('id', 0), $user) ?? throw new \RuntimeException('', 404);
        $app       = $component->structure()->app($record->appId);
        $id        = $this->input->getInt('edit', 0);
        $comment   = $id === 0 ? null : $component->comments()->find($app, $record, $id, $user) ?? throw new \RuntimeException('', 404);
        $mayWrite  = $comment === null
            ? $component->policy()->can($user, Ability::WriteComment, $app, null, $record)
            : $component->policy()->canEditComment($user, $app, $record, $comment);

        if (!$mayWrite || !$component->policy()->canAddCommentFiles($user, $record)) {
            throw new AccessDenied();
        }

        return UploadRules::ofComments(CommentRules::of($component->structure()->type($record->typeId)));
    }

    /**
     * The file that was asked for, with the record and field it belongs to. The record is null for an upload that
     * is not saved yet: only the person who sent it can see that.
     *
     * @return array{StoredFile, FileField, FieldDefinition, ?Record}
     */
    private function wanted(): array
    {
        $component = $this->component();
        $user      = $this->app->getIdentity();
        $file      = $component->files()->find($this->input->getInt('id', 0));

        if ($file?->state === FileState::Ready && $component->files()->isOwner($file, $user)) {
            $field = $component->structure()->field($file->fieldId);
            $type  = $field ? $component->fields()->get($field->fieldType) : null;

            return $type instanceof FileField ? [$file, $type, $field, null] : $this->refuse(404);
        }

        // One without a field came with a comment, which has its own rules: see open().
        if ($file?->state !== FileState::Attached || $file->fieldId === 0) {
            $this->refuse(404);
        }

        [$record, $field, $type] = $this->wantedField($file->recordId, $file->fieldId);

        return [$file, $type, $field, $record];
    }

    /**
     * A picture from the media manager: the record and field are asked for, never a path.
     *
     * @return array{array<string, mixed>, FileField, FieldDefinition}
     */
    private function wantedMedia(): array
    {
        [$record, $field, $type] = $this->wantedField();

        $row = (array) json_decode($record->value($field->name)[$this->input->getInt('at', 0)] ?? '', true)
            ?: (array) ($type->standard($field) ?? []);

        return isset($row['media']) ? [$row, $type, $field] : $this->refuse(404);
    }

    /** @return array{Record, FieldDefinition, FileField} A field this person can see, in a record they can see */
    private function wantedField(int $recordId = 0, int $fieldId = 0): array
    {
        $component = $this->component();
        $user      = $this->app->getIdentity();
        $fieldId   = $fieldId ?: $this->input->getInt('field', 0);
        $record    = $component->finder()->find($recordId ?: $this->input->getInt('record', 0), $user);
        $app       = $record ? $component->structure()->app($record->appId) : null;

        foreach ($app ? $component->finder()->viewableFields($app, $user) : [] as $field) {
            if ($field->id === $fieldId && $field->typeId === $record->typeId) {
                $type = $component->fields()->get($field->fieldType);

                return $type instanceof FileField ? [$record, $field, $type] : $this->refuse(404);
            }
        }

        return $this->refuse(404);
    }

    private function send(string $path, string $name, string $ext, bool $open, int $seconds = 0): never
    {
        if (!is_file($path)) {
            $this->refuse(404);
        }

        FileSender::send($path, $name, $ext, $open, $seconds);
        $this->app->close();
        exit;
    }

    private function refuse(int $status, string $text = 'COM_JOOMCCK_ERROR_NOT_FOUND'): never
    {
        http_response_code($status);
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: no-store');
        echo Text::_($text);
        $this->app->close();
        exit;
    }

    private function component(): JoomcckComponent
    {
        return $this->app->bootComponent('com_joomcck');
    }
}

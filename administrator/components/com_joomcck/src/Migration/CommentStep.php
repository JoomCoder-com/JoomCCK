<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Migration;

use JoomCoder\Component\Joomcck\Administrator\Access\Visitor;
use JoomCoder\Component\Joomcck\Administrator\Record\Comment;
use JoomCoder\Component\Joomcck\Administrator\Record\CommentSaver;
use JoomCoder\Component\Joomcck\Administrator\Record\CommentText;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/**
 * Copies the comments with their files, after the records they belong to. Their votes come in the step after this one;
 * how many there were is in the comment itself.
 */
final class CommentStep implements Step
{
    private const BATCH = 200;

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly Version6 $source,
        private readonly OldFiles $files,
        private readonly Notes $notes
    ) {
    }

    public function total(): int
    {
        return $this->source->comments();
    }

    public function inTransaction(): bool
    {
        return true;
    }

    public function next(int $lastId): ?array
    {
        $comments = $this->source->after('comments', $lastId, self::BATCH);

        if ($comments === []) {
            // Everything that can have a file is here now.
            $this->files->dropUnused();

            return null;
        }

        $lastId  = (int) end($comments)->id;
        $done    = \count(array_filter($comments, static fn (object $old) => (int) $old->record_id > 0));
        $records = $this->records(array_column($comments, 'record_id'));
        $threads = $this->threads(array_column($comments, 'parent_id'));
        $rows    = [];

        // The tree of version 6 had a root without a record, and records that were deleted could leave comments.
        $comments = array_filter($comments, static fn (object $old) => isset($records[(int) $old->record_id]));

        foreach ($comments as $old) {
            $row                = $this->comment($old, $threads[(int) $old->parent_id] ?? null);
            $threads[$row->id]  = $row;
            $rows[]             = $row;
        }

        BulkInsert::run($this->db, '#__joomcck_comments', $rows);
        $this->files($comments);
        CommentSaver::recount($this->db, array_column($rows, 'record_id'));

        return ['lastId' => $lastId, 'done' => $done];
    }

    /** @param object|null $parent The comment it answers; one that is gone, or is below another record, is none */
    private function comment(object $old, ?object $parent): object
    {
        $recordId = (int) $old->record_id;
        $userId   = max(0, (int) $old->user_id);
        $parent   = $parent !== null && (int) $parent->record_id === $recordId ? $parent : null;
        $email    = trim((string) $old->email);
        $address  = trim((string) $old->ip);
        $rate     = (int) $old->rate;
        $votes    = max(abs($rate), (int) $old->rate_num);

        return (object) [
            'id'        => (int) $old->id,
            'record_id' => $recordId,
            'parent_id' => (int) ($parent->id ?? 0),
            'root_id'   => $parent === null ? 0 : ((int) $parent->root_id ?: (int) $parent->id),
            'state'     => (int) $old->published === 1 ? Comment::PUBLISHED : Comment::HIDDEN,
            'announced' => (int) $old->published,
            'access'    => max(0, (int) $old->access),
            'private'   => (int) ((int) $old->private === 1),
            'user_id'   => $userId,
            'name'      => $userId > 0 ? '' : mb_substr(trim(strip_tags((string) $old->name)), 0, 100),
            'email'     => $userId === 0 && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '',
            'address'   => $userId > 0 || $address === '' ? '' : Visitor::sign($address),
            'language'  => Version6::language($old->langs),
            'text'      => $this->text($old),
            'likes'     => intdiv($votes + $rate, 2),
            'dislikes'  => intdiv($votes - $rate, 2),
            'created'   => Version6::date($old->ctime) ?? Factory::getDate()->toSql(),
        ];
    }

    /** What an editor wrote, with the few tags a comment can have here. Of a picture its name is left. */
    private function text(object $old): string
    {
        $html = preg_replace_callback('~<img\b[^>]*>~i', function (array $picture) use ($old): string {
            $this->notes->add('comment_picture', '', '#' . (int) $old->record_id);
            $name = preg_match('~\salt\s*=\s*"([^"]+)"~i', $picture[0], $found) ? $found[1] : '';
            $file = preg_match('~\ssrc\s*=\s*"([^"?]+)~i', $picture[0], $found) ? basename($found[1]) : '';

            return '[' . (trim($name) ?: $file) . ']';
        }, Version6::html($old->comment));

        if (strip_tags($html) === $html) {
            return CommentText::fromPlain(html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        // The ends of other blocks end a line, but not behind a paragraph.
        $html = CommentText::clean(preg_replace('~</(?:div|h[1-6]|tr|dt|dd|figure|section|article|address)\s*>~i', '<br>', $html));

        return trim(preg_replace(['~(</(?:p|ul|ol|blockquote|pre)>)(?:\s|<br\s*/?>)+~i', '~(?:\s|<br\s*/?>)+$~i'], ['$1', ''], $html));
    }

    /** @param object[] $comments */
    private function files(array $comments): void
    {
        $wanted = [];

        foreach ($comments as $old) {
            $ids = array_filter(array_map(
                static fn (mixed $file) => (int) (((array) $file)['id'] ?? 0),
                (array) json_decode((string) $old->attachment, true)
            ));
            $ids !== [] && $wanted[(int) $old->id] = ['record' => (int) $old->record_id, 'ids' => array_unique($ids)];
        }

        $known  = array_column($this->source->rows('files', 'id', array_merge([], ...array_column($wanted, 'ids'))), null, 'id');
        $places = $lost = [];

        foreach ($wanted as $id => ['record' => $recordId, 'ids' => $ids]) {
            // The list in the comment came from the browser once: a file of something else does not belong to it.
            $own = array_filter($ids, static fn (int $fileId) => isset($known[$fileId])
                && (int) $known[$fileId]->saved !== FileStep::DELETED
                && \in_array((int) $known[$fileId]->record_id, [0, $recordId], true)
                && \in_array((int) $known[$fileId]->field_id, [0, $recordId], true));
            $lost[]   = \count($ids) - \count($own);
            $places[] = ['record' => $recordId, 'field' => 0, 'comment' => $id, 'values' => array_map(static fn (int $fileId) => json_encode(['file' => $fileId]), $own)];
        }

        foreach ($this->files->place($places) as $key => [, $gone]) {
            $gone + $lost[$key] > 0 && $this->notes->add('comment_file', '', '#' . $places[$key]['record']);
        }
    }

    /**
     * @param array<int|string> $ids
     *
     * @return array<int, int> Those of these records that came from version 6: the number of a deleted one can be a new record by now
     */
    private function records(array $ids): array
    {
        return array_flip(array_map('intval', $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName('n.id'))
                ->from($this->db->quoteName('#__joomcck_records', 'n'))
                ->join('INNER', $this->db->quoteName('#__js_res_record', 'o'), $this->db->quoteName('o.id') . ' = ' . $this->db->quoteName('n.id'))
                ->where($this->db->quoteName('n.id') . ' IN (' . implode(',', array_unique(array_map('intval', $ids))) . ')')
        )->loadColumn() ?: []));
    }

    /**
     * @param array<int|string> $ids
     *
     * @return array<int, object> The comments of earlier pieces that are answered here, by number
     */
    private function threads(array $ids): array
    {
        return $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName(['id', 'record_id', 'root_id']))
                ->from($this->db->quoteName('#__joomcck_comments'))
                ->where($this->db->quoteName('id') . ' IN (' . implode(',', array_unique(array_map('intval', $ids))) . ')')
        )->loadObjectList('id') ?: [];
    }
}

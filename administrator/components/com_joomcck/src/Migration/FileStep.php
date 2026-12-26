<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */
namespace JoomCoder\Component\Joomcck\Administrator\Migration;

\defined('_JEXEC') or die;

/** Brings the uploads of version 6 over, before the records that use them. */
final class FileStep implements Step
{
    private const BATCH = 100;

    /** Where the disk can't link files they are copied, and that takes its time. */
    private const SECONDS = 2.0;

    /** Version 6 kept the rows of files that people had deleted. */
    private const DELETED = 2;

    public function __construct(private readonly Version6 $source, private readonly OldFiles $files)
    {
    }

    public function total(): int
    {
        return $this->source->count('files');
    }

    public function inTransaction(): bool
    {
        return true;
    }

    public function next(int $lastId): ?array
    {
        $until = microtime(true) + self::SECONDS;
        $done  = 0;

        foreach ($this->source->after('files', $lastId, self::BATCH) as $row) {
            if ((int) $row->saved !== self::DELETED) {
                $this->files->import($row);
            }

            $lastId = (int) $row->id;
            $done++;

            if (microtime(true) > $until) {
                break;
            }
        }

        return $done === 0 ? null : ['lastId' => $lastId, 'done' => $done];
    }
}

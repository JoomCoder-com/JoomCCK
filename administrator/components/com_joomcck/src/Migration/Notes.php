<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Migration;

use JoomCoder\Component\Joomcck\Administrator\Structure\Sql;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** What the owner of the site has to know after the upgrade. The same note is counted, not repeated. */
final class Notes
{
    private const EXAMPLES = 10;

    /** @var array<string, array{code: string, item: string, details: string[], times: int}> */
    private array $new = [];

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @param string $item   What it is about, for example the name of a field
     * @param string $detail An example, for example the number of a record
     */
    public function add(string $code, string $item = '', string $detail = ''): void
    {
        $note = &$this->new[$code . '|' . $item];
        $note ??= ['code' => $code, 'item' => mb_substr($item, 0, 250), 'details' => [], 'times' => 0];
        $note['times']++;

        if ($detail !== '' && \count($note['details']) < self::EXAMPLES) {
            $note['details'][] = $detail;
        }
    }

    /** Adds the new notes to the stored ones; runs in the transaction of the step. */
    public function save(): void
    {
        foreach ($this->new as $key => $note) {
            $hash   = md5($key);
            $query  = Sql::query($this->db)
                ->select('*')
                ->from($this->db->quoteName('#__joomcck_migration_notes'))
                ->where($this->db->quoteName('hash') . ' = ' . $this->db->quote($hash));
            $stored = $this->db->setQuery($query)->loadObject();
            $row    = (object) [
                'hash'   => $hash,
                'code'   => $note['code'],
                'item'   => $note['item'],
                'detail' => json_encode(\array_slice(
                    array_values(array_unique([...(array) json_decode($stored->detail ?? '[]', true), ...$note['details']])),
                    0,
                    self::EXAMPLES
                ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'times'  => $note['times'] + (int) ($stored->times ?? 0),
            ];

            $stored
                ? $this->db->updateObject('#__joomcck_migration_notes', $row, 'hash')
                : $this->db->insertObject('#__joomcck_migration_notes', $row);
        }

        $this->new = [];
    }

    public function forget(): void
    {
        $this->new = [];
    }

    /** @return object[] */
    public function stored(): array
    {
        return $this->db->setQuery(
            Sql::query($this->db)
                ->select('*')
                ->from($this->db->quoteName('#__joomcck_migration_notes'))
                ->order($this->db->quoteName('code') . ', ' . $this->db->quoteName('item'))
        )->loadObjectList() ?: [];
    }

    /** @return array<int, array{code: string, text: string}> In the language of the person reading them. */
    public function texts(): array
    {
        return array_map(static fn (object $note) => [
            'code' => $note->code,
            'text' => Text::sprintf(
                'COM_JOOMCCK_UPGRADE_NOTE_' . strtoupper($note->code),
                $note->item,
                implode(', ', (array) json_decode((string) $note->detail, true)),
                (int) $note->times
            ),
        ], $this->stored());
    }
}

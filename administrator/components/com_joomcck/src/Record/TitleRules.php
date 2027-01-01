<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

use JoomCoder\Component\Joomcck\Administrator\Structure\TypeDefinition;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\String\StringHelper;

\defined('_JEXEC') or die;

/** What a content type says about the titles of its records: how long they can be, and whether two can be the same. */
final class TitleRules
{
    /** What fits in the table */
    public const LONGEST = 255;

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public static function longest(TypeDefinition $type): int
    {
        $most = (int) $type->params->get('title_max', 0);

        return $most > 0 ? min($most, self::LONGEST) : self::LONGEST;
    }

    /** A record keeps the title it has, also one from before there was a rule. */
    public function allows(TypeDefinition $type, string $title, ?Record $record): bool
    {
        return (int) $type->params->get('title_unique', 0) !== 1 || $title === $record?->title || $this->isFree($type, $title, $record);
    }

    /**
     * Until the end of the transaction nobody else can give a title to a record of this type, so two people can't take
     * the same one at the same moment. Like every lock it has to come before the first other query.
     */
    public function hold(TypeDefinition $type): void
    {
        if ((int) $type->params->get('title_unique', 0) === 1) {
            $query = $this->db->createQuery()
                ->select($this->db->quoteName('id'))
                ->from($this->db->quoteName('#__joomcck_types'))
                ->where($this->db->quoteName('id') . ' = ' . $type->id);
            $this->db->setQuery($query . ' FOR UPDATE')->loadResult();
        }
    }

    /** The title of a copy: the same one with the next number that nobody has. */
    public function next(TypeDefinition $type, string $title): string
    {
        do {
            $title = StringHelper::increment($title);
        } while (!$this->isFree($type, $title, null));

        return $title;
    }

    /** What is in the trash does not count. */
    private function isFree(TypeDefinition $type, string $title, ?Record $record): bool
    {
        $query = $this->db->createQuery()
            ->select('1')
            ->from($this->db->quoteName('#__joomcck_records'))
            ->where($this->db->quoteName('type_id') . ' = ' . $type->id)
            ->where($this->db->quoteName('title') . ' = :title')
            ->where($this->db->quoteName('id') . ' <> ' . ($record->id ?? 0))
            ->where($this->db->quoteName('state') . ' <> -2')
            ->bind(':title', $title, ParameterType::STRING)
            ->setLimit(1);

        return $this->db->setQuery($query)->loadResult() === null;
    }
}

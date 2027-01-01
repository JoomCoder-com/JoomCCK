<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Activity;

use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** What has to be done from time to time. Joomla's Scheduled Tasks start it, a few minutes apart. */
final class Rounds
{
    public const TASK = 'joomcck.tell';

    /** A run that somebody's page has started must not take long. What is left is done soon after. */
    private const SECONDS = 20;

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly DueRecords $records,
        private readonly MessageMailer $mailer,
        private readonly MessageStore $messages
    ) {
    }

    /**
     * @param bool $isFirst The first one of a day also tidies up
     *
     * @return array{sent: int, failed: int, isMore: bool}
     */
    public function go(bool $isFirst): array
    {
        $end = time() + self::SECONDS;

        if ($isFirst) {
            $this->messages->tidy();
        }

        $isMore = $this->records->look($end);
        $mails  = $this->mailer->send($end);

        return ['isMore' => $isMore || $mails['isMore']] + $mails;
    }

    /** Is there somebody who does it? Without the task there are no mails, and nobody hears what comes with time. */
    public function areOn(): bool
    {
        $query = $this->db->createQuery()
            ->select('1')
            ->from($this->db->quoteName('#__scheduler_tasks', 't'))
            ->join('INNER', $this->db->quoteName('#__extensions', 'e'), $this->db->quoteName('e.type') . ' = ' . $this->db->quote('plugin')
                . ' AND ' . $this->db->quoteName('e.folder') . ' = ' . $this->db->quote('task') . ' AND ' . $this->db->quoteName('e.element') . ' = ' . $this->db->quote('joomcck'))
            ->where($this->db->quoteName('t.type') . ' = ' . $this->db->quote(self::TASK))
            ->where($this->db->quoteName('t.state') . ' = 1')
            ->where($this->db->quoteName('e.enabled') . ' = 1');

        return (int) $this->db->setQuery($query, 0, 1)->loadResult() === 1;
    }
}

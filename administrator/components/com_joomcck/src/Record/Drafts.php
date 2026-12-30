<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

use JoomCoder\Component\Joomcck\Administrator\Files\FileStore;
use JoomCoder\Component\Joomcck\Administrator\Form\Answers;
use JoomCoder\Component\Joomcck\Administrator\Form\Form;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Arrangement;
use JoomCoder\Component\Joomcck\Administrator\Structure\TypeDefinition;
use Joomla\CMS\Factory;
use Joomla\CMS\User\User;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/**
 * Keeps what logged-in people fill in until they save it. Everybody has one draft for each form of a record, and
 * nobody else gets to see it. Whether somebody may use the form at all is for the caller to ask.
 */
final class Drafts
{
    private const TABLE = '#__joomcck_drafts';
    private const DAYS  = 30;

    /** Of one person. The oldest ones make room. */
    private const MOST = 50;

    /** In bytes. A longer text is saved, but not kept as a draft. */
    private const SIZE = 2_000_000;

    public function __construct(private readonly DatabaseInterface $db, private readonly FileStore $files)
    {
    }

    /** Guests share a session with whoever uses the computer after them, so nothing is kept for them. */
    public function areKept(TypeDefinition $type, User $user): bool
    {
        return (int) $user->id > 0 && (int) $type->params->get('drafts', 1) === 1;
    }

    public function find(AppDefinition $app, TypeDefinition $type, ?Record $record, Arrangement $form, User $user): ?Draft
    {
        if (!$this->areKept($type, $user)) {
            return null;
        }

        $row = $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName(['id', 'answers', 'version', 'modified']))
                ->from($this->db->quoteName(self::TABLE))
                ->where($this->subject($app, $type, $record, $form, $user))
                ->where($this->db->quoteName('modified') . ' > ' . $this->db->quote($this->oldest()))
        )->loadObject();
        $answers = json_decode((string) $row?->answers, true);

        return \is_array($answers) ? new Draft((int) $row->id, $answers, (int) $row->version, $row->modified) : null;
    }

    /**
     * @param Form                 $asked The form of this person: only what it asks for is kept
     * @param array<string, mixed> $input What was sent, as it came
     *
     * @throws \LengthException When it is too long
     */
    public function keep(AppDefinition $app, TypeDefinition $type, ?Record $record, Arrangement $form, Form $asked, array $input, User $user): void
    {
        $answers = $asked->typed($input);
        $json    = json_encode((object) $answers, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);

        if (\strlen($json) > self::SIZE) {
            throw new \LengthException('The draft is too long.', 413);
        }

        $values = $this->subject($app, $type, $record, $form, $user, false) + [
            // The one the form was made from, which can be older than the record is now.
            'version'  => $record === null ? 0 : max(0, (int) (\is_scalar($input['version'] ?? null) ? $input['version'] : 0)),
            'answers'  => $this->db->quote($json),
            'modified' => $this->db->quote(Factory::getDate()->toSql()),
        ];
        $names  = array_map($this->db->quoteName(...), array_keys($values));
        // Two open pages of the same form can send at the same moment.
        $this->db->setQuery(
            'INSERT INTO ' . $this->db->quoteName(self::TABLE) . ' (' . implode(',', $names) . ') VALUES (' . implode(',', $values) . ')'
            . ' ON DUPLICATE KEY UPDATE ' . $this->db->quoteName('id') . ' = LAST_INSERT_ID(' . $this->db->quoteName('id') . '),'
            . implode(',', array_map(fn (string $name) => $this->db->quoteName($name) . ' = ' . $values[$name], ['version', 'answers', 'modified']))
        )->execute();

        $this->files->hold((int) $this->db->insertid(), $this->filesIn($asked, $answers), $user);
        $this->tidy($user);
    }

    /** After the record was saved, or when this person does not want it any more. */
    public function drop(AppDefinition $app, TypeDefinition $type, ?Record $record, Arrangement $form, User $user): void
    {
        if ((int) $user->id > 0) {
            $this->delete($this->subject($app, $type, $record, $form, $user));
        }
    }

    /** Old ones, and more than one person can use. */
    private function tidy(User $user): void
    {
        $this->delete([$this->db->quoteName('modified') . ' <= ' . $this->db->quote($this->oldest())]);

        $ids = $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName('id'))
                ->from($this->db->quoteName(self::TABLE))
                ->where($this->db->quoteName('user_id') . ' = ' . (int) $user->id)
                ->order($this->db->quoteName('modified') . ' DESC, ' . $this->db->quoteName('id') . ' DESC')
                ->setLimit(100, self::MOST)
        )->loadColumn();

        if ($ids !== []) {
            $this->delete([$this->db->quoteName('id') . ' IN (' . implode(',', array_map('intval', $ids)) . ')']);
        }
    }

    /** @param string[] $where */
    private function delete(array $where): void
    {
        $this->db->setQuery($this->db->createQuery()->delete($this->db->quoteName(self::TABLE))->where(array_values($where)))->execute();

        if ($this->db->getAffectedRows() > 0) {
            $this->files->release();
        }
    }

    private function oldest(): string
    {
        return Factory::getDate('-' . self::DAYS . ' days')->toSql();
    }

    /** @return array<string, string|int> The columns that say what the draft is of, as conditions or as values */
    private function subject(AppDefinition $app, TypeDefinition $type, ?Record $record, Arrangement $form, User $user, bool $isWhere = true): array
    {
        $values = [
            'user_id'   => (int) $user->id,
            'record_id' => $record->id ?? 0,
            'app_id'    => $app->id,
            'type_id'   => $type->id,
            'form'      => $this->db->quote($form->alias),
        ];

        return $isWhere ? array_map(fn (string $name, string|int $value) => $this->db->quoteName($name) . ' = ' . $value, array_keys($values), $values) : $values;
    }

    /**
     * @param array<string, mixed> $answers
     *
     * @return int[] The uploads in it
     */
    private function filesIn(Form $asked, array $answers): array
    {
        $ids = [];

        foreach ($asked->inputs as $path => $input) {
            if ($input->is === 'files') {
                $ids = [...$ids, ...array_column((array) Answers::dig($answers, $path), 'file')];
            }
        }

        return array_values(array_filter(array_map('intval', $ids)));
    }
}

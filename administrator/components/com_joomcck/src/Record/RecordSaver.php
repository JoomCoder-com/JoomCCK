<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Access\AccessDenied;
use JoomCoder\Component\Joomcck\Administrator\Access\Policy;
use JoomCoder\Component\Joomcck\Administrator\Fields\FieldRegistry;
use JoomCoder\Component\Joomcck\Administrator\Fields\Storage;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Sql;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use JoomCoder\Component\Joomcck\Administrator\Structure\TypeDefinition;
use Joomla\CMS\Application\ApplicationHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\User\User;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** The only way to write records. Checks the permission, the form and the values, then saves all or nothing. */
final class RecordSaver
{
    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly MVCFactoryInterface $mvc,
        private readonly StructureRepository $structure,
        private readonly FieldRegistry $registry,
        private readonly RecordFormBuilder $forms,
        private readonly Policy $policy
    ) {
    }

    /** @param array<string, mixed> $input The posted form, not yet filtered. */
    public function save(AppDefinition $app, TypeDefinition $type, ?Record $record, array $input, User $user): int
    {
        if ($record !== null && $record->typeId !== $type->id) {
            throw new AccessDenied();
        }

        $this->policy->demand($user, $record ? Ability::EditRecord : Ability::CreateRecord, $app, $type, $record);

        $form = $this->forms->build($app, $type, $record, $user);
        $data = $form->filter($input);

        if (!$form->validate($data)) {
            throw new InvalidRecord(array_map(
                static fn ($error) => $error instanceof \Throwable ? $error->getMessage() : (string) $error,
                $form->getErrors()
            ));
        }

        $values   = $this->checkedValues($type, (array) ($data['fields'] ?? []), $user);
        $mayState = $this->policy->can($user, Ability::ChangeState, $app);
        $now      = Factory::getDate()->toSql();
        $row      = [
            'title'       => trim((string) $data['title']),
            'modified'    => $now,
            'modified_by' => (int) $user->id,
        ];
        $row['alias'] = $this->alias($row['title']);

        if ($mayState) {
            $row['state']    = (int) ($data['state'] ?? $record?->state ?? 0);
            $row['featured'] = (int) ($data['featured'] ?? $record?->featured ?? 0);
            $row['access']   = (int) ($data['access'] ?? $record?->access ?? $type->params->get('default_access', 1));

            // You can only give a view level you have yourself.
            if ($row['access'] !== $record?->access && !$this->policy->inLevel($user, $row['access'])) {
                throw new AccessDenied();
            }
        } elseif ($record === null) {
            $row['state']  = (int) $type->params->get('autopublish', 0) === 1 ? 1 : 0;
            $row['access'] = (int) $type->params->get('default_access', 1);
        } elseif ((int) $type->params->get('review_edits', 1) === 1) {
            $row['state'] = 0;
        }

        if ($record === null) {
            $row += ['app_id' => $app->id, 'type_id' => $type->id, 'created' => $now, 'created_by' => (int) $user->id];
        }

        $this->db->transactionStart();

        try {
            $table = $this->mvc->createTable('Record', 'Administrator');

            if ($record !== null) {
                $table->load($record->id);
                $row['version'] = (int) $table->version + 1;
            }

            if (!$table->bind($row) || !$table->check() || !$table->store()) {
                throw new \RuntimeException($table->getError() ?: 'The record could not be saved.');
            }

            foreach ($values as [$field, $list]) {
                $this->storeValues((int) $table->id, $field, $list);
            }

            $this->db->transactionCommit();
        } catch (\Throwable $error) {
            $this->db->transactionRollback();

            throw $error;
        }

        return (int) $table->id;
    }

    /** Publish (1), unpublish (0) or trash (-2). */
    public function setState(AppDefinition $app, Record $record, int $state, User $user): void
    {
        if (!\in_array($state, [1, 0, -2], true)) {
            throw new \InvalidArgumentException('Unknown state', 400);
        }

        $this->policy->demand($user, $state === -2 ? Ability::DeleteRecord : Ability::ChangeState, $app, null, $record);

        $id    = $record->id;
        $query = Sql::query($this->db)
            ->update($this->db->quoteName('#__joomcck_records'))
            ->set($this->db->quoteName('state') . ' = :state')
            ->where($this->db->quoteName('id') . ' = :id')
            ->bind(':state', $state, ParameterType::INTEGER)
            ->bind(':id', $id, ParameterType::INTEGER);
        $this->db->setQuery($query)->execute();
    }

    /** @return array<int, array{FieldDefinition, string[]}> Only fields this person may edit; the rest stays as it is. */
    private function checkedValues(TypeDefinition $type, array $input, User $user): array
    {
        $checked = [];
        $errors  = [];

        foreach ($this->forms->editableFields($type, $user) as $field) {
            $plugin = $this->registry->get($field->fieldType);
            $values = $plugin->normalise($input[$field->name] ?? null, $field);

            if ($field->required && $values === []) {
                $errors[] = Text::sprintf('COM_JOOMCCK_ERROR_REQUIRED', $field->label);
                continue;
            }

            if ($values !== [] && ($error = $plugin->validate($values, $field)) !== null) {
                $errors[] = $field->label . ': ' . $error;
                continue;
            }

            $checked[] = [$field, $values];
        }

        if ($errors !== []) {
            throw new InvalidRecord($errors);
        }

        return $checked;
    }

    /** @param string[] $values */
    private function storeValues(int $recordId, FieldDefinition $field, array $values): void
    {
        $fieldId = $field->id;
        $query   = Sql::query($this->db)
            ->delete($this->db->quoteName('#__joomcck_values'))
            ->where($this->db->quoteName('record_id') . ' = :record')
            ->where($this->db->quoteName('field_id') . ' = :field')
            ->bind(':record', $recordId, ParameterType::INTEGER)
            ->bind(':field', $fieldId, ParameterType::INTEGER);
        $this->db->setQuery($query)->execute();

        $storage = $this->registry->get($field->fieldType)->storage();

        foreach (array_values($values) as $ordering => $value) {
            $row = (object) ['record_id' => $recordId, 'field_id' => $fieldId, 'ordering' => $ordering];

            if ($storage === Storage::Number || $storage === Storage::Date) {
                $row->{$storage->value} = $value;
            } else {
                $row->value_string = mb_substr($value, 0, 191);

                if ($storage === Storage::Text || mb_strlen($value) > 191) {
                    $row->value_text = $value;
                }
            }

            $this->db->insertObject('#__joomcck_values', $row);
        }
    }

    private function alias(string $title): string
    {
        $alias = mb_substr(ApplicationHelper::stringURLSafe($title), 0, 191);

        return trim($alias, '-') !== '' ? $alias : Factory::getDate()->format('Y-m-d-H-i-s');
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Api;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Access\Policy;
use JoomCoder\Component\Joomcck\Administrator\Structure\Sql;
use Joomla\CMS\User\User;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

final class AppActions extends Actions
{
    public function list(array $input, User $user): array
    {
        $db    = $this->db;
        $count = '(SELECT COUNT(*) FROM ' . $db->quoteName('#__joomcck_records', 'r')
            . ' WHERE ' . $db->quoteName('r.app_id') . ' = ' . $db->quoteName('a.id')
            . ' AND ' . $db->quoteName('r.state') . ' <> -2)';
        $query = Sql::query($db)
            ->select($db->quoteName(['a.id', 'a.title', 'a.alias', 'a.description', 'a.state']))
            ->select($count . ' AS ' . $db->quoteName('records'))
            ->from($db->quoteName('#__joomcck_apps', 'a'))
            ->order($db->quoteName('a.ordering') . ', ' . $db->quoteName('a.title'));

        // Someone who only manages records sees the Apps they can open, not every App on the site.
        $policy = $this->container->get(Policy::class);
        $rows   = array_filter(
            $db->setQuery($query)->loadObjectList() ?: [],
            fn (object $row) => $policy->can($user, Ability::ViewApp, $this->structure()->app((int) $row->id))
        );

        return array_values(array_map(static fn (object $row) => [
            'id'          => (int) $row->id,
            'title'       => $row->title,
            'alias'       => $row->alias,
            'description' => (string) $row->description,
            'state'       => (int) $row->state,
            'records'     => (int) $row->records,
        ], $rows));
    }

    public function get(array $input, User $user): array
    {
        $id   = (int) ($input['id'] ?? 0);
        $row  = $this->row('App', $id);
        $data = [];

        if ($id > 0) {
            $data           = $row->getProperties();
            $data['params'] = (new Registry($row->params))->toArray();
            $data['types']  = $this->structure()->app($id)->typeIds;
        }

        return ['id' => $id, 'title' => (string) $row->title, 'form' => $this->schema($this->form('app'), $data)];
    }

    public function save(array $input, User $user): array
    {
        $id    = (int) ($input['id'] ?? 0);
        $row   = $this->row('App', $id);
        $data  = $this->validated($this->form('app'), (array) ($input['values'] ?? []));
        $types = array_values(array_unique(array_filter(array_map('intval', (array) ($data['types'] ?? [])))));
        unset($data['types']);

        $data['alias'] = $this->alias('#__joomcck_apps', (string) ($data['alias'] ?? $row->alias), $data['title'], $id);
        $this->db->transactionStart();

        try {
            // A new App can be used at once: without a chosen type it gets one of its own.
            if ($id === 0 && $types === []) {
                $types = [$this->store($this->table('Type'), [
                    'title'  => $data['title'],
                    'alias'  => $this->alias('#__joomcck_types', '', $data['title'], 0),
                    'state'  => 1,
                    'params' => [],
                ], $user)];
            }

            $id = $this->store($row, $data, $user);
            $this->storeTypes($id, $types);
            $this->db->transactionCommit();
        } catch (\Throwable $error) {
            $this->db->transactionRollback();

            throw $error;
        }

        $this->structure()->reset();

        return ['id' => $id, 'types' => $types];
    }

    /** @param int[] $types */
    private function storeTypes(int $appId, array $types): void
    {
        $db = $this->db;
        $db->setQuery(
            Sql::query($db)->delete($db->quoteName('#__joomcck_app_types'))->where($db->quoteName('app_id') . ' = ' . $appId)
        )->execute();

        foreach ($types as $ordering => $typeId) {
            if ($this->structure()->type($typeId) === null) {
                throw new ApiError(422, 'Unknown content type');
            }

            $link = (object) ['app_id' => $appId, 'type_id' => $typeId, 'ordering' => $ordering];
            $db->insertObject('#__joomcck_app_types', $link);
        }
    }
}

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Api;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Access\Policy;
use JoomCoder\Component\Joomcck\Administrator\Fields\PlainText;
use JoomCoder\Component\Joomcck\Administrator\Form\SettingsForm;
use JoomCoder\Component\Joomcck\Administrator\Packages\PackageRegistry;
use JoomCoder\Component\Joomcck\Administrator\Settings\AppSettings;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use Joomla\CMS\Table\Table;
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
        $query = $db->createQuery()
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
            'description' => PlainText::fromHtml((string) $row->description),
            'state'       => (int) $row->state,
            'records'     => (int) $row->records,
        ], $rows));
    }

    public function get(array $input, User $user): array
    {
        $id      = (int) ($input['id'] ?? 0);
        $row     = $this->row('App', $id);
        $app     = $id > 0 ? $this->structure()->app($id) : null;
        $data    = $app ? $this->stored($row, $app) : [];
        $package = $app ? $this->container->get(PackageRegistry::class)->get($app->package) : null;

        return [
            'id'      => $id,
            'title'   => (string) $row->title,
            'package' => $package?->title() ?? '',
            'form'    => $this->settings($app, $app->typeIds ?? [], $data),
            'filters' => $app ? (new FilterActions($this->container))->rows($id) : [],
        ];
    }

    public function save(array $input, User $user): array
    {
        $saved = $this->transaction(fn (): array => $this->write($input, $user));
        $this->finish($saved['id']);

        return $saved;
    }

    /** Joomla ends a running transaction when it adds the permissions of an App, so this comes last. */
    public function finish(int $id): void
    {
        $this->row('App', $id)->saveAsset();
        $this->structure()->reset();
    }

    /**
     * Saves without the permissions; the caller runs it in a transaction and calls finish() after that.
     *
     * @param string $package Only for a new App, and never from a request
     */
    public function write(array $input, User $user, string $package = ''): array
    {
        $id     = (int) ($input['id'] ?? 0);
        $row    = $this->row('App', $id);
        $values = (array) ($input['values'] ?? []);
        $app    = $id > 0 ? $this->structure()->app($id) : null;
        // The fields of the types decide what the App can be sorted by, so they are read before the rest.
        $types  = \is_array($values['types'] ?? null) ? array_values(array_unique(array_map('intval', array_filter($values['types'], 'is_scalar')))) : $app->typeIds ?? [];
        $data   = $this->checked($this->settings($app, $types, $id > 0 ? $this->stored($row, $app) : [], $package), $values, $user, $id === 0);
        $types  = $data['types'];
        unset($data['types']);

        if ($id === 0) {
            $data['package'] = $package;
        }

        $data['alias'] = $this->alias('#__joomcck_apps', (string) ($data['alias'] ?? $row->alias), $data['title'], $id);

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
        $this->structure()->reset();

        if ($app !== null && array_diff($app->typeIds, $types) !== []) {
            $this->withdrawPictures();
        }

        return ['id' => $id, 'types' => $types];
    }

    /**
     * @param int[]                $typeIds
     * @param array<string, mixed> $stored
     */
    private function settings(?AppDefinition $app, array $typeIds, array $stored, string $package = ''): SettingsForm
    {
        $app = new AppDefinition($app->id ?? 0, $app->title ?? '', $app->alias ?? '', '', 1, 1, new Registry(), $typeIds, $app->package ?? $package);

        return new SettingsForm($this->container->get(AppSettings::class)->form($app), $stored);
    }

    private function stored(Table $row, AppDefinition $app): array
    {
        return ['params' => (new Registry($row->params))->toArray(), 'types' => $app->typeIds] + $this->columns($row);
    }

    /** @param int[] $types */
    private function storeTypes(int $appId, array $types): void
    {
        $db = $this->db;
        $db->setQuery(
            $db->createQuery()->delete($db->quoteName('#__joomcck_app_types'))->where($db->quoteName('app_id') . ' = ' . $appId)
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

<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Api;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Access\Policy;
use JoomCoder\Component\Joomcck\Administrator\Layout\LayoutRenderer;
use JoomCoder\Component\Joomcck\Administrator\Packages\PackageRegistry;
use JoomCoder\Component\Joomcck\Administrator\Fields\PlainText;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Sql;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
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
            'description' => PlainText::fromHtml((string) $row->description),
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

        $app     = $id > 0 ? $this->structure()->app($id) : null;
        $package = $app ? $this->container->get(PackageRegistry::class)->get($app->package) : null;

        return [
            'id'      => $id,
            'title'   => (string) $row->title,
            'package' => $package?->title() ?? '',
            'form'    => $this->schema($this->appForm($app, $app->typeIds ?? []), $data),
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
        $types  = array_filter((array) ($values['types'] ?? []), 'is_scalar');
        $types  = array_values(array_unique(array_filter(array_map('intval', $types))));
        $data   = $this->validated($this->appForm($app, $types, $package), $values);
        unset($data['types']);

        $this->guardLevels($id > 0 ? ['access' => $row->access] : [], $data, $user);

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

        return ['id' => $id, 'types' => $types];
    }

    /**
     * The settings form of an App. The XML holds what every App has; the list styles this App can use,
     * their settings and the fields it can be sorted by are added here.
     *
     * @param int[] $typeIds
     */
    private function appForm(?AppDefinition $app, array $typeIds, string $package = ''): Form
    {
        $form = $this->form('app');
        $app ??= new AppDefinition(0, '', '', '', 1, 1, new Registry(), $typeIds, $package);
        $list = $form->getFieldXml('list_layout', 'params');

        foreach ($this->container->get(LayoutRenderer::class)->styles($app) as $name => $style) {
            $this->addOption($list, $name, $style['label']);

            if ($style['settings'] !== null) {
                $fields = '';

                foreach ($style['settings']->field as $field) {
                    $fields .= $field->asXML();
                }

                $form->load('<form><fields name="params"><fields name="styles"><fields name="' . $name . '"><fieldset name="style_' . $name
                    . '" label="' . htmlspecialchars($style['label'], ENT_XML1 | ENT_QUOTES)
                    . '" showon="params.list_layout:' . $name . '">' . $fields . '</fieldset></fields></fields></fields></form>');
            }
        }

        $sort  = $form->getFieldXml('sort', 'params');
        $known = [];

        foreach ($typeIds as $typeId) {
            foreach ($this->structure()->fieldsOf($typeId) as $field) {
                if ($field->sortable && $field->state === 1 && !isset($known[$field->name])) {
                    $known[$field->name] = true;
                    $this->addOption($sort, $field->name . '.asc', Text::sprintf('COM_JOOMCCK_SORT_ASC', $field->label));
                    $this->addOption($sort, $field->name . '.desc', Text::sprintf('COM_JOOMCCK_SORT_DESC', $field->label));
                }
            }
        }

        return $form;
    }

    private function addOption(\SimpleXMLElement $field, string $value, string $label): void
    {
        $option    = $field->addChild('option');
        $option[0] = $label;
        $option->addAttribute('value', $value);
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

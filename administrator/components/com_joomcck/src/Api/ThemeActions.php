<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Api;

use JoomCoder\Component\Joomcck\Administrator\Form\SettingsForm;
use JoomCoder\Component\Joomcck\Administrator\Settings\ThemeSettings;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Names;
use JoomCoder\Component\Joomcck\Administrator\Theme\Theme;
use JoomCoder\Component\Joomcck\Administrator\Theme\ThemeRegistry;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** The themes of this website, and the editor for own ones. */
final class ThemeActions extends Actions
{
    private const BLANK = ['colors' => [], 'sizes' => [], 'follow' => []];

    public function list(array $input, User $user): array
    {
        $items = [];

        foreach ($this->themes()->titles() as $name => $title) {
            $theme   = $this->themes()->get($name);
            $items[] = [
                'name'      => $name,
                'title'     => $title,
                'isOwn'     => $theme->file === '',
                'from'      => self::placeOf($theme),
                'basedOn'   => $theme->parent?->title ?? '',
                'isWebsite' => $name === $this->website(),
                'apps'      => self::named($this->appsWith($name)),
                'values'    => $theme->variables(false),
            ];
        }

        // One in a file has the same name, and files come first.
        $hidden = array_filter($this->themes()->own(), fn (object $row) => $this->themes()->get($row->name)?->file !== '');

        return [
            'items'  => $items,
            'hidden' => array_values(array_map(static fn (object $row) => ['name' => $row->name, 'title' => $row->title], $hidden)),
            'apps'   => self::named($this->apps()),
        ];
    }

    public function get(array $input, User $user): array
    {
        $row = $this->one($input);

        return [
            'name'    => $row->name,
            'title'   => $row->title,
            'version' => self::version($row),
            'form'    => $this->settings($row),
            'colors'  => ThemeSettings::colors(),
            'apps'    => self::named($this->apps()),
            // Do colours that nobody chose come from the site template?
            'follows' => ComponentHelper::getParams('com_joomcck')->get('color_mode', ThemeRegistry::MODES[0]) === ThemeRegistry::MODES[0],
        ];
    }

    /** How it looks, for the preview. Nothing is saved. */
    public function draw(array $input, User $user): array
    {
        $row   = $this->one($input);
        $data  = $this->checked($this->settings($row), (array) ($input['values'] ?? []), $user, false);
        $theme = $this->themes()->draft($row->name, ['based_on' => $data['based_on']] + self::stored($data, self::params($row)));
        $mode  = ($input['follows'] ?? false) === true ? ThemeRegistry::MODES[0] : '';

        return [
            'css'   => [
                'light' => ThemeRegistry::css($theme, $mode ?: 'light', 'light'),
                'dark'  => ThemeRegistry::css($theme, $mode ?: 'dark', 'dark'),
            ],
            // The own CSS of the themes below it.
            'files' => array_values(array_map(ThemeRegistry::url(...), ThemeRegistry::files($theme))),
            // What an empty answer stands for.
            'base'  => $theme->parent->variables($mode !== ''),
        ];
    }

    /** A new one: based on a theme that is a file, or a copy of an own one. */
    public function add(array $input, User $user): array
    {
        $title = trim((string) (\is_string($input['title'] ?? null) ? $input['title'] : ''));
        $from  = $this->themes()->get(\is_string($input['from'] ?? null) ? $input['from'] : '') ?? throw new ApiError(404, Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'));

        if ($title === '') {
            throw ApiError::inForm(422, ['title' => [Text::sprintf('COM_JOOMCCK_ERROR_REQUIRED', Text::_('JGLOBAL_TITLE'))]]);
        }

        $own = $from->file === '' ? $this->themes()->own()[$from->name] : null;

        return ['name' => $this->create('', $title, $own->based_on ?? $from->name, $own ? self::params($own) : [], $user)];
    }

    public function save(array $input, User $user): array
    {
        $row  = $this->one($input);
        $seen = $input['version'] ?? null;

        // Somebody who had it open before the last change would undo that without seeing it.
        if ($seen !== null && $seen !== self::version($row)) {
            throw new ApiError(409, Text::_('COM_JOOMCCK_ERROR_FORM_CHANGED'));
        }

        $data = $this->checked($this->settings($row), (array) ($input['values'] ?? []), $user, false);

        $this->store($this->row('Theme', (int) $row->id), ['title' => $data['title'], 'based_on' => $data['based_on'], 'params' => self::stored($data, self::params($row))], $user);
        $this->themes()->reset();

        return ['title' => $data['title'], 'version' => self::version($this->themes()->own()[$row->name])];
    }

    public function delete(array $input, User $user): array
    {
        $row = $this->one($input);

        // Which theme the website has is an option of the component, and not for everybody who builds Apps.
        if ($row->name === $this->website() && $this->themes()->get($row->name)?->file === '') {
            throw new ApiError(422, Text::_('COM_JOOMCCK_ERROR_THEME_WEBSITE'));
        }

        $this->transaction(function () use ($row, $user): void {
            // Those based on it stay as they look now.
            foreach ($this->themes()->own() as $other) {
                if ($other->based_on === $row->name) {
                    $this->store($this->row('Theme', (int) $other->id), ['based_on' => $row->based_on, 'params' => self::over(self::params($row), self::params($other))], $user);
                }
            }

            foreach ($this->appsWith($row->name) as $app) {
                $params = clone $app->params;
                $params->set('theme', '');
                $one = (object) ['id' => $app->id, 'params' => (string) $params];
                $this->db->updateObject('#__joomcck_apps', $one, 'id');
            }

            $id    = (int) $row->id;
            $query = $this->db->createQuery()
                ->delete($this->db->quoteName('#__joomcck_themes'))
                ->where($this->db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER);
            $this->db->setQuery($query)->execute();
        });

        $this->structure()->reset();
        $this->themes()->reset();

        return ['ok' => true];
    }

    /** The content of its theme.json. What it is based on goes into it when that is only here. */
    public function export(array $input, User $user): array
    {
        return ['name' => $this->one($input)->name, 'theme' => $this->file($this->one($input))];
    }

    public function import(array $input, User $user): array
    {
        $sent = \is_array($input['theme'] ?? null) ? $input['theme'] : [];
        $data = Theme::known($sent);

        if (array_filter($data) === []) {
            throw new ApiError(422, Text::_('COM_JOOMCCK_IMPORT_NOT_A_THEME'));
        }

        $title = \is_string($sent['name'] ?? null) ? trim(strip_tags($sent['name'])) : '';
        $base  = \is_string($sent['based_on'] ?? null) ? $sent['based_on'] : ThemeRegistry::STANDARD;
        $known = $this->themes()->get($base) !== null;

        return [
            'name'  => $this->create(\is_string($input['name'] ?? null) ? $input['name'] : '', mb_substr($title, 0, 255) ?: Text::_('COM_JOOMCCK_THEME'), $known ? $base : ThemeRegistry::STANDARD, $data, $user),
            'notes' => $known ? [] : [Text::sprintf('COM_JOOMCCK_IMPORT_THEME_BASE', $base)],
        ];
    }

    /** The own theme of an App for the file of that App, or null. */
    public function exportFor(AppDefinition $app): ?array
    {
        $row = $this->themes()->own()[(string) $app->params->get('theme')] ?? null;

        return $row === null || $this->themes()->get($row->name)->file !== '' ? null : ['name' => $row->name, 'theme' => $this->file($row)];
    }

    /**
     * The theme that came with an App. One that is here already is not made again, and never changed.
     *
     * @return string Its name here
     */
    public function importFor(array $sent, User $user): string
    {
        $name  = \is_string($sent['name'] ?? null) ? $sent['name'] : '';
        $here  = $this->themes()->own()[$name] ?? null;
        $theme = \is_array($sent['theme'] ?? null) ? $sent['theme'] : [];

        // A file of this name was put here for this very purpose.
        if (($this->themes()->get($name)?->file ?? '') !== '' || ($here !== null && Theme::known($this->file($here)) == Theme::known($theme))) {
            return $name;
        }

        return $this->import(['name' => $name, 'theme' => $theme], $user)['name'];
    }

    private function create(string $name, string $title, string $basedOn, array $params, User $user): string
    {
        $taken = array_keys($this->themes()->titles() + $this->themes()->own());
        $name  = Names::alias(mb_substr($name, 0, 50), mb_substr($title, 0, 50), static fn (string $one) => \in_array($one, $taken, true));
        // Titles in other scripts can become letters no folder should have.
        $name = preg_match('/^[a-z0-9_-]{1,60}$/', $name) ? $name : Names::alias('theme', '', static fn (string $one) => \in_array($one, $taken, true));

        $this->store($this->table('Theme'), ['name' => $name, 'title' => $title, 'based_on' => $basedOn, 'params' => $params + self::BLANK], $user);
        $this->themes()->reset();

        return $name;
    }

    private function one(array $input): object
    {
        return $this->themes()->own()[\is_string($input['name'] ?? null) ? $input['name'] : ''] ?? throw new ApiError(404, Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'));
    }

    private function settings(object $row): SettingsForm
    {
        $params = self::params($row);
        $colors = array_map(static fn (array $pair) => ['light' => $pair[0], 'dark' => $pair[1]], $params['colors']);

        return new SettingsForm((new ThemeSettings($this->themes()))->form($row->name, $params), ['title' => $row->title, 'based_on' => $row->based_on, 'colors' => $colors, 'sizes' => $params['sizes']]);
    }

    /** What the form says, as it is stored. What the form does not know, such as a value of an own theme.css, stays. */
    private static function stored(array $data, array $before): array
    {
        $colors = array_map(static fn (array $color) => [(string) ($color['light'] ?? ''), (string) ($color['dark'] ?? '')], $data['colors']);

        return Theme::known([
            'colors' => $colors + $before['colors'],
            'sizes'  => array_map('strval', $data['sizes']) + $before['sizes'],
            'follow' => $before['follow'],
        ]);
    }

    /** @return array{colors: array, sizes: array, follow: array} */
    private static function params(object $row): array
    {
        return Theme::known((array) json_decode((string) $row->params, true));
    }

    /** One theme on top of another. */
    private static function over(array $below, array $above): array
    {
        $pairs = static function (array $low, array $high): array {
            foreach ($low as $name => $pair) {
                $high[$name] = [($high[$name][0] ?? '') ?: $pair[0], ($high[$name][1] ?? '') ?: $pair[1]];
            }

            return $high;
        };

        return [
            'colors' => $pairs($below['colors'], $above['colors']),
            'sizes'  => $above['sizes'] + $below['sizes'],
            // A colour the upper theme has is its own, wherever light and dark come from.
            'follow' => $pairs(array_diff_key($below['follow'], $above['colors']), $above['follow']),
        ];
    }

    private function file(object $row): array
    {
        $data = self::params($row);
        $base = $row->based_on;

        while ($this->themes()->get($base)?->file === '') {
            $below = $this->themes()->own()[$base];
            $data  = self::over(self::params($below), $data);
            $base  = $below->based_on;
        }

        return ['name' => $row->title, 'based_on' => $base] + array_filter($data);
    }

    private static function version(object $row): string
    {
        return md5(json_encode([$row->title, $row->based_on, $row->params]));
    }

    /** All of them: who builds Apps can open every App. @return AppDefinition[] */
    private function apps(): array
    {
        return array_filter(array_map(fn (int $id) => $this->structure()->app($id), $this->structure()->appIds()));
    }

    /** @return AppDefinition[] */
    private function appsWith(string $name): array
    {
        return array_filter($this->apps(), static fn (AppDefinition $app) => $app->params->get('theme') === $name);
    }

    /** @param AppDefinition[] $apps */
    private static function named(array $apps): array
    {
        return array_values(array_map(static fn (AppDefinition $app) => ['id' => $app->id, 'title' => $app->title], $apps));
    }

    private function website(): string
    {
        return (string) (ComponentHelper::getParams('com_joomcck')->get('theme') ?: ThemeRegistry::STANDARD);
    }

    /** Where a theme comes from: a template, an App package, or JoomCCK. */
    private static function placeOf(Theme $theme): string
    {
        return match (1) {
            preg_match('~/templates/([^/]+)/html/~', strtr($theme->file, '\\', '/'), $part) => Text::sprintf('COM_JOOMCCK_THEME_FROM_TEMPLATE', $part[1]),
            preg_match('~/media/plg_joomcckapps_([^/]+)/~', strtr($theme->file, '\\', '/'), $part) => Text::sprintf('COM_JOOMCCK_THEME_FROM_PACKAGE', $part[1]),
            default => $theme->file === '' ? '' : 'JoomCCK',
        };
    }

    private function themes(): ThemeRegistry
    {
        return $this->container->get(ThemeRegistry::class);
    }
}

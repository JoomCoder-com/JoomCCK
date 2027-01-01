<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Api;

use JoomCoder\Component\Joomcck\Administrator\Form\BlockKind;
use JoomCoder\Component\Joomcck\Administrator\Form\DraftSeal;
use JoomCoder\Component\Joomcck\Administrator\Form\FormLayout;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Form\InvalidLayout;
use JoomCoder\Component\Joomcck\Administrator\Form\SettingsForm;
use JoomCoder\Component\Joomcck\Administrator\Structure\Arrangement;
use JoomCoder\Component\Joomcck\Administrator\Structure\Names;
use JoomCoder\Component\Joomcck\Administrator\Structure\Translations;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\UserGroupsHelper;
use Joomla\CMS\Language\LanguageHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * What the builder can do with everything that is arranged in it. The forms of a content type and the filters of an App
 * each say what can be asked, and what can be set.
 */
abstract class ArrangementActions extends Actions
{
    /** Without an answer to these nothing can be saved, so nobody can take them out. */
    protected const ALWAYS = [];

    /** One of the kinds of Arrangement. */
    abstract protected function kind(): string;

    /** The number of the content type or App a request is about, or a 404. */
    abstract protected function subjectId(array $input): int;

    /** @return array<string, Input> What can be asked now, by path */
    abstract protected function questions(int $subjectId): array;

    /**
     * What can be asked, also what is switched off now: its place is kept for when it comes back.
     *
     * @param array<string, Input> $inputs
     * @param array[]              $blocks Where something may be that is only made by being there
     *
     * @return string[]
     */
    abstract protected function paths(int $subjectId, array $inputs, array $blocks): array;

    abstract protected function layout(int $subjectId): FormLayout;

    abstract protected function settings(Arrangement $one): SettingsForm;

    /** What a new one starts with. @return array{blocks: array[], values: array<string, mixed>} */
    abstract protected function start(): array;

    /** The name of the one that is always there. */
    abstract protected function mainTitle(): string;

    /** @return array<string, mixed> What its list shows of it, next to its name */
    abstract protected function about(Arrangement $one): array;

    public function add(array $input, User $user): array
    {
        $subjectId = $this->subjectId($input);
        $title     = trim((string) (\is_string($input['title'] ?? null) ? $input['title'] : ''));

        if ($title === '') {
            throw ApiError::inForm(422, ['title' => [Text::sprintf('COM_JOOMCCK_ERROR_REQUIRED', Text::_('JGLOBAL_TITLE'))]]);
        }

        $from   = $this->structure()->arrangement($this->kind(), $subjectId, \is_string($input['from'] ?? null) ? $input['from'] : '');
        $start  = $this->start();
        $blocks = $from === null
            ? $start['blocks']
            : $this->layout($subjectId)->complete($from, $this->paths($subjectId, $this->questions($subjectId), $from->blocks));
        $one    = Arrangement::blank($this->kind(), $subjectId, $title, '');
        $data   = $this->checked($this->settings($one), ['title' => $title, 'state' => '1'] + $start['values'], $user, true);

        return $this->write($one, $data, ['blocks' => $blocks, 'inputs' => $from->inputs ?? [], 'unused' => []], $user);
    }

    public function save(array $input, User $user): array
    {
        $one  = $this->one($input);
        $seen = $input['version'] ?? null;

        // Somebody who had it open before the last change would undo that without seeing it.
        if ($seen !== null && $seen !== self::version($one)) {
            throw new ApiError(409, Text::_('COM_JOOMCCK_ERROR_FORM_CHANGED'));
        }

        $data   = $this->checked($this->settings($one), (array) ($input['values'] ?? []), $user, $one->id === 0);
        $layout = \is_array($input['layout'] ?? null) ? $this->read($one->subjectId, $input['layout']) : self::stored($one);

        return $this->write($one, $data, $layout, $user);
    }

    /** What somebody builds, checked and sealed: the website itself draws it, with its template, its texts and its own files. */
    public function draw(array $input, User $user): array
    {
        $one = $this->one($input);

        return ['sealed' => (new DraftSeal(Factory::getApplication()))->seal([
            'kind'     => $this->kind(),
            'subject'  => $one->subjectId,
            'alias'    => $one->alias,
            'layout'   => $this->read($one->subjectId, (array) ($input['layout'] ?? []), true),
            'params'   => $this->tried($one, $input['values'] ?? null),
            'app'      => (int) ($input['appId'] ?? 0),
            'language' => \in_array($input['language'] ?? null, array_column(self::languages(), 'tag'), true) ? $input['language'] : '',
        ], (int) $user->id)];
    }

    /** The settings as they are typed now. Mistakes do not matter: nothing is stored, and what is shown is cleaned. */
    private function tried(Arrangement $one, mixed $values): Registry
    {
        return \is_array($values) ? new Registry($this->settings($one)->change($values)->get('params', [])) : $one->params;
    }

    /** The order in which they are tried or shown; the main one has its own place. */
    public function order(array $input, User $user): array
    {
        $ids   = array_map('intval', array_filter((array) ($input['ids'] ?? []), 'is_scalar'));
        $known = array_filter(array_column($this->structure()->arrangements($this->kind(), $this->subjectId($input)), 'id'));

        foreach (array_values(array_unique(array_intersect($ids, $known))) as $ordering => $id) {
            $row = (object) ['id' => $id, 'ordering' => $ordering + 1];
            $this->db->updateObject('#__joomcck_arrangements', $row, 'id');
        }

        $this->structure()->reset();

        return ['ok' => true];
    }

    /** Takes one away. Of the main one, only what was changed. */
    public function delete(array $input, User $user): array
    {
        $id = $this->one($input)->id;

        if ($id > 0) {
            $query = $this->db->createQuery()
                ->delete($this->db->quoteName('#__joomcck_arrangements'))
                ->where($this->db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER);
            $this->db->setQuery($query)->execute();
            $this->structure()->reset();
        }

        return ['ok' => true];
    }

    /** @return array[] For a list, the main one first */
    public function rows(int $subjectId): array
    {
        return array_map(fn (Arrangement $one) => [
            'id'     => $one->id,
            'alias'  => $one->alias,
            'title'  => $one->isMain() ? $this->mainTitle() : $one->title,
            'isMain' => $one->isMain(),
            'state'  => $one->state,
        ] + $this->about($one), $this->structure()->arrangements($this->kind(), $subjectId));
    }

    /**
     * What a file says, made by export().
     *
     * @return string|null A user group this site does not have. It stays unpublished then, until someone looks at it.
     */
    public function import(int $subjectId, array $sent, User $user): ?string
    {
        $ids     = array_flip(array_map(static fn (object $group) => (string) $group->title, UserGroupsHelper::getInstance()->getAll()));
        $params  = \is_array($sent['params'] ?? null) ? $sent['params'] : [];
        $named   = array_filter((array) ($params['groups'] ?? []), 'is_string');
        $strange = array_values(array_diff($named, array_keys($ids)))[0] ?? null;

        $sent['params'] = ['groups' => array_values(array_map('strval', array_intersect_key($ids, array_flip($named))))] + $this->ownParams($params);
        $sent['state']  = (string) ($strange === null ? (int) ($sent['state'] ?? 1) : 0);

        $layout = $this->read($subjectId, (array) ($sent['layout'] ?? []));
        $one    = Arrangement::blank($this->kind(), $subjectId, '', ($sent['alias'] ?? '') === Arrangement::MAIN ? Arrangement::MAIN : '');

        $this->write($one, $this->checked($this->settings($one), array_diff_key($sent, ['layout' => 0]), $user, true), $layout, $user);

        return $strange;
    }

    /** Everything the builder needs. */
    protected function builder(Arrangement $one, array $questions, array $inputs): array
    {
        $layout  = $this->layout($one->subjectId);
        $blocks  = $layout->complete($one, $this->paths($one->subjectId, $inputs, $one->blocks));
        // Texts in a language that is gone from the website can still be changed, and taken away.
        $written = FormLayout::languagesIn([$one->blocks, $one->inputs]);

        return [
            'title'     => $one->isMain() ? $this->mainTitle() : $one->title,
            'alias'     => $one->alias,
            'isMain'    => $one->isMain(),
            'isChanged' => $one->id > 0,
            'version'   => self::version($one),
            'settings'  => $this->settings($one),
            'layout'    => ['blocks' => $blocks, 'inputs' => (object) $one->inputs],
            'words'     => (object) FormLayout::wordsIn([$blocks, $one->inputs]),
            'questions' => array_map(static fn (array $question) => self::inLanguages($question, $written), $questions),
            'languages' => self::languages(),
            'kinds'     => array_values(array_map(static fn (BlockKind $kind) => [
                'name'  => $kind->name,
                'title' => $kind->title,
                'icon'  => $kind->icon,
                'holds' => $kind->holds,
                'form'  => $kind->settings === [] ? null : $kind->form([Translations::KEY => $written]),
            ], $layout->kinds())),
        ];
    }

    /** What the builder shows of one question. */
    protected function question(FormLayout $layout, string $path, ?Input $input, string $label, string $kind, string $icon): array
    {
        $isAlways = \in_array($path, static::ALWAYS, true);

        return [
            'path'       => $path,
            'label'      => $input?->labelText() ?? $label,
            'kind'       => $kind,
            'icon'       => $icon,
            'isOn'       => $input !== null,
            'isRequired' => $input?->isAlwaysRequired() ?? false,
            'isAlways'   => $isAlways,
            'answers'    => match (true) {
                $input === null                                                     => 'any',
                $input->choices() !== null                                          => 'choice',
                $input->is === 'number'                                             => 'number',
                \in_array($input->is, ['text', 'email', 'textarea', 'words'], true) => 'text',
                default                                                             => 'any',
            },
            'choices'    => $input?->choices() ?? [],
            'isMultiple' => $input?->isMultiple() ?? false,
            'fillsWith'  => $input?->fillsWith() ?? '',
            'canFill'    => $this->kind() === Arrangement::FORM,
            'hasText'    => $input?->hasText() ?? false,
            'form'       => $layout->questionSettings($input ?? Input::text($path), $isAlways),
        ];
    }

    protected function one(array $input): Arrangement
    {
        $alias = \is_string($input['alias'] ?? null) ? $input['alias'] : Arrangement::MAIN;

        return $this->structure()->arrangement($this->kind(), $this->subjectId($input), $alias)
            ?? throw new ApiError(404, Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'));
    }

    /** What the builder sent, checked. @param bool $withKeys For a preview, where every part has its name */
    protected function read(int $subjectId, array $sent, bool $withKeys = false): array
    {
        return $this->readWith($subjectId, $sent, $this->questions($subjectId), $withKeys);
    }

    /** @param array<string, Input> $inputs */
    final protected function readWith(int $subjectId, array $sent, array $inputs, bool $withKeys): array
    {
        try {
            return $this->layout($subjectId)->read($sent, $this->paths($subjectId, $inputs, (array) ($sent['blocks'] ?? [])), static::ALWAYS, $withKeys, $inputs);
        } catch (InvalidLayout $error) {
            throw ApiError::inForm(422, $error->errors);
        }
    }

    protected function write(Arrangement $one, array $data, array $layout, User $user): array
    {
        $data += ['title' => '', 'alias' => ''];
        $data  = [
            'alias'      => $one->isMain() ? Arrangement::MAIN : $this->freeAlias($one, $data['alias'], $data['title']),
            'layout'     => json_encode($layout, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'kind'       => $this->kind(),
            'subject_id' => $one->subjectId,
        ] + $data;

        if ($one->id === 0) {
            $data['ordering'] = \count($this->structure()->arrangements($this->kind(), $one->subjectId));
        }

        $this->store($this->row('Arrangement', $one->id), $data, $user);

        return [
            'alias'   => $data['alias'],
            'version' => self::version($this->structure()->arrangement($this->kind(), $one->subjectId, $data['alias'])),
        ];
    }

    /** Only where the parts are, and some of the settings. */
    protected function rewrite(Arrangement $one, array $layout, array $params = []): void
    {
        $row = (object) (['id' => $one->id, 'layout' => json_encode($layout, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]
            + ($params === [] ? [] : ['params' => json_encode($params + $one->params->toArray(), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]));
        $this->db->updateObject('#__joomcck_arrangements', $row, 'id');
    }

    /** The settings of a file that make sense on another site. */
    protected function ownParams(array $params): array
    {
        return $params;
    }

    /**
     * One of them for a file. The groups are named, since their numbers differ from site to site; rules about what has
     * other numbers there, and pictures that only this site has, stay here.
     *
     * @param string[] $local The questions whose answers are numbers of this site
     */
    protected function portable(Arrangement $one, array $local): array
    {
        $groups   = array_map(static fn (object $group) => $group->title, UserGroupsHelper::getInstance()->getAll());
        $portable = static function (array $blocks) use (&$portable): array {
            $isElsewhere = static fn (array $props): bool => preg_match('~^https?://~i', $props['picture']['imagefile'] ?? '') === 1;
            $kept        = array_filter($blocks, static fn (array $block) => $block['is'] !== 'picture' || $isElsewhere($block['props'] ?? []));

            foreach ($kept as $i => $block) {
                if ($block['is'] === 'picture' && isset($block['props'][Translations::KEY])) {
                    $kept[$i]['props'][Translations::KEY] = array_filter($block['props'][Translations::KEY], $isElsewhere);
                }
            }

            return array_values(array_map(static fn (array $block) => isset($block['blocks']) ? ['blocks' => $portable($block['blocks'])] + $block : $block, $kept));
        };

        return [
            'alias'  => $one->alias,
            'title'  => $one->title,
            'state'  => $one->state,
            'params' => [
                'groups' => array_values(array_intersect_key($groups, array_flip(array_map('intval', (array) $one->params->get('groups', []))))),
            ] + $this->ownParams($one->params->toArray()),
            'layout' => FormLayout::withoutRulesAbout(['blocks' => $portable($one->blocks)] + self::stored($one), $local),
        ];
    }

    /**
     * With what can be written in every language of the website.
     *
     * @param array $question From question()
     * @param array $written  The languages there is something in: see FormLayout::languagesIn()
     */
    protected static function inLanguages(array $question, array $written = []): array
    {
        return ['form' => new SettingsForm($question['form'], [Translations::KEY => $written], Translations::KEY)] + $question;
    }

    /** @return array[] What the preview can speak: nothing to choose on a website in one language */
    private static function languages(): array
    {
        $languages = LanguageHelper::getContentLanguages(orderField: 'ordering');
        $metadata  = LanguageHelper::getInstalledLanguages(0, true);

        return \count($languages) < 2 ? [] : array_values(array_map(static fn (object $language) => [
            'tag'   => $language->lang_code,
            'title' => $language->title,
            'isRtl' => (bool) ($metadata[$language->lang_code]->metadata['rtl'] ?? false),
        ], $languages));
    }

    protected static function stored(Arrangement $one): array
    {
        return ['blocks' => $one->blocks, 'inputs' => $one->inputs, 'unused' => $one->unused];
    }

    /** @return array<string, mixed> What is set, as the settings form has it */
    protected static function values(Arrangement $one): array
    {
        return $one->id > 0 ? ['title' => $one->title, 'alias' => $one->alias, 'state' => $one->state, 'params' => $one->params->toArray()] : [];
    }

    /** Another one after every change. */
    private static function version(Arrangement $one): string
    {
        return md5(json_encode([$one->title, $one->alias, $one->state, self::stored($one), $one->params]));
    }

    private function freeAlias(Arrangement $one, string $wanted, string $title): string
    {
        // The main one is there, and keeps its name, also while nobody has changed it.
        $others = array_filter($this->structure()->arrangements($this->kind(), $one->subjectId), static fn (Arrangement $other) => $other->isMain() || $other->id !== $one->id);
        $taken  = array_column($others, 'alias');

        return Names::alias(mb_substr($wanted ?: $one->alias, 0, 60), mb_substr($title, 0, 60), static fn (string $alias) => \in_array($alias, $taken, true));
    }
}

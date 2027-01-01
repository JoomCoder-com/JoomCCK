<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

use JoomCoder\Component\Joomcck\Administrator\Access\People;
use JoomCoder\Component\Joomcck\Administrator\Access\Policy;
use JoomCoder\Component\Joomcck\Administrator\Form\Answers;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Form\Moment;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\TypeDefinition;
use Joomla\CMS\Application\ApplicationHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** The questions about a record that are not about its content: when and for whom it shows, whose it is, its address. */
final class RecordDetails
{
    /** Search engines only know these. */
    private const ROBOTS = ['noindex, follow', 'index, nofollow', 'noindex, nofollow'];

    /** What is kept with the record under its own name. */
    private const PARAMS = ['robots', 'keywords'];

    private const MOMENTS = ['publish_up', 'publish_down', 'featured_down'];

    public function __construct(private readonly Policy $policy, private readonly People $people)
    {
    }

    /** @return array<string, Input> The questions this person may answer, by path */
    public function of(AppDefinition $app, TypeDefinition $type, ?Record $record, User $user): array
    {
        // You can only give a view level you have yourself.
        $levels = fn (int $level): bool => $this->policy->inLevel($user, $level) || $level === $record?->access;

        return array_filter(
            $this->make($record, $record->createdBy ?? (int) $user->id, $levels),
            fn (string $path) => $this->policy->canSet($user, $path, $app, $type),
            ARRAY_FILTER_USE_KEY
        );
    }

    /** @return array<string, Input> All of them, for the people who build forms */
    public function all(?User $user = null): array
    {
        return $this->make(null, (int) $user?->id, static fn () => true);
    }

    /** @return array<string, string> The answers there are; for a new record those it starts with */
    public function answers(?AppDefinition $app, TypeDefinition $type, ?Record $record, ?User $user = null): array
    {
        return [
            'state'         => (string) ($record->state ?? 1),
            'access'        => (string) ($record->access ?? $type->params->get('default_access', 1)),
            'featured'      => (string) (int) ($record->featured ?? false),
            'publish_up'    => Moment::typed($record?->publishUp),
            'publish_down'  => Moment::typed($record?->publishDown),
            'featured_down' => Moment::typed($record?->featuredDown),
            'language'      => $record->language ?? self::languageOfNew($app),
            'created_by'    => (string) ($record->createdBy ?? (int) $user?->id ?: ''),
            'alias'         => $record !== null && self::hasOwnAlias($record) ? $record->alias : '',
            'metadesc'      => $record->metadesc ?? '',
            'keywords'      => $record->keywords ?? '',
            'robots'        => $record->robots ?? '',
        ];
    }

    /**
     * Says what is wrong with answers that fit on their own.
     *
     * @param callable(string): bool $isAsked
     */
    public function check(Answers $data, callable $isAsked, ?Record $record): void
    {
        $stored = ['publish_up' => $record?->publishUp, 'publish_down' => $record?->publishDown];

        foreach (self::MOMENTS as $path) {
            if ($isAsked($path) && !$data->isRefused($path)) {
                $stored[$path] = self::moment($data->get($path));

                if ($stored[$path] === false) {
                    $data->refuse($path, Text::_('COM_JOOMCCK_RULE_MOMENT'));
                }
            }
        }

        $end = $isAsked('publish_down') ? 'publish_down' : 'publish_up';

        if ($isAsked($end) && !$data->isRefused($end) && $stored['publish_up'] && $stored['publish_down'] && $stored['publish_down'] <= $stored['publish_up']) {
            $data->refuse($end, Text::_('COM_JOOMCCK_ERROR_ENDS_EARLY'));
        }

        $author = (string) $data->get('created_by');

        // Somebody who is gone can stay the author of what is there.
        if ($isAsked('created_by') && $author !== '' && (int) $author !== $record?->createdBy && (!ctype_digit($author) || $this->people->name((int) $author) === null)) {
            $data->refuse('created_by', Text::_('COM_JOOMCCK_ERROR_PERSON'));
        }
    }

    /**
     * What these answers change in the row of the record. What is not asked stays as it is.
     *
     * @param callable(string): bool $isAsked
     *
     * @return array<string, mixed> "params" holds only what is different there
     */
    public function row(AppDefinition $app, Answers $data, callable $isAsked, ?Record $record): array
    {
        $row = ['alias' => $this->alias($record, (string) $data->get('title'), $isAsked('alias') ? (string) $data->get('alias') : null)];

        foreach (self::MOMENTS as $path) {
            if ($isAsked($path)) {
                $row[$path] = self::moment($data->get($path)) ?: null;
            }
        }

        if ($isAsked('language')) {
            $row['language'] = (string) $data->get('language');
        } elseif ($record === null) {
            $row['language'] = self::languageOfNew($app);
        }

        if ($isAsked('metadesc')) {
            $row['metadesc'] = (string) $data->get('metadesc');
        }

        if ($isAsked('created_by')) {
            $row['created_by'] = (int) $data->get('created_by');
        }

        foreach (self::PARAMS as $path) {
            if ($isAsked($path)) {
                $row['params'][$path] = (string) $data->get($path);
            }
        }

        return $row;
    }

    /** The end of an address. Something without a letter that can stand there gets the time. */
    public static function aliasOf(string $text): string
    {
        $alias = mb_substr(ApplicationHelper::stringURLSafe($text), 0, 191);

        return trim($alias, '-') !== '' ? $alias : Factory::getDate()->format('Y-m-d-H-i-s');
    }

    /** One that search engines know, or '' for the same as the rest of the website. */
    public static function robots(string $text): string
    {
        $text = implode(', ', preg_split('/[\s,]+/', strtolower($text), -1, PREG_SPLIT_NO_EMPTY));

        return \in_array($text, self::ROBOTS, true) ? $text : '';
    }

    /** What is written in the language of the page belongs there, when the App keeps its languages apart. */
    private static function languageOfNew(?AppDefinition $app): string
    {
        $cms = Factory::getApplication();

        return $app?->params->get('record_languages') === 'own' && $cms->isClient('site') && Multilanguage::isEnabled()
            ? $cms->getLanguage()->getTag()
            : '*';
    }

    /** An address somebody wrote stays. Any other follows the title. */
    private function alias(?Record $record, string $title, ?string $own): string
    {
        if ((string) $own !== '') {
            return self::aliasOf($own);
        }

        $hasOwn = $record !== null && self::hasOwnAlias($record);
        $stays  = $hasOwn ? $own === null : $record?->title === $title;

        return $stays && $record->alias !== '' ? $record->alias : self::aliasOf($title);
    }

    private static function hasOwnAlias(Record $record): bool
    {
        // One made of a time says nothing about a title without letters.
        return $record->alias !== '' && $record->alias !== self::aliasOf($record->title)
            && !(trim(ApplicationHelper::stringURLSafe($record->title), '-') === '' && preg_match('/^\d{4}(-\d{2}){5}$/', $record->alias));
    }

    /** @return string|false|null As it is stored, null for none, false for one that does not exist */
    private static function moment(mixed $typed): string|false|null
    {
        $typed = substr((string) $typed, 0, 16);

        return $typed === '' ? null : Moment::stored($typed) ?? false;
    }

    /**
     * @param int                 $author Whose record it is now
     * @param callable(int): bool $levels Is this view level offered?
     *
     * @return array<string, Input>
     */
    private function make(?Record $record, int $author, callable $levels): array
    {
        $states = ['1' => Text::_('JPUBLISHED'), '0' => Text::_('JUNPUBLISHED'), '2' => Text::_('JARCHIVED')]
            + ($record?->state === -2 ? ['-2' => Text::_('JTRASHED')] : []);
        $open   = array_filter(HTMLHelper::_('access.assetgroups'), static fn (object $level) => $levels((int) $level->value));
        $person = $author > 0 ? [$author => $this->people->name($author) ?? '#' . $author] : [];

        $made = [
            'state'         => Input::choice('state')->label(Text::_('JSTATUS'))->look('select')->required()->options($states),
            'access'        => Input::choice('access')->label(Text::_('JFIELD_ACCESS_LABEL'))->look('select')->required()
                ->options(array_column($open, 'text', 'value')),
            'featured'      => Input::yesNo('featured')->label(Text::_('JFEATURED'))->required(),
            'publish_up'    => Input::date('publish_up', withTime: true)->label(Text::_('JGLOBAL_FIELD_PUBLISH_UP_LABEL')),
            'publish_down'  => Input::date('publish_down', withTime: true)->label(Text::_('JGLOBAL_FIELD_PUBLISH_DOWN_LABEL')),
            'language'      => $this->language($record),
            'featured_down' => Input::date('featured_down', withTime: true)->label(Text::_('COM_JOOMCCK_FEATURED_DOWN')),
            // Who it can be is checked when it is saved: this list only has the one it is now.
            'created_by'    => Input::choice('created_by')->label(Text::_('JAUTHOR'))->look('search')->options($person, true)
                ->placeholder(Text::_('COM_JOOMCCK_PERSON_TYPE')),
            'alias'         => Input::text('alias')->label(Text::_('JFIELD_ALIAS_LABEL'))->help(Text::_('COM_JOOMCCK_ALIAS_HELP'))->max(191)
                ->placeholder($record !== null && !self::hasOwnAlias($record) ? $record->alias : ''),
            'metadesc'      => Input::textarea('metadesc', 3)->label(Text::_('JFIELD_META_DESCRIPTION_LABEL'))->help(Text::_('COM_JOOMCCK_METADESC_HELP'))->max(320),
            'keywords'      => Input::text('keywords')->label(Text::_('JFIELD_META_KEYWORDS_LABEL'))->max(255),
            'robots'        => Input::choice('robots')->label(Text::_('COM_JOOMCCK_ROBOTS'))->look('select')->options([
                ''                  => Text::_('COM_JOOMCCK_ROBOTS_SAME'),
                'noindex, follow'   => Text::_('COM_JOOMCCK_ROBOTS_HIDE'),
                'index, nofollow'   => Text::_('COM_JOOMCCK_ROBOTS_NO_LINKS'),
                'noindex, nofollow' => Text::_('COM_JOOMCCK_ROBOTS_NOTHING'),
            ]),
        ];

        return array_filter($made);
    }

    /** A website in one language has nothing to choose. */
    private function language(?Record $record): ?Input
    {
        $now = $record->language ?? '*';

        if (!Multilanguage::isEnabled() && $now === '*') {
            return null;
        }

        $all = ['*' => Text::_('JALL')] + array_column(HTMLHelper::_('contentlanguage.existing'), 'text', 'value');

        return Input::choice('language')->label(Text::_('JFIELD_LANGUAGE_LABEL'))->look('select')->required()->options($all + [$now => $now]);
    }
}

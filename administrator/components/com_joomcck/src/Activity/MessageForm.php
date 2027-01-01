<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Activity;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Access\Policy;
use JoomCoder\Component\Joomcck\Administrator\Form\Block;
use JoomCoder\Component\Joomcck\Administrator\Form\Form;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Record\CommentRules;
use JoomCoder\Component\Joomcck\Administrator\Record\InvalidRecord;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use Joomla\CMS\Language\LanguageHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** The form in which people say what they want to hear, and how often mails come. */
final class MessageForm
{
    public function __construct(
        private readonly StructureRepository $structure,
        private readonly Policy $policy,
        private readonly MessageStore $store
    ) {
    }

    public function build(User $user): Form
    {
        $choice    = $this->store->choice((int) $user->id);
        $languages = array_map(static fn (array $language) => (string) $language['nativeName'], LanguageHelper::getKnownLanguages(JPATH_SITE));
        $values    = ['schedule' => $choice->schedule, 'language' => isset($languages[$choice->language]) ? $choice->language : ''];
        $mails     = [
            Input::menu('schedule')->label(Text::_('COM_JOOMCCK_MESSAGES_SCHEDULE'))->help(Text::_('COM_JOOMCCK_MESSAGES_SCHEDULE_DESC'))->required()->options(array_combine(
                array_keys(MessageChoice::SCHEDULES),
                array_map(static fn (string $name) => Text::_('COM_JOOMCCK_MESSAGES_SCHEDULE_' . strtoupper($name)), array_keys(MessageChoice::SCHEDULES))
            )),
        ];

        if (\count($languages) > 1) {
            $mails[] = Input::menu('language')->label(Text::_('COM_JOOMCCK_MESSAGES_LANGUAGE'))->options(['' => Text::_('COM_JOOMCCK_MESSAGES_LANGUAGE_USUAL')] + $languages);
        }

        $boxes = [Block::box(Text::_('COM_JOOMCCK_MESSAGES_MAILS'), ...$mails)];
        $apps  = [];

        // Only Apps they have to do with: nobody reads through all the others.
        foreach (array_intersect($this->structure->appIds(), $this->store->appsOf((int) $user->id)) as $id) {
            $app = $this->structure->app($id);

            if ($app !== null && ($offered = $this->offered($app, $user)) !== []) {
                $values[self::path($app)] = array_values(array_filter(array_keys($offered), static fn (string $name) => $choice->wants(Happening::from($name), $app->id)));
                $apps[]                   = Block::fold($app->title, Input::choice(self::path($app))->multiple()->look('list')->label(Text::_('COM_JOOMCCK_MESSAGES_HEAR'))->options($offered));
            }
        }

        if ($apps !== []) {
            $boxes[] = Block::box(Text::_('COM_JOOMCCK_MESSAGES_WHAT'), ...$apps);
        }

        return (new Form(...$boxes))->fill($values);
    }

    /**
     * @param array<string, mixed> $input What was sent, as it came
     *
     * @throws InvalidRecord
     */
    public function save(array $input, User $user): void
    {
        $form    = $this->build($user);
        $answers = $form->read($input);
        $before  = $this->store->choice((int) $user->id);
        $muted   = $before->muted;

        if ($answers->errors() !== []) {
            throw new InvalidRecord($answers->errors());
        }

        foreach ($this->structure->appIds() as $id) {
            $app = $this->structure->app($id);

            // What was not asked stays as it was, also when it would be asked by now.
            if ($app !== null && \array_key_exists(self::path($app), $input) && $form->input(self::path($app)) !== null) {
                $offered    = array_map('strval', array_keys($this->offered($app, $user)));
                $muted[$id] = array_values(array_unique([...array_diff($muted[$id] ?? [], $offered), ...array_diff($offered, (array) $answers->get(self::path($app)))]));
            }
        }

        $this->store->choose(new MessageChoice((int) $user->id, (string) $answers->get('schedule'), (string) $answers->get('language', $before->language), $muted));
    }

    /** @return array<string, string> Name of what can happen => words, for what this person can hear of in this App */
    private function offered(AppDefinition $app, User $user): array
    {
        $rules = MessageRules::of($app);

        if (!$rules->canChoose() || !$this->policy->can($user, Ability::ViewApp, $app)) {
            return [];
        }

        // Without comments there is nothing to hear about them.
        $hasComments = array_filter($app->typeIds, fn (int $id) => CommentRules::of($this->structure->type($id))->areOn()) !== [];
        $isTeam      = ['record.waits' => Ability::ChangeState, 'comment.waits' => Ability::Moderate];
        $told        = array_filter($rules->told(), fn (Happening $what) => ($hasComments || !$what->isAboutComment()) && (!isset($isTeam[$what->value]) || $this->policy->can($user, $isTeam[$what->value], $app)));

        return array_combine(array_column($told, 'value'), array_map(static fn (Happening $what) => $what->title(), $told));
    }

    private static function path(AppDefinition $app): string
    {
        return 'app_' . $app->id;
    }
}

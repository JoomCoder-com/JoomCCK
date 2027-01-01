<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Settings;

use JoomCoder\Component\Joomcck\Administrator\Form\Block;
use JoomCoder\Component\Joomcck\Administrator\Form\Form;
use JoomCoder\Component\Joomcck\Administrator\Form\FormFrame;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Record\AfterSaving;
use JoomCoder\Component\Joomcck\Administrator\Structure\Arrangement;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** Who gets a form of a content type, what it is called, and what happens when it was saved. */
final class FormSettings
{
    public function __construct(private readonly StructureRepository $structure, private readonly Choices $choices)
    {
    }

    public function form(Arrangement $form): Form
    {
        // Everybody else gets the main form, so nobody has to say who.
        if ($form->isMain()) {
            return new Form(...Block::under('params', [$this->frame(), ...$this->afterSaving($form->subjectId)]));
        }

        return new Form(
            Block::box(
                Text::_('COM_JOOMCCK_TAB_GENERAL'),
                Input::text('title')->label(Text::_('JGLOBAL_TITLE'))->required()->max(255),
                Input::text('alias')->label(Text::_('JFIELD_ALIAS_LABEL'))->help(Text::_('COM_JOOMCCK_FORM_ALIAS_DESC'))->max(60),
                Input::menu('state')->label(Text::_('JSTATUS'))->required()->options($this->choices->states())->default(1)
            ),
            Block::box(
                Text::_('COM_JOOMCCK_FORM_WHO'),
                ...Block::under('params', [
                    Input::menu('by_link')->label(Text::_('COM_JOOMCCK_FORM_BY_LINK'))->help(Text::_('COM_JOOMCCK_FORM_BY_LINK_DESC'))->required()->options([
                        '0' => Text::_('COM_JOOMCCK_FORM_BY_ITSELF'),
                        '1' => Text::_('COM_JOOMCCK_FORM_ONLY_LINK'),
                    ])->default(0),
                    Input::menu('uses')->label(Text::_('COM_JOOMCCK_FORM_USES'))->options([
                        ''     => Text::_('COM_JOOMCCK_FORM_USES_BOTH'),
                        'new'  => Text::_('COM_JOOMCCK_FORM_USES_NEW'),
                        'edit' => Text::_('COM_JOOMCCK_FORM_USES_EDIT'),
                    ])->default(''),
                    Input::choice('groups')->multiple()->look('search')->label(Text::_('COM_JOOMCCK_FORM_GROUPS'))->help(Text::_('COM_JOOMCCK_FORM_GROUPS_DESC'))->options($this->choices->groups()),
                    Input::choice('apps')->multiple()->look('search')->label(Text::_('COM_JOOMCCK_FORM_APPS'))->help(Text::_('COM_JOOMCCK_FORM_APPS_DESC'))->options($this->apps($form->subjectId)),
                ])
            ),
            ...Block::under('params', [$this->frame(), ...$this->afterSaving($form->subjectId)])
        );
    }

    private function frame(): Block
    {
        $buttons = array_map(Text::_(...), FormFrame::BUTTONS);

        return Block::box(
            Text::_('COM_JOOMCCK_FORM_FRAME'),
            Input::menu('heading')->label(Text::_('COM_JOOMCCK_FORM_HEADING'))->options([
                ''     => Text::_('COM_JOOMCCK_FORM_HEADING_USUAL'),
                'own'  => Text::_('COM_JOOMCCK_FORM_HEADING_OWN'),
                'none' => Text::_('COM_JOOMCCK_FORM_HEADING_NONE'),
            ])->default(''),
            Input::text('heading_text')->label(Text::_('COM_JOOMCCK_FORM_HEADING_TEXT'))->required()->max(255)->showWhen('heading', 'own')->inLanguages(),
            Input::textarea('guests_text', 3)->label(Text::_('COM_JOOMCCK_FORM_GUESTS'))->help(Text::_('COM_JOOMCCK_FORM_GUESTS_DESC'))->max(5000)->filter('html')->inLanguages(),
            Input::rows(
                'buttons',
                Input::menu('does')->label(Text::_('COM_JOOMCCK_FORM_BUTTON'))->required()->options($buttons),
                Input::text('text')->label(Text::_('COM_JOOMCCK_FORM_BUTTON_TEXT'))->max(60)->inLanguages()
            )->label(Text::_('COM_JOOMCCK_FORM_BUTTONS'))
                ->help(Text::sprintf('COM_JOOMCCK_FORM_BUTTONS_DESC', implode(', ', array_intersect_key($buttons, array_flip(FormFrame::USUAL)))))
                ->max(\count($buttons))->rule(new CanBeSaved()),
            Input::menu('buttons_place')->label(Text::_('COM_JOOMCCK_FORM_BUTTONS_PLACE'))->required()->options([
                'below' => Text::_('COM_JOOMCCK_FORM_BUTTONS_BELOW'),
                'above' => Text::_('COM_JOOMCCK_FORM_BUTTONS_ABOVE'),
                'both'  => Text::_('COM_JOOMCCK_FORM_BUTTONS_BOTH'),
            ])->default('below')
        );
    }

    /** @return Block[] */
    private function afterSaving(int $typeId): array
    {
        $words = [...AfterSaving::WORDS, ...array_map(static fn (object $field) => 'fields.' . $field->name, $this->structure->fieldsOf($typeId))];
        $help  = Text::sprintf('COM_JOOMCCK_FORM_WORDS_DESC', implode(' ', array_map(static fn (string $word) => '{' . $word . '}', $words)));

        return [
            Block::box(
                Text::_('COM_JOOMCCK_FORM_AFTER'),
                Input::menu('after')->label(Text::_('COM_JOOMCCK_FORM_AFTER_GO'))->options([
                    ''      => Text::_('COM_JOOMCCK_FORM_AFTER_RECORD'),
                    'list'  => Text::_('COM_JOOMCCK_FORM_AFTER_LIST'),
                    'again' => Text::_('COM_JOOMCCK_FORM_AFTER_AGAIN'),
                    'back'  => Text::_('COM_JOOMCCK_FORM_AFTER_BACK'),
                    'url'   => Text::_('COM_JOOMCCK_FORM_AFTER_URL'),
                ])->default(''),
                Input::text('after_url')->label(Text::_('COM_JOOMCCK_FORM_AFTER_ADDRESS'))->help(Text::_('COM_JOOMCCK_FORM_AFTER_ADDRESS_DESC'))
                    ->max(2000)->rule('address')->required()->showWhen('after', 'url'),
                Input::textarea('after_text', 3)->label(Text::_('COM_JOOMCCK_FORM_AFTER_TEXT'))->help(Text::_('COM_JOOMCCK_FORM_AFTER_TEXT_DESC') . ' ' . $help)->max(2000)->inLanguages()
            ),
            Block::box(
                Text::_('COM_JOOMCCK_FORM_MAIL'),
                Input::menu('mail_when')->label(Text::_('COM_JOOMCCK_FORM_MAIL_WHEN'))->options([
                    ''     => Text::_('COM_JOOMCCK_FORM_MAIL_NEVER'),
                    'new'  => Text::_('COM_JOOMCCK_FORM_MAIL_NEW'),
                    'edit' => Text::_('COM_JOOMCCK_FORM_MAIL_EDIT'),
                    'both' => Text::_('COM_JOOMCCK_FORM_MAIL_BOTH'),
                ])->default(''),
                Input::rows('mail_to', Input::email('address')->label(Text::_('COM_JOOMCCK_FORM_MAIL_ADDRESS'))->required()->max(255))
                    ->label(Text::_('COM_JOOMCCK_FORM_MAIL_TO'))->max(10)->showWhen('mail_when'),
                Input::toggle('mail_author')->label(Text::_('COM_JOOMCCK_FORM_MAIL_AUTHOR'))->help(Text::_('COM_JOOMCCK_FORM_MAIL_AUTHOR_DESC'))->showWhen('mail_when'),
                Input::text('mail_subject')->label(Text::_('COM_JOOMCCK_FORM_MAIL_SUBJECT'))->placeholder(Text::_('COM_JOOMCCK_MAIL_NEW'))->max(255)->showWhen('mail_when')->inLanguages(),
                Input::textarea('mail_text', 6)->label(Text::_('COM_JOOMCCK_FORM_MAIL_TEXT'))->placeholder(Text::_('COM_JOOMCCK_MAIL_TEXT'))->help($help)->max(10000)->showWhen('mail_when')->inLanguages()
            ),
        ];
    }

    /** @return array<int, string> The Apps with this content type */
    private function apps(int $typeId): array
    {
        $apps = array_filter(array_map($this->structure->app(...), $this->structure->appsWith($typeId)));

        return array_column($apps, 'title', 'id');
    }
}

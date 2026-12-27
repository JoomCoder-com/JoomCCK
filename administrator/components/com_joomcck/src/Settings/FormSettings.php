<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Settings;

use JoomCoder\Component\Joomcck\Administrator\Form\Block;
use JoomCoder\Component\Joomcck\Administrator\Form\Form;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Structure\FormDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use Joomla\CMS\Helper\UserGroupsHelper;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** Who gets a form of a content type, and what it is called. */
final class FormSettings
{
    public function __construct(private readonly StructureRepository $structure, private readonly Choices $choices)
    {
    }

    public function form(FormDefinition $form): Form
    {
        // Everybody else gets the main form, so there is nothing to choose.
        if ($form->isMain()) {
            return new Form();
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
                    Input::choice('groups')->multiple()->look('search')->label(Text::_('COM_JOOMCCK_FORM_GROUPS'))->help(Text::_('COM_JOOMCCK_FORM_GROUPS_DESC'))->options(self::groups()),
                    Input::choice('apps')->multiple()->look('search')->label(Text::_('COM_JOOMCCK_FORM_APPS'))->help(Text::_('COM_JOOMCCK_FORM_APPS_DESC'))->options($this->apps($form->typeId)),
                ])
            )
        );
    }

    /** @return array[] The user groups as a tree */
    private static function groups(): array
    {
        return array_values(array_map(static fn (object $group) => [
            'value' => (string) $group->id,
            'text'  => $group->title,
            'level' => (int) $group->level,
        ], UserGroupsHelper::getInstance()->getAll()));
    }

    /** @return array<int, string> The Apps with this content type */
    private function apps(int $typeId): array
    {
        $apps = array_filter(array_map($this->structure->app(...), $this->structure->appsWith($typeId)));

        return array_column($apps, 'title', 'id');
    }
}

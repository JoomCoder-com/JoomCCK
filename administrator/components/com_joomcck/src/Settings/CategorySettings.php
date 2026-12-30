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
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** What can be set for a category of an App. */
final class CategorySettings
{
    public function __construct(private readonly StructureRepository $structure, private readonly Choices $choices)
    {
    }

    /**
     * @param int    $id       The category, or 0 for a new one
     * @param string $language Its language now
     */
    public function form(AppDefinition $app, int $id, string $language = '*'): Form
    {
        return new Form(...[
            Block::box(Text::_('COM_JOOMCCK_TAB_GENERAL'), ...[
                Input::text('title')->label(Text::_('JGLOBAL_TITLE'))->required()->max(255)->inLanguages(),
                Input::text('alias')->label(Text::_('JFIELD_ALIAS_LABEL'))->help(Text::_('COM_JOOMCCK_CATEGORY_ALIAS_DESC'))->max(191),
                Input::menu('parent_id')->label(Text::_('COM_JOOMCCK_CATEGORY_PARENT'))->required()->options($this->parents($app, $id))->default(0),
                Input::menu('state')->label(Text::_('JSTATUS'))->help(Text::_('COM_JOOMCCK_CATEGORY_STATE_DESC'))->required()->options($this->choices->states(true))->default(1),
                Input::level('access')->label(Text::_('JFIELD_ACCESS_LABEL'))->help(Text::_('COM_JOOMCCK_CATEGORY_ACCESS_DESC'))->default(1),
                ...$this->language($language),
                Input::textarea('description', 4)->label(Text::_('JGLOBAL_DESCRIPTION'))->help(Text::_('COM_JOOMCCK_APP_DESCRIPTION_DESC'))->filter('html')->inLanguages(),
                Input::media('image')->label(Text::_('COM_JOOMCCK_PICTURE')),
            ]),
            ...Block::under('params', [$this->records($app), $this->adding($app)]),
            Block::box(
                Text::_('COM_JOOMCCK_TAB_META'),
                Input::textarea('metadesc', 2)->label(Text::_('JFIELD_META_DESCRIPTION_LABEL'))->max(320)->inLanguages(),
                ...Block::under('params', $this->meta())
            ),
        ]);
    }

    private function records(AppDefinition $app): Block
    {
        $same = ['' => Text::_('COM_JOOMCCK_LIKE_APP')];

        return Block::box(
            Text::_('COM_JOOMCCK_CATEGORY_RECORDS'),
            Input::menu('records')->label(Text::_('COM_JOOMCCK_CATEGORY_SHOWS'))
                ->options($same + ['below' => Text::_('COM_JOOMCCK_RECORDS_BELOW'), 'own' => Text::_('COM_JOOMCCK_RECORDS_OWN')])->default(''),
            Input::menu('sort')->label(Text::_('COM_JOOMCCK_DEFAULT_SORT'))->options($same + $this->choices->sorts($app->typeIds))->default(''),
            Input::menu('list_layout')->label(Text::_('COM_JOOMCCK_LIST_LAYOUT'))->options($same + $this->choices->styles($app, 'list'))->default(''),
            Input::menu('category_layout')->label(Text::_('COM_JOOMCCK_INDEX'))
                ->options($same + ['none' => Text::_('COM_JOOMCCK_INDEX_NONE')] + $this->choices->styles($app, 'categories'))->default(''),
            Input::menu('featured_first')->label(Text::_('COM_JOOMCCK_FEATURED_FIRST'))->options($same + ['1' => Text::_('JYES'), '0' => Text::_('JNO')])->default('')
        );
    }

    private function adding(AppDefinition $app): Block
    {
        $types = [];

        foreach ($app->typeIds as $typeId) {
            $types[$typeId] = (string) $this->structure->type($typeId)?->title;
        }

        return Block::box(
            Text::_('COM_JOOMCCK_CATEGORY_ADDING'),
            Input::toggle('submission', true)->label(Text::_('COM_JOOMCCK_CATEGORY_SUBMISSION')),
            Input::toggle('inherit_access')->label(Text::_('COM_JOOMCCK_CATEGORY_INHERIT'))->help(Text::_('COM_JOOMCCK_CATEGORY_INHERIT_DESC')),
            Input::choice('types')->multiple()->label(Text::_('COM_JOOMCCK_CATEGORY_TYPES'))->help(Text::_('COM_JOOMCCK_CATEGORY_TYPES_DESC'))->options($types)
        );
    }

    /** @return Input[] */
    private function meta(): array
    {
        $robots = ['index, follow', 'noindex, follow', 'index, nofollow', 'noindex, nofollow'];

        return [
            Input::text('meta_keywords')->label(Text::_('JFIELD_META_KEYWORDS_LABEL'))->inLanguages(),
            Input::text('meta_author')->label(Text::_('JAUTHOR')),
            Input::menu('meta_robots')->label(Text::_('COM_JOOMCCK_META_ROBOTS'))->options(['' => Text::_('JGLOBAL_USE_GLOBAL')] + array_combine($robots, $robots))->default(''),
        ];
    }

    /** Everything except itself and what is below it. */
    private function parents(AppDefinition $app, int $id): array
    {
        $tree    = $this->structure->categories($app->id);
        $parents = [['value' => 0, 'text' => Text::_('COM_JOOMCCK_CATEGORY_TOP')]];

        foreach (array_diff_key($tree->all(), array_flip($tree->below($id))) as $other => $category) {
            $parents[] = ['value' => $other, 'text' => $category->title, 'level' => $tree->level($other)];
        }

        return $parents;
    }

    /**
     * A site in one language has nothing to choose.
     *
     * @return Input[]
     */
    private function language(string $language): array
    {
        return !Multilanguage::isEnabled() && \in_array($language, ['', '*'], true) ? [] : [
            Input::menu('language')->label(Text::_('JFIELD_LANGUAGE_LABEL'))->required()
                ->options(['*' => Text::_('JALL')] + array_column(HTMLHelper::_('contentlanguage.existing'), 'text', 'value'))->default('*'),
        ];
    }
}

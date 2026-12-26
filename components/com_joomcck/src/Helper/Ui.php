<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Helper;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Extension\JoomcckComponent;
use JoomCoder\Component\Joomcck\Administrator\Fields\FileField;
use JoomCoder\Component\Joomcck\Administrator\Fields\PlainText;
use JoomCoder\Component\Joomcck\Administrator\Files\FileTypes;
use JoomCoder\Component\Joomcck\Administrator\Files\StoredFile;
use JoomCoder\Component\Joomcck\Administrator\Record\Record;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Category;
use JoomCoder\Component\Joomcck\Administrator\Structure\CategoryTree;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\TypeDefinition;
use Joomla\CMS\Factory;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/**
 * What every layout gets as $displayData['ui']: the small set of things a layout needs.
 * field() and render() return finished HTML; everything else is plain and has to be escaped.
 */
final class Ui
{
    /** @var FieldDefinition[]|null */
    private ?array $viewable = null;

    private ?CategoryTree $categories = null;

    private ?FileViews $files = null;

    /** @var array<int, array{own: int, all: int}>|null */
    private ?array $counts = null;

    public function __construct(
        private readonly JoomcckComponent $component,
        public readonly AppDefinition $app,
        public readonly User $user,
        /** The category of this page, if it is one */
        public readonly ?Category $category = null
    ) {
    }

    /** Another layout of this App, with the same override rules. */
    public function render(string $layout, array $data = []): string
    {
        return $this->component->layouts()->render($layout, $data + ['ui' => $this, 'app' => $this->app], $this->app);
    }

    public function has(string $layout): bool
    {
        return $this->component->layouts()->exists($layout, $this->app);
    }

    /** A setting of the list style in use, from the XML next to its layout. */
    public function styleSetting(string $name, mixed $default = null): mixed
    {
        return $this->app->params->get('styles.' . $this->listStyle() . '.' . $name, $default);
    }

    /** The list style of this page: that of the category, or of the App. */
    public function listStyle(): string
    {
        $style = (string) ($this->category?->setting('list_layout') ?: $this->app->params->get('list_layout', 'cards'));

        return $this->has('list.style.' . $style) ? $style : 'cards';
    }

    /** The style of the category index on this page, or '' when it shows none. */
    public function indexStyle(): string
    {
        $style = (string) ($this->category?->setting('category_layout') ?: $this->app->params->get('category_layout', 'index'));

        return $style !== 'none' && $this->has('categories.style.' . $style) ? $style : '';
    }

    /** A setting of the category index in use, from the XML next to its layout. */
    public function indexSetting(string $name, mixed $default = null): mixed
    {
        return $this->app->params->get('category_styles.' . $this->indexStyle() . '.' . $name, $default);
    }

    /** The categories of this App that this person can open, in the language of the page. */
    public function categories(): CategoryTree
    {
        if ($this->categories === null) {
            $tree = $this->component->policy()->viewableCategories($this->user, $this->app);

            if (Multilanguage::isEnabled()) {
                $here = Factory::getApplication()->getLanguage()->getTag();
                $tree = $tree->only(static fn (Category $category) => \in_array($category->language, ['*', $here], true));
            }

            $this->categories = $tree;
        }

        return $this->categories;
    }

    /** @return Category[] The categories of a record, the main one first */
    public function categoriesOf(Record $record): array
    {
        return array_values(array_filter(array_map(fn (int $id) => $this->categories()->get($id), $record->categoryIds)));
    }

    public function above(Category $category): ?Category
    {
        return $this->categories()->get($this->categories()->parentOf($category->id));
    }

    /** How many records this person finds in a category. */
    public function countIn(Category $category, bool $withBelow = true): int
    {
        $this->counts ??= $this->component->finder()->countByCategory($this->app, $this->user);

        return $this->counts[$category->id][$withBelow ? 'all' : 'own'] ?? 0;
    }

    /**
     * The descriptions of categories, not yet cleaned: print them with text() or shorten(plain()).
     *
     * @param Category[] $categories
     *
     * @return array<int, string>
     */
    public function descriptions(array $categories): array
    {
        return array_map(
            static fn (object $row) => (string) $row->description,
            $this->component->structure()->categoryTexts(array_map(static fn (Category $category) => $category->id, $categories))
        );
    }

    public function categoryUrl(Category $category): string
    {
        return RouteHelper::category($category, $this->app);
    }

    /** The <img> of a category or another picture from the media manager; empty when there is none. */
    public function image(string $image, string $alt = '', string $class = ''): string
    {
        return $image === '' ? '' : LayoutHelper::render('joomla.html.image', array_filter(['src' => $image, 'class' => $class]) + ['alt' => $alt]);
    }

    /**
     * The files of a field, in the order its owner chose. Texts in them are plain and have to be escaped.
     *
     * @return FileView[]
     */
    public function files(Record $record, FieldDefinition $field): array
    {
        return $this->fileViews()->of($record, $field);
    }

    /**
     * The <img> of a picture field, in one of its sizes: "list", "record" or "large".
     *
     * @param string $alt What it shows, for people who do not see it; '' when the text next to it says the same
     */
    public function picture(FileView $file, string $size, string $alt, string $class = ''): string
    {
        return $this->fileViews()->picture($file, $size, $alt, $class);
    }

    public function pictureUrl(FileView $file, string $size): string
    {
        return $this->fileViews()->url($file, $size);
    }

    /** The address of a ZIP with all files of a field, or '' when this person may not save them. */
    public function zipUrl(Record $record, FieldDefinition $field): string
    {
        return $this->fileViews()->zipUrl($record, $field);
    }

    /**
     * How often each file was saved: file id => number.
     *
     * @param FileView[] $files
     *
     * @return array<int, int>
     */
    public function downloads(array $files): array
    {
        return array_map(
            static fn (StoredFile $file) => $file->hits,
            $this->component->files()->many(array_filter(array_map(static fn (FileView $file) => $file->id, $files)))
        );
    }

    private function fileViews(): FileViews
    {
        return $this->files ??= new FileViews($this->component, $this->app, $this->user);
    }

    /** The picture field that stands for a record in a list: the first one that has something to show. */
    public function coverField(Record $record): ?FieldDefinition
    {
        foreach ($this->fields($record, 'list') as $field) {
            $plugin = $this->component->fields()->get($field->fieldType);

            if ($plugin instanceof FileField && $plugin->kind() === FileTypes::PICTURE) {
                return $field;
            }
        }

        return null;
    }

    /** Text without HTML. */
    public function plain(string $html): string
    {
        return PlainText::fromHtml($html);
    }

    /** @return FieldDefinition[] The fields of a record that have a value, for "list" or "record". */
    public function fields(Record $record, string $place = 'record'): array
    {
        return array_values(array_filter(
            $this->viewable(),
            fn (FieldDefinition $field) => $field->typeId === $record->typeId
                && ($place === 'list' ? $field->showList : $field->showRecord)
                && ($record->value($field->name) !== [] || $this->component->fields()->get($field->fieldType)?->showsEmpty($field))
        ));
    }

    /**
     * The finished HTML of one field of a record; empty when it has no value or may not be seen.
     *
     * @param string $place "list" for the short form, if the field has one; "cover" for the picture of a card
     */
    public function field(Record $record, string|FieldDefinition $field, string $place = 'record'): string
    {
        if (\is_string($field)) {
            $found = array_filter(
                $this->viewable(),
                static fn (FieldDefinition $item) => $item->typeId === $record->typeId && $item->name === $field
            );
            $field = reset($found);
        }

        $plugin = $field ? $this->component->fields()->get($field->fieldType) : null;

        if ($plugin === null || ($record->value($field->name) === [] && !$plugin->showsEmpty($field))) {
            return '';
        }

        return $this->component->layouts()->renderFirst(
            ['fields.' . $field->name . '.output', 'fields.' . $field->fieldType . '.output', 'fields.base.output'],
            [
                'ui'     => $this,
                'app'    => $this->app,
                'field'  => $field,
                'record' => $record,
                'place'  => $place,
                'values' => $record->value($field->name),
                'texts'  => $plugin->display($record->value($field->name), $field),
                'files'  => $plugin instanceof FileField ? $this->files($record, $field) : [],
            ],
            $this->app
        );
    }

    /**
     * HTML of an editor field. It was cleaned when it was saved, so only print stored values with this.
     *
     * @param bool $plugins Let Joomla's content plugins work on it
     */
    public function html(string $stored, bool $plugins = false): string
    {
        return $plugins ? HTMLHelper::_('content.prepare', $stored, '', 'com_joomcck.record') : $stored;
    }

    /**
     * A text that may hold simple HTML, such as the description of an App or a text area set to HTML. It is
     * cleaned every time, because the setting can change after the text was saved.
     */
    public function text(string $text): string
    {
        $html = InputFilter::getInstance([], [], 1, 1)->clean($text, 'html');

        return preg_match('#<(p|div|ul|ol|table|h[1-6]|br|blockquote|pre)\b#i', $html) ? $html : nl2br($html);
    }

    /**
     * Fields of a type that is not installed, for the people who may edit the record: label => plain text.
     *
     * @return array<string, string>
     */
    public function kept(Record $record): array
    {
        $texts = [];

        if (!$this->canEdit($record)) {
            return $texts;
        }

        foreach ($this->component->finder()->viewableFields($this->app, $this->user) as $field) {
            $values = $record->value($field->name);

            if ($field->typeId === $record->typeId && $values !== [] && $this->component->fields()->get($field->fieldType) === null) {
                $texts[$field->label] = PlainText::fromData(array_map(
                    static fn (string $value) => json_decode($value, true) ?? $value,
                    $values
                ));
            }
        }

        return $texts;
    }

    /** A short piece of a plain text, for lists. */
    public function shorten(string $text, int $length): string
    {
        return $length > 0 && mb_strlen($text) > $length
            ? rtrim(mb_substr($text, 0, mb_strrpos(mb_substr($text, 0, $length + 1), ' ') ?: $length), ' ,.;:') . '…'
            : $text;
    }

    /** Adds a style sheet of a package or template to the page, for example "plg_joomcckapps_events/agenda.css". */
    public function addStyle(string $file): void
    {
        Factory::getApplication()->getDocument()->getWebAssetManager()
            ->registerAndUseStyle('joomcck.' . strtr($file, '/', '.'), $file, ['version' => 'auto']);
    }

    /** The filter control of one field. */
    public function filter(FieldDefinition $field, mixed $value): string
    {
        $plugin = $this->component->fields()->get($field->fieldType);
        $kind   = $plugin?->filterKind($field) ?? '';

        if ($kind === '') {
            return '';
        }

        return $this->component->layouts()->renderFirst(
            ['fields.' . $field->fieldType . '.filter', 'fields.base.filter'],
            [
                'ui'      => $this,
                'field'   => $field,
                'kind'    => $kind,
                'options' => $plugin->options($field),
                'input'   => $plugin->input($field),
                'value'   => $value,
            ],
            $this->app
        );
    }

    /** @return FieldDefinition[] */
    public function filters(): array
    {
        return array_values(array_filter($this->viewable(), static fn (FieldDefinition $field) => $field->filterable));
    }

    /** @return FieldDefinition[] */
    public function sortable(): array
    {
        return array_values(array_filter($this->viewable(), static fn (FieldDefinition $field) => $field->sortable));
    }

    /** The address of a record, or without one the start page of the App. */
    public function url(?Record $record = null): string
    {
        return $record ? RouteHelper::record($record, $this->app) : RouteHelper::records($this->app);
    }

    /** The address of this list: its category, or the App. */
    public function listUrl(): string
    {
        return $this->category ? RouteHelper::category($this->category, $this->app) : RouteHelper::records($this->app);
    }

    public function editUrl(Record $record): string
    {
        return $this->canEdit($record) ? RouteHelper::form($this->app, $record->typeId, $record->id) : '';
    }

    public function canTrash(Record $record): bool
    {
        return $record->state !== -2
            && $this->component->policy()->can($this->user, Ability::DeleteRecord, $this->app, null, $record);
    }

    /** What to tell people about a record that is not simply published; empty when it is. */
    public function stateText(Record $record): string
    {
        return match ($record->state) {
            1       => '',
            2       => Text::_('JARCHIVED'),
            -2      => Text::_('JTRASHED'),
            default => Text::_('COM_JOOMCCK_PENDING'),
        };
    }

    public function canEdit(Record $record): bool
    {
        return $this->component->policy()->can($this->user, Ability::EditRecord, $this->app, null, $record);
    }

    /** @return array<string, string> Address of the form => name of the content type. */
    public function submitLinks(): array
    {
        $links = [];
        $here  = $this->category;

        foreach ($this->component->structure()->typesOf($this->app) as $type) {
            if (
                $this->component->policy()->can($this->user, Ability::CreateRecord, $this->app, $type)
                && $this->component->categoryChoice()->canStart($this->app, $type, $this->user, $here->id ?? 0)
            ) {
                $links[RouteHelper::form($this->app, $type->id, 0, false, $here->id ?? 0)] = $type->title;
            }
        }

        return $links;
    }

    public function type(Record $record): ?TypeDefinition
    {
        return $this->component->structure()->type($record->typeId);
    }

    /** @return FieldDefinition[] Only those that can be shown: their type is installed. */
    private function viewable(): array
    {
        return $this->viewable ??= array_values(array_filter(
            $this->component->finder()->viewableFields($this->app, $this->user),
            fn (FieldDefinition $field) => $this->component->fields()->get($field->fieldType) !== null
        ));
    }
}

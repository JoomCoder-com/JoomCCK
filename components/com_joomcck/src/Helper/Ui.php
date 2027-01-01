<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Helper;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Activity\FollowKind;
use JoomCoder\Component\Joomcck\Administrator\Extension\JoomcckComponent;
use JoomCoder\Component\Joomcck\Administrator\Fields\FileField;
use JoomCoder\Component\Joomcck\Administrator\Fields\PlainText;
use JoomCoder\Component\Joomcck\Administrator\Files\FileTypes;
use JoomCoder\Component\Joomcck\Administrator\Files\StoredFile;
use JoomCoder\Component\Joomcck\Administrator\Filter\Chosen;
use JoomCoder\Component\Joomcck\Administrator\Filter\Filter;
use JoomCoder\Component\Joomcck\Administrator\Filter\FilterLayout;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Record\CommentRules;
use JoomCoder\Component\Joomcck\Administrator\Record\RatingLine;
use JoomCoder\Component\Joomcck\Administrator\Record\Ratings;
use JoomCoder\Component\Joomcck\Administrator\Record\Record;
use JoomCoder\Component\Joomcck\Administrator\Record\Tag;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Arrangement;
use JoomCoder\Component\Joomcck\Administrator\Structure\Category;
use JoomCoder\Component\Joomcck\Administrator\Structure\CategoryTree;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\TypeDefinition;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\User\User;
use Joomla\Utilities\ArrayHelper;

\defined('_JEXEC') or die;

/**
 * What every layout gets as $displayData['ui']: the small set of things a layout needs.
 * field(), value() and render() return finished HTML; everything else is plain and has to be escaped.
 */
final class Ui
{
    /** @var FieldDefinition[]|null */
    private ?array $viewable = null;

    private ?CategoryTree $categories = null;

    private ?FileViews $files = null;

    /** @var array<int, CommentViews> */
    private array $comments = [];

    /** @var array<int, array{own: int, all: int}>|null */
    private ?array $counts = null;

    /** @var array<int, array<string, Input>> */
    private array $changeable = [];

    public function __construct(
        private readonly JoomcckComponent $component,
        public readonly AppDefinition $app,
        public readonly User $user,
        /** The category of this page, if it is one */
        public readonly ?Category $category = null,
        /** The address of the list, when it is not that of the category or the App */
        private readonly string $page = '',
        /** Is the record only looked at before it is saved? Then nothing can be done with it yet. */
        public readonly bool $isPreview = false
    ) {
    }

    /** Another layout of this App, with the same override rules. */
    public function render(string $layout, array $data = []): string
    {
        return $this->component->layouts()->render($layout, $data + ['ui' => $this, 'app' => $this->app], $this->app);
    }

    /** The first of these layouts that exists. */
    public function renderFirst(array $layouts, array $data = []): string
    {
        return $this->component->layouts()->renderFirst($layouts, $data + ['ui' => $this, 'app' => $this->app], $this->app);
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
        return $this->categories ??= $this->component->filters()->categories($this->app, $this->user);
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

    /**
     * The tags of a record that show here: "list" or "record". Their titles are plain text.
     *
     * @return Tag[]
     */
    public function tags(Record $record, string $place = 'record'): array
    {
        return \in_array($this->app->params->get('show_tags', 'both'), ['both', $place], true) ? $record->tags : [];
    }

    public function tagUrl(Tag $tag): string
    {
        return RouteHelper::tag($tag, $this->app);
    }

    /** For links that only filter a list: "nofollow", or '' when search engines may follow them. */
    public function filterRel(): string
    {
        return (int) ComponentHelper::getParams('com_joomcck')->get('filter_nofollow', 1) === 1 ? 'nofollow' : '';
    }

    /**
     * On how many records of this App each tag is: tag id => number.
     *
     * @param Tag[] $tags
     *
     * @return array<int, int>
     */
    public function tagCounts(array $tags): array
    {
        $ids = array_map(static fn (Tag $tag) => $tag->id, $tags);

        return array_column($this->component->finder()->tags($this->app, $this->user, $ids), 'records', 'id') + array_fill_keys($ids, 0);
    }

    /**
     * Sizes for a tag cloud, from 1 to 5, so that one very common tag does not make all others small.
     *
     * @param array<int, int> $numbers Tag id => how often
     *
     * @return array<int, int> Tag id => size
     */
    public function tagSizes(array $numbers): array
    {
        $logs = array_map(static fn (int $number) => log($number + 1), $numbers);
        $low  = $logs === [] ? 0 : min($logs);
        $span = $logs === [] ? 0 : max($logs) - $low;

        return array_map(static fn (float $log) => $span > 0 ? 1 + (int) round(4 * ($log - $low) / $span) : 1, $logs);
    }

    /** Do ratings show here: "list" or "record"? */
    public function showsRating(Record $record, string $place = 'record'): bool
    {
        return \in_array($this->app->params->get('show_rating', 'both'), ['both', $place], true) && $this->component->filters()->isRated($this->type($record));
    }

    /** @return RatingLine[] The result of every line of a type with several, like "Price"; empty when it has one rating */
    public function ratingLines(Record $record): array
    {
        $type = $this->type($record);

        return $type !== null && \count(Ratings::lines($type->params)) > 1 ? $this->component->ratings()->of($record) : [];
    }

    public function canRate(Record $record): bool
    {
        return !$this->isPreview && $this->component->policy()->can($this->user, Ability::RateRecord, $this->app, null, $record);
    }

    /**
     * What this person can give stars to, with the ones they gave.
     *
     * @return array<int, array{label: string, stars: float}> By place
     */
    public function ownRating(Record $record): array
    {
        $own   = $this->component->ratings()->own($record, $this->user);
        $lines = Ratings::lines($this->type($record)->params);

        return array_map(
            static fn (string $label, int|string $key) => ['label' => $label, 'stars' => (float) ($own[$key] ?? 0)],
            array_values($lines),
            array_keys($lines)
        );
    }

    /** Finished HTML: five stars, filled in up to this value. */
    public function stars(float $value, string $label): string
    {
        return sprintf(
            '<meter class="jcck-stars" min="0" max="5" value="%1$s" style="--jcck-value: %1$s" aria-label="%2$s" aria-valuetext="%3$s">%3$s</meter>',
            round($value, 2),
            htmlspecialchars($label, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars(Text::sprintf('COM_JOOMCCK_STARS', $this->starsText($value)), ENT_QUOTES, 'UTF-8')
        );
    }

    /** "4.5", the way the language writes it */
    public function starsText(float $stars): string
    {
        return number_format($stars, 1, Text::_('DECIMALS_SEPARATOR'), '');
    }

    /** The layout with the comments of a record on its page, or '' when it has none. */
    public function commentLayout(Record $record): string
    {
        if ($this->isPreview || !\in_array($this->app->params->get('show_comments', 'both'), ['both', 'record'], true)) {
            return '';
        }

        return ['comments' => 'comments.page', 'outside' => 'comments.outside'][CommentRules::of($this->type($record))->get('by')] ?? '';
    }

    /** Everything a layout needs to show the comments of a record. */
    public function comments(Record $record): CommentViews
    {
        return $this->comments[$record->id] ??= new CommentViews($this->component, $this->app, $record, $this->user);
    }

    /** Does a list say how many comments this record has? */
    public function showsCommentCount(Record $record): bool
    {
        return \in_array($this->app->params->get('show_comments', 'both'), ['both', 'list'], true)
            && $this->component->policy()->can($this->user, Ability::ReadComments, $this->app, null, $record);
    }

    /** A button to follow the App, one of its categories or records, or the author of a record; '' where this person can't. */
    public function follow(Record|Category|null $what = null, bool $isAuthor = false): string
    {
        $kind = match (true) {
            $what === null            => FollowKind::App,
            $what instanceof Category => FollowKind::Category,
            $isAuthor                 => FollowKind::Author,
            default                   => FollowKind::Record,
        };
        $name = $isAuthor ? $this->component->people()->names([$what->createdBy])[$what->createdBy] ?? '' : '';

        if ($this->isPreview || ($isAuthor && $name === '') || !$this->component->follows()->can($this->user, $this->app, $kind, $what)) {
            return '';
        }

        return $this->render('follow.button', [
            'kind' => $kind->value,
            'id'   => $what->id ?? $this->app->id,
            'isOn' => $this->component->follows()->has($this->user, $this->app, $kind, $what),
            'name' => $name,
            'url'  => $what instanceof Category ? $this->categoryUrl($what) : $this->url($what),
        ]);
    }

    /** A link to the messages of this person when some of them are new, and '' otherwise. */
    public function messages(): string
    {
        $count = $this->isKnown() && !$this->isPreview ? $this->component->messages()->unread((int) $this->user->id) : 0;

        return $count === 0 ? '' : $this->render('messages.link', ['count' => $count, 'url' => RouteHelper::messages(['show' => 'new'])]);
    }

    /** @return bool Is there a person behind this page, not a guest? */
    public function isKnown(): bool
    {
        return (int) $this->user->id > 0;
    }

    public function canTag(Record $record): bool
    {
        return !$this->isPreview && $this->component->policy()->can($this->user, Ability::TagRecord, $this->app, null, $record);
    }

    public function canRemoveTag(Record $record, Tag $tag): bool
    {
        return !$this->isPreview && $this->component->policy()->canRemoveTag($this->user, $this->app, $record, $tag);
    }

    /**
     * An input to choose tags with, in the form of a record and on its page. Its look is the layout "form.tags".
     *
     * @param string[] $titles What is chosen now
     */
    public function tagInput(string $id, string $name, array $titles, TypeDefinition $type, ?Record $record): string
    {
        $choice = $this->component->tagChoice();

        return $this->render('form.tags', [
            'id'      => $id,
            'name'    => $name,
            'chosen'  => $titles,
            'offered' => array_map(static fn (Tag $tag) => $tag->title, $choice->offer($this->app, $this->user, limit: 30)),
            'mayMake' => $choice->mayMake($this->app, $type, $this->user),
            'url'     => Route::_('index.php?option=com_joomcck&task=tags.suggest&format=json&app_id=' . $this->app->id
                . '&type_id=' . $type->id . '&id=' . ($record->id ?? 0), false),
        ]);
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
        return $this->files ??= new FileViews($this->component, $this->app, $this->user, $this->isPreview);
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

        return $this->value($record, $field, $record->value($field->name), $place);
    }

    /**
     * The same for an answer inside a field, such as one of a repeatable group: $type->parts($field) are its questions
     * and $type->entries($values, $field) the answers.
     *
     * @param string[]             $values
     * @param FieldDefinition|null $around The field it is in. Its own layout is fields/<that field>/<name>/output.php
     */
    public function value(Record $record, FieldDefinition $field, array $values, string $place = 'record', ?FieldDefinition $around = null): string
    {
        $plugin = $this->component->fields()->get($field->fieldType);

        return $plugin === null ? '' : $this->component->layouts()->renderFirst(
            ['fields.' . ($around === null ? '' : $around->name . '.') . $field->name . '.output', 'fields.' . $field->fieldType . '.output', 'fields.base.output'],
            [
                'ui'     => $this,
                'app'    => $this->app,
                'field'  => $field,
                'type'   => $plugin,
                'record' => $record,
                'place'  => $place,
                'values' => $values,
                'texts'  => $plugin->display($values, $field),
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

    /**
     * The sets of filters at one place of this page: "above", "start" or "end".
     *
     * @return FilterForm[] Print them with render()
     */
    public function filterForms(string $place, Chosen $chosen): array
    {
        $sets = $this->component->filterChoice()->at($place, $this->app, $this->category !== null, $this->user);

        return array_values(array_filter(array_map(fn (Arrangement $set) => $this->filterForm($set, $chosen), $sets)));
    }

    /**
     * One set of filters, or null when nothing in it is for this person.
     *
     * @param string $url     The list it is for, when that is not the one on this page
     * @param bool   $isDraft For the preview of the builder
     */
    public function filterForm(Arrangement $set, Chosen $chosen, string $url = '', bool $isDraft = false): ?FilterForm
    {
        $layout = $this->component->filterLayouts()->of($this->app);
        $inputs = [];

        foreach (FilterLayout::placed($layout->complete($set, array_keys($chosen->filters->all()))) as $path) {
            $filter = $chosen->filters->get($path);

            // A menu without choices helps nobody: there are no tags yet, for example.
            if ($filter !== null && ($filter->kind !== Filter::CHOICE || $filter->choices() !== [])) {
                $inputs[$path] = $filter->input();
            }
        }

        $parts = $layout->draw($set, $inputs, $chosen->get(...), true);

        return $parts === [] ? null : new FilterForm($this, $set, $chosen, $parts, $url ?: $this->listUrl(), $isDraft);
    }

    /** The address of the list with these choices. @param string $url Another list than the one on this page */
    public function address(Chosen $chosen, string $url = ''): string
    {
        return RouteHelper::with($url ?: $this->listUrl(), $chosen->query());
    }

    /** The address of a record, or without one the start page of the App. */
    public function url(?Record $record = null): string
    {
        return $record ? RouteHelper::record($record, $this->app) : RouteHelper::records($this->app);
    }

    /** The address of this list without any choices: its category, the App, or a search page. */
    public function listUrl(): string
    {
        return $this->page ?: ($this->category ? RouteHelper::category($this->category, $this->app) : RouteHelper::records($this->app));
    }

    public function editUrl(Record $record): string
    {
        return $this->canEdit($record) ? RouteHelper::form($this->app, $record->typeId, $record->id) : '';
    }

    /**
     * A pencil to change one answer where people read it. Empty for who may not do that, and for questions that need
     * the whole form.
     *
     * @param string $path  "title", or "fields.city" for a field
     * @param string $place "list" or "record"
     */
    public function change(Record $record, string $path, string $place = 'record'): string
    {
        $input = $this->changeable($record->typeId)[$path] ?? null;

        if ($input === null || ($place !== 'record' && $this->type($record)->params->get('change_in', 'record') !== 'both') || !$this->canEdit($record)) {
            return '';
        }

        $label = $place === 'record'
            ? Text::sprintf('COM_JOOMCCK_CHANGE_X', $input->labelText())
            : Text::sprintf('COM_JOOMCCK_CHANGE_X_OF', $input->labelText(), $record->title);
        $url   = Route::_('index.php?option=com_joomcck&task=record.question&format=json&id=' . $record->id . '&path=' . $path, false);
        // Without the script it leads to the form.
        $names = ['class' => 'jcck-change', 'href' => $this->editUrl($record), 'data-jcck-change' => $url, 'aria-haspopup' => 'dialog', 'aria-label' => $label, 'title' => $label];

        return '<a ' . ArrayHelper::toString(array_map(static fn (string $text) => htmlspecialchars($text, ENT_QUOTES, 'UTF-8'), $names)) . '></a>';
    }

    /** @return array<string, Input> What this person can change one by one, by path */
    private function changeable(int $typeId): array
    {
        if (isset($this->changeable[$typeId])) {
            return $this->changeable[$typeId];
        }

        $type = $this->component->structure()->type($typeId);
        $form = $this->component->formChoice()->of($this->app, $type, false, $this->user, '');

        $this->changeable[$typeId] = $this->component->recordForms()->single($type, $form, $this->user);

        if ($this->changeable[$typeId] !== []) {
            // The dialog comes later, and own scripts in it need the names of Vue and our tools: a page has to start with them.
            Factory::getApplication()->getDocument()->getWebAssetManager()->useScript('com_joomcck.site')
                ->useScript('@joomcck/vue')->useScript('@joomcck/forms');
        }

        return $this->changeable[$typeId];
    }

    public function canTrash(Record $record): bool
    {
        return !$this->isPreview && $record->state !== -2
            && $this->component->policy()->can($this->user, Ability::DeleteRecord, $this->app, null, $record);
    }

    /** What to tell people about a record that is not simply published; empty when it is. */
    public function stateText(Record $record): string
    {
        $now = Factory::getDate()->toSql();

        return match ($record->state) {
            1       => match (true) {
                $record->publishDown !== null && $record->publishDown <= $now => Text::sprintf('COM_JOOMCCK_ENDED', $this->moment($record->publishDown)),
                $record->publishUp !== null && $record->publishUp > $now      => Text::sprintf('COM_JOOMCCK_PLANNED', $this->moment($record->publishUp)),
                default                                                       => '',
            },
            2       => Text::_('JARCHIVED'),
            -2      => Text::_('JTRASHED'),
            default => Text::_('COM_JOOMCCK_PENDING'),
        };
    }

    private function moment(string $stored): string
    {
        return HTMLHelper::_('date', $stored, Text::_('DATE_FORMAT_LC2'));
    }

    public function canEdit(Record $record): bool
    {
        return !$this->isPreview && $this->component->policy()->can($this->user, Ability::EditRecord, $this->app, null, $record);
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

# Filters and search

What people can narrow a list by, where these filters stand, and how they look. The first part is for everybody who sets
up a website. The rest is for people who build Apps, templates and fields.

- [Arrange the filters](#arrange-the-filters)
- [Where they are, and when a choice counts](#where-they-are-and-when-a-choice-counts)
- [Several sets for one App](#several-sets-for-one-app)
- [A search page](#a-search-page)
- [Filters in a module](#filters-in-a-module)
- [Links to a list](#links-to-a-list)
- [Another look](#another-look)
- [Replace the HTML](#replace-the-html)
- [Filters of an own field type](#filters-of-an-own-field-type)
- [Good to know](#good-to-know)

## Arrange the filters

Open an App and choose "Main filters". It works like the [form builder](forms.md#arrange-a-form): the parts on the left,
the filters as the website shows them on the right, and nothing changes on the website before you save.

These filters are there:

| Filter | |
|---|---|
| Search | The words people look for |
| Fields | Every field with "Offer as a filter" |
| Category, Tag, Rating | Take them in from the list below the parts |
| Sort by | The order of the list |

Choose a filter to give it another label, a help text and a look. A menu, a list or buttons can take one choice or
several. When a record can have several values itself, you also say whether it needs one of the choices or all of them.

**Rules.** "Only when" shows a filter, or a whole part, when other choices fit: the filter for the kitchen comes when
people choose "Restaurant". A rule about a category is also about the categories below it, and it knows the category page
people are on. "Offer fewer choices" shortens a list by what is chosen elsewhere.

**One filter for several fields.** With "One filter for several fields" one box looks in all of them: a text in the name and
the street, or a language among the first and the second language. A record is found when one of the fields fits. The
fields have to be of the same kind, and need the same choices.

A field you add later comes into the main set by itself.

On a website with several languages, the texts of a set can be written in each of them: see
[Texts in several languages](forms.md#texts-in-several-languages).

## Where they are, and when a choice counts

"Where it is, who gets it, and how it works" is above the parts.

| Setting | |
|---|---|
| Place | Above the list, left or right of it, or not on the list at all |
| On these pages | On the start page of the App, on its categories, or both |
| User groups | Who gets this set. It is no permission: a link can still ask for the same results |
| When a choice counts | After a click on "Show results", at once, or at once on computers only |
| Behind a button on phones | The search box stays on the page, the filters open on top of it |

At once means: the list changes without loading the page. The address changes too, so people can go back, save it and
send it. Without JavaScript, every set is a normal form with a button.

What is chosen stands above the list, and people can take back each choice or all of them. "Show what is chosen" in the
settings of the App turns that off.

## Several sets for one App

"New set of filters" makes another one, empty or as a copy. All that fit are shown: a few filters above the list and more
at the side, or one set for guests and another one for your team. A set can stand on the list, on a search page, in a
module, or in all three.

A set decides what people are offered, not what they can find. Records, fields and categories somebody may not see are
never found, also not through a link that somebody wrote by hand.

When you export an App, its sets go along.

## A search page

The menu item "App: search page" shows one set of filters and what people find with it, with a title and an address of its
own.

## Filters in a module

The module "JoomCCK filters" shows a set at any module position. On the list of its App it changes this list, also at
once. On all other pages it leads there, or to the search page of the same set.

## Links to a list

Everything that is chosen is in the address, so any link can do it too:

| In the address | |
|---|---|
| `q=garden` | Words |
| `category=12`, `tag=7` | A category with what is below it, a tag |
| `rating=4` | Four stars or more |
| `sort=newest` | The order |
| `filter[city]=Rabat` | A field |
| `filter[kind][]=flat&filter[kind][]=house` | One of several choices |
| `filter[kind][]=flat&filter[kind][]=house&filter[kind][match]=all` | All of them |
| `filter[price][min]=100&filter[price][max]=300` | From and to. A date is `2027-02-28` |
| `filter[first_language,second_language]=fr` | One of several fields |

A filter you took out of a set still works in a link.

## Another look

Our looks are `text`, `range`, `select`, `list`, `buttons` and `stars`. Your own look is a file, and people find it in the
builder next to ours. This one shows a colour before each choice:

```php
<?php // templates/<template>/html/com_joomcck/layouts/filters/style/swatches.php
\defined('_JEXEC') or die;
['id' => $id, 'name' => $name, 'choices' => $choices, 'several' => $several] = $displayData;
?>
<div class="jcck-choices jcck-choices-buttons">
    <?php foreach ($choices as $i => $choice) : ?>
        <label class="jcck-choice"<?php echo $choice['isOffered'] ? '' : ' hidden'; ?>>
            <input type="<?php echo $several ? 'checkbox' : 'radio'; ?>" id="<?php echo $this->escape($id . '-' . $i); ?>"
                name="<?php echo $this->escape($name . ($several ? '[]' : '')); ?>" value="<?php echo $this->escape($choice['word']); ?>"
                <?php echo $choice['isChosen'] ? 'checked' : ''; ?> <?php echo $choice['isOffered'] ? '' : 'disabled'; ?>>
            <span class="swatch swatch-<?php echo $this->escape($choice['value']); ?>"><?php echo $this->escape($choice['text']); ?></span>
        </label>
    <?php endforeach; ?>
</div>
```

```php
<?php // swatches.settings.php, next to it
\defined('_JEXEC') or die;

return ['label' => 'Colours', 'for' => ['choice']];
```

`for` says which filters can have it: `text`, `choice`, `range`, or the path of one, such as `rating`. Put both files into
`apps/<app alias>/filters/style/` when only one App needs them, or into the `layouts` folder of an App package.

| In `$displayData` | |
|---|---|
| `id`, `name` | For the element people use. Several elements start their ids with it, such as `$id . '-0'` |
| `value` | What is chosen: a text, a list, or `min` and `max` |
| `choices` | For each: `word` for the address, `value`, `text`, `level` below others, `isChosen`, `isOffered` |
| `several` | Can people choose more than one? |
| `label`, `help`, `about` | The texts, and the id of the help for `aria-describedby` |
| `filter`, `input`, `form` | Everything else about the filter, its settings in this set, and the set |

Keep `name` and the ids. Then rules, "at once" and the phone view work with your look as well.

## Replace the HTML

The first file that exists counts: `apps/<app alias>/` in `templates/<template>/html/com_joomcck/`, then `layouts/` there,
then the App package, then ours.

| File | Draws |
|---|---|
| `filters/set-<set alias>.php`, `filters/set.php` | The whole set |
| `filters/filter-<name>.php`, `filters/filter.php` | One filter with label and help. The name is `category`, `search`, or the one of a field |
| `fields/<field name>/filter.php` | What people use for one field |
| `fields/<field type>/filter.php` | The same for all fields of a type, until somebody chooses another look in the builder |
| `filters/category.php`, `filters/tag.php`, `filters/rating.php`, `filters/search.php`, `filters/sort.php` | The same for these filters |
| `filters/style/<look>.php` | One look |
| `filters/part/box.php`, `row.php`, `column.php`, `fold.php`, `text.php`, `picture.php`, `line.php` | The parts around the filters. `$form->icon($props['icon'] ?? '')` draws the icon of a part |
| `filters/chosen.php` | What is chosen, above the list |
| `list/results.php` | What changes when a choice counts at once |

Our own files are in `components/com_joomcck/layouts/`. The colours and sizes come from the [theme](forms.md#change-the-look-with-a-theme),
also for filters.

A script of yours that works on the records hears `joomla:updated` on the list after it has changed.

`php cli/joomla.php joomcck:check` looks for values that are printed without `escape()` in your files.

## Filters of an own field type

A field says how people filter by it:

```php
public function filterKind(FieldDefinition $field): string
{
    return 'range'; // or 'text', 'options', or '' for no filter
}
```

That is enough for the usual ways: the look, the address, the builder and the search follow from it. For another way of
searching, write `filter()` too. The object it gets writes the SQL, so no value of a visitor ever gets into it:

```php
public function filter(ValueFilter $filter, mixed $value, FieldDefinition $field): void
{
    $filter->contains(\is_scalar($value) ? preg_replace('/\D/', '', (string) $value) : '');
}
```

## Good to know

- **Links to filtered lists are "nofollow"** unless you change that in the options of JoomCCK, so search engines do not
  read every combination.
- **At most 20 choices** of one filter count at once.
- **Version 6.** The upgrade makes a main set for an App that had its tag filter switched on. Filter templates of version 6 do not
  fit any more. Looks, order and labels are now settings of the set.
- **Not there yet:** the number of records beside a choice, hiding choices without records, a slider, suggestions while
  typing, filters for the content type and the author, and saved searches.

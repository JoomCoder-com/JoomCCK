# Forms and themes

JoomCCK 7 has its own forms. PHP says what is asked and what is allowed, Vue draws it in the browser, and both check the
same rules. The server always has the last word.

The first part is for everybody who sets up a website. The rest is for people who build Apps, templates and fields, and
needs no build tool, unless you want one.

- [Arrange a form](#arrange-a-form)
- [Rules between questions](#rules-between-questions)
- [Questions people answer several times](#questions-people-answer-several-times)
- [Questions about the record itself](#questions-about-the-record-itself)
- [Several forms for one content type](#several-forms-for-one-content-type)
- [Texts in several languages](#texts-in-several-languages)
- [Change the look with a theme](#change-the-look-with-a-theme)
- [Give the questions another place](#give-the-questions-another-place)
- [Replace an input with your own](#replace-an-input-with-your-own)
- [Replace a part around the inputs](#replace-a-part-around-the-inputs)
- [Make a part for the form builder](#make-a-part-for-the-form-builder)
- [Describe a form in PHP](#describe-a-form-in-php)
- [Make a field type](#make-a-field-type)
- [Good to know](#good-to-know)

## Arrange a form

Every content type has a main form. Open the content type and choose "Main form": on the left are the parts of the form,
on the right is the form as the website shows it, and you can try it out there. Nothing changes on the website before you
save.

- **Move a part** with its handle: drag it, or use the arrow keys. The buttons with arrows do the same.
- **Choose a part** to set it. For a question that is another label, help or example, whether it is required, and when it
  is shown. A click in the preview chooses it too.
- **Take a question out** when nobody should be asked for it here. What a record already has stays.
- **Undo** is Ctrl+Z, and Ctrl+Y does it again.

| Part | What it does |
|---|---|
| Box | Holds questions together, with a title and an icon if you like. Tabs, steps and parts to open can have an icon too |
| Row | Puts what is in it next to each other, equally wide or not. On a phone it goes below each other |
| Column | Several questions below each other, as one place in a row |
| Tabs | People open the one they want. A tab with a mistake is marked |
| Steps | One after the other. The next one comes when the answers are right. A form has steps once, around everything |
| Part to open | Closed until people open it |
| Text, picture, line | Between the questions |

A field you add later comes into the main form by itself, at the end or in the last step. When you save, JoomCCK looks
whether somebody else changed the form in the meantime, so nobody's work is lost.

## Rules between questions

Choose a question in the builder to give it rules. A rule looks at other answers: is, is not, is filled in, is empty, is
more or less than, joined with "and" or "or".

| Rule | What it does |
|---|---|
| Only when ... | Shows the question, or a whole part, when the rule fits |
| Required, when ... | Asks for an answer only then |
| People can change it | No, and it is only shown; no, and nobody sees it; or not when a rule fits |
| Fill in by itself | Gives the answer, until somebody writes another one |
| Offer fewer choices | Only some of the choices of a list, always or when a rule fits |

**Filling in.** A text can hold other answers: with "Insert an answer", `{fields.city}` stands for what is in City. A
question can have several rules. The first one that fits counts, and one without a condition is for when no other fits.
When none of the answers in a text is there yet, it stays empty.

This is also how you make the title of a record from its fields: choose Title, fill it in with
`{fields.kind} in {fields.city}`, and set "People can change it" to "No, and nobody sees it".

The settings of the content type say how long a title can be, and whether every title can be there only once. They count in
all its forms, and for titles made of answers too: one that is too long is cut. Records from before such a rule keep the
title they have.

**Questions people can't change.** A new record gets what the question is filled in with. A record that exists gets that
too, or keeps what it has when nothing is filled in.

**Fewer choices.** When several rules fit, their choices add up. When none fits, all are offered. A record from before you
made the rule keeps its answer until somebody changes the answers the rule is about.

The server follows the same rules. It does not check or save what was not shown, it works out locked answers again
whatever the browser sent, and it refuses a choice that was not offered. Three things are good to know:

- **A rule belongs to one form.** It is no permission: who may never change a field is set in the field itself.
- **A rule also counts for people who can't see the answer it is about.** Their page does not get that answer. But who
  can read a question can read everything you fill it in with, so think twice before you put a private field in a text.
- **Rules about categories and view levels are left out when you export an App**, because their numbers mean something
  else on another website.

## Questions people answer several times

Some answers belong together, and nobody knows how many there will be: phone numbers with a name, ingredients with an
amount, opening hours for each season. Add a field of the kind "Repeatable group" for them. People fill in the first
entry, and add more with a button.

Under "What an entry asks" are its questions. Each has a text, a kind of answer, and the settings of that kind. A closed
question shows its text and its kind, and the arrows move it.

| Setting | What it does |
|---|---|
| Entries at least, entries at most | The form starts with as many as there have to be. People can still leave the whole group empty, unless the field is required |
| Text of the button that adds an entry | For example "Add a phone number" |
| In the form | A line or a box for each entry. "Automatic" takes lines for up to three short questions |
| On the website | A table, boxes or lines. "Automatic" takes a table for up to four questions. Lists of records show the first three entries in short |

Good to know:

- **A required question is required in every entry somebody starts.** An entry with nothing in it is not saved.
- **You can change the text and the order of questions at any time.** The answers stay with them.
- **When a question becomes another kind**, only the answers that fit the new kind are shown. The others, and those of a
  question you removed, go when somebody saves the group again.
- **Pictures, uploads, the editor and another group can't be in a group**, and neither can a kind of field that has its
  own setting for who may see something. Who can see or change the answers is set for the whole group.
- **Search and filters look for words** in all entries together.
- **Rules can't look into an entry yet.** In the builder they are for questions outside of a group.

## Questions about the record itself

Besides its fields, a form can ask when and for whom a record shows, whose it is, and what search engines read.

| Question | In the form | What it does |
|---|---|---|
| Status, access, featured | By itself, in the box "Publishing" | Who sees the record, and whether it comes first in lists |
| Start and finish publishing | By itself, in the same box | Before and after, only its author and the people who publish here see it, with a note that says why |
| Language | By itself, on a website in several languages | See below |
| Featured until | When you put it there | After that the record is like all others |
| Author | When you put it there | Gives the record to somebody else. People are found by their name |
| Alias | When you put it there | The end of the address of the page. Empty, it is made from the title and follows it |
| Meta description, keywords, search engines | When you put it there | What the page tells search engines |

The builder lists them under "Not in the form" until you use them.

**Who is asked.** Whoever has the permission "Edit State" in the App gets all of them; for "Author" the permission "Edit" is
needed too. In the settings of the content type you can open the dates, the language, and the alias with the texts for
search engines to one more view level each, for example so that authors can plan their own records. A record that waits
for approval still waits: a date publishes nothing.

Dates are typed in the time zone of each person, and kept in UTC.

**Languages.** "Records in other languages" in the settings of an App says whether its lists show all records, or only
those in the language of the page and those for all languages. In the second case a new record gets the language it is
written in, unless its form asks. A link to a record works in every language.

## Several forms for one content type

"New form" on the page of a content type makes another one, empty or as a copy. In "Name, who gets it, and what happens after
saving" you choose:

| Used | |
|---|---|
| By itself, when it fits | It takes the place of the main form: for new or existing records, for some user groups, in some Apps. When several fit, the first one in the list counts |
| Only through a link or menu item | People get it with `&form=<alias>` in the address, or from a menu item "Add a record" that has this form chosen |

A form only decides what is asked. Who may add or change records, and who may fill in a field, is decided by the settings
of the content type and of the field, in every form. A question that is required but not in a form can't stop people from
saving it; the builder says so.

When you export an App, its forms go along.

### Heading and buttons

Every form, also the main one, has these settings. The preview of the builder follows while you type.

| Setting | |
|---|---|
| Heading | "Add" or "Edit" with the name, your own text, or none |
| Text for people who are not signed in | Above the form, for example that they can't change their record later |
| Buttons | Which ones, in which order, each with your own text if you like. Without any the form has Save, Preview and Cancel |
| The buttons are | Below the form, above it, or both |

| Button | What happens |
|---|---|
| Save | People go where the form says, see below |
| Save and continue | They stay in the form of the record. Guests don't get this button, they can't come back to a record |
| Save and add another | The empty form, in the same category |
| Save as copy | A new record with these answers and with copies of the files. The record people came from stays as it was. They go on in the copy |
| Preview, Cancel | As everywhere |

One button of the list has to save. The first one that does is the main button, and the one the Enter key presses. People only
see buttons that do something for them: "Save as copy" while they change a record and may add one of this type.

A copy is checked like every new record, with the form and the rules for new records. When the title was not changed, it gets a
number: "Blue house (2)".

### After saving

Every form, also the main one, says what happens when somebody saved it:

| Setting | |
|---|---|
| People go to | The page of the record, the list of the App, the empty form again, the page they came from, or another address |
| Message | Your own text on the next page. When the record waits for approval, people read that too |
| Send an e-mail | For new records, changed records or both, to up to 10 addresses, and to the person who saved it when they are logged in |

The message, the subject and the text of the mail can hold answers: `{title}`, `{fields.city}`, `{link}`, `{app}` and
`{user}`. The addresses get every answer you put in. People only get answers they may see. All three can be the name of a
language text. The addresses are not in the file of an App.

### Drafts

What logged-in people fill in is kept while they type, also with mistakes in it. A new record goes on where they stopped,
with a button to start again. For a record that is there already, the form offers the changes that were not saved, and says
when somebody else changed it since then.

- Only the person who typed it gets a draft back, and only what they may still fill in.
- It is there until they save, for 30 days at most. Uploads in it stay as long.
- Every form has a draft of its own. Nobody has more than 50.
- Guests have none: the next person at the same computer would see it. Their browser asks before they leave the page.

"Keep drafts" in the settings of the content type switches them off. Then the browser asks everybody.

### Preview

"Preview" shows the page the record will have, made by the same rules and layouts as the real one, and saves nothing. The
answers may still have mistakes in them: those are left out, and the preview names the questions. Links and buttons in it
do nothing. "Preview" in the settings of the content type takes the button away.

A layout can ask for `$ui->isPreview`, for example to leave out something that needs a record that exists. A new record
has the number 0 in a preview.

### Change one answer

People who may change a record get a pencil next to each answer on its page. It opens only that question, and the page
shows the new answer without loading again. "Change single answers" in the settings of the content type says where the
pencils are: on the page of the record, there and in lists, or nowhere.

- **All rules of the form count.** There is no pencil for a question that is not in the form, is locked, or can't be
  filled in by this person. Where a rule about another answer closed the question, the pencil opens the whole form.
- **Everything else stays as it is**, also an old answer that would not be taken any more today. Answers that follow this
  one, such as a title made of fields, are worked out again. A change that would empty another answer is refused, with the
  name of that question: it is made in the whole form.
- **Approval and e-mails** work as for the whole form. When the record has to be approved again, people read that before
  they save.
- Questions without an answer are not on the page, so they have no pencil. Neither have categories, tags, and texts with
  the editor. "Edit" opens the form with all of them.

An own layout puts the pencil where it likes. It is empty for who may not change the answer:

```php
<?php echo $ui->field($record, 'city'), $ui->change($record, 'fields.city'); ?>
<?php echo $ui->change($record, 'title', 'list'); // in a list ?>
```

After a change the part with the class `jcck-record` is replaced, or the list. A script that did something to it listens
for `joomla:updated`, the event Joomla has for this.

## Texts in several languages

On a website with more than one content language, every text people read has "In other languages" below it: labels, help,
examples, choices, titles and descriptions of Apps, content types and categories, the texts in a form or a set of filters,
the lines of a rating, and the message and the e-mail after saving. Write the text of the website's own language above,
and the others below it.

- **What you leave empty** is shown in the first language.
- **Choices** have one line for each: the stored value, then its text, for example `flat | Wohnung`. The lines of a rating
  work the same way, with the first text in place of the value. Records and stars belong to the value, so it does not
  matter in which language somebody chose it.
- **The preview** of the builder has a menu with the languages of the website. It shows the form as people with that
  language get it, also the texts of Joomla and JoomCCK.
- **The name of a language text**, such as `COM_EXAMPLE_CITY`, still works in all of these places. It is good for an App
  that comes with language files.
- **E-mails** to the addresses in the form use the first text. Who saved the record gets the language of the page.
- **The file of an App** has all languages, also those the other website does not have yet.
- Where a translation of JoomCCK is not complete, people read English.

What a record says is not translated, and neither are texts that fill in a question: they become an answer.

## Change the look with a theme

A theme is a set of colours and sizes for everything JoomCCK shows. Four are included: Clean, Soft, Compact and
Underline. Choose one for the website in the options of JoomCCK, or for one App in its settings under "Look". There you
also choose where light and dark come from: the site template, the device of the visitor, or always one of them.

### In the editor

Open **Themes** in JoomCCK, and press **Make your own** on the theme you like best. Everything you leave empty stays as in
that theme, also when it changes later. The preview follows while you work. It shows examples of everything, or one of
your Apps, and as wide as on a phone, a tablet or a computer.

- **Colours for** switches between the light and the dark colours. Many site templates have no dark version: then
  visitors see the dark ones only in Apps where "Light or dark" is not the site template.
- A yellow box says which colours some people can't read well, and how much contrast they need.
- **Download** gives you the theme as a `theme.json`, to add it on another site or to use it as a folder, see below. It
  has the values of all own themes below it in it.
- The file of an App has its own theme with it. A site that has another theme with that name keeps both.
- When you delete a theme, its Apps get the theme of the website, and themes based on it keep their look.

People who may build Apps can use the editor. A theme can only hold colours and sizes, never other CSS: values that load
a file or end the style are refused.

### As a folder

For a theme with CSS or own parts of forms, or to keep it with your site template, make a folder with one file:

```
templates/<template>/html/com_joomcck/themes/olive/theme.json
```

```json
{
  "name": "Olive",
  "based_on": "soft",
  "colors": {
    "accent": ["#4d5b1f", "#c5d67d"],
    "accent-text": ["#ffffff", "#171b0a"],
    "page": ["#f7f5ec", "#14160e"],
    "surface": ["#fffdf6", "#1e2115"],
    "field": ["#ffffff", "#282c1c"],
    "field-border": ["#7d7f68", "#8f937a"]
  },
  "sizes": {
    "radius": "0.75rem",
    "field-radius": "2rem"
  }
}
```

It appears in the list of themes at once, also as a start for the editor. A colour has two values, for light and for dark; one value counts for both.
Write only what is different: the rest comes from the theme in `based_on`, and in the end from Clean.

| Colours | For |
|---|---|
| `accent`, `accent-text` | Buttons, links and chosen things, and the text on them |
| `text`, `muted` | Text, and less important text |
| `page`, `surface` | The background of the page and of boxes. `page` is used when light and dark do not come from the template |
| `border` | Lines and the edges of boxes |
| `field`, `field-text`, `field-border` | What people type in |
| `danger` | Mistakes |
| `success` | Good news, for your own parts and layouts: nothing of ours uses it yet |
| `focus` | The frame around the element the keyboard is on |

| Sizes | For |
|---|---|
| `radius`, `field-radius` | Round corners of boxes, and of inputs and buttons |
| `spacing`, `gap` | The space between questions, and inside and between boxes |
| `field-border-width`, `field-padding`, `field-height`, `field-shadow` | The shape of inputs |
| `field-columns` | `minmax(0, 1fr)` puts the label above the input, `12rem minmax(0, 1fr)` next to it |
| `label-weight`, `form-width`, `box-shadow` | Labels, the width of a form, the shadow of boxes |

A theme with a name we use, such as `clean`, replaces ours. A folder also comes before a theme of the editor with the same
name; the page Themes tells you when that happens. With `"follow"`, a theme takes colours from the site template
while light and dark come from there: see `media/com_joomcck/themes/clean/theme.json`.

When the variables are not enough, add a `theme.css` next to `theme.json`. In it, every variable is there as
`--jcck-accent`, `--jcck-field-radius` and so on. Please check your colours: text needs a contrast of 4.5 to 1, the edge
of an input 3 to 1. Our own themes are tested for this in light and dark.

An App package brings themes in its `media` folder, as `themes/<name>/theme.json`.

## Give the questions another place

The form builder is enough for most forms. A layout is for HTML of your own.

Copy `components/com_joomcck/layouts/form/fields.php` to your template and write any HTML around these elements:

```php
<?php \defined('_JEXEC') or die; ?>
<jcck-errors></jcck-errors>
<div class="row mb-4">
    <div class="col-md-8"><jcck-field name="title"></jcck-field></div>
    <div class="col-md-4"><jcck-field name="fields.price"></jcck-field></div>
</div>
<jcck-fields></jcck-fields>
<jcck-buttons></jcck-buttons>
```

| Element | What appears there |
|---|---|
| `<jcck-field name="...">` | One question. A field of the content type is `fields.` and its name |
| `<jcck-errors>` | What is wrong, after a try to save |
| `<jcck-buttons>` | The buttons of the form. Once or more; then the setting "The buttons are" does nothing |
| `<jcck-fields>` | All questions that have no other place, as they are arranged in the builder |

What you leave out is added at the end, so nothing gets lost.

| File in `templates/<template>/html/com_joomcck/` | For |
|---|---|
| `layouts/form/fields.php` | All forms |
| `apps/<app alias>/form/fields.php` | The forms of one App |
| `apps/<app alias>/form/fields/<type alias>.php` | One content type |

## Replace an input with your own

An input is a Vue component in one JavaScript file. This one makes a slider of a number field:

```js
// templates/<template>/html/com_joomcck/apps/<app alias>/fields/price/input.js
export default {
  props: ['path', 'input', 'modelValue', 'attrs'],
  emits: ['update:modelValue', 'blur'],
  template: `
    <input v-bind="attrs" type="range" min="5" max="150" step="5" :value="modelValue || 5"
      @input="$emit('update:modelValue', $event.target.value)" @blur="$emit('blur')">
    <output>{{ modelValue }}</output>
  `,
};
```

JoomCCK still draws the label, the help and the mistakes, and checks the rules of the field.

| What you get | |
|---|---|
| `modelValue` | The answer: a text, or a list where several answers are possible |
| `attrs` | For the element people fill in: its id, its name, what screen readers need, and `disabled` when people can't change it |
| `input` | All about the question: `label`, `options`, `rules`, `props` and more |
| `path` | Its place in the form, such as `fields.price` |
| `update:modelValue` | Tell this event about every new answer |
| `blur` | Tell this event when somebody leaves the input: then its answer is checked |

An input of several elements, such as a row of buttons, sets `->with('group', true)` in PHP. The label then belongs to the
group, and you give each element its own name for screen readers.

The first of these files counts, first in the folder of the App, then in the one for all Apps:

| File in `apps/<app alias>/` or `layouts/` | Replaces |
|---|---|
| `fields/<field name>/input.js` | The input of one field |
| `fields/<group name>/<question name>/input.js` | One question of a repeatable group, in every entry. `path` is `fields.people.0.mail` there |
| `fields/<field type>/input.js` | All fields of one type, such as `number`, also in groups |
| `form/inputs/<input>.js` | One kind of input wherever it is used: `text`, `email`, `link`, `textarea`, `number`, `date`, `choice`, `words`, `rows`, `files`, `editor`, `media`, `captcha` |

After the template comes the App package, with the same paths in the `layouts` folder of its `media` folder, and then the
theme, with `inputs/<input>.js` next to `theme.json`.

### Tools you can import

```js
import { ref, computed } from '@joomcck/vue';
import { useForm, inputs } from '@joomcck/forms';
```

`@joomcck/vue` is the Vue of JoomCCK, so there is only one on the page.

| From `@joomcck/forms` | |
|---|---|
| `useForm()` | The whole form: `get(path)`, `set(path, value)`, `errors`, `isBusy`, and `beforeSend(path, action)` for work that has to be done before saving. With `true` as the third argument it also runs to keep a draft: for an input that only gives its answer when it is asked |
| `useField(props)` | One question: `id`, `errors`, `required`, `locked`, `value`, `attrs`, `leave()`. For own parts |
| `inputs`, `parts` | Ours, to put something around them instead of writing them again |
| `ControlSlot` | The input of a question, also when it is an own one |

This one adds a button to our own number input:

```js
import { inputs } from '@joomcck/forms';

export default {
  components: { NumberInput: inputs.number },
  props: ['path', 'input', 'modelValue', 'attrs'],
  emits: ['update:modelValue', 'blur'],
  template: `
    <NumberInput v-bind="$props" @update:model-value="$emit('update:modelValue', $event)" @blur="$emit('blur')" />
    <button type="button" class="jcck-button" @click="$emit('update:modelValue', '0')">Free</button>
  `,
};
```

### With a build tool

You can also write `.vue` files and build them with Vite, as a library in the format `es`. Keep Vue and our tools out of
your file, the page already has them:

```js
build: {
  lib: { entry: 'src/Price.vue', formats: ['es'], fileName: () => 'input.js' },
  rollupOptions: { external: ['vue', '@joomcck/forms'], output: { paths: { vue: '@joomcck/vue' } } },
}
```

### When a script does not work

The form uses our input instead, and the console of the browser says why. So a mistake in a script never stops people
from sending a form.

## Replace a part around the inputs

The label, the box and the buttons are components too:

| File in `apps/<app alias>/` or `layouts/` | Draws | Gets |
|---|---|---|
| `form/parts/field.js` | Label, help, input and mistakes of one question | `path`, `input` |
| `form/parts/box.js` | A box with a title | `title`, `icon`, and the content as `<slot />` |
| `form/parts/row.js` | Questions next to each other | `widths` such as `2-1`, and the content as `<slot />` |
| `form/parts/column.js` | Questions below each other, in a row | the content as `<slot />` |
| `form/parts/fold.js` | A part that opens | `title`, `icon`, `open`, `paths`, and the content as `<slot />` |
| `form/parts/tabs.js` | Tabs | `pages`, each with `title`, `icon` and `isShown`, and the content of each as `<slot :name="`page-${i}`" />` |
| `form/parts/steps.js` | Steps | the same, and `free` in a record that exists: then people go where they like |
| `form/parts/text.js` | A text between the questions | `title`, and `text` or `html` |
| `form/parts/picture.js` | A picture | `src`, `alt` |
| `form/parts/line.js` | A line | |
| `form/parts/buttons.js` | Save, Preview and Cancel | `buttons`, those of the form, each with `is` (`save`, `stay`, `another`, `copy`, `preview`, `cancel`) and its own `text` or `''`; `cancel`, the address to go back to; `preview()`, or `null` where there is none; and `send(is)`. A `<button type="submit" value="another">` does the same as `send('another')` |
| `form/parts/summary.js` | The list of mistakes | `general`, the messages that belong to no question |
| `form/parts/draft.js` | The note about a draft | `found`, with `text`, `isOpen`, `isNew` and `go`, the address of the form with the draft; and `drop()` |

A theme can have them too, as `parts/<part>.js`. This one puts the help below the input:

```js
import { useField, ControlSlot } from '@joomcck/forms';

export default {
  components: { ControlSlot },
  props: ['path', 'input'],
  setup: (props) => useField(props),
  template: `
    <div class="jcck-input" :data-jcck-path="path" :hidden="!shown" :role="group ? 'group' : null" :aria-labelledby="group ? id + '-label' : null">
      <component :is="group ? 'span' : 'label'" :id="id + '-label'" class="jcck-label" :for="group ? null : id">
        {{ input.label }} <small v-if="marked">{{ form.text('required') }}</small>
        <small v-if="locked">{{ form.text('locked') }}</small>
      </component>
      <div class="jcck-answer">
        <ControlSlot :path="path" :input="input" />
        <p v-if="errors.length" :id="id + '-error'" class="jcck-error">{{ errors.join(' ') }}</p>
        <p v-if="input.help" :id="id + '-help'" class="jcck-help">{{ input.help }}</p>
      </div>
    </div>
  `,
};
```

Keep the ids that end in `-label`, `-help` and `-error`: screen readers find the texts with them. Keep `data-jcck-path`
too: the list of mistakes uses it to jump to a question.

For own tabs and steps, `usePages(props)` from `@joomcck/forms` has the page that is open, `go(page)`, and where the
mistakes are. It also opens the right page when somebody jumps to a mistake.

## Make a part for the form builder

An App package or a field plugin can bring own parts, and people find them in the builder next to ours. In a package that
is a class of your own:

```php
// plugins/joomcckapps/recipes/src/Recipes.php
namespace Acme\Plugin\JoomcckApps\Recipes;

use JoomCoder\Component\Joomcck\Administrator\Form\{BlockKind, Input};
use JoomCoder\Component\Joomcck\Administrator\Packages\AppPackage;

\defined('_JEXEC') or die;

final class Recipes extends AppPackage
{
    public function blocks(): array
    {
        return [
            new BlockKind('recipes_notice', 'Notice', 'bell', settings: [
                Input::textarea('text')->label('Text')->required()->max(500),
                Input::toggle('strong')->label('Important'),
            ], module: 'plg_joomcckapps_recipes/notice.js'),
        ];
    }
}
```

Tell `services/provider.php` about the class:

```php
return new AppPackageProvider('recipes', 'Acme\\Plugin\\JoomcckApps\\Recipes', \Acme\Plugin\JoomcckApps\Recipes\Recipes::class);
```

The script draws it, on the website and in the preview. It gets what people set:

```js
// media/plg_joomcckapps_recipes/notice.js
export default {
  props: ['text', 'strong'],
  template: `<p class="jcck-help" role="note"><strong v-if="strong">{{ text }}</strong><template v-else>{{ text }}</template></p>`,
};
```

- The name starts with the one of your plugin, so that two plugins never mean different things with one name.
- `holds: BlockKind::PARTS` makes a part others can be put into, as `<slot />`. With `BlockKind::PAGES` it gets pages, like
  tabs.
- `draw: fn (array $props): array => [...]` changes what the script gets, when that is not what people set.
- When your plugin is switched off, the questions in your part are still asked. They only lose the look.

Any other plugin does the same with the event `onJoomcckRegisterBlocks`: `$event->add(new BlockKind(...))`.

## Describe a form in PHP

```php
use JoomCoder\Component\Joomcck\Administrator\Form\{Block, Condition, Form, Input};

$form = new Form(
    Input::text('title')->label('Title')->required()->max(100),
    Input::choice('kind')->label('Kind')->options(['flat' => 'Flat', 'house' => 'House'])->required(),
    Block::row(
        Input::number('price', 2)->label('Price')->min(1),
        Input::date('free_from')->label('Free from'),
    ),
    Block::box(
        'Garden',
        Input::number('garden_size')->label('Square metres')->required(),
    )->showWhen('kind', 'house'),
);
```

| Input | Answer |
|---|---|
| `text`, `textarea`, `email`, `link`, `number`, `date` | A text. Dates are `2027-02-28`, with a time `2027-02-28T10:30` |
| `choice` | The value of an option, or a list with `->multiple()` |
| `yesNo` | `1`, `0`, or nothing |
| `words` | A list of texts, chosen or typed |
| `rows` | A list of rows, each with the inputs you gave it |
| `editor` | HTML, cleaned |
| `files` | Files that were uploaded |
| `menu` | Like `choice`, as a menu that opens |
| `toggle` | `1` or `0`, as a switch. `toggle('featured', true)` starts switched on |
| `level` | A view level of Joomla. `level('access', 0)` offers "nobody" too, and `-1` the author of the record |
| `media` | The address of a picture from the media manager. `media('photo', true)` asks for a text too, and answers `imagefile` and `alt_text` |
| `make('stars')` | What your own component answers |

`level`, `media`, `editor` and `files` can't be in `rows`.

| Block | |
|---|---|
| `box('Title', ...)`, `row(...)`, `column(...)` | Hold questions and other blocks |
| `tabs(Block::page('Title', ...), ...)`, `steps(...)` | Pages |
| `fold('Title', ...)` | A part that opens |
| `text('Text', 'Title')`, `picture('images/a.webp', 'What it shows')`, `line()` | Between the questions |
| `with('widths', '2-1')` | What else the part knows |

| Method | |
|---|---|
| `label()`, `help()`, `placeholder()` | Texts, already translated |
| `inLanguages()` | In settings: people can write this text in the other languages of the website too, see below |
| `required()` | Also with a condition: `->required(Condition::filled('price'))` |
| `showWhen()` | Only asked when it is true. A question that is not shown is not checked and not saved |
| `locked()` | People can't change it, always or with a condition. `concealed()` does not show it either |
| `fillWith()` | What it is filled in with: `->fillWith('Flat in {fields.city}', Condition::is('kind', 'flat'))`. Call it again for more rules |
| `offer()` | Only some of the choices: `->offer(['gas', 'oil'], Condition::is('kind', 'flat'))` |
| `min()`, `max()` | The smallest and largest number, the length of a text, or how many answers |
| `options()`, `multiple()` | For `choice` and `words` |
| `default()` | What it starts with |
| `look()` | For `choice`: `list`, `buttons`, `select`, `search`, or `auto`. `switch` for a yes and no. For `rows`: `lines` or `cards` |
| `rule()` | Another rule, see below |
| `with()` | Anything your component needs, as `input.props` |
| `module()` | The script of an own component, below the `media` folder |

Conditions are `Condition::is()`, `isNot()`, `filled()`, `blank()`, `above()` and `below()`, joined with `->and()` and
`->or()`.

`$form->read($raw)` cleans what was sent and checks it. It returns the answers of the questions this form has, and nothing
else: `all()` for the values, and `errors()` for what is wrong, by path.

### Rows

```php
Input::rows(
    'people',
    Input::text('name')->label('Name')->required(),
    Input::toggle('abroad')->label('Lives abroad'),
    Input::text('country')->label('Country')->required()->showWhen('abroad', true),
)->label('People')->max(5)->look('cards')->with('add', 'Add a person')
```

Paths and conditions in a row are about that row: `abroad` is the answer in the same one. Mistakes have the whole path,
such as `people.1.country`. Rows can be in rows too.

A row nobody wrote in is left out. What a question starts with, as with `default()`, does not count as written.

When one question decides what else is asked, give each of its answers its own questions:

```php
Input::rows(
    'questions',
    Input::text('label')->label('Question')->required(),
    Input::menu('type')->label('Kind')->options(['text' => 'Text', 'number' => 'Number'])->default('text'),
)->kinds('type', [
    'text'   => [Input::number('longest')->label('Longest answer')],
    'number' => [Input::number('decimals')->label('Decimals')->max(6)],
])->look('cards')->with('folded', true)
```

With `folded`, each card can be closed and then shows its first answer and its kind.

### Rules

These rules are checked in the browser and on the server: `min_length`, `max_length`, `pattern`, `number`, `min`, `max`,
`decimals`, `email`, `link`, `address`, `date`, `moment`, `min_items` and `max_items`. A `link` starts with http or
https; an `address` can also be a path on this website. The third argument is your own message:

```php
Input::text('code')->rule('pattern', '^[A-Z]{2}\d+$', 'Two capital letters, then digits.');
```

A rule of your own is a small class. It can look at the other answers too:

```php
final class AfterStart implements Rule
{
    public function check(mixed $value, Answers $answers): ?string
    {
        return $value > $answers->get('start') ? null : 'The end has to be after the start.';
    }

    // Null: only the server knows this rule. The message still appears at the question.
    public function forBrowser(): ?array
    {
        return null;
    }
}

Input::date('end')->rule(new AfterStart());
```

## Make a field type

```
php cli/joomla.php joomcck:make:field stars --vendor=Acme
php cli/joomla.php joomcck:make:field stars --app=recipes
```

The first command makes a plugin, the second adds the field to an App package. Both write a class, its settings, a layout
for the value and `input.js`, and the field is ready to use. If one of our inputs is enough, `input()` returns that one and
you can delete the script:

```php
public function input(FieldDefinition $field): Input
{
    return Input::number()->min(0)->max(5);
}
```

What can be set for each field of your type is a list of the same inputs. People see them when they edit the field, and you
read them from `$field->params`:

```php
public function settings(): array
{
    return [
        Input::number('most')->label(Text::_('PLG_JOOMCCK_STARS_MOST'))->min(3)->max(10)->default(5),
        Input::toggle('halves')->label(Text::_('PLG_JOOMCCK_STARS_HALVES')),
        Input::level('results_access')->label(Text::_('PLG_JOOMCCK_STARS_RESULTS'))->default(1),
    ];
}

// In your code and your layouts:
$most = (int) $field->params->get('most', 5);
```

A text that visitors read gets `->inLanguages()`. People can then write it in the other languages of the website, and
`$field->params` has the one for whoever reads the page:

```php
Input::text('hint')->label(Text::_('PLG_JOOMCCK_STARS_HINT'))->inLanguages(),
```

It works in the settings of a part for the builder too. When a setting is more than a text, such as lines with values, give
the translations a name and a help text of their own: `->inLanguages('line_texts', 'One per line: value | text')`. The
setting itself then stays the same in every language, and your code looks for the texts in `line_texts`.

Use `Input::level()` for who can see or do something. People who set up fields can then only give the access they have
themselves. Several boxes are possible too: `return [Block::box('Stars', ...), Block::box('Results', ...)]`.

### In a repeatable group

A field of your type can be a question in a [repeatable group](#questions-people-answer-several-times) without any
work: JoomCCK calls the same methods, and `$field` is the question. Its layout shows the answers there too, and a website
can have one for a single question: `fields/<group name>/<question name>/output.php`. Return `false` from `fitsInGroup()` when your field
needs the record it is in. A type with a setting for who can see something is left out by itself.

### Two more methods

| Method | When you need it |
|---|---|
| `complete(array $settings)` | Adds to the settings what nobody has to type, before they are stored |
| `asText(array $values, $field)` | The answer for an e-mail, when `display()` is only right on a page. For a link that is its address |

Before you give a field to others, run `php cli/joomla.php joomcck:check <folder>`. It finds output that is not escaped,
unsafe code and calls of version 6.

## Settings of a list layout

A layout in `list/style/` or `categories/style/` can have settings of its own. Put a file beside it with the same name and
`.settings.php`, for example `list/style/agenda.settings.php` for `list/style/agenda.php`:

```php
return [
    'label'    => 'Agenda',
    'settings' => [
        Input::toggle('months', true)->label('Group by month'),
    ],
];
```

The settings of an App show them while that layout is chosen, and the layout reads them with
`$ui->styleSetting('months', 1)`. This works in an App package and in the overrides of a template.

## Change settings from a program

The settings of Apps, content types, fields and categories are forms like these, for people and for programs. An answer
has the inputs, the values and the boxes they are in. When you save:

- What you don't send stays as it is.
- A setting that is not shown now is kept for later. A value for it that isn't allowed is left out.
- Each mistake comes with the path of its question, for example `{ "errors": { "params.limit": ["Enter 1 or more."] } }`.

## Good to know

- **Forms to add and edit a record need JavaScript.** Without it, visitors see a message that says so. Lists, search,
  filters, ratings and downloads work without it.
- **Rules in the browser are a help for people, not a protection.** Everything is checked again on the server, also the
  options, the rights and who owns the record.
- **`Input::make()` takes markup out of the answers.** Use `->filter('html')` for text with markup. With
  `->filter('plain')` nothing is taken out: your field has to check the text and your layout has to escape it.
- **The editor, the captcha and the media picker are those of Joomla**, so plugins for them go on working.
- **A website with a strict Content Security Policy** may not allow templates inside scripts. Build your components there,
  or write a `render` function.
- **The scripts of an override are public files**, like any other script on a website. Never put a key or a password in
  them.
- **The backend draws its settings with the same parts and inputs.** It has colours of its own, so a theme doesn't change
  them. The options of the component, of modules and of menu items are drawn by Joomla.

# From version 6 to version 7

Version 7 has its own tables (`#__joomcck_*`). The upgrade reads the tables of version 6 (`#__js_res_*`) and
copies them. It never writes to the old tables or files, so they stay as a safety copy.

**Not possible yet:** installing version 7 over version 6. For now, copy the `js_res_*` tables and the folder of
the uploads (usually `media/com_joomcck/uploads`) to a test site that has version 7. When the folder had another
name, enter it in the component options, under **Files**.

## How to run it

| Where | How |
|---|---|
| Backend | JoomCCK > **Upgrade**. The page works in pieces of a few seconds and can be closed at any time |
| Command line | `php cli/joomla.php joomcck:upgrade --check` shows what would happen, without `--check` it starts |
| Take it back | **Take it back** on the same page, or `joomcck:upgrade --undo` |

Only a Super User can start it. When it stops, it goes on where it was. Two windows at the same time are fine:
one waits for the other. After it, the Upgrade page lists everything that needs a look.

Taking it back also removes what was added in version 7 to the Apps and content types that were copied.

## What becomes what

| Version 6 | Version 7 |
|---|---|
| Section | App, with the same number. An offline section becomes an unpublished App |
| Content type | Content type, with the same number |
| Field | Field, with the same number. See the list below |
| Groups of fields and the settings of the form | The main form. See [Forms](#forms) |
| Category | Category, with the same number, address, picture and settings. Two with the same address next to each other: the second gets a number behind it |
| Record | Record, with the same number, dates, author, hits, version, view level and categories. The first category is the main one |
| Uploaded file | File, with the same number, name, title, description, date, uploader and downloads. See [Files](#files) |
| Archived / hidden record | Archived / unpublished |
| Date of creation in the future | "Publish from" date |
| Expiry date | "Publish until" date |
| "Who can moderate" and "Who can edit" of a type | Joomla permissions of the App |
| Moderators by name | A note: put them into a user group |
| Tags | Tags of JoomCCK with the same titles. Two that only differ in capital letters or spaces become one. A record gets the tags that version 6 showed on it |
| Ratings | Every rating, with the date. A record keeps the result it had until somebody rates it again. The address of a guest is only kept as a code nobody can read |
| Comments | Comments, with the same number, date, author, answers, state, view level, language and votes. See [Comments](#comments) |
| What people follow or left out, and how they want their mails | The same. See [Following and messages](#following-and-messages) |
| Menu items | The same menu items with new links |
| Old addresses (`items/34-blog`, `category-items/34-blog/news/72-tips`, `item/72-news/253-title`) | Lead to the new address (301). That of a category visitors can't see leads to the App |

When two old settings do not fit into one new setting, **the stricter one wins**. Nobody can see or do more than
before. A record that version 6 hid together with its category becomes unpublished when that category is gone. Groups that Joomla would allow more than version 6 did are denied in that App, with a note.

Not copied yet: bookmarks, versions of records, sales, custom templates. Their old tables are not touched, and the steps are added together with each feature.

## Forms

Every content type gets a main form that looks like its form in version 6. You can change all of it in the form builder.

| Version 6 | Version 7 |
|---|---|
| Groups of fields, shown as tabs (also vertical ones) | Tabs, with title, text and icon |
| ... as an accordion | Parts that open, the first one is open |
| ... as boxes or cards | Boxes |
| ... not shown | One box. The texts of the groups stay |
| Tab "Metadata" | "Search engines": alias, description, keywords, robots |
| Tabs "Special fields" and "Core fields" | "Publishing": state, view level, featured, dates, language, author |
| Who sees these questions | One view level for the dates, one for the language, one for the alias and the texts for search engines. Of several old ones the strictest. State, view level, featured and author are for people with the permission "Change state". What nobody saw is out of the form |
| Labels, heading, text for guests, buttons and their place | The same. "Preview" is new among the buttons. Who can't use a button doesn't see it |
| Longest title, unique title | The same |
| Title made of fields, `[12] in [15]` | The title is filled in with `{fields.kind} in {fields.city}`, and nobody sees the question |
| No title | New records get the name of the content type. The old ones have their number |

The settings of forms are files in version 6 (`components/com_joomcck/configs`). Put that folder into
`administrator/components/com_joomcck/version6/` of the site with version 7 before you start, because the settings of lists
and pages are there too. Without them forms only get their groups.

Own templates, CSS and JavaScript of a form are not copied. Neither are the codes `[USER]`, `[TIME]`, `[RND]` and `[DATE]`
in titles, nor fields that are no text, such as pictures. The Upgrade page names every content type with one of them.

## Comments

- An answer stays below the comment it answers. When that one is gone, or belongs to another record, it stands on its own.
- The text keeps paragraphs, line breaks, lists, quotes, code, links and bold, italic or struck text. Other tags go and
  their text stays. Of a picture in the text only the name is left, and the Upgrade page lists these records.
- Name and e-mail address of a guest stay. The IP address is only kept as a code nobody can read.
- Files come along when the comment was the one that got them. See [Files](#files).
- Comments of a record that no longer exists are left out.
- A record whose comments were closed has them closed.

| Settings in version 6 | Version 7 |
|---|---|
| Comments of JoomCCK, with all settings of the content type and the look of the list | The same settings in the content type |
| "Approval" and "Approval for guests" | New comments of everybody wait for approval: that is what both of them did |
| "Who can moderate comments" | The permission "Moderate comments and ratings" of the App |
| Most levels of answers | One less: version 6 counted the comment itself as the first level |
| Number of comments in lists, search in comments | The same settings in the App |
| Disqus, RSComments, VK, own JavaScript | "Another service". It shows nothing until its code is in the layout `comments/outside.php` of your template |

## Following and messages

| Version 6 | Version 7 |
|---|---|
| Followed sections, categories, records and authors, and what somebody left out | The same, with its date. Authors hear of their own records without following them |
| Who can follow: a view level for each of the four | One level for all: the strictest. What had "nobody" can't be followed |
| Events: who is notified | Nobody, or the same people. A view level that let only some followers hear of it is gone: the Upgrade page names these Apps |
| Events: personal message | Your own text, with `{user}`, `{title}`, `{app}`, `{author}`, `{stars}` and `{fields.city}` for `[USER]`, `[RECORD]`, `[SECTION]`, `[AUTHOR]`, `[RATE]` and `[12]` |
| "User can override" | "People can choose" |
| How often alerts come, their language, and what somebody switched off | The same |
| Following each new record of a section without a click | Does not exist. What these people follow already stays |
| The list of notifications | Not copied. It is about the past |
| Cron job for the alerts | Not needed. A [scheduled task](messages.md#the-scheduled-task) of Joomla sends the mails |

When version 6 never sent mails on your website, because nobody had set up its cron job, the Upgrade page reminds you that
version 7 does.

Taking the upgrade back leaves how people want their mails: who wants none still gets none.

## Files

Version 6 kept uploads in a folder of the website. Version 7 keeps them in a closed folder under random names, and
asks for permission before it sends one. The upgrade puts every file of version 6 there too:

- As a **hard link**, where the disk allows it: both versions then share one file, and it takes no extra space.
  Removing it in one version leaves it in the other. Where links are not possible, it is **copied**: then you need
  as much free space as the uploads have.
- The old folder is only read. Version 7 does not need it after the upgrade.
- Name, size, width, height and the tags of a sound come from the file itself, not from the old table.
- A file that several records used becomes one file for each of them.
- Uploads that no record uses are left out. Files that were missing in version 6 too are listed on the Upgrade page.
- Pictures of the media manager stay where they are.
- Only files in the folder for uploads are taken over, and of the images folder only pictures.

## Fields

| Version 6 | Version 7 |
|---|---|
| text | Text |
| textarea | Text area |
| digits | Number |
| select, radio, checkbox, multiselect, listautocomplete | Choice list. Not with choices from an SQL query |
| datetime | Date. Not for periods or several dates |
| email | E-mail address |
| url | Web address |
| html | Text with formatting |
| boolean | Yes / No |
| image | Picture: uploaded, from a folder, or from the media manager |
| gallery | Gallery |
| audio | Audio. MP3 copies made by FFmpeg are not offered yet |
| video | Video. Embed codes become links; a site that is not in the list is added to it |
| uploads | Files |
| all others, also your own | Kept, see below |

Settings grow with the values: a text that is longer than the limit, or a choice that is no longer in the list,
stays valid.

### A field without a field type

The field, its settings and its values are kept as they are. People who may edit the record see the values as
plain text under "fields can't be shown yet"; visitors see nothing, cannot search it, and exports leave it out. When a
plugin for the field type is installed, the Upgrade page offers **Convert**.

### Make your own field type read its old values

Implement `ReadsVersion6` in the plugin class:

```php
final class Stars extends FieldType implements ReadsVersion6
{
    /** The names of the old field types this one takes over. */
    public function version6Types(): array
    {
        return ['mystars'];
    }

    /** The new settings, or null when this field cannot be taken over. */
    public function version6Field(string $type, Registry $old): ?array
    {
        return ['params' => ['max' => (int) $old->get('stars', 5)]];
    }

    /** The new values. null for a part that does not fit: the owner of the site gets a note. */
    public function version6Values(mixed $stored, Registry $old): array
    {
        return [is_numeric($stored) ? (string) (int) $stored : null];
    }
}
```

Old values can hold anything. Version 6 often cleaned them only when they were shown, so check and clean them here.
`accept()` of the field type may widen its settings when stored values need it.

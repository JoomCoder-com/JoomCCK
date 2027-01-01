# JoomCCK 7

> [!WARNING]
> **In development. Do not use it on a live site.**
> This branch (`7.x`) is a complete rewrite. It is not finished, everything can still change, and there is no
> update path between development versions. For your website, use
> [JoomCCK 6](https://github.com/JoomCoder-com/JoomCCK/releases) from the `main` branch.

JoomCCK builds directories, catalogues, blogs and other Apps for Joomla, with your own fields and layouts.

| Branch | Version | Joomla | State |
|---|---|---|---|
| `main` | 6.x | 4.2 to 6 | Stable, for live sites |
| `7.x` | 7.0 | 6.x, and 7 when it is released | **In development** |

Version 7 needs Joomla 6 and PHP 8.3 or later. Sites on Joomla 4 or 5 update Joomla first: JoomCCK 6 runs on
Joomla 6 too.

![The fields of a content type in the management app of JoomCCK 7](docs/images/content-type.webp)

![A list with pictures, filters and sorting, made with JoomCCK 7](docs/images/list-with-filters.webp)

## What works today

- Apps (called sections in version 6) with content types, 15 field types, lists, records and forms
- Pictures, galleries, sound, videos and files: uploads in parts, sizes made when they are needed, download rights
- Repeatable groups: questions people answer several times, such as phone numbers with a name
- Categories with own pages, readable addresses, access levels and settings
- Tags: in the form and on the page of a record, as a filter, and a page to rename and merge them
- Ratings with stars: one for a record or several lines like "Price" and "Service", with three ways to work out the result
- Comments on records: answers, votes, files, private ones, approval, a feed, and a page for the people who look after them
- Following Apps, categories, records and authors, with messages on the website and by mail: see
  [following and messages](docs/messages.md), and for plugins that listen, [hear what happens](docs/events.md)
- Forms with an engine of their own: every input can be replaced, for one field, one App or the whole site, and four
  themes in light and dark, with an editor for your own: see [forms and themes](docs/forms.md)
- A builder for forms and for filters: parts to drag, rules between questions, and a preview to try out
- Filters and search: several sets for one App, on the list, as a search page or in a module, with results that change at
  once: see [filters and search](docs/filters.md)
- A management app in the backend and on the website
- Layout overrides in the site template, for all Apps or for one
- App packages with their own layouts and fields, and commands that create them
- Copying sections, types, fields, categories, tags, records, comments, ratings, followers and files of version 6: see [the upgrade guide](docs/migration.md)

Still to come: a search index, subscriptions, payments and more. The list with a proposal for each
feature of version 6 is in [docs/features-6-to-7.md](docs/features-6-to-7.md).

Ideas and mistakes are welcome in the [issues](https://github.com/JoomCoder-com/JoomCCK/issues). Please start the
title with "7.x". Report security problems by mail instead, see [SECURITY.md](SECURITY.md).

## Work on it

The folders are those of Joomla, so Joomla can run in this one: `bash build/dev-site.sh <Joomla 6 full package.zip>`
puts it around the source and registers JoomCCK. A change in PHP is on the site at once, one in `media/com_joomcck/app`
after `npm run build`. Run the script again without the zip after new plugins or tables. Git ignores the files of
Joomla, and JoomCCK is locked on that site: removing or updating it there would change the source.

| What | Command |
|---|---|
| Build the management app | `npm install` once, then `npm run build` in `media/com_joomcck/app` |
| Check the PHP syntax | `bash tests/lint.sh` |
| Build the package | `php build/build.php 7.0.0-dev1` |
| Build it and update the local test sites | `bash build/install-dev.sh 7.0.0-dev1` |
| Remove it from the test sites and install it again | `bash build/reinstall-dev.sh 7.0.0-dev1` |
| Test accounts, once per site | `bash tests/users.sh` |
| A second language for the tests, once per site | `bash tests/german.sh` |
| End-to-end and security test | `node tests/e2e.mjs [part ...] [site ...]` |
| Browser and accessibility test | `node tests/browser.mjs jcck-j62` |
| Copy the data of version 6 | `php cli/joomla.php joomcck:upgrade` ([how it works](docs/migration.md)) |

The test sites are `jcck-j60` (Joomla 6.0) and `jcck-j62` (Joomla 6.2), next to this folder. The accounts in the
tests exist only on such local sites. Their password, also that of the Super User `admin`, is read from
`JCCK_TEST_PASSWORD` or from the file `tests/.password`, which stays out of the repository.

# From JoomCCK 6 to 7: features and settings

This file lists every feature and every setting of JoomCCK 6.4 (free edition and paid Extended edition), with a proposal for JoomCCK 7. The product owner approves it line by line before the features are built.

## 1. How to read this list

| Mark | Meaning |
|---|---|
| Keep | The same thing is in 7. |
| Merge | The need stays. One better setting replaces several. The line names the new setting. |
| **Drop** | Gone. The line says why, and what to use instead. |
| New | Not in 6. Only in part 4, so the list of features is complete. |

| Column | Meaning |
|---|---|
| No. | Number of the line, so you can say "change line 214". Features have an F. |
| Edition | Where it is in 6: Free or Paid (Extended). Everything that is free today stays free. |
| In 7 | **done** = works in the development version today. **part** = the basic part works. **planned** = not built yet. |

- An **App** is what 6 calls a section. The labels are the English labels of 6, so some still say section or article.
- Names in **bold** in the last column, for example **Texts**, are new combined settings. Part 5 starts with a list of them.
- "It had no effect in 6" means that no code of 6.4 reads the setting.
- When a line has several settings, the labels are in the same order as the names.
- When neighbouring settings have the same label, it is written once.
- "Subscription component" is a separate product that sells plans.

## 2. Summary

JoomCCK 6.4 has **2600 settings** in 135 form files (XML). All 2600 are in part 5, in 1021 lines. A script reads the form files and stops when a setting has no line. A setting that 14 field types have counts 14 times here, but it is only one line in part 5.

### Settings

| Area | Settings | Keep | Merge | Drop | Lines |
|---|--:|--:|--:|--:|--:|
| Component options | 29 | 9 | 13 | 7 | 27 |
| App (section in 6) | 114 | 39 | 61 | 14 | 82 |
| Content type | 140 | 45 | 92 | 3 | 75 |
| Fields: settings of every field | 59 | 25 | 33 | 1 | 37 |
| Fields: settings that many field types share | 651 | 198 | 403 | 50 | 79 |
| Fields: settings of one field type | 476 | 149 | 269 | 58 | 271 |
| Categories | 60 | 39 | 18 | 3 | 23 |
| Records | 122 | 44 | 73 | 5 | 53 |
| Record page | 30 | 5 | 25 | 0 | 11 |
| Lists of records | 257 | 77 | 170 | 10 | 72 |
| App page (markup template in 6) | 165 | 18 | 146 | 1 | 41 |
| Comments | 106 | 63 | 38 | 5 | 63 |
| Moderators | 32 | 26 | 5 | 1 | 13 |
| My notifications | 3 | 3 | 0 | 0 | 3 |
| Sales and payment | 50 | 19 | 8 | 23 | 16 |
| Menu items | 13 | 9 | 4 | 0 | 11 |
| Modules | 141 | 89 | 50 | 2 | 70 |
| Plugins | 89 | 45 | 40 | 4 | 32 |
| Packs and templates | 34 | 0 | 28 | 6 | 12 |
| Tools | 29 | 13 | 4 | 12 | 10 |
| Settings without a form | not counted | - | - | - | 20 |
| **Total** | **2600** | **915** | **1480** | **205** | **1021** |

2224 of the settings are in the free edition, 376 only in the paid one. 452 work in 7 today, 221 work in part.

### Features

| Area | Features of 6 | Keep | Merge | Drop | New in 7 |
|---|--:|--:|--:|--:|--:|
| Apps (sections in 6) | 14 | 10 | 4 | 0 | 10 |
| Content types | 6 | 6 | 0 | 0 | 5 |
| Field types | 16 | 11 | 5 | 0 | 1 |
| Categories | 6 | 6 | 0 | 0 | 0 |
| Records and submission | 21 | 19 | 2 | 0 | 7 |
| List layouts | 12 | 11 | 0 | 1 | 1 |
| Record layouts | 8 | 2 | 3 | 3 | 0 |
| Search and filters | 11 | 10 | 0 | 1 | 7 |
| Comments | 7 | 4 | 1 | 2 | 0 |
| Ratings | 7 | 5 | 1 | 1 | 0 |
| Tags | 5 | 5 | 0 | 0 | 0 |
| Follow, bookmark and repost | 5 | 5 | 0 | 0 | 0 |
| Notifications | 6 | 5 | 0 | 1 | 0 |
| Versions and audit log | 4 | 4 | 0 | 0 | 0 |
| Moderators and permissions | 8 | 6 | 2 | 0 | 0 |
| User categories | 3 | 3 | 0 | 0 | 0 |
| Compare | 2 | 2 | 0 | 0 | 0 |
| Import and export | 6 | 3 | 2 | 1 | 1 |
| Commerce and paid access | 7 | 4 | 2 | 1 | 0 |
| Modules | 2 | 2 | 0 | 0 | 0 |
| Plugins and integrations | 10 | 6 | 2 | 2 | 2 |
| Search engines and addresses | 6 | 6 | 0 | 0 | 2 |
| Admin | 11 | 6 | 2 | 3 | 0 |
| **Total** | **183** | **141** | **26** | **16** | **36** |

## 3. Please decide

**Decided on 25 December 2026:** version 7 runs on Joomla 6 and later. Payments start with PayPal and Stripe only.
Subscriptions become a part of JoomCCK, without a separate component (this replaces D5, details follow in their own
list). SQL on a status change (D6), own JavaScript in forms (D7), points and badges (D8) and pictures of linked
websites (D12) are dropped. J2Commerce, RSComments, Quick2Cart, JomSocial and Community Builder stay (D13, D14);
VK, Robokassa and 2Checkout do not. The other points follow the recommendation until somebody objects.

In these cases the proposal is debatable, or somebody loses something.

| No. | Question | What changes for users | Recommendation | Lines |
|---|---|---|---|---|
| D1 | Own words for buttons, menus and titles | 6 has about 170 separate text settings. In 7 they are in one table per App. | Yes. Nothing is lost, and one table can be translated. | all lines with **Texts** |
| D2 | One icon switch per place | 6 has about 93 icon settings. People who hide a single icon must use CSS. | Yes. One switch per place is easier to find and to understand. | all lines with **Icons** |
| D3 | One "Choice" field for select, multiple select, radio and check boxes | The upgrade turns four field types into one, with the same look as before. | Yes. The look can change later without moving data. | F25, F26 |
| D4 | "Who can see it" for every sort, form box and button | 6 has an access level for each. 7 keeps it for menu links, filters and form boxes, but not for each sort and each button. | Yes. A list of sorts and buttons is enough. | 768, 638 |
| D5 | Subscription plans: free or paid? | The settings are in the free edition of 6. In 7, plans, payments and subscriptions are a part of JoomCCK, and no other component is needed. | Plans, limits and one-time payments free. Renewal, coupons, taxes and invoices paid. Not decided yet. | F156, 182 |
| D6 | SQL that runs when a status changes | Sites with own SQL here must move it to a plugin or a webhook. The upgrade check lists it. | Drop. A plugin on the event "status changed" is easier to test and update. | 531, 532 |
| D7 | Own JavaScript in a form | Scripts in the settings must move to an override or an App package. Own CSS stays. | Drop. An override can do the same. | 632, 830 |
| D8 | Points for actions, and badges for paying members | JoomCCK no longer stores numbers of points, and no longer shows gold or silver badges. | Drop both. A points plugin can use the public events. | 88, 93 |
| D9 | Template manager on the site | 6 can copy and change template files on the site. In 7 the Joomla admin does this. | Yes. Settings and the layout builder stay on the site, only files move. | F184, 991 |
| D10 | Packs become App exports and App packages | Old pack files can't be installed in 7. Example records come with the export when you choose it. | Yes. Upgrade the site first, then export the App. | F13, 985 |
| D11 | AcyMailing in the email field, Joomla Quiz Deluxe in step by step content | Both links to products of other companies go. | Drop. Offer an example plugin for the public events when a customer asks. | 388, 492 |
| D12 | Pictures and icons of linked websites | The web address field no longer shows a snapshot or the icon of a site. | Drop. They came from outside services, and visitors' browsers had to call them. | 422, 423 |
| D13 | 2Checkout, Robokassa and VK | Sites that take payments with 2Checkout or Robokassa, or show VK comments, need another service. The facts are in `integrations.md` in this folder. | Drop all three. Write a new 2Checkout plugin only when paying customers ask for it. | F154, F104, 863, 864 |
| D14 | Links to products that need a test | Quick2Cart, RSComments, JomSocial, Community Builder, JoomRSS and OSMap are not tested on Joomla 6. J2Store is now J2Commerce and needs a new field. | Test each one with its paid package. Keep those that work and that customers use. | F37, F103, F158, F164, F168 |
| D15 | Records of a deleted user | 6 deletes all records and comments of a user when the user is deleted in Joomla. | Add a setting, and keep the records without an author by default. | F59 |

## 4. Features by area

### Apps (sections in 6)

| No. | Feature | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|
| F1 | Several Apps on one site, each with own types, categories, look and access | Keep | Free | done | Same as in 6. |
| F2 | Status, access, language, description | Keep | Free | part | Title and description can be written in each language of the site, and an App can show only the records in the language of the page. An App for one language only is planned. |
| F3 | Offline App with a message | Keep | Free | planned | Same as in 6. |
| F4 | Start page of the App with own rules | Keep | Free | planned | Same as in 6. |
| F5 | Featured records first | Keep | Free | done | Same as in 6. |
| F6 | "New" sign on records | Keep | Free | planned | Same as in 6. |
| F7 | Records with a date in the future or the past, seen only by some people | Merge | Free | planned | Two **App permissions**. |
| F8 | Teaser: people see the title of records they can't open | Keep | Free | planned | Same as in 6. |
| F9 | User pages: all records of one author, with own title, message and settings | Keep | Free | planned | Same as in 6. |
| F10 | Post on the page of another user | Keep | Free | planned | Same as in 6. |
| F11 | Quick start: App, type and menu item in one step | Merge | Free | planned | The new App assistant and the starter Apps. |
| F12 | App with a blog look (first version in 6.4) | Merge | Free | planned | The starter App "Blog". |
| F13 | Packs: copy Apps to another site | Merge | Free | part | App export and App packages. Both work today. Records in the export are planned. |
| F14 | Own layouts for one App, in its own folder | Keep | Free | done | Overrides per App, for all Apps, and in App packages. |
| F209 | New App from a premade one, with a preview and a few questions | New | Free | part | One click works today. |
| F210 | Packages with forms, filters, theme, menu items, modules, records and linked Apps | New | Free | part | Types, fields, forms, filters, settings, layouts, own field types and own parts of forms work today. |
| F211 | Packages never change what exists on a site, and show first what they will make | New | Free | planned | |
| F212 | Update of a package: a list of changes to accept | New | Free | planned | Own changes are never overwritten. |
| F213 | Copy an App, export it with one button, delete it after a list of what goes | New | Free | part | Export of the settings works today. |
| F214 | Snapshots of an App, and going back | New | Free | planned | |
| F215 | Health check of an App | New | Free | planned | |
| F216 | Free Apps: Directory, Blog, Events, FAQ, Downloads, Portfolio, Knowledge base, Glossary, Team, Partners | New | Free | part | Events works today. |
| F217 | Paid Apps: Property, Vehicles, Jobs, Classifieds, Business directory, Product catalogue, Reviews | New | Paid | planned | |
| F218 | Gallery of Apps in the backend | New | Free | planned | After 7.0. |

### Content types

| No. | Feature | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|
| F15 | Types with own fields, form and rules | Keep | Free | done | Same as in 6. |
| F16 | One type used in several Apps | Keep | Free | done | Same as in 6. |
| F17 | Title typed, built from fields, or none | Keep | Free | done | Typed, or made of other answers without anybody seeing the question: see `forms.md`. A record always has a title, so one without any gets the name of its content type. |
| F18 | Unique titles, length of titles | Keep | Free | done | Most characters, and every title only once, in the settings of the content type. |
| F19 | Previous and next links | Keep | Free | planned | Same as in 6. |
| F20 | Field groups with title, text and icon | Keep | Free | part | In the form they are boxes, tabs, steps or parts that open, with a title, a text and an icon. The page of the record is planned. |
| F21 | Drag and drop builder, conditional fields | New | Free | part | One builder for forms, filters, the card and the page of a record. Forms and filters work today, with boxes, rows, tabs, steps, rules between questions and a preview. What people type is kept as a draft, they can look at the page before they save, and change single answers where they read them. See `forms.md`. |
| F221 | Repeatable groups: several questions people answer together, as often as they need | New | Free | part | One field with its own questions, in the form as lines or boxes, on the website as a table, boxes or lines. Own scripts and layouts work for one question too. Rules that look into an entry are planned. See `forms.md`. |
| F22 | Calculated fields | New | Paid | planned | |
| F191 | Several forms for one type | New | Free | done | For new or existing records, an App, a user group, an own link or a menu item. |
| F192 | Themes for everything JoomCCK shows, light and dark | New | Free | done | Four are included, for the whole site or one App. An own theme is made in the editor, with a preview that says which colours are hard to read, or is a folder. It can be based on another one, be downloaded, and comes along in the file of an App. See `forms.md`. |
| F219 | Own input for one field, one kind of field, or all of them, as one script | New | Free | done | In the site template, a theme or an App package, without a build tool. See `forms.md`. |
| F220 | Texts of Apps, types, fields, categories, forms and filters in each language of the site | New | Free | done | Written next to the first text, with a preview in every language. Language keys still work. See `forms.md`. |

### Field types

| No. | Feature | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|
| F23 | Text, text area, number (digits), yes or no (boolean) | Keep | Free | done | The basic settings work today, see part 5. |
| F24 | Email, web address (url), date and time | Keep | Free | part | The basic fields work today, also several links. The contact form and several dates are planned. |
| F25 | Select, multiple select | Merge | Free | done | One select field with the switch "Allow several". |
| F26 | Radio, check boxes | Merge | Free | done | The same select field with another look: a menu, a list, buttons, or a box to search in. You can change the look later without moving data. |
| F27 | List with own values (listautocomplete) | Keep | Free | planned | Same as in 6. |
| F28 | HTML (text with formatting) | Keep | Free | part | Works today. The "read more" settings are planned. |
| F29 | Phone number, password, status | Keep | Free | planned | Same as in 6. |
| F30 | Image, gallery, audio, video, file uploads | Keep | Free | part | Same as in 6. The extras with FFmpeg are planned: MP3 copies, and preview pictures of films. |
| F31 | Pay to download | Keep | Free | planned | Same as in 6. |
| F32 | Related records (readmore), list of records (records) | Keep | Free | planned | Same as in 6. |
| F33 | Search engine texts (autometadata), Open Graph | Merge | Free | planned | One setup for page texts, social cards and Schema.org. |
| F34 | Twitter Card | Merge | Paid | planned | Part of the same setup, which is free in 7. |
| F35 | Child, parent, multi-level select, location (geo), signature | Keep | Paid | planned | Same as in 6. |
| F36 | Pay to access, voucher, step by step content (dripcontent), registration, access through a related record | Keep | Paid | planned | Same as in 6. |
| F37 | Quick2Cart product (q2c) | Keep | Paid | planned | Only after a test with the paid package. See `integrations.md`. |
| F193 | Opening hours with "Open now" | New | Free | planned | Hours per day, breaks and holidays, with a filter. |
| F38 | Own field types made by developers | Merge | Free | done | A small Joomla plugin. A command makes a working example. |

### Categories

| No. | Feature | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|
| F39 | Tree of categories per App, with picture, text, access, language and meta data | Keep | Free | done | Same as in 6. New: many at once, and moving by dragging. The language works on multilingual sites; in 6 it had no effect. |
| F40 | A record in several categories | Keep | Free | done | Same as in 6. |
| F41 | Own layout, sort and types per category | Keep | Free | done | Same as in 6. |
| F42 | Category index in two looks | Keep | Free | done | One layout with a switch for boxes. |
| F43 | Number of records per category | Keep | Free | done | Always exact. |
| F44 | Only some categories for a type | Keep | Free | done | Same as in 6. |

### Records and submission

| No. | Feature | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|
| F45 | Add, change and delete records on the site | Keep | Free | done | Same as in 6. |
| F46 | New records and changes wait for approval | Keep | Free | done | Same as in 6. |
| F47 | Guests can add records | Keep | Free | done | Same as in 6. |
| F48 | Guests can change their record with a private link | Keep | Free | planned | Same as in 6. |
| F49 | Captcha for guests | Keep | Free | done | Joomla's captcha. |
| F50 | Start date, end date, automatic end, prolong | Keep | Free | planned | Same as in 6. |
| F51 | Mail before a record expires | Keep | Free | planned | Runs with Joomla's Scheduled Tasks. |
| F52 | Featured, also for a number of days | Keep | Free | done | "Featured until" in the form. |
| F53 | Hide a record | Keep | Free | planned | Same as in 6. |
| F54 | Archive | Keep | Free | done | Same as in 6. |
| F55 | Copy a record, save as copy | Keep | Free | planned | Same as in 6. |
| F56 | Trash and restore | Keep | Free | part | Trash works today. Restoring deleted records is planned. |
| F57 | Limits per user, in total and per day | Keep | Free | planned | Same as in 6. |
| F58 | Lock while a person works on a record | Merge | Free | done | A check for changes made at the same time. |
| F59 | Records and comments of a deleted Joomla user are deleted too | Merge | Free | planned | A setting: delete them, or keep them without an author. |
| F60 | Links between records, both ways | Keep | Free | planned | Related records. Parent and child stay paid. |
| F61 | Mention a user with @name | Keep | Free | planned | Same as in 6. |
| F62 | Word filter | Keep | Free | planned | Same as in 6. |
| F63 | Mass change of core data, fields and categories | Keep | Free | planned | Same as in 6. |
| F64 | Reset views, comments, ratings, bookmarks and dates | Keep | Free | planned | An action in the records manager. |
| F65 | Download all files of a record as a ZIP | Keep | Free | planned | Same as in 6. |
| F66 | Approval steps | New | Paid | planned | |
| F194 | Records in several languages | New | Free | planned | One record, with its texts in each language of the site. |
| F195 | Contact the owner of a record | New | Free | planned | A message form with an inbox. The address stays hidden. |
| F196 | Page for owners with numbers | New | Free | planned | Own records with views, clicks and messages. Charts are paid. |
| F197 | Claim a record | New | Paid | planned | After 7.0. |
| F198 | Report a record, suggest a change | New | Free | planned | After 7.0. |
| F199 | Warning for duplicates, merge two records | New | Free | planned | After 7.0. |

### List layouts

| No. | Feature | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|
| F67 | Table (default) | Keep | Free | done | Same as in 6. |
| F68 | Blog | Keep | Free | part | The cards layout works today, large first records are planned. |
| F69 | Simple list | Keep | Free | done | The rows layout. |
| F70 | Titles only | Keep | Free | planned | Same as in 6. |
| F71 | Compare (vertical) | Keep | Free | planned | Used by the compare page. |
| F72 | Calendar, map, picture gallery | Keep | Paid | planned | Same as in 6. |
| F73 | Visitors can switch the layout | Keep | Free | planned | Same as in 6. |
| F74 | Row of letters (alpha index) | Keep | Free | planned | Same as in 6. |
| F75 | Page numbers, records per page chosen by the visitor | Keep | Free | part | Page numbers work today. |
| F76 | Print page | Keep | Free | planned | Same as in 6. |
| F77 | RSS and Atom feeds | Keep | Free | planned | Same as in 6. |
| F78 | Second interface with Vue and DaisyUI (test version) | **Drop** | Free | - | 7 has one interface. |
| F200 | Repeating events, calendar feed | New | Paid | planned | After 7.0. |

### Record layouts

| No. | Feature | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|
| F79 | Record page with field groups as tabs, boxes or none | Keep | Free | part | A simple page works today. |
| F80 | Changing a layout with settings | Merge | Free | planned | The **Layout builder**, without code. |
| F81 | Changing a layout with a copy of the template | Merge | Free | done | Overrides in the site template. The template can be different for each App. |
| F82 | Own CSS per layout | Keep | Free | planned | One box per App. |
| F83 | Own JavaScript per layout | **Drop** | Free | - | Use an override or an App package. |
| F84 | Settings saved per copy of a template | Merge | Free | planned | The settings belong to the App. The same layout can look different in two Apps. |
| F85 | JSON files of layouts that are gone (forum, events, module_video and others) | **Drop** | Free | - | Nothing uses them. |
| F86 | Old 6.x template files | **Drop** | Free | - | They must be rewritten. A guide, commands and a check help with it. |

### Search and filters

| No. | Feature | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|
| F87 | Text search in titles and fields | Keep | Free | done | Same as in 6. |
| F88 | Text search in author, comments and categories | Keep | Free | part | Comments work today: a switch in each App. Author and categories are planned. |
| F89 | Filters for fields, with several looks | Keep | Free | done | Text, choices and "from, to", with six looks and room for own ones, see `filters.md`. |
| F90 | Filters for type, category, author and tags | Keep | Free | part | Category, tags and rating work today. |
| F91 | Number of records beside each choice | Keep | Free | planned | Same as in 6. |
| F92 | Sign that shows which filters are on | Keep | Free | done | Same as in 6. |
| F93 | Click a value to filter by it | Keep | Free | planned | Same as in 6. |
| F94 | Filters and sorts in the address, so they can be shared | Keep | Free | done | Same as in 6. |
| F95 | One filter for fields with the same name in several types | Keep | Free | done | Same as in 6. |
| F96 | Smart Search (finder) plugin | Keep | Free | planned | Same as in 6. |
| F97 | Classic Search plugin | **Drop** | Free | - | Joomla removed this search. Use Smart Search. |
| F98 | Saved searches with alerts | New | Paid | planned | A mail when a new record fits. |
| F201 | Several filter sets for one App | New | Free | done | Each with own filters, order, look, place and user groups, also as a search page or in a module. |
| F202 | Search index: best match first, typing errors, word forms, suggestions | New | Free | planned | In the database of the site. |
| F203 | Facets: numbers that follow the other filters | New | Free | planned | |
| F204 | Filters that depend on each other, one filter for several fields | New | Free | done | |
| F205 | Connectors to search servers | New | Paid | planned | For very big sites. |
| F206 | Smart lists: a saved question shown anywhere | New | Free | planned | In modules, articles, records and feeds. |

### Comments

| No. | Feature | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|
| F99 | Comments with answers, approval, private comments, files and rating | Keep | Free | done | Same as in 6, with answers that can be closed and a page for all comments. |
| F100 | Records as comments or reviews, with average rating | Keep | Free | planned | Same as in 6. |
| F101 | Own code of an outside comment service | Merge | Free | done | A layout in the template of the website: `comments/outside.php`. |
| F102 | Disqus | Keep | Paid | planned | Same as in 6. |
| F103 | RSComments | Keep | Paid | planned | The code in 6 shows no comments. It is written again. |
| F104 | VK | **Drop** | Paid | - | The company behind VK is on the sanctions list of the EU. See `integrations.md`. |
| F105 | JLex comments | **Drop** | Paid | - | 6 only has an install file for it, without code. |

### Ratings

| No. | Feature | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|
| F106 | Rating with stars, for people with the right access | Keep | Free | done | Same as in 6. |
| F107 | Normal, Bayesian and "smart" result | Keep | Free | done | Same as in 6. |
| F108 | Rating with several lines | Keep | Free | done | Same as in 6. |
| F109 | 11 looks (blog, colourful, star, heart, flag, key, trophy and others) | Merge | Free | done | One layout with SVG icons and CSS variables. Other looks are an override. |
| F110 | Rating of comments | Keep | Free | done | Good or bad, and both are counted. |
| F111 | List of all ratings in the admin | Keep | Free | done | Same as in 6. |
| F112 | Old picture viewer with comments and ratings for single pictures | **Drop** | Free | - | No form offers it any more. The record itself has comments and ratings. |

### Tags

| No. | Feature | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|
| F113 | Own tags for records, with a filter page | Keep | Free | done | The upgrade keeps them. Joomla's tags are not used. |
| F114 | Add tags on the record page | Keep | Free | done | Same as in 6. |
| F115 | Tag cloud with sizes | Keep | Free | part | Sizes come from CSS classes. |
| F116 | Words that are tags become links | Keep | Paid | planned | Same as in 6. |
| F117 | Tag manager | Keep | Free | done | Same as in 6. |

### Follow, bookmark and repost

| No. | Feature | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|
| F118 | Follow a record, a category, an App or an author | Keep | Free | done | The button "Follow" on the page of an App, a category and a record. |
| F119 | Leave out one category or author while following the App | Keep | Free | done | "Unfollow" on the page of a category or an author, while the App is followed. |
| F120 | Bookmarks | Keep | Free | planned | Same as in 6. |
| F121 | Repost a record on your own page, and take it back | Keep | Free | planned | Same as in 6. |
| F122 | Lists "viewed", "rated", "commented", "followed", "bookmarked" | Keep | Free | planned | Same as in 6. |

### Notifications

| No. | Feature | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|
| F123 | Messages on the site for 31 events | Keep | Free | part | The page "My messages", with a menu item type and its own layouts. Told is what happens to records and comments; what statuses, relations and orders tell comes with them. |
| F124 | Mails at once, or as a summary per day, week, month or three months | Keep | Free | done | The scheduled task "JoomCCK: messages and dates" sends them: all that is new in one mail, with **Mail templates**, and a link to stop them that works without logging in. |
| F125 | Users choose what they get, and the language | Keep | Free | done | On the page "My messages", part "Settings": what to hear of each App, how often mails come, and in which language. |
| F126 | Activity list | Keep | Free | planned | Same as in 6. |
| F127 | Points for actions | **Drop** | Free | - | A points plugin can listen to the public events. |
| F128 | Module that shows new messages | Keep | Paid | planned | Same as in 6. |

### Versions and audit log

| No. | Feature | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|
| F129 | Versions of a record, compare two versions, go back | Keep | Free | planned | Same as in 6. |
| F130 | Audit log with filters, for each App and event | Keep | Free | planned | Same as in 6. |
| F131 | Deleted records can be restored from the log | Keep | Free | planned | Same as in 6. |
| F132 | Joomla's User Actions Log | Keep | Paid | planned | Same as in 6. |

### Moderators and permissions

| No. | Feature | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|
| F133 | Moderators per App, with own rights and categories | Keep | Free | planned | Same as in 6. |
| F134 | Moderators can add moderators | Keep | Free | planned | Same as in 6. |
| F135 | A badge for moderators | Keep | Free | planned | Same as in 6. |
| F136 | Global moderator and moderator group | Merge | Free | done | A Joomla user group. |
| F137 | "Who can" settings in many places | Merge | Free | planned | **App permissions** and access settings, each only once. |
| F138 | Access per field: see, fill in, change | Keep | Free | done | Same as in 6. |
| F139 | Access per record | Keep | Free | done | Same as in 6. |
| F140 | Managing on the site, without the Joomla admin | Keep | Free | done | The same screens in the admin and on the site. |

### User categories

| No. | Feature | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|
| F141 | Users make their own categories on their page | Keep | Free | planned | Same as in 6. |
| F142 | Picture, text, access and meta data of the category | Keep | Free | planned | Same as in 6. |
| F143 | Limit per user | Keep | Free | planned | Same as in 6. |

### Compare

| No. | Feature | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|
| F144 | Compare up to 5 records side by side | Keep | Free | planned | Same as in 6. |
| F145 | Choose which fields are compared | Keep | Free | planned | Same as in 6. |

### Import and export

| No. | Feature | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|
| F146 | Import from CSV and JSON, also in a ZIP with files | Keep | Free | planned | Same as in 6. |
| F147 | Test run, saved settings, update or skip records that exist | Keep | Free | planned | Same as in 6. |
| F148 | Output as CSV, JSON, XML and INI | Merge | Paid | planned | A built-in export for CSV and JSON (free), and the REST API (paid). |
| F149 | Update file for Joomla extensions | Keep | Paid | planned | A paid App package. |
| F150 | Import from Kunena 2 and SMF 2 | **Drop** | Free | - | Use the CSV or JSON import. |
| F151 | Change prices from a file | Merge | Free | planned | The new import updates records it finds by any field. |
| F207 | Import that repeats by itself | New | Paid | planned | After 7.0. |

### Commerce and paid access

| No. | Feature | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|
| F152 | Pay to download with PayPal | Keep | Free | planned | With PayPal or Stripe, both with their current interface. |
| F153 | Pay to access, vouchers | Keep | Paid | planned | Same as in 6. |
| F154 | 2Checkout, Robokassa | **Drop** | Paid | - | 2Checkout retired the method that 6 uses. Robokassa mostly accepts merchants in Russia. Use PayPal or Stripe. See `integrations.md`. |
| F155 | Lists of sales, purchases and products, sales made by hand | Keep | Free | planned | Same as in 6. |
| F156 | Subscription plans for types, fields and downloads | Merge | Free | planned | **Plan limits**. The plans are a part of JoomCCK 7. |
| F157 | Step by step content | Keep | Paid | planned | Same as in 6. |
| F158 | J2Store | Merge | Free | planned | A new field for J2Commerce 6, the product that replaces J2Store. It needs Joomla 6. 6.4 has a few events for J2Store, but no field. See `integrations.md`. |

### Modules

| No. | Feature | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|
| F159 | Categories, filters, records, add button, tag cloud | Keep | Free | part | The filters work today. |
| F160 | Followers, I follow, notifications, participants, App statistics, user statistics | Keep | Paid | planned | Same as in 6. |

### Plugins and integrations

| No. | Feature | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|
| F161 | Discussions below Joomla articles (content/joomcck) | Keep | Free | planned | Same as in 6. |
| F162 | Glossary (content/glossary) | Keep | Free | planned | Same as in 6. |
| F163 | System plugin: links to J2Store and a quiz product, cleans up deleted users | Merge | Free | planned | The clean up stays in the core. Each link to another product is a plugin of its own. |
| F164 | JomSocial and Community Builder: names, pictures, profile links | Keep | Paid | planned | Same as in 6. |
| F165 | Gravatar | Keep | Free | planned | Same as in 6. |
| F166 | AcyMailing check box in the email field | **Drop** | Free | - | A small plugin can do it with the public events. |
| F167 | Joomla Quiz Deluxe in step by step content | **Drop** | Paid | - | A plugin can open the next step with the public API. |
| F168 | JoomRSS, OSMap | Keep | Paid | planned | As long as they have a version for Joomla 6. |
| F169 | Update plugin with the download key | Keep | Paid | planned | Joomla's own download key field. |
| F170 | `JoomcckApi` for developers | Merge | Free | planned | A documented PHP API with events. |
| F171 | REST API and webhooks | New | Paid | planned | |
| F172 | MCP server for AI assistants | New | Free | planned | Off until a Super User turns it on. |

### Search engines and addresses

| No. | Feature | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|
| F173 | Readable addresses, short or with the full category path | Keep | Free | done | Short, or with the path of the category. The upgrade keeps the old ones. |
| F174 | Canonical address of a record | Keep | Free | done | Same as in 6. |
| F175 | Meta data for Apps, categories and records | Keep | Free | part | Works for categories. |
| F176 | Robots setting per record | Keep | Free | planned | Same as in 6. |
| F177 | nofollow for filter and tag links | Keep | Free | done | Same as in 6. |
| F178 | XML sitemap with OSMap | Keep | Paid | planned | Same as in 6. |
| F179 | Schema.org data | New | Free | planned | |
| F208 | Pages for search engines from chosen filter results | New | Free | planned | With own address, title and text. Other filter results stay out. |

### Admin

| No. | Feature | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|
| F180 | Dashboard with numbers and a date range | Keep | Free | planned | Same as in 6. |
| F181 | Records manager with filters and mass change | Keep | Free | part | The list and the record form work today. |
| F182 | Managers for Apps, types and fields | Keep | Free | done | One Vue app. Its settings use the same forms as the website, with every mistake at its question. |
| F183 | Managers for comments, ratings, tags, notifications, moderators, sales | Keep | Free | part | Same as in 6. |
| F184 | Template manager: copy, rename, change and install templates | Merge | Free | planned | Joomla's template manager for files, App packages for sharing, settings in the App. |
| F185 | Upload an icon pack | **Drop** | Free | - | One set of SVG icons. An App package can bring more. |
| F186 | Check of the installation (doctor) | Keep | Free | planned | The upgrade check, and `joomcck:check` for own code. |
| F187 | Delete all thumbnails | **Drop** | Free | - | Not needed. A small picture is made when somebody looks at it, and again when a size changes. It goes together with its file. |
| F188 | Move records to another category or App, replace a user, clean up files, rebuild the index | Keep | Free | planned | Same as in 6. |
| F189 | Database tool, old location fields tool | **Drop** | Free | - | Joomla checks the tables. The upgrade moves old locations. |
| F190 | Links with a secret word for scheduled work | Merge | Free | planned | Joomla's Scheduled Tasks. |

## 5. Every setting

### New combined settings

| Name | What it is |
|---|---|
| **App permissions** | Joomla permissions, for all Apps and for one App. A list of rights (edit, change state, delete, feature, moderate comments, see sales and so on) for each user group. |
| **App menu** | One list per App: which links the menu shows, in which order, and who sees each. |
| **Avatar** | One setting per App: show the picture of the author, and its size. |
| **Data source** | A list of values from the database, with a name. Only Super Users can make one. Fields choose it by name. |
| **Date format** | One setting per App. A field can have its own. |
| **Filter list** | One or several sets per App: which filters are shown, in which order, their look, their label, their place, and who gets them. See `filters.md`. |
| **Follow** | One setting per App: what people can follow, and who can do it. |
| **Icons** | One set of SVG icons, and one switch "Show icons" per place (form, list, menu, filters). Single icons can be hidden with a `jcck-` CSS class. |
| **Image size** | One control: original or width, height, crop or fit, and quality. Small pictures are never made larger. |
| **Layout builder** | Drag and drop editor for the form, the list and the record page. Every box is a block with "Who can see it" and "Show the label". |
| **Layout choice** | One setting per place (page, list, record, form, field, module). It shows the layouts of the core, of App packages and of the site template. |
| **Mail templates** | Joomla's mail templates, in every language of the site. |
| **Menu item for links** | One setting per App and one per type. Joomla's router finds the right menu item when it is empty. |
| **Meta data** | One block: description, keywords, author, rights, robots. An empty value comes from the level above: record, category, type, App, Joomla. |
| **Notifications** | One table per App: for each event who gets a message, who sees it in the activity list, mail or not, and the text. |
| **Plan limits** | One list: action, plans, message, "uses up the limit", and who is free from it. |
| **QR code** | One setting: where to show it, and its size. |
| **Record info** | One list per layout: title, author, dates, views and so on, in the order you want. |
| **Record picker** | One way to choose records: look, sort, number of results, and whose records. |
| **Social and Schema.org** | One setup per content type: page title, description, picture, kind of content. |
| **Sort choices** | One list per App: which sorts visitors can use. |
| **Submission limits** | One setting per type: most records per user, in total and per day. |
| **Texts** | One table per App with all words you can change: buttons, titles, labels, messages. Empty means the text of the language file. It works for every language of the site. |

### Component options

#### Global configuration

Admin, button "Options". 29 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 1 | `general_upload` | General Upload Directory | Keep | Free | done | Folder for files, set once for the site. It can be outside the website. The upgrade reads the old folder. |
| 2 | `folder_format` | Folder Format | **Drop** | Free | - | Files have random names in a closed folder, so nobody sees its path. There is a folder for each month. |
| 3 | `captcha` | Captcha | Merge | Free | done | Joomla's own captcha setting is used. |
| 4 | `cron_key` | Cron Secret word | Merge | Free | planned | Joomla Scheduled Tasks replace the links with a secret word. |
| 5 | `map_key` | Google map API key | Keep | Free | planned | One key for the site. |
| 6 | `list_limit` | Default List Limit | Merge | Free | part | "Records per page" of the App, and Joomla's list limit in the admin. |
| 7 | `list_limit_items` | Items List Limit | Merge | Free | part | Same as `list_limit`. |
| 8 | `compatibility` | Template Compatibility | **Drop** | Free | - | Not needed. The new CSS uses its own `jcck-` prefix and does not change the site template. |
| 9 | `general_help` | Show Help | **Drop** | Free | - | It had no effect in 6. Help links go to the online docs. |
| 10 | `tmpl_prefix` | Templates prefix | Merge | Free | planned | **Layout choice**: a layout set for the App. |
| 11 | `tmpl_full` | Full Screen Mode | **Drop** | Free | - | Give the "Manage" menu item its own Joomla template style instead. |
| 12 | `ui_system` | UI System (Experimental) | **Drop** | Free | - | 7 has one interface. There is no old and new mode. |
| 13 | `community` | Community Integration | Keep | Free | planned | Where names, avatars and profile links come from. Each integration is a plugin. |
| 14 | `gravatar` | Enable Gravatar.com | Keep | Free | planned | Stays as one source of avatars. |
| 15 | `moderator` | Global moderator | Merge | Free | done | **App permissions**: the permissions of a Joomla user group for all Apps. |
| 16 | `moderator_group` | Moderators group | Merge | Free | done | **App permissions**, same as `moderator`. |
| 17 | `sef_router` | SEF Router | **Drop** | Free | - | 7 uses Joomla's router. The upgrade keeps the old addresses working. |
| 18 | `sef_category` | Category Paths | Keep | Free | done | Current category or full category path in the address. |
| 19 | `filter_nofollow` | Default links rel='nofollow' state | Keep | Free | done | One setting for all filter and tag links. |
| 20 | `separator` | Separator | **Drop** | Free | - | 7 uses Joomla's normal address form. The upgrade keeps the old addresses working. |
| 21 | `robots` | Robots | Merge | Free | planned | **Meta data**. Joomla's global value is the default, the App can change it. |
| 22 | `author`, `rights` | Author; Content Rights | Merge | Free | planned | **Meta data** of the App. |
| 23 | `metakey`, `metadesc` | Keywords; Meta Description | Merge | Free | planned | **Meta data** of the App. Joomla's global values are the default. |
| 24 | `censor` | Enable Censor | Merge | Free | planned | The word list switches it: an empty list means off. |
| 25 | `censor_words` | Bad Words | Keep | Free | planned | The list is empty in a new installation. |
| 26 | `censor_replace` | Replacer | Keep | Free | planned | Text that replaces a word from the list. |
| 27 | `rules` | Permissions | Keep | Free | done | **App permissions**, for all Apps. |

### App (section in 6)

#### App form

The basic data of an App. 19 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 28 | `id` | ID | Keep | Free | done | Internal number, not shown. |
| 29 | `asset_id` | Permission record | Keep | Free | done | Internal, holds the permissions of the App. |
| 30 | `name` | Section name | Merge | Free | done | One App title. 6 had a name and a title. |
| 31 | `title` | Section title | Merge | Free | done | One App title. |
| 32 | `alias` | Section alias | Keep | Free | done | Used in addresses, in overrides and in the CSS class of the App. |
| 33 | `description` | Description | Keep | Free | part | Plain text today. An editor with "read more" is planned. |
| 34 | `published` | Status | Keep | Free | done | Status of the App. |
| 35 | `buttonspacer` | Permissions | **Drop** | Free | - | Only a line in the old form. |
| 36 | `checked_out`, `checked_out_time` | Locked by; Locked since | Merge | Free | planned | A check for changes made at the same time replaces the lock. |
| 37 | `access` | Access | Keep | Free | done | Who can open the App. |
| 38 | `metadesc`, `metakey` | Meta Description; Keywords | Merge | Free | planned | **Meta data** of the App. |
| 39 | `created_user_id`, `created_time`, `modified_user_id`, `modified_time` | Created; Created Date; Modified By; Modified Date | Keep | Free | done | Internal, filled in automatically. |
| 40 | `language` | Language | Keep | Free | planned | Language of the App. |
| 41 | `rules` | Group Permissions | Keep | Free | part | **App permissions**. They work today, the screen to set them per App is planned. |

#### Quick start form

Makes an App, a type and a menu item in one step. 16 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 42 | `name` | Section name | Merge | Free | planned | First step of the new App assistant. |
| 43 | `menu` | Menu to create link | Merge | Free | planned | Step "Add to menu" of the new App assistant. |
| 44 | `type` | Type name | Merge | Free | planned | Step "Content type" of the new App assistant. |
| 45 | `id`, `buttonspacer`, `checked_out`, `checked_out_time`, `access`, `metadesc`, `metakey`, `created_user_id`, `created_time`, `modified_user_id`, `modified_time`, `language`, `rules` | ID; Permissions; Locked by; Locked since; Access; Meta Description; Keywords; Created; Created Date; Modified By; Modified Date; Language; Group Permissions | Merge | Free | planned | Copies of the settings in the App form. They are only there once in 7. |

#### App settings: general

Tab "General". 30 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 46 | `status` | Section Status | Merge | Free | planned | "Offline" becomes a third value of the App status. |
| 47 | `status_msg` | Offline Message | Keep | Free | planned | Text shown while the App is offline. |
| 48 | `category_itemid` | menu ID (Itemid) target | Merge | Free | planned | **Menu item for links**. |
| 49 | `noaccess_redirect` | No access redirect link | Keep | Free | planned | Page to open when a visitor has no access. |
| 50 | `orderby` | Primary Order | Keep | Free | part | Default sort. Newest, oldest, title, rating, number of comments and sortable fields work today, the other orders are planned. |
| 51 | `lang_mode` | Language mode | Keep | Free | done | "Records in other languages" of the App: all records, or only those in the language of the page. |
| 52 | `records_mode` | Records mode | Keep | Free | done | Category pages show records of the category, or also of its subcategories. |
| 53 | `filter_mode` | Filtering mode | Keep | Free | done | Filters search in the whole App, or only in the current category. |
| 54 | `cat_mode` | Category count mode | **Drop** | Free | - | 7 has one exact and fast way to count. |
| 55 | `can_display` | Display if author is in | Keep | Free | planned | Show only records whose author is in this user group. |
| 56 | `featured_first` | Featured First | Keep | Free | done | Featured records first. |
| 57 | `marknew` | Mark new records | Merge | Free | planned | One setting "Mark as new for X days". 0 means off. |
| 58 | `newdays` | New record period (days) | Merge | Free | planned | "Mark as new for X days". |
| 59 | `show_future_records` | Who can see future articles | Merge | Free | planned | **App permissions**: "See future records". |
| 60 | `show_past_records` | Who can see expired articles | Merge | Free | planned | **App permissions**: "See expired records". |
| 61 | `show_restrict` | Who can see restricted records in the list | Keep | Free | planned | Who sees the title of records they can't open. |
| 62 | `show_children` | Who can see children | Keep | Free | planned | Who sees child records in the main list. |
| 63 | `have_unpublished` | Do you have unpublished records? | **Drop** | Free | - | It was only a speed switch. The new tables do not need it. |
| 64 | `item_label` | Item label | Merge | Free | planned | **Texts**: name of one record and of many records. |
| 65 | `count_hits` | Count hits | Keep | Free | planned | Count views of records. |
| 66 | `section_home_items` | Show records at section homepage | Keep | Free | done | What the start page of the App shows: nothing, records without category, or all. |
| 67 | `section_home_orderby` | Section home Order | Keep | Free | planned | Own sort for the start page. Empty means the sort of the App. |
| 68 | `home_featured_first` | Featured First | Merge | Free | planned | "Featured records first" of the App. |
| 69 | `type` | Submit Type | Keep | Free | done | Content types of the App. |
| 70 | `record_submit_limit` | How many records to this section user can submit | Merge | Free | planned | **Submission limits**. |
| 71 | `tmpl_markup` | Markup layout | Merge | Free | planned | **Layout choice**: page layout of the App. |
| 72 | `tmpl_list` | Record List | Merge | Free | part | **Layout choice**: one list layout today. Several layouts with a switch for visitors are planned. |
| 73 | `tmpl_category` | Category Index | Merge | Free | done | **Layout choice**: category index, or none. |
| 74 | `tmpl_compare` | Compare | Merge | Free | planned | **Layout choice**: compare page. |
| 75 | `tmpl_list_default` | Default list template | Merge | Free | planned | The first layout in the list is the default. |

#### App settings: search, feeds, meta data

Tab "More". 15 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 76 | `search_mode` | Search Mode | **Drop** | Free | - | JoomCCK picks the right way to search by itself. |
| 77 | `search_title`, `search_name`, `search_email`, `search_comments` | Search title; Search author name; Search author email; Search comments | Merge | Free | part | One list "Search in": title, author name, author email, comments. Title, fields and comments work today. |
| 78 | `feed_link`, `feed_link2` | Enable RSS syndication; Enable Atom syndication | Merge | Free | planned | One setting "Feed": off, RSS, Atom or both. |
| 79 | `records_mode` | Records mode | **Drop** | Free | - | It had no effect in 6. The feed follows the page it belongs to. |
| 80 | `feed_limit` | Records limit | **Drop** | Free | - | It had no effect in 6. Joomla's own feed limit is used. |
| 81 | `orderby_rss` | Primary Order | Keep | Free | planned | Sort of the feed. |
| 82 | `feed_link_type` | Feed link type | **Drop** | Free | - | It had no effect in 6. The feed follows the page it belongs to. |
| 83 | `metadesc`, `metakey`, `author`, `robots` | Meta Description; Keywords; Author; Robots | Merge | Free | planned | **Meta data** of the App. |

#### App settings: events

Tab "Events". 9 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 84 | `event` | Events | Merge | Free | part | **Notifications**: the box "Messages" in the settings of the App. The 31 events and what you set for each are listed below. |
| 85 | (31 events in `event`) | Event list | Merge | Free | part | All events stay: record new, viewed, waiting for approval, approved, edited, deleted, rated, expired, featured time over, bookmarked, tagged, unpublished, featured, prolonged, reposted, posted; comment new, edited, rated, deleted, approved, replied, unpublished; status changed; parent or child new or attached; order updated, new sale, new sale made by hand. |
| 86 | `notif`, `activ` (in `event`) | Notify, Activity | Merge | Free | part | **Notifications**: who gets a message. The activity list comes later. |
| 87 | `msg`, `msg_pers` (in `event`) | Message, Personal message | Merge | Free | done | **Notifications**: one own text per event, in every language, with words such as {title} and {user}. |
| 88 | `karma1`, `karma2` (in `event`) | Points for the actor and for the other person | **Drop** | Free | - | Points are not counted by JoomCCK itself. A points plugin can listen to the public events. |
| 89 | `subscribe_section`, `subscribe_category`, `subscribe_record`, `subscribe_user` | Allow follow section; Allow follow categories; Allow follow records; Allow follow users | Merge | Free | done | **Follow**: "What people can follow" and "Who can follow" in the settings of the App. |
| 90 | `alerts` | Send email alert | **Drop** | Free | - | It had no effect in 6. **Notifications** has a mail switch per event. |
| 91 | `user_manage` | User can override | Keep | Free | done | "People can choose" in the box "Messages". |
| 92 | `event_date_format`, `event_date_custom` | Event date format; Custom date format | Merge | Free | planned | **Date format**. |

#### App settings: user pages

Tab "Personalize". User pages show everything of one author. 25 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 93 | `vip`, `novip`, `glod_amount`, `vip_gold`, `vip_silver`, `vip_gray` | Who can see VIP status; Do not show status of; Gold starts from $XX; Gold icon; Silver icon; Not active icon | **Drop** | Free | - | Badge beside a name, based on what the person paid in the subscription component. A plugin or an override can add it. |
| 94 | `breadcrumbs` | Personalize breadcrumbs | Keep | Free | planned | User name in the breadcrumbs. |
| 95 | `personalize` | Enable Personalization | Keep | Free | planned | User pages on or off. |
| 96 | `onlinestatus` | Online status | Keep | Free | planned | Shows if the author is online. Off by default. |
| 97 | `records_mode` | Records mode | Keep | Free | planned | User page shows records posted there, or all records of the user. |
| 98 | `author_mode` | Author names as | Keep | Free | planned | Show the name or the user name. |
| 99 | `post_anywhere` | Post anywhere | Keep | Free | planned | Users can post on the page of another user. |
| 100 | `home_text` | Text fo link to homepage | Merge | Free | planned | **Texts**. |
| 101 | `text_icon` | Homepage menu icon | Merge | Free | planned | **Icons**. |
| 102 | `pcat_submit` | Who can submit category | Merge | Free | planned | **App permissions**: "Create own categories". |
| 103 | `pcat_limit` | Limit number of categories | Keep | Free | planned | Most categories per user. |
| 104 | `pcat_descr_length` | Category description length | Keep | Free | planned | Most characters in the description. |
| 105 | `pcat_icon` | Allow upload category image | Keep | Free | planned | Users can add a picture to their category. |
| 106 | `pcat_meta` | Who can enter meta | Keep | Free | planned | Who can fill in the meta data of their own category. |
| 107 | `allow_section_set`, `allow_change_header`, `allow_change_descr`, `allow_access_control`, `allow_access_control_add` | Allow section settings; Allow change header; Allow change homepage message; Allow access control; Allow manage access to add new record at homepage | Merge | Free | planned | One list "What users can change on their page": title, message, who sees their lists, who can post. |
| 108 | `user_sec_descr_length` | Homepage message length | Keep | Free | planned | Most characters in the message. |
| 109 | `title`, `description`, `who_post`, `who_view_bookmarked`, `who_view_rated`, `who_view_commented`, `who_view_visited`, `who_view_followed` | My page settings (made by users on the site) | Keep | Free | planned | What a user sets on the own page: title, message, who can post, who sees each list. |

### Content type

#### Type form

The basic data of a content type. 9 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 110 | `id` | ID | Keep | Free | done | Internal number, not shown. |
| 111 | `name` | Type Name | Keep | Free | done | Title of the type. |
| 112 | `published` | State | Keep | Free | done | Status. |
| 113 | `description` | Description | Keep | Free | part | Text above the form. An editor is planned. |
| 114 | `rules` | Group Permissions | Merge | Free | done | **App permissions**, and "Who can add records" of the type. |
| 115 | `checked_out`, `checked_out_time` | Locked by; Locked since | Merge | Free | planned | A check for changes made at the same time replaces the lock. |
| 116 | `form` | Form | **Drop** | Free | - | Internal column of an older version. |
| 117 | `language` | Language | Keep | Free | planned | Language of the type. |

#### Type settings: records

Tab "Properties". 41 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 118 | `item_itemid` | Menu item ID | Merge | Free | planned | **Menu item for links**. |
| 119 | `item_compare` | Compare articles | Keep | Free | planned | Compare records: off, or up to 5. |
| 120 | `item_can_favorite` | Who can bookmark | Merge | Free | planned | **App permissions**: "Bookmark records". |
| 121 | `item_can_moderate` | Who can moderate | Merge | Free | part | **App permissions**: edit, change state, delete. They work today, the other rights come with their feature. |
| 122 | `item_edit` | Author can edit | Keep | Free | done | Authors can change their own records. |
| 123 | `item_delete` | Author can delete | Keep | Free | done | Authors can delete their own records. |
| 124 | `allow_extend` | Author can prolong | Keep | Free | planned | Authors can prolong their records. |
| 125 | `allow_hide` | Author can hide | Keep | Free | planned | Authors can hide their records. |
| 126 | `default_extend` | Prolong for X days | Keep | Free | planned | Days added when a record is prolonged. |
| 127 | `item_expire_access` | Change article access level on when expired | Keep | Free | planned | Access level a record gets when it expires. |
| 128 | `item_title` | Record title mode | Keep | Free | done | The question for the title in the form: typed, or "nobody sees it" and filled in with other answers. |
| 129 | `item_title_unique` | Unique title | Keep | Free | done | "Every title only once", in all Apps with this content type. Records in the trash do not count. |
| 130 | `item_title_composite` | Composite title mask | Keep | Free | done | "Fill it in with" of the title. It uses names in place of numbers: `{fields.city}`. There are no codes for the time, the author or a random text. |
| 131 | `item_title_limit` | Limit title characters | Keep | Free | done | Most characters in the title. |
| 132 | `item_can_view_tag` | Who can view tags | Keep | Free | done | Who sees tags. |
| 133 | `item_can_add_tag`, `item_can_attach_tag` | Who can add new/remove tags; Who can attach exist/remove tags | Merge | Free | done | One access setting, and a switch "Can add new tags". |
| 134 | `item_tag_htmltags` | Tag cloud html tags | **Drop** | Free | - | Old way to size a tag cloud. CSS classes from small to large replace it. |
| 135 | `item_tag_relevance` | Tag cloud relevance mode | Keep | Free | done | What makes a tag larger. |
| 136 | `item_tag_num` | Show tag numbers | Keep | Free | done | Number beside a tag. |
| 137 | `item_tags_max` | Maximum tags | Keep | Free | done | Most tags per record. |
| 138 | `item_tag_nofollow` | Add nofollow to tag filter links | Merge | Free | done | "nofollow on filter links" in the global configuration. |
| 139 | `tmpl_article`, `tmpl_articleform`, `tmpl_rating`, `tmpl_comment` | Full article; Submission form; Rating; Comments | Merge | Free | part | **Layout choice**. Overrides of the record, the form and the comments work today, choosing a layout is planned. |
| 140 | `show_navigation`, `navigation_position` | Show Page Navigation; Page Navigation Position | Merge | Free | planned | One setting "Previous and next links": off, top, bottom or both. |
| 141 | `navigation_same_category`, `navigation_same_type` | Navigate within same category only; Navigate within same type only | Keep | Free | planned | Which records the links go through. |
| 142 | `navigation_prev_text`, `navigation_next_text` | Custom Previous Text; Custom Next Text | Merge | Free | planned | **Texts**. |
| 143 | `rate_access` | Who can rate | Keep | Free | done | Who can rate. |
| 144 | `rate_access_author` | Author of article can rate | Keep | Free | done | Authors can rate their own records. |
| 145 | `rate_mode` | Calculation Mode | Keep | Free | done | How the result is calculated. |
| 146 | `rate_smart_before`, `rate_smart_minimum` | Smart rating period days; Smart rating minimum votes | Keep | Free | done | Details of the "smart" calculation. |
| 147 | `rate_multirating` | Enable multiple rating | Merge | Free | done | The list below switches it: no lines means one rating. |
| 148 | `rate_multirating_options` | Multiple rating options | Keep | Free | done | Lines like "Price", "Service", each with its own stars. |
| 149 | `rate_multirating_tmpl` | Multiple rating template | Merge | Free | planned | **Layout choice**. |
| 150 | `rate_multirating_sort` | Multiple rating sort | **Drop** | Free | - | It had no effect in 6. The order of the lines is used. |

#### Type settings: versions and audit log

Tab "Audit". 32 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 151 | `audit_date_format`, `audit_date_custom` | Event date format; Custom date format | Merge | Free | planned | **Date format**. |
| 152 | `versioning` | Enable version control | Merge | Free | planned | "Versions to keep" switches it: 0 means off. |
| 153 | `versioning_max` | Maximum number of version in history | Keep | Free | planned | Versions to keep per record. |
| 154 | `audit_log` | Enable audit log | Keep | Free | planned | Audit log on or off. |
| 155 | `itemid` | Menu item ID | Merge | Free | planned | **Menu item for links**. |
| 156 | `al1`, `al2`, `al26`, `al3`, `al4`, `al5`, `al6`, `al7`, `al8`, `al9`, `al10`, `al25`, `al12`, `al13`, `al14`, `al15`, `al16`, `al17`, `al18`, `al19`, `al20`, `al27`, `al28`, `al29`, `al30`, `al32` | Log new records; Log edit records; Log record view; Log delete records; Log publish records; Log unpublish records; Log prolong records; Log featured records; Log hide records; Log unhide records; Log archive records; Log new tags; Log delete tags; Log status field status changed; Log new comment; Log comment delete; Log comment edit; Log comment published; Log comment unpublish; Log rollback records; Log restore records; Log file deleted; Log file restored; Log Record unfeatured; Log Record imported; Log record changed by an import | Merge | Free | planned | One list "What to log" with a check box per event. The text of each event moves to the language file. |
| 157 | `on`, `msg` (in each `al` setting) | On, Message | Merge | Free | planned | The check box in "What to log", and the language file. |

#### Type settings: submission

Tab "Submission". 20 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 158 | `submission` | Who can submit | Keep | Free | done | Who can add records. |
| 159 | `can_edit` | Who can edit | Merge | Free | planned | "Authors can change their own records", and **App permissions** for other people. |
| 160 | `access` | Who can view | Keep | Free | done | Access level of new records. |
| 161 | `public_edit` | Allow public users to edit their submissions | Keep | Free | planned | Guests can change their record with a private link. |
| 162 | `autopublish` | Auto approve new articles | Keep | Free | done | New records are published at once. |
| 163 | `edit_autopublish` | Auto aprove edited articles | Keep | Free | done | Changed records stay published, or wait for approval. |
| 164 | `redirect`, `redirect_url` | Save & Close button redirect rules; Redirect Url | Keep | Free | done | Where to go after saving. It is a setting of the form now, with an own message and an e-mail. |
| 165 | `submit_msg`, `save_msg` | New article success message language key prefix; Edit article success message language key prefix | Merge | Free | planned | **Texts**: the message itself, not a language key. |
| 166 | `default_expire` | Auto expire in days | Keep | Free | planned | Records expire after X days. |
| 167 | `public_alert` | Alert public user | Keep | Free | planned | Tell guests that they are not signed in. |
| 168 | `limits_total`, `limits_day` | Total limits of articles per user; Limits of articles per user per day | Merge | Free | planned | **Submission limits**. |
| 169 | `allow_category` | Who can select category | Keep | Free | done | Who can choose the category. |
| 170 | `first_category` | Allow section root submission | Keep | Free | done | Records without a category are allowed. |
| 171 | `multi_category` | Allow multiple category select | Merge | Free | done | "Most categories per record" switches it: 1 means one category. |
| 172 | `multi_max_num` | Maximum number of multi categories | Keep | Free | done | Most categories per record. |
| 173 | `robots` | Robots | Merge | Free | planned | **Meta data** of the type. |
| 174 | `comments` | Comments provider | Keep | Free | part | "Comments on records": none, those of JoomCCK, or another service from a layout. Disqus and RSComments are planned as plugins. |

#### Type settings: categories of the type

Which categories a type can use. 3 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 175 | `allow`, `category_limit_mode` | Submit to selected categories; Restrict for | Merge | Free | done | One setting: all categories, only these, or all but these, with or without subcategories. |
| 176 | `show_restricted` | Show restricted categories | Keep | Free | done | Show categories that can't be chosen. |

#### Type settings: subscription plans

Tab "Subscriptions". They only work with a subscription component. 35 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 177 | `type_feature_subscription_time` | Period (days) | Keep | Free | planned | Days a record stays featured. |
| 178 | `type_feature_unfeature` | Who can make articles unfeatured | Merge | Free | planned | **App permissions**: "Feature records". |
| 179 | `type_ulimit_count` | Limit per user and day | Merge | Free | planned | **Plan limits**: number per day. It had no effect in 6. |
| 180 | `type_publish_count` | Limit of published records | Merge | Free | planned | **Plan limits**: number of published records. It had no effect in 6. |
| 181 | `subscr_skip`, `subscr_author_skip`, `subscr_moderator_skip` | Skip restrictions for; Skip for Authors; Skip for Moderators | Merge | Free | planned | **Plan limits**: who is free from them. |
| 182 | `type_display_subscription`, `type_view_subscription`, `type_submit_subscription`, `type_edit_subscription`, `type_comment_subscription`, `type_multicat_subscription`, `type_feature_subscription`, `type_extend_subscription`, `type_ulimit_subscription`, `type_publish_subscription` | Restriction plan(s) | Merge | Free | planned | **Plan limits**: one line per action (show, view, add, edit, comment, several categories, feature, prolong, records per day, published records) with its plans. |
| 183 | `type_display_subscription_msg`, `type_view_subscription_msg`, `type_submit_subscription_msg`, `type_edit_subscription_msg`, `type_comment_subscription_msg`, `type_multicat_subscription_msg`, `type_feature_subscription_msg`, `type_extend_subscription_msg` | Message if no access | Merge | Free | planned | **Plan limits**: the message of the line. |
| 184 | `type_display_subscription_count`, `type_view_subscription_count`, `type_submit_subscription_count`, `type_edit_subscription_count`, `type_comment_subscription_count`, `type_multicat_subscription_count`, `type_feature_subscription_count`, `type_extend_subscription_count`, `type_ulimit_subscription_count`, `type_publish_subscription_count` | Count limit | Merge | Free | planned | **Plan limits**: a switch "Uses up one of the plan's limit". |

### Fields: settings of every field

#### Field form

The basic data of a field. `rules` is there two times in 6. 15 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 185 | `id`, `type_id` | ID; Type | Keep | Free | done | Internal numbers, not shown. |
| 186 | `label` | Label | Keep | Free | done | Label of the field. |
| 187 | `alias` | Alias | Keep | Free | done | Now called "name". Used in layouts, addresses, import and CSS. |
| 188 | `published` | Status | Keep | Free | done | Status. |
| 189 | `description` | Description | Keep | Free | done | Help text in the form. |
| 190 | `rules` | Permissions | Merge | Free | done | The three settings "Who can see it", "Who can fill it in" and "Who can change it later". |
| 191 | `field_type` | Field Type | Keep | Free | done | Each field type is a small Joomla plugin. |
| 192 | `access` | Access | Merge | Free | done | "Who can see it". |
| 193 | `ordering` | Ordering | Keep | Free | done | Order of the fields. |
| 194 | `group_id` | Group | Keep | Free | planned | Field group. |
| 195 | `checked_out`, `checked_out_time` | Locked by; Locked since | Merge | Free | planned | A check for changes made at the same time replaces the lock. |
| 196 | `asset_id` | Permission record | **Drop** | Free | - | Fields do not need their own permission table. |

#### Field settings: display and access

All field types have these. 36 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 197 | `show_intro` | Intro view | Keep | Free | done | Show in the list. |
| 198 | `show_full` | Full view | Keep | Free | done | Show on the record page. |
| 199 | `show_feed` | Show feed | Keep | Free | planned | Show in feeds. |
| 200 | `show_compare` | Show compare | Keep | Free | planned | Show on the compare page. |
| 201 | `required` | Required | Keep | Free | done | Required. |
| 202 | `searchable` | Searchable | Keep | Free | done | The text search looks in this field. |
| 203 | `description` | Description | Merge | Free | done | The one help text of the field. |
| 204 | `xml_tag_name` | Tag Name | Merge | Free | part | The field name is the key in feeds, exports and the REST API. |
| 205 | `field_class` | Field Class | Keep | Free | planned | Own CSS class. Every field also has the class `jcck-field-NAME`. |
| 206 | `lable_class` | Label class | Merge | Free | planned | `field_class`. The label can be styled inside it. |
| 207 | `show_lable` | Show label | Keep | Free | planned | Where the label is shown: form, list, record page. |
| 208 | `label_break` | Break after label | Merge | Free | planned | **Layout choice**: label above or beside the value. |
| 209 | `label_icon_type`, `label_icon_class`, `icon` | Icon Type; Font Icon Class; Label Icon Image | Merge | Free | planned | One icon per field, from **Icons**. |
| 210 | `field_view_access` | Who can view field value | Keep | Free | done | Who can see it. |
| 211 | `field_submit_access` | Who can submit field | Keep | Free | done | Who can fill it in, in a new record. |
| 212 | `field_edit_access` | Who can edit field | Keep | Free | done | Who can change it later. |
| 213 | `field_view_message`, `field_submit_message`, `field_edit_message` | Restriction Message | Merge | Free | planned | **Texts**. Empty means the field is just not there. |
| 214 | `subscr_skip`, `subscr_skip_author`, `subscr_skip_moderator` | Skip restrictions for; Skip for Authors; Skip for Moderators | Merge | Free | planned | **Plan limits**: who is free from them. |
| 215 | `field_display_subscription`, `field_submit_subscription`, `field_edit_subscription`, `field_view_subscription` | Restriction plan(s) | Merge | Free | planned | **Plan limits**: one line per action (show, fill in, change, view) with its plans. |
| 216 | `field_display_subscription_msg`, `field_submit_subscription_msg`, `field_edit_subscription_msg`, `field_view_subscription_msg` | Message if no access | Merge | Free | planned | **Plan limits**: the message of the line. |
| 217 | `field_display_subscription_count`, `field_submit_subscription_count`, `field_edit_subscription_count`, `field_view_subscription_count` | Count limit | Merge | Free | planned | **Plan limits**: a switch "Uses up one of the plan's limit". |

#### Field group

Groups fields into tabs or boxes. 8 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 218 | `id`, `type_id` | ID; Type | Keep | Free | planned | Internal numbers, not shown. |
| 219 | `title`, `description`, `ordering` | Title; Description; Ordering | Keep | Free | part | In the form. The page of the record is planned. |
| 220 | `icon` | Group icon | Merge | Free | part | A box, a tab, a step or a part that opens can have an icon in the form. The page of the record is planned. |
| 221 | `checked_out`, `checked_out_time` | Locked by; Locked since | Merge | Free | planned | A check for changes made at the same time replaces the lock. |

### Fields: settings that many field types share

#### Layouts of a field

Which file draws the field. 134 settings.

| No. | Setting | Label in 6 | In | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|---|
| 222 | `template_input`, `template_output_list`, `template_output_full`, `template_filter`, `template_filter_module` | Template on the form; Template in the articles list view; Template in the article full view; Filter template; Filter template for module | `template_input`: all but autometadata, opengraph, records, twittercard; `template_output_list`: all but autometadata, opengraph, readmore, records, register, twittercard; `template_output_full`: all but autometadata, opengraph, register, twittercard; `template_filter`, `template_filter_module`: boolean, checkbox, child, datetime, digits, email, geo, listautocomplete, multilevelselect, multiselect, parent, radio, select, status, telephone, text, url | Merge | Free | part | **Layout choice**, for the form, the list, the record page and the filter. Overrides work today, choosing a layout is planned. |

#### Filter and sort settings

How visitors filter and sort by the field. 123 settings.

| No. | Setting | Label in 6 | In | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|---|
| 223 | `sortable` | Sortable | boolean, datetime, digits, email, radio, select, status, telephone, text, textarea, url | Keep | Free | done | Visitors can sort by this field. |
| 224 | `ordering_mode` | Ordering mode | text | Merge | Free | planned | Use a number field to sort like numbers. |
| 225 | `filter_enable` | Enable filter | boolean, checkbox, child, datetime, digits, email, geo, listautocomplete, multilevelselect, multiselect, parent, radio, select, status, telephone, text, url | Keep | Free | done | Filterable. |
| 226 | `filter_hide` | Hide Filter | boolean, checkbox, child, datetime, digits, email, geo, listautocomplete, multilevelselect, multiselect, parent, radio, select, status, telephone, text, url | Keep | Free | done | Take it out of the set of filters. Links can still filter by it. |
| 227 | `filter_descr` | Filter description | boolean, checkbox, child, datetime, digits, email, geo, listautocomplete, multilevelselect, multiselect, parent, radio, select, status, telephone, text, url | Keep | Free | done | Help text of the filter. |
| 228 | `filter_linkage` | Field value linkage | boolean, checkbox, child, datetime, email, listautocomplete, multilevelselect, multiselect, parent, radio, select, status, telephone, text, url | Merge | Free | planned | One switch "Link the value to the filter". |
| 229 | `filter_icon` | Filter Icon | boolean, checkbox, datetime, listautocomplete, multilevelselect, multiselect, radio, select, status, telephone, text, url | Merge | Free | planned | Same switch. The small icon comes from **Icons** and CSS. |
| 230 | `filter_tip` | Field value linkage tooltip | boolean, checkbox, child, datetime, email, listautocomplete, multilevelselect, multiselect, parent, radio, select, status, telephone, text, url | Merge | Free | planned | **Texts**. |
| 231 | `filter_show_number` | Filter box show nums | boolean, checkbox, child, email, listautocomplete, multilevelselect, multiselect, parent, radio, select, status, telephone, text, url | Keep | Free | planned | Number of records beside each choice. |
| 232 | `filter_style` | Filter box style | child, parent | Merge | Paid | planned | **Layout choice** of the filter. |
| 233 | `filter_user_strict` | User strict | child, parent | Keep | Paid | planned | The filter only offers records of the current user. |

#### Lists of values

Choice fields. 97 settings.

| No. | Setting | Label in 6 | In | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|---|
| 234 | `values` | Values list; Preloaded values | checkbox, listautocomplete, multiselect, radio, select | Keep | Free | part | List of choices. Works in the select field today. |
| 235 | `default_val` | Value by default | checkbox, listautocomplete, multiselect, radio, select | Keep | Free | planned | Choice that is set in a new record. |
| 236 | `sort` | Sort | checkbox, multiselect, radio, select | Keep | Free | planned | Order of the choices. |
| 237 | `color_separator` | CSS class Separator | checkbox, multiselect, radio, select | Merge | Free | planned | The options editor gets a column for the CSS class. |
| 238 | `add_value` | Who can add value | checkbox, multiselect, radio, select | Keep | Free | planned | Who can add a new value. |
| 239 | `save_new` | Save new value to values list | checkbox, listautocomplete, multiselect, radio, select | Keep | Free | planned | An own value is added to the list. |
| 240 | `user_value_label` | Users value invite | checkbox, multiselect, radio, select | Merge | Free | planned | **Texts**. |
| 241 | `total_limit` | Values limit; Select limit | checkbox, multiselect, radio | Keep | Free | planned | Most choices per record. |
| 242 | `list_limit` | List view values limit | checkbox, listautocomplete, multiselect | Keep | Free | planned | Most values shown in the list. |
| 243 | `sql_source`, `sql`, `sql_ext_db`, `sql_ext_driver`, `sql_db_host`, `sql_db_port`, `sql_db_user`, `sql_db_pass`, `sql_db_name` | List values from SQL query; SQL query; Connect to external DB?; Driver; DB Host; DB port; DB user name; DB user password; DB name | checkbox, listautocomplete, multiselect, radio, select | Merge | Free | planned | **Data source**. The field only chooses a source by its name. |
| 244 | `sql_label` | List SQL values label | checkbox, listautocomplete, multiselect, radio, select | **Drop** | Free | - | It had no effect in 6. |
| 245 | `sql_link`, `sql_link_target` | Process into link; Open link in new window | checkbox, listautocomplete, multiselect, radio, select | Merge | Free | planned | **Data source**: link of a value, same or new window. |

#### Uploads

Fields that store files. 78 settings.

| No. | Setting | Label in 6 | In | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|---|
| 246 | `file_formats` | Allowed file formats | audio, gallery, paytodownload, uploads, video | Keep | Free | done | Allowed file types. They are checked by the content too, not only by the ending. |
| 247 | `max_count` | Maximum files count limit | audio, gallery, paytodownload, uploads, video | Keep | Free | done | Most files. |
| 248 | `max_size` | Max upload size (MB) | audio, gallery, paytodownload, uploads, video | Keep | Free | done | Largest file in MB. |
| 249 | `subfolder` | Specific subfolder | audio, gallery, paytodownload, uploads, video | Keep | Free | done | Own folder below the upload folder. |
| 250 | `delete_access` | Author can delete | audio, gallery, paytodownload, uploads, video | Keep | Free | done | Authors can delete files. |
| 251 | `allow_edit_title` | Allow edit title | audio, gallery, paytodownload, uploads, video | Keep | Free | done | Files can have their own title. |
| 252 | `allow_add_descr` | Allow add description | audio, gallery, paytodownload, uploads, video | Keep | Free | done | Files can have a description. |
| 253 | `sort` | Files sort by | audio, gallery, paytodownload, uploads, video | Keep | Free | done | Order of the files. |
| 254 | `allow_download` | Who can download | audio, paytodownload, uploads, video | Keep | Free | done | Who can download. |
| 255 | `show_download` | Who can see download links | paytodownload, uploads | Merge | Free | done | "Who can download". Other people see the file name without a link. |
| 256 | `uploader`, `method` | Upload library; Upload method | `uploader`: audio, gallery, paytodownload, uploads, video; `method`: gallery, paytodownload | **Drop** | Free | - | 7 has one uploader. The old Flash and MooTools ways are gone. |
| 257 | `flow_drop`, `flow_file`, `flow_img`, `flow_folder`, `flow_default` | Show drop zone; Allow select file; Allow select image; Allow select folder; Set default | audio, gallery, paytodownload, uploads, video | **Drop** | Free | - | The uploader always has a drop area and a button. The phone offers the camera by itself. |

#### Plans for one field

Downloads or content only for people with a plan. They only work with a subscription component. 51 settings.

| No. | Setting | Label in 6 | In | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|---|
| 258 | `subscription` | Restriction plan(s) | audio, dripcontent, gallery, paytoaccess, paytodownload, uploads, video | Merge | Free | planned | **Plan limits**: the plans. |
| 259 | `subscr_skip`, `subscr_skip_author`, `subscr_skip_moderator` | Skip restrictions for; Skip for Authors; Skip for Moderators | audio, dripcontent, gallery, paytodownload, uploads, video | Merge | Free | planned | **Plan limits**: who is free from them. |
| 260 | `subscription_count` | Count limit mode | audio, dripcontent, gallery, paytoaccess, paytodownload, uploads, video | Merge | Free | planned | **Plan limits**: a switch "Uses up one of the plan's limit". |
| 261 | `subscription_msg` | Message | audio, dripcontent, gallery, paytodownload, uploads, video | Merge | Free | planned | **Plan limits**: the message. |
| 262 | `subscription_redirect` | Behavior | audio, dripcontent, gallery, paytodownload, uploads, video | Merge | Free | planned | **Plan limits**: show a message or open the plans page. It had no effect in 6. |
| 263 | `can_select_subscr` | Who can select subscription | audio, dripcontent, gallery, paytoaccess, paytodownload, uploads, video | Keep | Free | planned | Who can choose the plans in the record form. |

#### Selling

Fields that sell something. 54 settings.

| No. | Setting | Label in 6 | In | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|---|
| 264 | `new_sale`, `new_sale_manual`, `order_updated` | Seller new sale event; Buyer new manual order event; Buyer status changed | paytoaccess, paytodownload, payvoucher | Merge | Free | planned | **Notifications**. |
| 265 | `item_name` | Product name for gateway | paytoaccess, paytodownload, payvoucher | Keep | Free | planned | Name of the product at the payment service. |
| 266 | `all_sales_text`, `all_orders_text`, `purchase_title`, `free_text` | All sales; All purchases; Already purchased; Free article alert | `all_sales_text`, `all_orders_text`, `purchase_title`: paytoaccess, paytodownload, payvoucher; `free_text`: paytoaccess | Merge | Free | planned | **Texts**. |
| 267 | `skip_for` | Skip purchase for user | paytoaccess, paytodownload | Keep | Free | planned | Who does not have to pay. |
| 268 | `all_sales_link`, `all_orders_link` | All sales link; All orders link | paytoaccess, paytodownload, payvoucher | Merge | Free | planned | **App menu**: "My sales" and "My orders". |
| 269 | `all_sales_iid`, `all_orders_iid` | All sales link menu ID (Itemid); All orders link menu ID (Itemid) | paytoaccess, paytodownload, payvoucher | Merge | Free | planned | **Menu item for links**. |
| 270 | `show_order` | Show order details | paytoaccess, paytodownload, payvoucher | Keep | Free | planned | Where the order details are shown. |
| 271 | `send_mail` | Send mail | paytoaccess, paytodownload, payvoucher | Merge | Free | planned | **Notifications**: mail to the buyer. |
| 272 | `mail_msg` | Email message | paytoaccess, paytodownload, payvoucher | Merge | Free | planned | **Mail templates**. |
| 273 | `log` | Debug log | paytoaccess, paytodownload, payvoucher | Merge | Free | planned | Joomla's log files. One switch per payment plugin. |
| 274 | `allow_gateway` | Who can choose gateway | paytoaccess, paytodownload, payvoucher | **Drop** | Free | - | It had no effect in 6. The App has a list of payment plugins to offer. |
| 275 | `default_gateway` | Default gateway | paytoaccess, paytodownload, payvoucher | Keep | Free | planned | Payment plugin that is chosen first. |

#### Related records

Fields that connect records. 84 settings.

| No. | Setting | Label in 6 | In | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|---|
| 276 | `input_mode` | How to choose children; How to choose related records; How to choose parents | child, dripcontent, parent, readmore | Merge | Free | planned | **Record picker**: search, check boxes, list or dialog. |
| 277 | `input_sort` | Sort related articles | child, parent | Merge | Paid | planned | **Record picker**: order of the choices. |
| 278 | `max_result` | Autocomplete max suggestions | child, parent, readmore | Merge | Free | planned | **Record picker**: number of results. |
| 279 | `strict_to_user`, `strict_to_user_mode` | Not user strict for; Strict to user mode | child, dripcontent, parent, readmore | Merge | Free | planned | **Record picker**: whose records can be chosen, and who can choose from all. |
| 280 | `control_label` | Popup link text | child, dripcontent, parent, readmore | Merge | Free | planned | **Texts**. |
| 281 | `control_width`, `control_height`, `add_existing_width`, `add_existing_height` | Popup width (px); Popup height (px) | child, parent | **Drop** | Paid | - | They had no effect in 6. The dialog fits the screen. |
| 282 | `multi_limit` | Limit multiple parents; Limit children per one parent; Limit relations | child, parent, readmore | Keep | Free | planned | Most connected records. |
| 283 | `add_more_access`, `add_more_access_auth` | Show (Add New) button for; Show to article author | child, parent | Merge | Paid | planned | One access setting "Who can add a connected record". It has the choice "author". |
| 284 | `add_more_access_list`, `add_more_access_full` | Show (Add New) in the intro; Show (Add New) in the full | child, parent | Merge | Paid | planned | One list "Show the Add button in": list, record page. |
| 285 | `add_return` | Where to return after add child; Where to return after add parent | child, parent | **Drop** | Paid | - | It had no effect in 6. People come back to the record they started from. |
| 286 | `add_existing`, `add_existing_auth` | Show (Attach existing) button for; Show to article author | child, parent | Merge | Paid | planned | One access setting "Who can connect a record". It has the choice "author". |
| 287 | `add_existing_access_list`, `add_existing_access_full` | Show (Attach existing) in the intro; Show (Attach existing) in the full | child, parent | Merge | Paid | planned | One list "Show the Connect button in": list, record page. |
| 288 | `invite_add_more`, `add_existing_label`, `invite_view_more` | Add New Label; Add Existing Label; Read more label | child, parent | Merge | Paid | planned | **Texts**. |
| 289 | `show_list_all` | Show (View all) button for; Show (Show all parents) button for | child, parent | Keep | Paid | planned | Who sees the link to all connected records. |
| 290 | `show_list_all_list`, `show_list_all_full` | Show (View all) in the intro; Show (View all) in the full | child, parent | Merge | Paid | planned | One list "Show the link to all in": list, record page. |
| 291 | `show_list_type` | Link type | child, parent | Keep | Paid | planned | The link opens a simple list or the filtered App. |
| 292 | `show_relate` | Show related restricted articles for author or relation | child, parent | Keep | Paid | planned | Authors see connected records they could not open otherwise. |
| 293 | `notify_add`, `notify_attach` | Who is notified on add child; Who is notified on add parent; Who is notified on attach child; Who is notified on attach parent | child, parent | Merge | Paid | planned | **Notifications**. |
| 294 | `tmpl_list`, `tmpl_full` | Articles list template override in article list view; Article list template override in full article view | `tmpl_list`: child, parent, readmore, records; `tmpl_full`: child, parent | Merge | Free | planned | **Layout choice** for the connected records. |
| 295 | `orderby` | Ordering | child, parent, readmore, records | Keep | Free | planned | Order of the connected records. |
| 296 | `limit_list`, `limit_full` | Limit list in record full; Limit list in record list | child, parent | Keep | Paid | planned | Number of connected records in the list and on the record page. |

#### QR code, text before and after

12 settings.

| No. | Setting | Label in 6 | In | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|---|
| 297 | `qr_code`, `qr_width` | Show QR code; QR code size (px) | email, telephone, text, url | Merge | Free | planned | **QR code**: one setting with where to show it and its size. JoomCCK draws the code itself. |
| 298 | `prepend`, `append` | Text before; Sign before; Text after; Sign after | digits, text | Keep | Free | part | Text before and after the value. Works in the number field today. |

#### HTML filter and links for tags

The "auto-link" settings only work in the paid edition. 18 settings.

| No. | Setting | Label in 6 | In | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|---|
| 299 | `allow_html`, `tags_mode`, `filter_tags`, `attr_mode`, `filter_attr` | Do not filter for; Allow html; Filter HTML tags mode; Filter HTML tags list; Filter attributes mode; Filter attributes list | html, textarea | Merge | Free | part | One setting "Allowed HTML": safe HTML, or the text filter of the user group in Joomla. It works in the HTML field today. The text area shows plain text. |
| 300 | `autolink_tags`, `autolink_max_per_tag`, `autolink_max_total`, `autolink_nofollow` | Enable Auto-Link Tags; Max links per tag; Max total links; Add nofollow | html, textarea | Keep | Paid | planned | Words that are tags become links to the tag. |

### Fields: settings of one field type

#### Text

15 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 301 | `maxlength` | Maximum length | Keep | Free | done | Most characters. |
| 302 | `default_val` | Default value | Keep | Free | planned | Value in a new record. |
| 303 | `size` | Field size | **Drop** | Free | - | The box fills the form. Use the CSS class of the field. |
| 304 | `allow_html` | Allow raw HTML | **Drop** | Free | - | It had no effect in 6. Use the HTML field. |
| 305 | `is_unique` | Unique value | Keep | Free | planned | Two records can't have the same value. |
| 306 | `length`, `seemore` | Maximum intro text length; Read more label | **Drop** | Free | - | They had no effect in 6. A text area can shorten its text in the list. |
| 307 | `regex_val` | Regular expression validation | Keep | Free | planned | Own pattern for the check. |
| 308 | `mask_type`, `custom_mask` | Mask Type; Custom Mask | Keep | Free | planned | Input pattern, for example for a code or a price. |
| 309 | `show_mask`, `mask_always_visible`, `mask_placeholder_char` | Show mask as placeholder; Placeholder always visible; Placeholder Character | Merge | Free | planned | One switch "Show the pattern in the empty box". |
| 310 | `filter_exact_match` | Exact Match Filter | Keep | Free | planned | The filter needs the full value, or a part of it. |
| 311 | `max_result` | Max Autocomplete Results | Keep | Free | planned | Most suggestions while typing. |

#### Text area

21 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 312 | `default_value` | Default value | Keep | Free | planned | Value in a new record. |
| 313 | `placeholder` | Placeholder | Keep | Free | planned | Example text in the empty box. |
| 314 | `intro` | Limit text in the list | Keep | Free | done | Most characters in the list. |
| 315 | `seemore` | Hidden text indicator | Merge | Free | planned | **Texts**. |
| 316 | `prepare` | Prepare content | Keep | Free | planned | Joomla content plugins run on the text. |
| 317 | `mention` | Mention other users | Keep | Free | planned | Write @name to tell another user. |
| 318 | `height` | Form height (px) | Merge | Free | done | "Rows" sets the height. |
| 319 | `maxlen` | Maximum length | Keep | Free | done | Most characters. |
| 320 | `minlen` | Minimum number of characters | Keep | Free | planned | Fewest characters. |
| 321 | `notify`, `symbols_left_msg` | Show how many characters left; Notification text | Merge | Free | planned | One switch "Show the characters left". The text moves to **Texts**. |
| 322 | `grow_enable`, `grow_max_height` | Grow enable; Grow max height (px) | Merge | Free | planned | One switch "Grow while typing". |
| 323 | `bbcode`, `markdown` | Understand BBcode; Understand markdown | Merge | Free | planned | One setting "Text style": plain, Markdown or BBCode. |
| 324 | `bbcode_menu` | Show BBcode menu | Keep | Free | planned | Show buttons for the text style. |
| 325 | `bbcode_text`, `bbcode_text_show`, `markdown_text`, `markdown_text_show` | BBcode text; Show BBcode text; Markdown text; Show markdown text | Merge | Free | planned | One switch "Show a hint about the text style". |
| 326 | `bbcode_attr` | Additional links attributes | **Drop** | Free | - | Links in texts of users always get `nofollow`. |

#### HTML

11 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 327 | `default_value` | Default value | Keep | Free | planned | Value in a new record. |
| 328 | `intro` | Maximum intro text length | Keep | Free | done | Most characters in the list. |
| 329 | `hide_intro` | Hide intro text on full view | Keep | Free | planned | Hide the text above "read more" on the record page. |
| 330 | `readmore` | Show read more button | Keep | Free | planned | Show a "read more" link. |
| 331 | `readmore_lbl` | Read more button text | Merge | Free | planned | **Texts**. |
| 332 | `full` | Full view text length | Keep | Free | planned | Most characters on the record page. |
| 333 | `editor` | Editor style | Keep | Free | planned | Which Joomla editor to use. |
| 334 | `short` | Simple Mode on frontend | Keep | Free | planned | Small toolbar on the site. |
| 335 | `height` | Editor height (px) | Keep | Free | done | Height of the editor. |
| 336 | `editor_btn` | Select buttons | Keep | Free | part | Which editor buttons to show. A switch for all buttons works today. |
| 337 | `plugins` | Select plugins to be run | Keep | Free | part | Which Joomla content plugins run on the text. A switch for all plugins works today. |

#### Number (digits in 6)

10 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 338 | `filter_worn`, `label_min`, `label_max` | Field warning text; Label Minimum; Label Maximum | Merge | Free | planned | **Texts**. |
| 339 | `steps` | Slider steps | Keep | Free | planned | Step of the slider in the filter. |
| 340 | `decimals_num` | Decimals places | Keep | Free | done | Decimals, 0 to 6. |
| 341 | `max_num` | Integer length | Merge | Free | planned | "Largest value". |
| 342 | `separator`, `dseparator` | Thousand separator; Decimal separator | Merge | Free | done | The language of the site sets the signs. |
| 343 | `val_min`, `val_max` | Minimum value; Maximum value | Keep | Free | done | Smallest and largest value. |

#### Yes or no (boolean)

7 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 344 | `no_value` | FALSE value mode | Keep | Free | planned | The filter "no" also finds records without a value. |
| 345 | `true`, `false` | Label for True value; Label for False value | Merge | Free | planned | **Texts**. |
| 346 | `icon_true`, `icon_false` | Icon for True value; Icon for False value | Merge | Free | planned | **Icons**. |
| 347 | `view_what` | View format | Keep | Free | planned | Show a label, an icon or both. |
| 348 | `default_val` | Default value | Keep | Free | planned | Value in a new record. |

#### Select

3 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 349 | `width` | Maximum field width | **Drop** | Free | - | The box fills the form. Use the CSS class of the field. |
| 350 | `size` | Visible rows (6 shows a wrong label) | **Drop** | Free | - | The number of visible rows. 7 uses a normal list, or one with search. |
| 351 | `label` | First element of select | **Drop** | Free | - | It had no effect in 6. The first empty choice comes from the language file. |

#### Multiple select

In 7 this is the select field with "Allow several". 5 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 352 | `width`, `height` | Maximum field width; Maximum field height (px) | **Drop** | Free | - | The list fits its content. |
| 353 | `use_tomselect`, `tomselect_search` | Use Tom Select; Enable Search | Merge | Free | planned | One switch "List with search". |
| 354 | `tomselect_placeholder` | Placeholder Text | Keep | Free | planned | Example text in the empty box. |

#### Radio and check boxes

6 settings.

| No. | Setting | Label in 6 | In | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|---|
| 355 | `type` | Type | checkbox (default), radio (default) | Keep | Free | planned | Normal boxes, switches or buttons. |
| 356 | `layout`, `columns` | Layout; Number of columns | checkbox (default), radio (default) | Merge | Free | planned | One setting "Show the choices": below each other, in a line, or in 2 to 6 columns. |

#### List with own values (listautocomplete)

3 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 357 | `only_values` | Only listed values | Merge | Free | planned | "Who can add a new value" set to nobody. |
| 358 | `max_result` | Maximum number of suggestions | Keep | Free | planned | Most suggestions while typing. |
| 359 | `max_items` | Maximum number of elements | Merge | Free | planned | "Most choices per record". |

#### Multi-level select

11 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 360 | `values` | Values constructor | Keep | Paid | planned | Editor for the tree of values, with import from a file. |
| 361 | `labels` | Level labels | Keep | Paid | planned | Name of each level. |
| 362 | `sort` | Sort | Keep | Paid | planned | Order of the values. |
| 363 | `childs_num` | Show number of children | Keep | Paid | planned | Show how many values are below. |
| 364 | `max_values` | Limit to select | Keep | Paid | planned | Most values per record. |
| 365 | `min_levels_req` | Min levels required | Keep | Paid | planned | Fewest levels to choose. |
| 366 | `max_levels` | Max levels | Keep | Paid | planned | Most levels. |
| 367 | `separator` | Level separator | Merge | Paid | planned | **Layout choice**. The sign between levels is one CSS variable. |
| 368 | `add_value` | Who can add value | Keep | Paid | planned | Who can add a new value. |
| 369 | `canedit` | Who can edit values on frontend | Merge | Paid | planned | **App permissions**: "Edit lists of values". |
| 370 | `user_value_label` | Users value invite | Merge | Paid | planned | **Texts**. |

#### Date and time

27 settings.

| No. | Setting | Label in 6 | In | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|---|
| 371 | `filter_format` | Input picker format | datetime | Merge | Free | planned | **Date format**. |
| 372 | `filter_custom` | Custom picker format | datetime | **Drop** | Free | - | It had no effect in 6. |
| 373 | `filter_type` | Filtration type | datetime | Merge | Free | part | The filter always has "from" and "to". One day is from and to on the same day. |
| 374 | `input_default`, `custom_input` | Inputs default value; Inputs default custom value | datetime | Merge | Free | planned | One setting "Date in a new record": empty, now, or now plus X days, months or years. |
| 375 | `format`, `custom` | Input picker format; Custom picker format | datetime | Merge | Free | done | The browser shows its own date picker in the language of the user. |
| 376 | `field_id_type` | Field with event importance (select) | datetime | Keep | Free | planned | Select field that gives the event its colour in the calendar. |
| 377 | `max_dates`, `min_dates` | Maximum amount of dates; Minimum amount of dates | datetime | Keep | Free | planned | How many dates a record can have. |
| 378 | `ovr_ctime`, `ctime_add` | Override record create time; Ctime modification value | datetime | Merge | Free | planned | One setting "Also use as start of publishing", with plus or minus X days. |
| 379 | `ovr_extime`, `extime_add` | Override record expire time; Extime modification value | datetime | Merge | Free | planned | One setting "Also use as end of publishing", with plus X days. |
| 380 | `format_out`, `custom_out` | Format; Custom picker format | datetime | Merge | Free | planned | **Date format**. |
| 381 | `year_up`, `year_down` | How many years after now; How many years before now | datetime (simple_select) | Merge | Free | planned | "Earliest date" and "Latest date" of the field. |
| 382 | `mask`, `custom` | Format; Custom picker format | datetime (text_input), datetime (text_input_picker) | Merge | Free | planned | **Date format**. Typing follows the language of the user. |
| 383 | `elapse` | Count after finish? | datetime (countdown) | Keep | Free | planned | Count on after the date has passed. |
| 384 | `cd_format`, `cd_custom` | Format of the countdown | datetime (countdown) | Merge | Free | planned | **Layout choice**: countdown long, short or as a clock. |
| 385 | `type`, `delimiter` | Type of list; Delimiter | datetime (list) | Merge | Free | planned | **Layout choice**: list, or one line. |

#### Email

32 settings.

| No. | Setting | Label in 6 | In | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|---|
| 386 | `enter_mail` | Who can enter email | email | Merge | Free | done | "Who can fill it in". |
| 387 | `view_mail` | Who can view email | email | Merge | Free | done | "Who can see it". |
| 388 | `acemail`, `acemail_text` | Add current user to AcyMailing mail list; Subscribe checkbox text | email | **Drop** | Free | - | Link to one newsletter product. A small plugin can do it with the public events. |
| 389 | `template_body` | Email body template | email | Merge | Free | planned | **Mail templates**. |
| 390 | `send_mail` | Who can send email | email | Keep | Free | planned | Who can use the contact form. |
| 391 | `to` | Send mail to | email | Keep | Free | planned | Who gets the mail. |
| 392 | `email_format` | Email format | email | Merge | Free | planned | The global setting of Joomla's **Mail templates**. |
| 393 | `dafault_user_email` | Current user email by default | email | Keep | Free | planned | Fill in the address of the signed-in user. |
| 394 | `custom` | Custom e-mail | email | Keep | Free | planned | Own address for "Who gets the mail". |
| 395 | `copy_to` | Send copy to email(s) | email | Keep | Free | planned | Always send a copy to these addresses. |
| 396 | `change_name_from`, `change_email_from` | Allow change sender name; Allow change sender email | email | Merge | Free | planned | One switch "Signed-in users can change their name and address". |
| 397 | `cc` | Show CC field | email | Keep | Free | planned | Show a CC box. |
| 398 | `subject_style` | Subject style | email | Keep | Free | planned | No subject, a text box, or a list. |
| 399 | `pre_subject_val` | Predefined subject values | email | Keep | Free | planned | The list of subjects. |
| 400 | `subject` | Default Subject if empty | email | Keep | Free | planned | Subject when it is empty. |
| 401 | `show_body` | Allow enter message body | email | Keep | Free | planned | Show a message box. |
| 402 | `body` | Default body | email | Keep | Free | planned | Message at the start. |
| 403 | `attachment` | Show attachment field | email | Merge | Free | planned | "Most attachments" switches it: 0 means off. |
| 404 | `formats` | Attachment formats | email | Keep | Free | planned | Allowed file types. |
| 405 | `attach_num` | Attachments number | email | Keep | Free | planned | Most attachments. |
| 406 | `button`, `popup_label` | Button label; Mail button label | email | Merge | Free | planned | **Texts**. |
| 407 | `copy_to_sender` | Allow send copy to sender | email | Keep | Free | planned | The sender can get a copy. |
| 408 | `additional_fields` | Additional fields schema | email | Keep | Free | planned | More boxes in the contact form, with an editor in place of the code line. |
| 409 | `show_captcha` | Show captcha if public | email | Keep | Free | planned | Captcha for guests. |
| 410 | `rep_name`, `rep_email` | Replay to (name); Replay to (email) | email | Keep | Free | planned | Own reply address. |
| 411 | `form_style`, `template_form` | Style; Template for form | email | Merge | Free | planned | **Layout choice** of the contact form: opens below, in a dialog, or always open. |
| 412 | `copy_to_sender` | Send copy to sender | email (default) | Merge | Free | planned | Same setting as above. It is there two times in 6. |

#### Web address (url)

13 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 413 | `limit` | Multiple input limit | Keep | Free | done | Most links per record. |
| 414 | `label` | Allow enter label | Keep | Free | done | A link can have its own text. |
| 415 | `label_change` | Allow change URL title | Merge | Free | done | "A link can have its own text". |
| 416 | `default_labels` | Default labels | Keep | Free | planned | List of texts to choose from. |
| 417 | `link_redirect` | Links type | Keep | Free | planned | Open the link directly, or count the click first. |
| 418 | `show_hits` | Show redirect hits | Keep | Free | planned | Show the number of clicks. |
| 419 | `index_redirect` | Crawler open redirect links? | Merge | Free | done | One switch "nofollow". |
| 420 | `links_sort` | Sort links | Keep | Free | planned | Order of the links. |
| 421 | `open_url` | Open url in | Keep | Free | done | Same or new window. |
| 422 | `snapshot`, `snapshot_width` | Allow snapshot; Snapshot width (px) | **Drop** | Free | - | The pictures came from an outside service. An image field can hold a picture. |
| 423 | `favicon` | Show site icon | **Drop** | Free | - | The icons came from an outside service. |
| 424 | `numeric_list` | Numerate urls list | Merge | Free | planned | **Layout choice**. |

#### Phone number

5 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 425 | `pattern_country`, `pattern_region`, `pattern_tel`, `pattern_ext` | Format Country; Format area code; Format telephone; Format extension number | Merge | Free | planned | One setting "Number format": international, national, or your own pattern. `pattern_region` had no effect in 6. |
| 426 | `extension` | Allow extension | Keep | Free | planned | Box for an extension number. |

#### Password

4 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 427 | `show_edit` | Show saved on edit | Keep | Free | planned | Show the saved value when the record is changed. |
| 428 | `allow_view` | User allow view | Merge | Free | done | "Who can see it". |
| 429 | `secret_word` | Secret word | Merge | Free | planned | The secret key of the site is used. The upgrade stores the values again. |
| 430 | `show_label` | Show password label | Merge | Free | planned | **Texts**. |

#### Image

22 settings.

| No. | Setting | Label in 6 | In | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|---|
| 431 | `select_type` | Select Images Source | image | Keep | Free | done | Upload, a folder with a list of pictures, or Joomla's media manager. |
| 432 | `formats` | Allowed formats | image | Keep | Free | done | Allowed file types. |
| 433 | `directory` | Initial Directory | image | Keep | Free | done | Start folder. |
| 434 | `show_subfolders` | Show from subfolder | image | Keep | Free | done | Also show folders below. |
| 435 | `allow_caption` | Allow to set image caption | image | Keep | Free | done | The picture can have a caption. |
| 436 | `default_img` | Default image | image | Keep | Free | done | Picture when there is none. |
| 437 | `subfolder` | Specific subfolder | image | Keep | Free | done | Own folder below the folder for files. |
| 438 | `lightbox_list`, `lightbox_full` | Allow lightbox to show original | image | Merge | Free | done | One list "Click opens the large picture in": list, record page. |
| 439 | `list_mode`, `thumbs_list_height`, `thumbs_list_width`, `thumbs_list_quality`, `thumbs_list_mode` | Image size; Thumbnail height; Thumbnail width; Thumbnail quality (0 - 100); Resize mode | image | Merge | Free | done | **Image size** for the list. "Original" is one of the choices. |
| 440 | `full_mode`, `thumbs_height`, `thumbs_width`, `thumbs_quality`, `thumbs_mode` | Image size; Resize height; Resize width; Quality (0 - 100); Resize mode | image | Merge | Free | done | **Image size** for the record page. "Original" is one of the choices. |
| 441 | `thumbs_list_class`, `thumbs_class` | Custom CSS Class | image | Merge | Free | planned | CSS class of the field. |
| 442 | `image` | Picture | media | Keep | Free | done | Internal form of the media manager choice. |

#### Gallery

32 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 443 | `lightbox_click_list`, `lightbox_click_full` | Click on thumbnail list view; Click on thumbnail full view | Keep | Free | done | A click in the list opens the gallery or the record. On the record page it opens the gallery. |
| 444 | `original_width`, `original_height` | Original width (px); Original height (px) | Keep | Free | done | Large uploads are made smaller to this size. |
| 445 | `download_all` | Show download all button | Keep | Free | done | Button to download all pictures as a ZIP. The File field has it too. |
| 446 | `full_width`, `full_height`, `full_quality`, `full_mode`, `full_stretch` | Width; Height; Quality (0 - 100); Full picture resize mode; Stretch if smaller | Merge | Free | done | **Image size** for the large picture. |
| 447 | `thumbs_list_width`, `thumbs_list_height`, `thumbs_list_quality`, `thumbs_list_mode`, `thumbs_list_stretch` | Thumbnail width; Thumbnail height; Thumbnail quality (0 - 100); Resize mode; Stretch if smaller | Merge | Free | done | **Image size** for the list. |
| 448 | `thumbs_list_random` | Random thumbnails | Keep | Free | done | The list shows random pictures, or the first ones. |
| 449 | `thumbs_resize_mode` | Resize mode | Merge | Free | done | One setting "Arrangement": rows of different widths, or a grid. |
| 450 | `thumbs_width`, `thumbs_height`, `thumbs_quality`, `thumbs_mode`, `thumbs_stretch` | Custom thumb width; Custom thumb height; Quality (0 - 100); Thumbs mode; Stretch if smaller | Merge | Free | done | **Image size** for the record page. |
| 451 | `max_height`, `image_in_row` | Maximum row height (px); Maximum number of images in row | Keep | Free | done | Largest row height and most pictures in a row. |
| 452 | `column_width` | Images tile pane width (px) | **Drop** | Free | - | The rows fill the page. |
| 453 | `image_padding`, `image_border`, `image_border_color`, `image_border_radius`, `image_shadow`, `thumbs_background_color` | Image padding (px); Image border (px); Image border color; Image border radius (px); Image shadow; Background color | Merge | Free | part | Pictures use the CSS variables of all JoomCCK pages (`--jcck-radius`, `--jcck-border`). Own ones for the gallery are planned. |
| 454 | `show_mode` | Show mode | **Drop** | Free | - | 7 has one gallery viewer. Rokbox is gone. |

#### Audio

22 settings.

| No. | Setting | Label in 6 | In | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|---|
| 455 | `convert` | Allow conversion | audio | Keep | Free | planned | Make an MP3 copy that every browser can play. |
| 456 | `command` | Ffmpeg command path | audio | Merge | Free | planned | One global setting for the FFmpeg program. Only Super Users can change it. |
| 457 | `show_download` | Who can see download links | audio (list), audio (player) | Merge | Free | done | "Who can download". In `player.xml` it had no effect in 6. |
| 458 | `width`, `height` | Player width (px); Player height (px) | audio (list), audio (player) | **Drop** | Free | - | The player fits the page. `height` had no effect in 6. |
| 459 | `hits` | Show downloads number | audio (list), audio (player) | Merge | Free | done | One list "Show the downloads in": list, record page. |
| 460 | `listbar` | Show Listbar | audio (list), audio (player) | Merge | Free | done | **Layout choice**: player with or without the list of titles. |
| 461 | `show_artist`, `show_album`, `show_year`, `show_comment`, `show_genre` | Show artist; Show album; Show year; Show comment; Show genre | audio (list), audio (player) | Merge | Free | done | One list "Show from the file": artist, album, year, comment, genre. In `player.xml` they had no effect in 6. |

#### Video

15 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 462 | `upload` | Who can upload | Keep | Free | done | Who can upload. |
| 463 | `enable_ffmpeg` | Enable FFmpeg Processing | Merge | Free | planned | On when the global FFmpeg setting is filled in. |
| 464 | `command` | Ffmpeg command path | Merge | Free | planned | One global setting for the FFmpeg program. Only Super Users can change it. |
| 465 | `thumbnail_quality`, `thumbnail_width` | Thumbnail Quality; Thumbnail Width (px) | Merge | Free | planned | **Image size** of the preview picture. |
| 466 | `only_one` | Only one video | Merge | Free | done | "Most files" set to 1. |
| 467 | `default_width` | Default maximum width if not detected | **Drop** | Free | - | The player fits the page. |
| 468 | `listbar`, `listbar_position`, `listbar_width` | Show Listbar; Listbar position; Listbar width | **Drop** | Free | - | They had no effect in 6. |
| 469 | `embed`, `link` | Who can embed; Who can link video | Merge | Free | done | One setting "Who can add a link to a video". People paste a link or a code, JoomCCK makes the player. It loads after a click, so the other site sees no visitor before. |
| 470 | `embed_max_count`, `link_max_count` | Max embeded videos; Max link videos | Merge | Free | done | One setting "Most linked videos". |
| 471 | `adapters` | Allowed adapters for linked | Keep | Free | done | Allowed video sites. Hosts of other players can be added. |

#### File uploads and Pay to download: display

11 settings.

| No. | Setting | Label in 6 | In | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|---|
| 472 | `show_hit`, `show_size`, `show_descr` | Show downloads hits; Show file size; Show description | paytodownload, uploads | Merge | Free | done | Two lists "Show in the list" and "Show on the record page": downloads, size, description. |
| 473 | `list_limit` | Limit files number in articles list view | paytodownload, uploads | Keep | Free | done | Most files shown in the list. |
| 474 | `show_in_browser`, `show_target` | Download link mode; Open file in | `show_in_browser`: paytodownload, uploads; `show_target`: uploads | Merge | Free | done | One setting "A click": downloads, opens in the same window, or in a new one. Only files that a browser shows safely can be opened. |

#### Child

4 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 475 | `parent_field`, `parent_type`, `parent_section` | What is parent field; What is parent type; Parent type section | Keep | Paid | planned | Which records can be the parent. |
| 476 | `multi_parent` | Multiple Parents | Merge | Paid | planned | "Most connected records" set to more than 1. |

#### Parent

3 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 477 | `child_field`, `child_section` | What is child field; Children type section | Keep | Paid | planned | Which records are the children. |
| 478 | `show_delete_button` | Show (Detach Parent) button for | Keep | Paid | planned | Who can remove the connection. It had no effect in 6 and will work in 7. |

#### Related records (readmore)

2 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 479 | `strict` | How to connect articles | Keep | Free | planned | The link works in one direction or in both. |
| 480 | `type` | Types plus current one | Keep | Free | planned | Which types can be connected. |

#### List of records (records)

11 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 481 | `list_type` | What to show | Keep | Free | planned | What to show, for example more records of the author, same tags, same value, or near this place. |
| 482 | `section_id` | Section | Keep | Free | planned | From which App. |
| 483 | `type` | Only following types | Keep | Free | planned | Only these types. |
| 484 | `field_from`, `field_in` | Search from field; Search in field | Keep | Free | planned | Fields to compare. |
| 485 | `category_affect` | Narrow by category if possible | Keep | Free | planned | Only records of the same category. |
| 486 | `distance`, `field_distance` | Distance in (km); Field with position data | Keep | Free | planned | Records near this place. |
| 487 | `limit` | Limit | Keep | Free | planned | Number of records. |
| 488 | `r_no_records`, `r_no_login` | No Records found text; No Login | **Drop** | Free | - | They had no effect in 6. The field is hidden when it is empty. |

#### Read more, step by step (dripcontent)

Opens records one after the other. 17 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 489 | `redirect` | Redirect to parent | Keep | Paid | planned | Field with the record to go back to. |
| 490 | `activ_mode` | Next article activation Mode | Keep | Paid | planned | The next record opens after X days, or after an approval. |
| 491 | `who_set_mode` | Who can set activation mode | Keep | Paid | planned | Authors can choose the way per record. |
| 492 | `quiz` | Pass quiz to activate | **Drop** | Paid | - | It needs one quiz product of another company. A plugin can open the next step with the public API. |
| 493 | `manual_who`, `manual_author` | Who can approve next article access; Can article author to approve | Merge | Paid | planned | One access setting "Who can approve". It has the choice "author". |
| 494 | `days` | Activate after (X) days | Keep | Paid | planned | Days until the next record opens. |
| 495 | `dateformat`, `dateformat_cus` | Date Format; Custom date format | Merge | Paid | planned | **Date format**. |
| 496 | `open_text_full`, `open_text_list`, `close_login`, `close_text_list`, `close_msg_noparent`, `close_msg_auto`, `close_msg_manual` | Full view text; List view text; If not logged in; List article text; Parent not yet accessed; Time not yet come; Parent article not yet approved | Merge | Paid | planned | **Texts**. `open_text_full` had no effect in 6. |
| 497 | `close_msg_quiz` | Have to pass quiz | **Drop** | Paid | - | It belongs to `quiz`. |

#### Pay for a voucher (payvoucher)

1 setting.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 498 | `single` | One voucher per user | Keep | Paid | planned | One voucher per user. |

#### Access through a related record (related_access)

7 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 499 | `relation`, `field_parent` | Who is parent?; Connection field | Merge | Paid | planned | The connection is always a child field. Comments made of records are connected this way too. |
| 500 | `field_plans` | Plans field | Merge | Paid | planned | **Plan limits**: the plans come from the parent record. |
| 501 | `error_msg` | No access message | Merge | Paid | planned | **Plan limits**: the message. |
| 502 | `count` | Count usage limits or subscriptions | Merge | Paid | planned | **Plan limits**: a switch "Uses up one of the plan's limit". |
| 503 | `skip_for`, `skip_author` | Skip restriction for; Skip restriction for author | Merge | Paid | planned | **Plan limits**: who is free from them. |

#### Registration (register)

5 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 504 | `field_id_email` | Email field | Keep | Paid | planned | Email field that is used for the account. |
| 505 | `new_usertype` | Create user default group | Keep | Paid | planned | User group of the new account. |
| 506 | `name`, `loginname` | Allow name; Allow login name | Keep | Paid | planned | Which boxes to show. |
| 507 | `loginform` | Show login form | Keep | Paid | planned | Also show the sign-in form. |

#### Signature

36 settings.

| No. | Setting | Label in 6 | In | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|---|
| 508 | `canvas_width`, `canvas_height`, `responsive` | Canvas Width; Canvas Height; Responsive Canvas | signature | Merge | Paid | planned | "Height of the box". The width always fits the form. |
| 509 | `pen_color`, `pen_width`, `background_color`, `show_border`, `border_color` | Pen Color; Pen Width; Background Color; Show Canvas Border; Border Color | signature | Merge | Paid | planned | CSS variables of the signature box. |
| 510 | `mobile_pen_width`, `touch_enabled` | Mobile Pen Width; Touch Support | signature | **Drop** | Paid | - | Fingers and pens always work, and the line fits them. |
| 511 | `show_clear_button`, `show_undo_button` | Show Clear Button; Show Undo Button | signature | **Drop** | Paid | - | Both buttons are always there. |
| 512 | `directory` | Storage Directory | signature | Merge | Paid | planned | The upload folder of the site. |
| 513 | `image_format`, `image_quality` | Image Format; Image Quality | signature | **Drop** | Paid | - | They had no effect in 6. Signatures are PNG files. |
| 514 | `max_display_width`, `max_display_height` | Max Display Width; Max Display Height | signature | Merge | Paid | planned | **Image size**. They had no effect in 6. |
| 515 | `placeholder_text` | Placeholder Text | signature | Merge | Paid | planned | **Texts**. |
| 516 | `show_border`, `container_classes`, `image_classes` | Show Canvas Border; Container CSS Classes; Image CSS Classes | signature (full), signature (list) | **Drop** | Paid | - | They had no effect in 6. Use the CSS class of the field. |
| 517 | `max_display_width`, `max_display_height` | Max Display Width; Max Display Height | signature (full), signature (list) | Merge | Paid | planned | **Image size**. They had no effect in 6. |
| 518 | `alt_text` | Digital Signature | signature (full), signature (list) | Merge | Paid | planned | The label of the field is the alternative text. It had no effect in 6. |
| 519 | `show_timestamp` | Show Timestamp | signature (full), signature (list) | Keep | Paid | planned | Show the date of the signature. It had no effect in 6 and will work in 7. |
| 520 | `link_to_full` | Link to Full Size | signature (full), signature (list) | Merge | Paid | planned | **Image size** and a click for the large picture. It had no effect in 6. |
| 521 | `date_format` | Date Format | signature (full), signature (list) | Merge | Paid | planned | **Date format**. It had no effect in 6. |

#### Status

7 has a list of statuses, as many as you need. 6 had exactly six. 53 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 522 | `default` | Default status | Keep | Free | planned | Status of a new record. |
| 523 | `moderator` | Who is moderator | Merge | Free | planned | "Who can choose this status", per status. |
| 524 | `change_default` | On moderator open article, change default status to | Keep | Free | planned | Status that is set when a moderator opens the record. |
| 525 | `add_comment` | On add comment set status | Keep | Free | planned | Status that is set by a new comment. |
| 526 | `block_comment` | Disable comments on status change to | Keep | Free | planned | Statuses that close the comments. |
| 527 | `rsubscribe`, `runsubscribe` | Subscribe to article on change; Unsubscribe of the article on change | Keep | Free | planned | Statuses that make people follow the record, or stop it. |
| 528 | `sort` | Sort | Keep | Free | planned | Order of the statuses. |
| 529 | `width` | Status list max width (px) | **Drop** | Free | - | The list fits its content. |
| 530 | `list`, `full` | Records list view; Full record view | Merge | Free | planned | One setting "Show": icon, text or both, for the list and for the record page. |
| 531 | `sql_action_on_save`, `sql_action_s1`, `sql_action_s2`, `sql_action_s3`, `sql_action_s4`, `sql_action_s5`, `sql_action_s6` | Execute sql on record save; Enable action | **Drop** | Free | - | Use the event "status changed" in a plugin, or a webhook (paid). |
| 532 | `sql_source_s1`, `sql_source_s2`, `sql_source_s3`, `sql_source_s4`, `sql_source_s5`, `sql_source_s6` | SQL query | **Drop** | Free | - | Same as above. The upgrade check lists the SQL that a site uses. |
| 533 | `notify`, `notified` | Notify on status change to; Who will be notified | Merge | Free | planned | **Notifications**. |
| 534 | `access1`, `access2`, `access3`, `access4`, `access5`, `access6` | Status 1; Status 2; Status 3; Status 4; Status 5; Status 6 | Merge | Free | planned | Column "Who can choose it" in the list of statuses. |
| 535 | `status1`, `status2`, `status3`, `status4`, `status5`, `status6` | Status 1; Status 2; Status 3; Status 4; Status 5; Status 6 | Merge | Free | planned | Column "Label" in the list of statuses. |
| 536 | `icon1`, `icon2`, `icon3`, `icon4`, `icon5`, `icon6` | Icon 1; Icon 2; Icon 3; Icon 4; Icon 5; Icon 6 | Merge | Free | planned | Column "Icon and colour" in the list of statuses. |
| 537 | `sendto`, `custom_email` | Alert send to; Custom email | Merge | Free | planned | **Notifications**: who gets the mail. |
| 538 | `email_subject`, `emailbody1`, `emailbody2`, `emailbody3`, `emailbody4`, `emailbody5`, `emailbody6` | Email subject; Email for Status 1; Email for Status 2; Email for Status 3; Email for Status 4; Email for Status 5; Email for Status 6 | Merge | Free | planned | **Mail templates**, one per status when you need it. |

#### Location (geo)

39 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 539 | `filter_distance`, `filter_address`, `filter_marker` | Who filter by distance; Who filter by address; Who can filter by marker type | Merge | Paid | planned | One list "Filter by": distance, address, marker. Each has its own access. |
| 540 | `filter_radius` | Default distance radius (km) | Keep | Paid | planned | Distance at the start. |
| 541 | `adr_enter` | Who can enter address | Merge | Paid | done | "Who can fill it in". |
| 542 | `country_limit` | Limit country list | Keep | Paid | planned | Only these countries. |
| 543 | `address`, `contacts`, `links` | Address Fields; Contact Fields; Links | Keep | Paid | planned | Which boxes to show, where, and which are required. See the next line. |
| 544 | `show`, `req`, `icon` (in `address`, `contacts`, `links`) | Where to show, Required, Icon | Keep | Paid | planned | Company, person, address lines, city, state, postcode, country; phone, mobile, fax and messengers; website and social links. Old messengers that closed are dropped. The icons come from **Icons**. |
| 545 | `links_labels` | Use URLs as link label | Keep | Paid | planned | Show the address of a link as its text. |
| 546 | `adr_view` | Who can view address | Merge | Paid | done | "Who can see it". |
| 547 | `adr_title` | Show separator titles | Keep | Paid | planned | Where the small titles are shown. |
| 548 | `qr_code_address`, `qr_code_geo`, `qr_width_address`, `qr_width_geo` | Where to show Address QR; Where to show location QR; Address QR code size (px); Location QR code size (px) | Merge | Paid | planned | **QR code** for the address and for the place. |
| 549 | `map_marker` | Who can set map location | Merge | Paid | planned | One access setting "Who can set the place on the map". |
| 550 | `map_require` | Require to set map postion | Keep | Paid | planned | A place on the map is required. |
| 551 | `map_style` | Map Style | Keep | Paid | planned | Style of the map. |
| 552 | `map_width`, `map_dwidth` | Map width | **Drop** | Paid | - | The map fills the page. |
| 553 | `map_height`, `map_dheight` | Map height | Merge | Paid | planned | One setting "Height of the map". |
| 554 | `map_lat`, `map_lng`, `map_zoom` | Default map latitude; Default map longitude; Default map zoom | Merge | Paid | planned | One setting "Start view", chosen on a map. |
| 555 | `map_find_position` | Initialize position | Keep | Paid | planned | Start at the place of the user. 7 asks the browser and the user has to agree. |
| 556 | `map_manual_position` | Who can input position manually | Keep | Paid | planned | Who can type the numbers of the place. |
| 557 | `map_whoicon` | Who can choose map marker | Keep | Paid | planned | Who can choose the marker. |
| 558 | `map_icon_src` | Icons set source folder | Keep | Paid | planned | Folder with the markers. |
| 559 | `template_marker`, `template_window` | Marker list processor; Template to show article in marker info window | Merge | Paid | planned | **Layout choice**: list of markers, and info window. |
| 560 | `map_view`, `map_client` | Who can view map; Show map | Merge | Paid | planned | One access setting and one list "Show the map in": list, record page. |
| 561 | `sv_view`, `sv_client`, `sv_layout` | Who can see Street View; Show Street View; Stretview layout | Merge | Paid | planned | One list "Show Street View in": list, record page. |
| 562 | `map_lat_lng` | Show Lat. and Lng | Keep | Paid | planned | Show the numbers of the place. |
| 563 | `field_id_exclude` | Fields to exclude | Merge | Paid | planned | The info window has its own list of fields. |

#### Search engine texts and social cards

Three fields in 6. One setup per content type in 7, with Schema.org. 23 settings.

| No. | Setting | Label in 6 | In | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|---|
| 564 | `use_title`, `use_description` | Use Title Tag; Use Meta Description | autometadata | Merge | Free | planned | **Social and Schema.org**: an empty pattern means off. |
| 565 | `title_prefix`, `title_suffix`, `title_separator` | Title Prefix; Title Suffix; Title Separator | autometadata | Merge | Free | planned | **Social and Schema.org**: one pattern for the page title. |
| 566 | `desc_length`, `no_split` | Description Length; Don't Split Words | autometadata, opengraph, twittercard | Merge | Free | planned | **Social and Schema.org**: most characters. Words are never cut. |
| 567 | `desc_id`, `pic_id` | Description Field; Picture Field; Image Field | `desc_id`: autometadata, opengraph, twittercard; `pic_id`: opengraph, twittercard | Merge | Free | planned | **Social and Schema.org**: which field gives the text and the picture. |
| 568 | `default_title`, `default_desc`, `default_pic` | Default Title; Default Description; Default Image | `default_title`, `default_desc`: autometadata; `default_pic`: opengraph, twittercard | Merge | Free | planned | **Social and Schema.org**: used when the field is empty. |
| 569 | `og_type` | Type | opengraph | Keep | Free | planned | Kind of content, with the matching Schema.org type. |
| 570 | `card_type` | Card type | twittercard | Merge | Paid | planned | **Social and Schema.org**: small or large picture. |
| 571 | `fb_app_id` | Facebook App ID | opengraph | Keep | Free | planned | Facebook App ID. |

### Categories

#### Category form

Categories of an App. 42 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 572 | `id`, `asset_id`, `lft`, `rgt`, `level`, `section_id` | ID; Permission record; Position in the tree (left); Position in the tree (right); Level in the tree; Section | Keep | Free | done | Internal, not shown. |
| 573 | `path` | Show category path from root | Keep | Free | done | Internal, the path in the address. |
| 574 | `parent_id`, `title`, `alias`, `image`, `description`, `access`, `language` | Parent; Title; Alias; Image; Description; Access; Language | Keep | Free | done | Same as in 6. |
| 575 | `published` | Status | Keep | Free | done | Status, also archived and trashed. |
| 576 | `buttonspacer` | Permissions | **Drop** | Free | - | Only a line in the old form. |
| 577 | `checked_out`, `checked_out_time` | Locked by; Locked since | Merge | Free | planned | A check for changes made at the same time replaces the lock. |
| 578 | `metadesc`, `metakey`, `author`, `robots` | Meta Description; Keywords; Author; Robots | Merge | Free | done | **Meta data** of the category. |
| 579 | `created_user_id`, `created_time`, `modified_user_id`, `modified_time` | Created; Created Date; Modified By; Modified Date | Keep | Free | done | Internal, filled in automatically. |
| 580 | `rules` | Group Permissions | Merge | Free | part | **App permissions** (done), and the categories of a moderator. |
| 581 | `submission` | Allow submit to this category | Keep | Free | done | Records can be added to this category. |
| 582 | `access_level` | Inherit category access level | Keep | Free | done | New records get the access level of the category. |
| 583 | `category_itemid`, `category_item_itemid` | menu ID (Itemid) target; Articles menu ID (Itemid) override | Merge | Free | planned | **Menu item for links**. |
| 584 | `orderby` | Primary Order | Keep | Free | done | Own sort. Empty means the sort of the App. |
| 585 | `records_mode` | Records mode | Keep | Free | done | Also show records of subcategories. |
| 586 | `featured_first` | Featured First | Keep | Free | done | Featured records first. |
| 587 | `posttype` | Post button types | Keep | Free | done | Types that can be added here. |
| 588 | `tmpl_markup`, `tmpl_list`, `tmpl_category`, `tmpl_compare` | Markup layout; Record List; Category Index; Compare | Merge | Free | part | **Layout choice** for this category. Empty means the choice of the App. Works for lists and the category index. |
| 589 | `tmpl_list_default` | Default list template | Merge | Free | planned | The first layout in the list is the default. |
| 590 | `tmpl_filters`, `tmpl_menu` | Filters; Section Menu | **Drop** | Free | - | They had no effect in 6. |

#### Personal category form

Categories a user makes on the own page. 18 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 591 | `id`, `user_id`, `section_id`, `ctime`, `mtime`, `hits`, `rate`, `rate_count` | ID; Created; Section; Created Date; Modified Date; Hits; Rates; Rate count | Keep | Free | planned | Internal, filled in automatically. |
| 592 | `meta_key`, `meta_descr` | Meta keywords; Meta description | Merge | Free | planned | **Meta data** of the category. |
| 593 | `name`, `alias`, `icon`, `description`, `published`, `access` | Title; Alias; Icon; Description; Status; Access | Keep | Free | planned | Same as in 6. |
| 594 | `checked_out`, `checked_out_time` | Locked by; Locked since | Merge | Free | planned | A check for changes made at the same time replaces the lock. |

### Records

#### Record form

Data that every record has. 37 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 595 | `title` | Title | Keep | Free | done | Title. |
| 596 | `published` | Status | Keep | Free | done | Status. |
| 597 | `archive` | Status | Merge | Free | done | "Archived" is a value of the status. |
| 598 | `featured` | Featured | Keep | Free | done | Featured. |
| 599 | `hidden` | Hidden | Keep | Free | planned | Hidden by the author. |
| 600 | `whorepost` | Who can repost? | Keep | Free | planned | Who can repost: nobody, only me, anyone. |
| 601 | `ucatid` | Personal category | Keep | Free | planned | Personal category. |
| 602 | `ctime` | Created, start of publishing | Keep | Free | done | Start of publishing. |
| 603 | `extime` | Finish Publishing | Keep | Free | done | End of publishing. |
| 604 | `ftime` | Stop featured on | Keep | Free | done | "Featured until". |
| 605 | `mtime` | Modified | Keep | Free | done | Internal, filled in automatically. |
| 606 | `hits` | Views | Keep | Free | part | Internal counter. |
| 607 | `votes`, `votes_result` | Number of ratings, Result | Keep | Free | done | Internal, result of the ratings. |
| 608 | `langs` | Language | Keep | Free | done | Language. |
| 609 | `meta_key`, `meta_descr`, `meta_index` | Keywords; Meta Description; Meta index | Merge | Free | done | Meta description, keywords and "Search engines", three questions of the form. |
| 610 | `alias` | Alias | Keep | Free | done | Used in the address. It is made from the title, or written in the form. |
| 611 | `exalert` | Expiry warning sent | Keep | Free | planned | Internal, remembers that the warning about the end date was sent. |
| 612 | `access_key` | Private edit link | Keep | Free | planned | Internal, the private link for guests who change their record. |
| 613 | `categories` | Categories (internal copy) | Keep | Free | done | Internal, now a separate table. |
| 614 | `fieldsdata` | Search text (internal copy) | **Drop** | Free | - | Internal copy of all texts for the search. The new tables do not need it. |
| 615 | `tags` | Tags | Keep | Free | done | Tags. |
| 616 | `access` | Access | Keep | Free | done | Who can open the record. |
| 617 | `captcha` | Captcha | Keep | Free | done | Captcha for guests. |
| 618 | `id`, `type_id`, `section_id` | ID; Type; Section | Keep | Free | done | Internal numbers, not shown. |
| 619 | `multirating` | Multirating | Keep | Free | done | Internal, result per line of a rating with several lines. |
| 620 | `fields` | Field values | Merge | Free | done | Internal. The values are in a separate table with real numbers and dates. |
| 621 | `category` | Category | Keep | Free | done | Category, or several: one list with search in a form, and a filter. |
| 622 | `user_id` | Author | Keep | Free | done | Author. Who publishes and looks after all records can change it. |
| 623 | `asset_id` | Permission record | **Drop** | Free | - | A record uses the permissions of its App. |
| 624 | `ip` | IP address | Keep | Free | planned | Address of the sender. A setting can turn it off. |
| 625 | `checked_out`, `checked_out_time` | Locked by; Locked since | Merge | Free | done | A check for changes made at the same time replaces the lock. |

#### Change many records at once

Records manager, button "Mass change". It can also change fields and categories. 12 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 626 | `published`, `featured`, `access` | Status; Featured; Access | Keep | Free | planned | Same as in 6. |
| 627 | `ctime`, `extime`, `ftime`, `mtime`, `langs`, `user_id` | Created field; Expiration time; Stop featured time; Last Modified; Language; User | Keep | Free | planned | Same as in 6. |
| 628 | `meta_key`, `meta_descr`, `meta_index` | Keywords; Meta Description; Meta index | Keep | Free | planned | Same as in 6. |

#### Tab layout: submission form

Settings of the form layout. In 7 the **Layout builder** shows the form as blocks. 68 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 629 | `form_grouping_type` | Grouping type | Keep | Free | done | Tabs, boxes or parts that open, in the form builder. Vertical tabs are tabs. |
| 630 | `tmpl_category` | Category select | Merge | Free | planned | **Layout choice** of the category box. |
| 631 | `css` | Custom CSS | Keep | Free | planned | Own CSS for the App. |
| 632 | `js` | Custom JS | **Drop** | Free | - | Put scripts in an override or in an App package. |
| 633 | `tab_main`, `tab_main_descr` | Main tab label; Main tab description | Merge | Free | done | The first tab or box has a title and a text like the others. |
| 634 | `form_heading`, `form_heading_text` | Show heading; Form header text | Merge | Free | done | "Heading" of the form: as before, an own text, or none. |
| 635 | `form_captcha` | Show captcha for public | Merge | Free | done | Guests always get the captcha that is set in Joomla. |
| 636 | `form_public_alert` | Not registered user alert | Merge | Free | done | "Text for people who are not signed in" of the form. |
| 637 | `item_icon_title_icon`, `form_title_icon`, `form_tags_icon`, `form_anywhere_icon`, `form_anywhere_who_icon`, `form_category_icon`, `form_extime_icon`, `form_ctime_icon`, `form_hidden_icon`, `item_icon_fields` | Record title icon; Show title icon; Show tags icon; Show where to post icon; Who can repost; Show category icon; Show expire time icon; Show create time icon; Show hidden icon; Fields Icons | Merge | Free | planned | **Icons**: one switch for the form. |
| 638 | `form_show_apply_button`, `form_show_save_button`, `form_show_savenew_button`, `form_show_savecopy_button`, `form_show_close_button` | Show Apply button; Show Save button; Show Save New button; Show Save as Copy button; Show Close button | Merge | Free | done | One list "Buttons" of the form: Save, Save and continue, Save and add another, Save as copy, Preview, Cancel. |
| 639 | `form_button_position` | Buttons Position | Keep | Free | done | "The buttons are": below the form, above it, or both. |
| 640 | `form_show_published`, `form_show_featured`, `form_show_access`, `form_show_archive` | Published Field; Featured; Access Field; Archive Field | Merge | Free | done | Questions of the form, for people with the permission "Change state". Archived is one of the states. |
| 641 | `form_show_ctime`, `form_show_extime`, `form_show_ftime`, `form_show_hidden`, `form_show_langs`, `form_show_votes`, `form_show_hits`, `form_show_ip`, `form_show_votes_result`, `form_show_user_id`, `form_show_meta_descr`, `form_show_meta_key`, `form_show_meta_robots`, `form_show_alias` | Created field; Expiration time; Stop featured time; Hide/Unhide; Language field; Votes num; Hits; IP field; Votes result; Author; Meta description Field; Meta key Field; Robots Field; Alias Field | Merge | Free | part | Questions of the form. The content type has one view level for the dates, one for the language and one for the alias and the texts for search engines. End of featuring and author: "Change state". Hits, votes and the IP address can not be typed. |
| 642 | `form_label_apply_button`, `form_label_save_button`, `form_label_savenew_button`, `form_label_savecopy_button`, `form_label_close_button` | Apply; Save & Close; Save & New; Copy; Cancel | Merge | Free | done | Each button of the list can have an own text. |
| 643 | `form_label_title`, `form_label_anywhere`, `form_label_anywhere_who`, `form_label_ctime`, `form_label_extime`, `form_label_ftime`, `form_label_hidden`, `form_label_langs`, `form_label_votes`, `form_label_hits`, `form_label_ip`, `form_label_votes_result`, `form_label_featured`, `form_label_user_id`, `form_label_archive`, `form_label_access`, `form_label_published`, `form_label_category`, `form_label_tags` | Title; Where to post; Who can repost; Created field; Expiration time; Stop featured time; Hide article; Language field; Votes; Hits; IP field; Votes result; Featured; Author; Archive; Access; Published; Category; Tags | Merge | Free | done | Each question can have another label in a form. |

#### Category box in the form

5 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 644 | `single_catselect_size`, `multiple_catselect_size` | Category single select size; Category multiple select size | **Drop** | Free | - | 7 has one list with search. |
| 645 | `cat_ordering` | Ordering | Keep | Free | planned | Order of the categories. |
| 646 | `first_element` | First element in select | Merge | Free | planned | **Texts**. |
| 647 | `category_label` | Show label | Merge | Free | planned | **Layout builder**: every block can hide its label. |

### Record page

#### Record layout

Settings of the record page layout. 30 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 648 | `item_grouping_type`, `tabs_position`, `tabs_style` | Grouping type; Tabs position; Style | Merge | Free | planned | One setting "Show field groups as": tabs, buttons, open and close, boxes or none. |
| 649 | `title_tag` | Title tag | Keep | Free | planned | HTML tag of the title. |
| 650 | `css` | Custom CSS | Keep | Free | planned | Own CSS for the App. |
| 651 | `show_groupdescr`, `show_groupicon` | Show Fields Group Description; Show Fields Group Icon | Keep | Free | planned | Show the description and the icon of a group. |
| 652 | `item_author_avatar`, `item_author_avatar_width`, `item_author_avatar_height` | Author avatar; Author avatar width (px); Author avatar height (px) | Merge | Free | planned | **Avatar**. |
| 653 | `item_time_format` | Date Format | Merge | Free | planned | **Date format**. |
| 654 | `bookmark_icons`, `follow_icons` | Bookmark icons; Follow button icons | Merge | Free | planned | **Icons**. |
| 655 | `item_type_filter`, `item_author_filter` | Type; Author | Merge | Free | planned | One switch "Link type and author to the filter". |
| 656 | `item_edit_button` | Edit button | Keep | Free | done | Button "Edit" for people who can change the record. |
| 657 | `item_title` | Show title | Merge | Free | planned | **Record info**. |
| 658 | `item_author`, `item_type`, `item_rating`, `item_categories`, `item_user_categories`, `item_hits`, `item_comments_num`, `item_favorite_num`, `item_follow_num`, `item_ctime`, `item_extime`, `item_mtime`, `item_print` | Show author name; Content type name; Rating; Categories; User categories; Hits number; Comments number; Bookmarks number; Follower number; Created field; Expiration time; Last Modified; Show print icon | Merge | Free | planned | **Record info**: one list with author, type, rating, categories, personal categories, views, comments, bookmarks, followers, created, expires, changed, print. |

### Lists of records

#### Settings of the list layouts

Names in brackets are the layouts that have the setting. "Table" is `default`, "Compare" is `vertical`. 147 settings.

| No. | Setting | Label in 6 | In | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|---|
| 659 | `item_link` | Title as link | blog, table, simple_list, title_only, compare | Keep | Free | planned | The title links to the record. |
| 660 | `item_author_avatar`, `item_author_avatar_width`, `item_author_avatar_height` | Author avatar; Author avatar width (px); Author avatar height (px) | blog, table, simple_list, compare | Merge | Free | planned | **Avatar**. |
| 661 | `item_time_format` | Date Format | blog, table, simple_list, compare | Merge | Free | planned | **Date format**. |
| 662 | `bookmark_icons`, `follow_icons` | Bookmark icons; Follow button icons | blog, table, simple_list, compare | Merge | Free | planned | **Icons**. |
| 663 | `item_type_filter`, `item_author_filter`, `item_type_filter_icon`, `item_author_filter_icon` | Type; Author; Type filter icon; Author filter icon | `item_type_filter`, `item_author_filter`: blog, table, simple_list, compare; `item_type_filter_icon`, `item_author_filter_icon`: table, simple_list, compare | Merge | Free | planned | One switch "Link type and author to the filter". |
| 664 | `show_title_index` | Show title index | blog, table, simple_list, compare | Keep | Free | planned | Box "On this page" with links to the records. |
| 665 | `item_pagination` | Pagination; Hide Limit Box | blog, calendar, table, map, simple_list, title_only, compare | Keep | Free | planned | Show page numbers. |
| 666 | `item_limit_default` | Default records per page | calendar, table, map, simple_list, title_only, compare | Merge | Free | done | "Records per page" of the App. |
| 667 | `item_limit_box` | Hide Limit Box; Pagination Limit Box | calendar, table, map, simple_list, title_only, compare | Keep | Free | planned | Visitors can choose the number of records. |
| 668 | `title_tag` | Title tag | table, title_only, compare | Keep | Free | planned | HTML tag of the title. |
| 669 | `item_readon` | Read more label | blog, table, simple_list, compare | Keep | Free | planned | Show a "read more" link. |
| 670 | `item_readon_label` | Read more label | table, simple_list, compare | Merge | Free | planned | **Texts**. It had no effect in 6. |
| 671 | `item_edit_button` | Edit button | blog, table, simple_list, compare | Keep | Free | planned | Button "Edit" for people who can change the record. |
| 672 | `item_title` | Show title | blog, table, simple_list, compare | Merge | Free | planned | **Record info**. |
| 673 | `item_rating`, `item_type`, `item_author`, `item_categories`, `item_user_categories`, `item_hits`, `item_comments_num`, `item_vote_num`, `item_favorite_num`, `item_follow_num`, `item_ctime`, `item_extime`, `item_mtime`, `item_print` | Rating; Content type name; Show author name; Categories; User categories; Hits number; Comments number; Votes num; Bookmarks number; Follower number; Created field; Expiration time; Last Modified; Show print icon | blog, table, simple_list, compare | Merge | Free | planned | **Record info**: one list with author, type, rating, number of ratings, categories, personal categories, views, comments, bookmarks, followers, created, expires, changed, print. |
| 674 | `tmpl_list` | Show list of records under the calendar; Show list of records under the map | calendar, map | Keep | Paid | planned | List below the calendar or map, with its own layout. |
| 675 | `list_title` | List title | calendar | Merge | Paid | planned | **Texts**. |
| 676 | `field_id_exclude` | Fields to exclude | blog, table, simple_list, compare | Merge | Free | planned | "Show in the list" of the field, and the **Layout builder** for one layout. |

#### List layout "Blog"

6 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 677 | `leading`, `blog_intro`, `blog_links` | Blog Num Leading; Blog Num Intro; Blog Num Links | Keep | Free | planned | Number of large records, of normal records and of links. |
| 678 | `blog_cols` | Blog Columns | Merge | Free | part | "Columns" of the list. Works in the cards layout today. |
| 679 | `fields_list_layout` | Fields List Layout | Merge | Free | planned | **Layout choice**: label above or beside the value. |
| 680 | `field_image` | Field Image | Keep | Free | planned | Field with the picture of the record. |

#### List layout "Calendar"

9 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 681 | `field_id_cal` | Field with datetime | Keep | Paid | planned | Date field for the calendar. |
| 682 | `view` | Default view | Keep | Paid | planned | View at the start: year, month, week or day. |
| 683 | `cal_start` | Start date (now or yyyy-mm-dd) | Keep | Paid | planned | Date at the start. |
| 684 | `cal_nav` | Enable navigation | **Drop** | Paid | - | The buttons to move on are always there. |
| 685 | `cal_view_year`, `cal_view_month`, `cal_view_week`, `cal_view_day` | Enable year view; Enable month view; Enable week view; Enable day view | Merge | Paid | planned | One list "Views": year, month, week, day. |
| 686 | `cal_weekday` | Enable first day of week switcher | Merge | Paid | planned | The language of the site sets the first day of the week. A setting can change it. |

#### List layout "Gallery"

12 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 687 | `field_id_gallery` | Gallery field | Keep | Paid | planned | Gallery field to show. |
| 688 | `pictures` | Number of pictures from each gallery | Keep | Paid | planned | Pictures per record. |
| 689 | `width`, `height`, `quality`, `mode`, `stretch` | Width; Height; Quality; Mode; Stretch if smaller | Merge | Paid | planned | **Image size**. |
| 690 | `frames` | Number of pictures per page | Merge | Paid | planned | "Records per page" of the App. |
| 691 | `margin` | Margin | Merge | Paid | planned | CSS variable of the gallery. |
| 692 | `move`, `listmode` | Move steps; Mode | **Drop** | Paid | - | They belong to a script that is gone. The gallery is a grid or a slider. |
| 693 | `captions` | Show captions | Keep | Paid | planned | Show the title below a picture. |

#### List layout "Map"

29 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 694 | `field_id_geo` | Field with position source | Keep | Paid | planned | Location field for the map. |
| 695 | `map_load` | Show marker loading | **Drop** | Paid | - | A small sign is always shown while the markers load. |
| 696 | `map_style` | Map Style | Keep | Paid | planned | Style of the map. |
| 697 | `map_width` | Map Width | **Drop** | Paid | - | The map fills the page. |
| 698 | `map_height` | Map Height | Keep | Paid | planned | Height of the map. |
| 699 | `map_init`, `map_init_zoom`, `map_init_lat`, `map_init_lng` | Initial position of the map; Manual initial Zoom; Manual initial Latitude; Manual initial Longitude | Merge | Paid | planned | One setting "Start view": fit all markers, or a place chosen on a map. |
| 700 | `map_claster`, `map_claster_size` | Enable clusterer; Cluster size | Keep | Paid | planned | Put near markers together. |
| 701 | `map_fitbonds` | Show fit bounds button | Keep | Paid | planned | Button that shows all markers. |
| 702 | `map_heat` | Enable heatmap | Keep | Paid | planned | Show a heat map. |
| 703 | `map_anim` | Marker animation | **Drop** | Paid | - | It only made the markers jump. |
| 704 | `map_weather`, `map_pano` | Enable weather layers; Enable Panaramio layers | **Drop** | Paid | - | They had no effect in 6. Google closed both services. |
| 705 | `map_traff`, `map_bike`, `map_trans` | Enable traffic layers; Enable bicycle layers; Enable transit layers | Merge | Paid | planned | One list "Extra map layers": traffic, bicycle, transit. |
| 706 | `map_view` | Initial View | Keep | Paid | planned | Kind of map at the start. |
| 707 | `map_pan`, `map_overview` | Panarama Control; Overview Control | **Drop** | Paid | - | Google removed both controls. |
| 708 | `map_zoom`, `map_type`, `map_scale`, `map_rotate`, `map_street` | Zoom Control; Type Control; Scale Control; Rotate Control; Street view Control | Merge | Paid | planned | One list "Buttons on the map". |
| 709 | `map_drag`, `map_scroll` | Map Dragable; Zoom on scroll | Merge | Paid | planned | One setting "Move and zoom". On a phone two fingers are needed, so the page can still scroll. |

#### Compare page (list layout "vertical")

Records side by side. 19 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 710 | `lbl_title`, `lbl_category` | Title label; Category label | Merge | Free | planned | **Texts**. |
| 711 | `lbl_width` | Label column width (%) | Merge | Free | planned | CSS variable. |
| 712 | `item_icon_title_icon`, `item_icon_title`, `item_icon_type`, `item_icon_rating`, `item_icon_author`, `item_icon_categories`, `item_icon_user_categories`, `item_icon_hits`, `item_icon_comments_num`, `item_icon_vote_num`, `item_icon_follow_num`, `item_icon_favorite_num`, `item_icon_ctime`, `item_icon_extime`, `item_icon_mtime`, `item_icon_fields` | Record title icon; Record title; Content type name; Rating; Author name; Categories; User categories; Hits number; Comments number; Votes num; Followers number; Favorite number; Created date; Expire date; Modified date; Fields Icons | Merge | Free | planned | **Icons**: one switch for the page. |

#### Category index

The page with the categories of an App. 35 settings.

| No. | Setting | Label in 6 | In | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|---|
| 713 | `show_title` | Show title | default, joomcck | Keep | Free | done | Show a title. |
| 714 | `title_label` | Title | default, joomcck | Merge | Free | planned | **Texts**. |
| 715 | `tag` | Category name HTML tag; HTML tag | default, joomcck | Keep | Free | done | HTML tag of the category names. |
| 716 | `well` | Style with card | default | Merge | Free | done | **Layout choice**: with or without boxes. |
| 717 | `cat_descr` | Description | default, joomcck | Keep | Free | done | Show the description: no, before or after "read more", or all. |
| 718 | `cat_img` | Image | default, joomcck | Keep | Free | done | Show the picture. |
| 719 | `cat_img_width`, `cat_img_height` | Image maximum width (px); Image maximum height (px) | `cat_img_width`: default, joomcck; `cat_img_height`: default | Merge | Free | planned | **Image size**. |
| 720 | `cat_ordering` | Ordering | default, joomcck | Keep | Free | done | Order of the categories. |
| 721 | `cat_nums` | Records nums | default, joomcck | Keep | Free | done | Number of records, only of the category or with subcategories. |
| 722 | `subcat_nums` | Subcategory Records Nums | default, joomcck | Merge | Free | done | "Number of records", one setting for all levels. |
| 723 | `cat_cols` | Category Columns | default, joomcck | Keep | Free | done | Columns. |
| 724 | `cat_unfold` | Unfold all | default, joomcck | Keep | Free | planned | All categories are open at the start. |
| 725 | `cat_empty` | Empty Categories | default, joomcck | Keep | Free | done | Show empty categories. |
| 726 | `subcat_empty` | Show Empty | default, joomcck | Merge | Free | done | "Show empty categories", one setting for all levels. |
| 727 | `cat_type` | Display mode | default, joomcck | Keep | Free | done | Categories below the current one, or all. |
| 728 | `subcat_level` | Depth Level | default, joomcck | Keep | Free | done | Number of levels. |
| 729 | `subcat_limit` | Subcategories Limit | default, joomcck | Keep | Free | done | Most subcategories per category. |
| 730 | `highlight` | Highlight selected category | joomcck | Merge | Free | done | CSS class of the current category. |

### App page (markup template in 6)

#### App page: text and letters

Everything around the list. 7 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 731 | `description_mode` | Category/section description mode | Keep | Free | part | Show the description of the App or category: no, before or after "read more", or all. |
| 732 | `css` | Custom CSS | Keep | Free | planned | Own CSS for the App. |
| 733 | `display_no_records_warning` | Display No Records Warning | Merge | Free | planned | **Texts**: empty means no message. |
| 734 | `alpha` | Enable alpha index | Keep | Free | planned | Row of letters above the list. |
| 735 | `alpha_text` | Alpha text | Keep | Free | planned | The letters. Empty means the letters of the language. |
| 736 | `smart` | Link only used letters | Keep | Free | planned | Only link letters that have records. |
| 737 | `alpha_num` | Show Numbers | Keep | Free | planned | Also show numbers. |

#### App page: filters

In 7 one **Filter list** holds the text search, type, category, author, tags and each field, in the order you want. 24 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 738 | `filters` | Show filters | Merge | Free | done | **Filter list**: a set that is switched off shows no filters. |
| 739 | `filters_home` | Show filters on section homepage | Keep | Free | done | "On these pages" of the filter list. |
| 740 | `worns` | Filter indicator | Keep | Free | done | What is chosen stands above the list, with a link to remove each. |
| 741 | `filter_descr` | Show description | Keep | Free | done | A help text of a filter is shown when you write one. |
| 742 | `filter_type_type`, `filter_users_type`, `filter_category_type`, `filter_tags_type` | Content type style; Authors style; Categories style; Tags style | Merge | Free | part | **Filter list**: how each filter looks. |
| 743 | `filter_type_icon`, `filter_user_icon`, `filter_tag_icon`, `filter_category_icon`, `filter_fields_icon` | Content types; Authors; Tags; Categories; Fields | Merge | Free | planned | **Icons**. `filter_fields_icon` had no effect in 6. |
| 744 | `type_label`, `tag_label`, `user_label`, `category_label` | Content types; Tags; Author; Categories | Merge | Free | part | **Filter list**: label of the filter. |
| 745 | `show_search` | Who can see text search | Merge | Free | done | **Filter list**: the search box is one of its parts. |
| 746 | `show_more` | Who can see additional filters | Merge | Free | done | **Filter list**: a part that people open. |
| 747 | `filter_type`, `filter_cat`, `filter_user`, `filter_tags`, `filter_fields` | Content types; Categories; Authors; Tags; Fields | Merge | Free | part | **Filter list**: which filters, and who gets this list. |

#### App page: title

21 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 748 | `title_show`, `title_static` | Show title; Custom static title | Merge | Free | planned | One setting "Title": App and category, menu item, own text, or none. |
| 749 | `title_section_name`, `title_category_name` | Section name in title; Category name in title | Keep | Free | planned | Show the name of the App and of the category. |
| 750 | `TITLE_0_CREATED`, `TITLE_0_RATED`, `TITLE_0_FAVORITED`, `TITLE_0_VISITED`, `TITLE_0_COMMENTED`, `TITLE_0_FOLLOW` | Created, Rated, Bookmarked, Viewed, Commented, Followed | Merge | Free | planned | **Texts**: titles of the lists of another user. |
| 751 | `TITLE_1_CREATED`, `TITLE_1_RATED`, `TITLE_1_FAVORITED`, `TITLE_1_COMMENTED`, `TITLE_1_HIDDEN`, `TITLE_1_VISITED`, `TITLE_1_UNPUBLISHED`, `TITLE_1_EXPIRED`, `TITLE_1_FEATURED`, `TITLE_1_EVENTS`, `TITLE_1_FOLLOW` | Created, Rated, Bookmarked, Commented, Hidden, Viewed, Unpublished, Expired, Featured, With new events, Followed | Merge | Free | planned | **Texts**: titles of my own lists. |

#### App page: user page

11 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 752 | `user_categories` | Show user categories | Keep | Free | planned | Show the personal categories. |
| 753 | `user_categories_icons`, `cat_icon_width`, `cat_icon_height` | Category icons; Category icon width; Category icon height | Merge | Free | planned | **Image size** of the category pictures, or none. |
| 754 | `user_cat_cols` | User categories columns | Keep | Free | planned | Columns. |
| 755 | `user_avatar`, `user_avatar_w`, `user_avatar_h` | Author avatar; Author avatar width (px); Author avatar height (px) | Merge | Free | planned | **Avatar**. |
| 756 | `user_message` | Show welcome message | Keep | Free | planned | Show the message of the user. |
| 757 | `user_info` | Show name and stats | Keep | Free | planned | Show the name and the numbers. |
| 758 | `user_menu` | Show user menu | Keep | Free | planned | Show the menu of the user page. |

#### App page: menu

In 7 one **App menu** list holds the items, in the order you want. 102 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 759 | `menu` | Show menu | Merge | Free | planned | **App menu**: who can see it. |
| 760 | `menu_home` | Show menu on section homepage | Keep | Free | planned | Show the menu on the start page of the App. |
| 761 | `menu_templates_icon`, `menu_all_records_icon`, `menu_home_icon`, `menu_up_icon`, `menu_newrecord_icon`, `menu_ordering_icon`, `menu_user_icon`, `menu_user_subscribe_icon`, `menu_user_my_icon`, `menu_user_follow_icon`, `menu_user_events_icon`, `menu_user_favorite_icon`, `menu_user_expire_icon`, `menu_user_feature_icon`, `menu_user_hidden_icon`, `menu_user_unpublished_icon`, `menu_user_rated_icon`, `menu_user_commented_icon`, `menu_user_visited_icon`, `menu_user_moder_icon`, `menu_user_cat_manage_icon`, `menu_user_cat_add_icon`, `menu_order_ctime_icon`, `menu_order_mtime_icon`, `menu_order_extime_icon`, `menu_order_title_icon`, `menu_order_hits_icon`, `menu_order_username_icon`, `menu_order_votes_result_icon`, `menu_order_comments_icon`, `menu_order_favorite_num_icon`, `menu_order_fields_icon` | Template switcher; All records icon; Home; Category Up; New records; Records ordering; User menu; options; Created; Watched; With new events; Bookmarked; Expired; Featured; Hidden; Unpublished; Rated; Commented; Visited; Moderators; Category manager; Add category; Modified; Expire; Title; Hits; Author name; Comments number; Bookmarks number; Fields enabled for ordering | Merge | Free | planned | **Icons**: one switch for the menu. |
| 762 | `menu_user`, `menu_templates`, `menu_newrecord`, `menu_ordering` | User menu; Template switcher; New records; Records ordering | Merge | Free | planned | **App menu**: one line per item, with who can see it. |
| 763 | `menu_newrecord_home` | New record on section home | Merge | Free | planned | **App menu**: "Add" is also shown on the start page. |
| 764 | `menu_all`, `menu_home_button`, `menu_up` | All records; Show Home link inside section categories; Category Up | Merge | Free | planned | **App menu**: one line per item. |
| 765 | `menu_user_numbers` | User menu show numbers | Keep | Free | planned | Show numbers in the user menu. |
| 766 | `menu_templates_sort` | Sort templates | **Drop** | Free | - | The layouts are shown in the order of the list. |
| 767 | `menu_order_ctime_label`, `menu_order_mtime_label`, `menu_order_extime_label`, `menu_order_title_label`, `menu_order_hits_label`, `menu_order_username_label`, `menu_order_votes_result_label`, `menu_order_comments_label`, `menu_order_favorite_num_label` | Created; Modified; Expire; Title; Hits; Author name; Rating; Comments number; Bookmarks number | Merge | Free | planned | **Texts**. |
| 768 | `menu_order_ctime`, `menu_order_mtime`, `menu_order_extime`, `menu_order_title`, `menu_order_hits`, `menu_order_username`, `menu_order_votes_result`, `menu_order_comments`, `menu_order_favorite_num`, `menu_order_fields` | Created; Modified; Expire; Title; Hits; Author name; Rating; Comments number; Bookmarks number; Fields enabled for ordering | Merge | Free | planned | **Sort choices**: one list with created, changed, expires, title, views, author, rating, comments, bookmarks and the sortable fields. |
| 769 | `menu_user_subscribe_label`, `menu_user_my_label`, `menu_user_other_label`, `menu_user_follow_label`, `menu_user_events_label`, `menu_user_favorite_label`, `menu_user_expire_label`, `menu_user_feature_label`, `menu_user_hidden_label`, `menu_user_unpublished_label`, `menu_user_rated_label`, `menu_user_commented_label`, `menu_user_visited_label`, `menu_user_moder_label`, `menu_user_cat_manage_label`, `menu_user_cat_add_label`, `menu_user_register`, `menu_user_single` | Subscription options; Created by me; Created by other; Watched; With new events; Bookmarked; Expired; Featured; Hidden; Unpublished; Rated; Commented; Visited; Moderators; Category manager; Add category; Require registration; Single submission | Merge | Free | planned | **Texts**. |
| 770 | `menu_all_records`, `menu_home_label`, `menu_up_label`, `menu_templates_label`, `menu_newrecord_label`, `menu_ordering_label`, `menu_user_label` | All records; Home; Category Up; Template switcher; New records; Records ordering; User menu | Merge | Free | planned | **Texts**. |
| 771 | `menu_user_my`, `menu_user_favorite`, `menu_user_expire`, `menu_user_feature`, `menu_user_hidden`, `menu_user_unpublished`, `menu_user_rated`, `menu_user_commented`, `menu_user_visited`, `menu_user_moder`, `menu_user_followed`, `menu_user_evented`, `menu_user_cat_manage`, `menu_user_cat_add` | Created; Bookmarked; Expired; Featured; Hidden; Unpublished; Rated; Commented; Visited; Moderators; Watched; With new events; Category manager; Add category | Merge | Free | planned | **App menu**: one line per item of the user menu. |

### Comments

#### Comment form

What a visitor sees. 15 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 772 | `id`, `record_id`, `parent_id`, `user_id`, `langs` | Comment ID; Record; Answer to; User; Language | Keep | Free | done | Internal, not shown. |
| 773 | `ip` | IP address | Keep | Free | done | Kept as a code nobody can read. It tells apart guests who write or vote many times. |
| 774 | `published`, `access`, `comment`, `private`, `subscribe`, `name`, `email`, `captcha`, `attachment` | State; Who can read this comment; Comment text; Private; Follow; Name; Email; Captcha; Attachment | Keep | Free | done | Same as in 6. "Tell me about new comments" follows the record. |

#### Comment form in the admin

8 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 775 | `id`, `langs` | Comment ID; Language | Keep | Free | done | Internal, not shown. |
| 776 | `published`, `access`, `comment`, `name`, `email`, `record_id` | Status; Access; Comment text; Name; Email; Record ID | Keep | Free | done | The page of all comments publishes and deletes them. The text is changed on the page of the record. |

#### Comment list

20 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 777 | `comments_indent` | Default multiple level indent | Merge | Free | done | CSS variable `--jcck-comment-step`. |
| 778 | `comments_sort` | Primary Order | Keep | Free | done | Oldest or newest first. |
| 779 | `comments_author_avatar`, `comments_author_avatar_width`, `comments_author_avatar_height` | Author avatar; Author avatar width (px); Author avatar height (px) | Merge | Free | done | "Avatar" in the list "What is shown". Its size is CSS. |
| 780 | `comments_editor` | Editor | Keep | Free | done | A switch: the editor of the website, or plain text. |
| 781 | `comments_time_format` | Date Format | Merge | Free | planned | **Date format**. |
| 782 | `comments_nested` | Nesting max level | Keep | Free | done | Most levels of answers. 0 means none. |
| 783 | `comments_subscribe` | Allow Subscription | Keep | Free | planned | People can choose to get news about the record. |
| 784 | `textarea_height` | Textarea height of editor | Keep | Free | done | Height of the text box. |
| 785 | `comments_title`, `comments_title_lbl` | Show Title; Title | Merge | Free | done | A text, and "Title" in the list "What is shown". |
| 786 | `comments_username`, `comments_date` | Show user name; Show created date | Merge | Free | done | One list "What is shown": title, name, date, avatar. |
| 787 | `comments_rss_button` | Show RSS button | Merge | Free | done | "Offer the comments as a feed" in the comment settings. |
| 788 | `comemnts_fold` | Fold Comments | Keep | Free | done | Answers are closed at the start. It had no effect in 6, so the upgrade leaves it off. |
| 789 | `comemnts_limit_box` | Pagination Limit Box | Keep | Free | done | Visitors can choose the number of comments. |
| 790 | `comments_pagination` | Default Pagination Limit | Keep | Free | done | Comments per page. Answers are not counted. |
| 791 | `comments_add_title_lbl`, `comments_button_title_lbl` | Form 'Add New' Title; Button Title | Merge | Free | planned | **Texts**. |

#### Comment system "Core"

The comments of JoomCCK. `comments_approve` is there two times in 6. 31 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 792 | `comment_captcha` | Captcha for public users | Merge | Free | done | Guests always get the captcha that is set in Joomla. |
| 793 | `comments_approve`, `comments_approve_public` | Approval for all, Approval for guests | Merge | Free | done | One setting "What waits for approval": nothing, those of guests, all. |
| 794 | `comments_nocomment` | Show Be first to post message | Merge | Free | planned | **Texts**. It had no effect in 6. |
| 795 | `comments_rss` | Feed of the comments (6 shows a wrong label) | Keep | Free | done | Feed of the comments. |
| 796 | `comments_access_post` | Who can post comments | Keep | Free | done | Who can write. |
| 797 | `comments_access_view` | Who can view comments | Keep | Free | done | Who can read. |
| 798 | `comments_access_access` | Who can set comments access | Keep | Free | done | Who can choose who reads the comment. |
| 799 | `comments_access_moderate` | Who can moderate comments | Merge | Free | done | **App permissions**: "Moderate comments and ratings". |
| 800 | `comments_lang_mode` | Language mode | Keep | Free | done | Comments of all languages, or only of the current one. |
| 801 | `comments_approve_author`, `comments_author_block` | Article author can moderate; Article author can disable | Keep | Free | done | What the author of the record can do: moderate, close the comments. |
| 802 | `comments_comment_author_edit`, `comments_comment_author_delete` | Comment author can edit; Comment author can delete | Keep | Free | done | People can change or delete their own comments. |
| 803 | `comments_private` | Who can post private comments | Keep | Free | done | Who can write private comments. |
| 804 | `comments_hide_access`, `comments_hide_access_author` | Who can view private comments; Article author can view private comments | Merge | Free | done | Who can read private comments, and a switch for the author of the record. |
| 805 | `comments_rate_rate`, `comments_rate_view` | Who can rate comments; Who can view rating | Keep | Free | done | Who can rate comments and see the result. |
| 806 | `comments_rate_delete` | Auto unpublish | Keep | Free | done | Unpublish a comment with a bad rating. |
| 807 | `comment_attach` | Who can attach | Keep | Free | done | Who can add files. |
| 808 | `comments_attachment_overwrite` | Overwrite if exists | **Drop** | Free | - | It had no effect in 6. Files never replace each other. |
| 809 | `comments_attachment_hit`, `comments_attachment_size` | Show downloads num; Show size | Merge | Free | done | One list "Show with the files": downloads, size. |
| 810 | `comments_allowed_formats`, `comments_attachment_max`, `comments_max_count` | Allowed formats; File max size (Byte); Maximum files to attach | Keep | Free | done | Allowed types, largest file and most files. |
| 811 | `type_comment_subscription`, `type_comment_subscription_count`, `type_comment_msg` | Plans, Uses up the limit, Message | Merge | Free | planned | **Plan limits**. `type_comment_msg` had no effect in 6. |

#### Comment system "Records as comments"

Comments, reviews or answers that are records with own fields. 25 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 812 | `section_id`, `type_id` | Select section; Content type | Keep | Free | planned | App and type of the comments. |
| 813 | `catid` | Force Category | Keep | Free | planned | Only these categories. |
| 814 | `layout` | Layout | Merge | Free | planned | **Layout choice**. |
| 815 | `access` | Who can see comments block | Keep | Free | planned | Who can see the block. |
| 816 | `descr` | Description | Keep | Free | planned | Text above the block. |
| 817 | `title`, `title2`, `button2`, `button`, `author_add_msg`, `comdisabled` | Title; All Title; Button All; New comment button label; Allow author message; Comments disabled | Merge | Free | planned | **Texts**. |
| 818 | `button_access` | Who can see New comment button | Keep | Free | planned | Who can see the "New" button. |
| 819 | `new_position` | New comment button position | Keep | Free | planned | Button at the top, at the bottom or both. |
| 820 | `new_class` | New comment button class | Merge | Free | planned | CSS class `jcck-button`. |
| 821 | `author_add` | Allow author of article to add comments | Keep | Free | planned | The author can write on the own record. |
| 822 | `author_see` | Allow author of article to see special comments by others | **Drop** | Free | - | It had no effect in 6. Authors can read private comments with the setting of the core comments. |
| 823 | `orderby`, `limit` | Primary Order; Limit | Keep | Free | planned | Sort and number of comments. |
| 824 | `tmpl_list` | Template overwrite | Merge | Free | planned | **Layout choice**. |
| 825 | `rating` | Calculate average rating | Keep | Free | planned | The record gets the average rating of its reviews. |
| 826 | `tmpl_rating` | Rating template | Merge | Free | planned | **Layout choice**. |
| 827 | `user_limit` | Limit per user per article | Keep | Free | planned | Most comments per user and record. |
| 828 | `limit_msg` | Limit message | Merge | Free | planned | **Texts**. |
| 829 | `limit_redirect` | Redirect to edit if only 1 allowed | Keep | Free | planned | Open the first review when only one is allowed. |

#### Comment system "Custom JavaScript"

2 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 830 | `comment_custom_js_comm`, `comment_custom_js_numm` | Custom JavaScript comments; Custom JavaScript comments number | Merge | Free | done | A layout in the template of the website: `comments/outside.php`. It is made for code of an outside service. |

#### Comment system "Disqus"

2 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 831 | `shortname` | DISQUS short name | Keep | Paid | planned | Short name of the Disqus site. |
| 832 | `ident` | Identificator prefix | Keep | Paid | planned | Needed to find the old comments. |

#### Comment system "VK"

See `integrations.md` in this folder. 3 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 833 | `appid`, `limit` | App ID; Number of comments | **Drop** | Paid | - | The company behind VK is on the sanctions list of the EU. Use the comments of JoomCCK. |
| 834 | `width` | Width (px) | **Drop** | Paid | - | Same as above. |

### Moderators

#### Moderator form

A moderator looks after one App, or some of its categories. 32 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 835 | `id` | ID | Keep | Free | planned | Internal number, not shown. |
| 836 | `user_id`, `section_id` | User; Section | Keep | Free | planned | The person and the App. |
| 837 | `ctime` | Created Date | Keep | Free | planned | Internal, filled in automatically. |
| 838 | `allow_moderators` | Allow create moderators | Keep | Free | planned | Can add other moderators. |
| 839 | `allow_sales`, `allow_sales_add`, `allow_sales_status` | View sales; Add new sale; Change sale status | Keep | Free | planned | What the moderator can do with sales. |
| 840 | `allow_restore`, `allow_audit_log`, `allow_compare`, `allow_rollback` | Restore deleted articles; Access audit trail log; Compare versions; Rollback version | Keep | Free | planned | What the moderator can do with old versions and the audit log. |
| 841 | `allow_addtags` | Manage tags | Keep | Free | done | Manage tags. It had no effect in 6 and will work in 7. |
| 842 | `allow_edit`, `allow_delete`, `allow_archive`, `allow_featured`, `allow_extend`, `allow_disable_comments`, `allow_publish`, `allow_hide`, `allow_restricted`, `allow_new_record` | Edit articles; Delete articles; Archive articles; Make articles featured; Extend articles; Disable comments; Publish articles; Hide articles; Access restricted articles; Add new articles | Keep | Free | planned | What the moderator can do with records: change, delete, archive, feature, prolong, close comments, publish, hide, open restricted records, add new records. |
| 843 | `allow`, `category_limit_mode`, `category` | Allow or not, Restrict for, Categories | Merge | Free | planned | One setting: all categories, only these, or all but these, with or without subcategories. |
| 844 | `icon` | Icon | Keep | Free | planned | Small badge beside the name. |
| 845 | `user` | User | **Drop** | Free | - | Internal copy of the name. |
| 846 | `description`, `published` | Description; Status | Keep | Free | planned | Same as in 6. |
| 847 | `checked_out`, `checked_out_time` | Locked by; Locked since | Merge | Free | planned | A check for changes made at the same time replaces the lock. |

### My notifications

#### Notification settings of a user

3 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 848 | `subscribe` | Subscribe this section | Keep | Free | done | The button "Follow" on the page of the App, and the part "What I follow" of "My messages". |
| 849 | `schedule` | Email alerts schedule | Keep | Free | done | How often mails come: at once, daily, weekly, monthly, every three months or never. |
| 850 | `language` | Alerts default language | Keep | Free | done | Language of the mails. Without a choice it is the one of the account. |

### Sales and payment

#### Sale form

A sale added or changed by hand. 7 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 851 | `id`, `user_id`, `record_id`, `amount`, `gateway_id`, `comment`, `status` | Sale ID; User name, email or ID; Product; Amount; Your Order ID; Comment; Status | Keep | Free | planned | Same as in 6. |

#### PayPal

`allow_email` is there two times in 6. 20 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 852 | `button_tmpl` | Button template | Merge | Free | planned | **Layout choice**. |
| 853 | `sandbox` | Use sandbox | Keep | Free | planned | Test mode. |
| 854 | `ipn`, `authcode` | IPN is enabled; PDT identity token | Merge | Free | planned | One way to confirm a payment, with the current PayPal interface. The settings change to its keys. |
| 855 | `shipping` | Shipping address | Keep | Free | planned | Ask for a postal address. |
| 856 | `allow_count`, `default_count` | Buyers can change quantity; Default quantity | Keep | Free | planned | Buyers can choose the quantity, and the first value. |
| 857 | `allow_amount`, `default_amount` | Buyers can change amount; Default amount | Keep | Free | planned | Buyers can choose the amount, for example for a donation. |
| 858 | `allow_email`, `allow_currency`, `allow_discount`, `allow_tax_rate` | Who can enter PayPal email; Who can select currentcy sign; Who can set discount; Who can set tax | Merge | Free | planned | One access setting "Who can use their own account and values": account, currency, discount, tax. |
| 859 | `business`, `default_currency`, `discount_type`, `default_discount`, `tax_type`, `default_tax` | PayPal default email; Default currency; Discount type; Default discount; Tax type; Default tax | Keep | Free | planned | Values when the seller has no own values. |

#### 2Checkout

The old way to pay is retired. See `integrations.md` in this folder. 16 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 860 | `allow_vendor`, `allow_lang`, `allow_sword`, `allow_currency`, `allow_coupon`, `allow_block` | Who can enter Vendor code; Who can enter Process language; Who can enter Secret word; Who can select currentcy sign; Who can set coupon; Who can set Block pending results | **Drop** | Paid | - | 2Checkout retired the method that 6 uses. Use PayPal. A new plugin only when customers ask for it. |
| 861 | `default_vendor`, `default_lang`, `default_sword`, `default_currency`, `default_block` | Default Vendor code; Default process language; Default Secret word; Default currency; Block Pending Result by default | **Drop** | Paid | - | Same as above. |
| 862 | `allow_amount`, `default_amount`, `allow_count`, `default_count` | Buyers can change amount; Default amount; Buyers can change quantity; Default quantity | **Drop** | Paid | - | Same as above. The PayPal plugin has these four settings. |
| 863 | `demo` | Demo mode | **Drop** | Paid | - | Same as above. |

#### Robokassa

See `integrations.md` in this folder. 7 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 864 | `url2`, `url` | Success Url; Result Url | **Drop** | Paid | - | The Russian contract only accepts merchants that are registered in Russia. Use PayPal. |
| 865 | `shopid`, `merpas1`, `merpas2` | Shop ID, Password 1, Password 2 | **Drop** | Paid | - | Same as above. |
| 866 | `lang`, `default_currency` | Language, Currency | **Drop** | Paid | - | Same as above. |

### Menu items

#### Menu item "Records"

2 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 867 | `section_id` | Home Category | Keep | Free | done | App to show. |
| 868 | `menu_archive` | Show Archived Records | Keep | Free | planned | Show normal or archived records. |

#### Menu item "Records of a user"

2 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 869 | `section_id` | Home Category | Keep | Free | planned | App to show. |
| 870 | `view_what` | Start with tab | Keep | Free | planned | List that opens first, chosen from a list and not typed. |

#### Menu item "Record form"

2 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 871 | `type_id`, `section_id` | Type ID; Section ID | Keep | Free | planned | Type and App of the new record. |

#### Menu item "One record"

2 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 872 | `id` | Rercord ID | Keep | Free | planned | Record to show, with a search box to find it. |
| 873 | `tmpl_article` | Template | Merge | Free | planned | **Layout choice**. |

#### Menu item "Audit log"

4 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 874 | `section_id` | Pre-filter by Section | Keep | Free | planned | Only show one App. |
| 875 | `limit` | Default List Limit | Keep | Free | planned | Lines per page. |
| 876 | `show_page_heading`, `page_heading` | Show Page Heading; Page Heading | Merge | Free | planned | Joomla has both settings for every menu item. |

#### Menu item "Sales"

1 setting.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 877 | `allow_users` | Users ids who can see all sales | Merge | Free | planned | **App permissions**: "See all sales". |

### Modules

#### Settings that several modules share

37 settings.

| No. | Setting | Label in 6 | In | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|---|
| 878 | `layout` | Layout | category, filters, followers, ifollow, notifications, participants, records, sectionstatistics, submitbutton, tagcloud, userstatistics | Keep | Free | planned | Joomla's layout choice of the module. A module can also have its own override. |
| 879 | `moduleclass_sfx` | Module Class Suffix; Module Class | category, filters, followers, ifollow, notifications, participants, records, sectionstatistics, submitbutton, tagcloud, userstatistics | Keep | Free | planned | Joomla's module class. |
| 880 | `cache`, `cache_time`, `cachemode` | Caching; Cache Time; Cache mode | filters, records, tagcloud | Keep | Free | planned | Joomla's cache settings. |
| 881 | `ava_style` | Avatar style | followers, ifollow, participants | Merge | Paid | planned | CSS variable for square or round pictures. |
| 882 | `ava_size` | Avatar size | followers, ifollow, participants | Merge | Paid | planned | **Avatar**. |

#### Module "Categories"

18 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 883 | `section_id` | Select section | Keep | Free | planned | App to show. |
| 884 | `init_cat` | Initial Category | Keep | Free | planned | Category to start from, with a list to choose from. |
| 885 | `show_section` | Show section title | Keep | Free | planned | Show the title of the App, also as a link. |
| 886 | `cat_empty` | Empty Categories | Keep | Free | planned | Show empty categories. |
| 887 | `cat_nums` | Records nums | Keep | Free | planned | Show the number of records. |
| 888 | `mode` | Display mode | Keep | Free | planned | Categories below the current one, or all. |
| 889 | `order` | Ordering | Keep | Free | planned | By title, or in the set order. |
| 890 | `show_record` | Show in record view | Keep | Free | planned | Also show the module on record pages. |
| 891 | `subcat_limit` | Subcategories Limit | Keep | Free | planned | Most subcategories. It had no effect in 6 and will work in 7. |
| 892 | `section_class`, `class_sfx` | Section CSS Class; Menu Class Suffix | Merge | Free | planned | "Module class". `class_sfx` had no effect in 6. |
| 893 | `header_text`, `footer_text` | Header Text; Footer Text | Keep | Free | planned | Text above and below. |
| 894 | `records`, `records_limit` | Show records; Records limit | Merge | Free | planned | One setting "Records per category". 0 means none. |
| 895 | `orderby` | Primary Order | Keep | Free | planned | Sort of these records. |
| 896 | `levels` | Level labels | Merge | Free | planned | **Texts** of the layout with select boxes. |
| 897 | `select_width` | Select width (px) | **Drop** | Free | - | The boxes fill the module. |

#### Module "Filters"

17 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 898 | `section_id` | Select section | Keep | Free | done | App to filter. |
| 899 | `show_icons` | Show field icons | Merge | Free | planned | **Icons**: one switch for the module. |
| 900 | `form_hide` | Hide on new article form | Keep | Free | planned | Hide the module on the record form. |
| 901 | `field_id_exclude` | Fields to exclude | Merge | Free | done | **Filter list**: the module shows one of the lists of the App. |
| 902 | `filter_fields_template` | Choose fields template | Merge | Free | done | **Layout choice**: the module can use its own layout for the filters. |
| 903 | `filter_search`, `filter_type_type`, `filter_users_type`, `filter_category_type`, `filter_tags_type` | text search; Content type; Users; Categories; Tags | Merge | Free | part | **Filter list** of the module: which filters, and how each looks. |
| 904 | `filter_empty_cats` | Show empty categories | Keep | Free | planned | Show empty categories. |
| 905 | `show_reset_button` | Show Reset Button | Keep | Free | done | "Clear" is there as soon as something is chosen. |
| 906 | `search_placeholder`, `type_label`, `user_label`, `category_label`, `tag_label` | Search Placeholder Label; Content type Label; Users Label; Categories Label; Tags Label | Merge | Free | part | **Filter list**: label of each filter. |

#### Module "Records"

17 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 907 | `section_id` | Select section | Keep | Free | planned | App to show. |
| 908 | `types` | Only following types | Keep | Free | planned | Only these types. |
| 909 | `orderby` | Primary Order | Keep | Free | planned | Sort. |
| 910 | `view_what` | What to show | Keep | Free | planned | What to show, for example all, featured, new, bookmarks, child records, or a field with a value. |
| 911 | `rsection_id`, `field_src`, `field_value`, `fvco`, `ndays` | Section with reviewed articles; Field; Field Value; Field value comparison; Added last N days | Keep | Free | planned | Details of "What to show". They are only shown when they are needed. |
| 912 | `catids`, `cat_restrict` | Categories limit IDs; Category limit mode | Keep | Free | planned | Only these categories, or the current one. |
| 913 | `user_restrict` | User limit | Keep | Free | planned | Only records of the current user, or of the user page. |
| 914 | `tmpl` | Template overwrite | Merge | Free | planned | **Layout choice**. |
| 915 | `norecords` | No records message | Keep | Free | planned | Text when there are no records. Empty hides the module. |
| 916 | `limit` | Limit | Keep | Free | planned | Number of records. |
| 917 | `lang_mode` | Language mode | Keep | Free | planned | Records of all languages, or only of the current one. |
| 918 | `force_itemid` | Override article menu ID | Merge | Free | planned | **Menu item for links**. |

#### Module "Add button" (submit button)

6 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 919 | `section_id` | Default section | Keep | Free | planned | App for the new record. |
| 920 | `types` | Only following types | Keep | Free | planned | Only these types. |
| 921 | `display` | Display mode | Keep | Free | planned | Show it everywhere, or only in the App. |
| 922 | `category` | Preselect category | Keep | Free | planned | The current category is chosen in the form. |
| 923 | `follow` | Follow section parameters | Keep | Free | planned | Only show it where records can be added. |
| 924 | `label` | Label | Keep | Free | planned | Text of the button. |

#### Module "Tag cloud"

10 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 925 | `section_id` | Select section | Keep | Free | planned | App to show. |
| 926 | `cat_ids` | Ids of the categories | Keep | Free | planned | Only these categories. |
| 927 | `depends_on_cat` | Depends on section | Keep | Free | planned | Follow the current App and category. |
| 928 | `depends_on_user` | Depends on user | Keep | Free | planned | Only tags of the current user. |
| 929 | `ordering` | Relevance mode | Keep | Free | planned | Order of the tags. |
| 930 | `time_period` | Time fieldeter | Keep | Free | planned | Current, expired, future or all records. |
| 931 | `show_section_name` | Section / Category name | Keep | Free | planned | Show the name of the App or category. |
| 932 | `item_tag_num` | Show tag numbers | Keep | Free | planned | Number beside a tag. |
| 933 | `html_tags` | HTML Tags | **Drop** | Free | - | Old way to size the words. CSS classes from small to large replace it. |
| 934 | `limit` | Tags limit | Keep | Free | planned | Number of tags. |

#### Modules "Followers", "I follow", "Participants"

3 settings.

| No. | Setting | Label in 6 | In | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|---|
| 935 | `limit` | Limit | followers, ifollow, participants | Keep | Paid | planned | Number of people. |

#### Module "Notifications"

7 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 936 | `section_id` | Select section | Keep | Paid | planned | Only messages of these Apps. |
| 937 | `height` | Notifications list height (px) | Merge | Paid | planned | CSS variable. |
| 938 | `time` | Update list time (sec) | Keep | Paid | planned | Seconds between two checks. 7 starts with 60. |
| 939 | `limit` | Limit | Keep | Paid | planned | Number of messages. |
| 940 | `noti_width`, `noti_position`, `noti_style` | Width; Position; Style | Merge | Paid | planned | **Layout choice** and CSS variables. The old styles belong to a script that is gone. |

#### Module "App statistics" (section statistics)

13 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 941 | `section_id`, `current_section` | Default section; Define section | Keep | Paid | planned | One App, or the current one. |
| 942 | `records_num`, `comments_num`, `authors_num`, `members_num`, `views_num` | Show records number; Show comments number; Show authors number; Show members number; Show views number | Merge | Paid | planned | One list "Show": records, comments, authors, members, views. |
| 943 | `use_anonim` | Count every anonimous user for members num | Keep | Paid | planned | Count guests as members. |
| 944 | `records_num_label`, `comments_num_label`, `authors_num_label`, `members_num_label`, `views_num_label` | Records number; Comments number; Authors number; Members number; Views number | Merge | Paid | planned | The list "Show" has a label per line. |

#### Module "User statistics"

13 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 945 | `section_id`, `current_section` | Default section; Define section | Keep | Paid | planned | One App, or the current one. |
| 946 | `created`, `comments_left`, `commented`, `readers`, `visited`, `rating_average`, `whofollow`, `followed`, `whofavorited`, `favorited` | User records number; Comments number left in user records; User comments number; Readers number; Hits number; Average rating of user records; User records followers number; Followed records number; User records bookmarked number; Bookmarks number | Merge | Paid | planned | One list "Show" with a label per line. |
| 947 | `use_anonim` | Count every anonimous user for readers num | Keep | Paid | planned | Count guests as readers. |

### Plugins

#### User action log (actionlog/joomcck)

22 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 948 | `log_record_add`, `log_record_edit`, `log_record_delete`, `log_record_publish`, `log_record_featured`, `log_record_archive` | Log Record Creation; Log Record Updates; Log Record Deletion; Log Record Publish/Unpublish; Log Record Featured Changes; Log Record Archive/Restore | Merge | Paid | planned | One list "Records": added, changed, deleted, published, featured, archived. The last two had no effect in 6. |
| 949 | `log_comment_add`, `log_comment_edit`, `log_comment_delete`, `log_comment_moderate` | Log Comment Creation; Log Comment Updates; Log Comment Deletion; Log Comment Moderation | Merge | Paid | planned | One list "Comments". |
| 950 | `log_category_add`, `log_category_edit`, `log_category_delete`, `log_category_publish` | Log Category Creation; Log Category Updates; Log Category Deletion; Log Category State Changes | Merge | Paid | planned | One list "Categories". |
| 951 | `log_section_changes`, `log_type_changes`, `log_field_changes`, `log_template_changes` | Log Section Modifications; Log Type Modifications; Log Field Modifications; Log Template Modifications | Merge | Paid | planned | One list "Structure": Apps, types, fields, layouts. |
| 952 | `log_vote`, `log_tag`, `log_favorite`, `log_file_operations` | Log Voting Actions; Log Tagging Actions; Log Bookmark/Favorite Actions; Log File Operations | Merge | Paid | planned | One list "Other": ratings, tags, bookmarks, files. They had no effect in 6. |

#### Glossary (content/glossary)

Explains words in the texts of the site. 5 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 953 | `categories` | Source Sections | Keep | Free | planned | Apps with the words. |
| 954 | `types` | Limit by type | Keep | Free | planned | Only these types. |
| 955 | `field` | Description Field | Keep | Free | planned | Field with the explanation. |
| 956 | `link` | Link | Keep | Free | planned | Link the word to its record. |
| 957 | `css` | CSS | Merge | Free | planned | CSS class. The plugin brings a normal style. |

#### Discussions for Joomla articles (content/joomcck)

Shows records as discussions below an article. 14 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 958 | `section_id`, `type_id` | Select section; Content type | Keep | Free | planned | App and type of the discussions. |
| 959 | `defcat` | Default Category | Keep | Free | planned | Category for new discussions. |
| 960 | `joomcat` | In Categories | Keep | Free | planned | Only for articles in these Joomla categories, with a list to choose from. |
| 961 | `orderby`, `limit` | Primary Order; Limit | Keep | Free | planned | Sort and number. |
| 962 | `tmpl`, `rating_tmpl` | Template overwrite; Rating template | Merge | Free | planned | **Layout choice**. |
| 963 | `rating` | Calculate average rating | Keep | Free | planned | Show the average rating. |
| 964 | `descr` | Description | Keep | Free | planned | Text above the discussions. |
| 965 | `title`, `title_all`, `button`, `button_all` | Title in article; Title in the list; New article button; All articles button | Merge | Free | planned | **Texts**. |

#### Smart Search (finder/joomcck)

2 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 966 | `taxonomies` | Taxonomies | Keep | Free | planned | Which filters Smart Search offers. |
| 967 | `index_custom_fields` | Index Custom Fields | Merge | Free | planned | "The text search looks in this field" of each field. |

#### Classic Search (search/joomcck)

Joomla removed this search. Use Smart Search. 3 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 968 | `search_limit`, `sections`, `show_restricted` | Search Limit; Exclude Sections; Show in result articles from restricted sections? | **Drop** | Free | - | Smart Search replaces the plugin. |

#### OSMap (osmap/joomcck)

XML sitemap. 3 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 969 | `show_unauth` | Show Unauthorized Links | Keep | Paid | planned | Also list records that need a sign-in. |
| 970 | `art_priority`, `art_changefreq` | Article Priority; Article Change frequency | Keep | Paid | planned | Same as in 6. |

#### JoomRSS (joomrss/joomcck)

Feeds made with the JoomRSS component. 5 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 971 | `category`, `joomcckelement`, `created_by`, `order_by`, `order_dir` | Categories; Types; Created by; Order By; Order Dir | Keep | Paid | planned | Same as in 6, as long as JoomRSS has a version for Joomla 5 and 6. |

#### Output as CSV, JSON, XML and INI (mint/formatter_*)

The four plugins become one export. 14 settings.

| No. | Setting | Label in 6 | In | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|---|
| 972 | `delimiter`, `enclosed`, `strip_html`, `field_format`, `field_glue` | Delimiter; Enclosure; Srtip HTML tags from text; Fields value format; Fields value glue | formatter_csv | Keep | Paid | planned | Options of the CSV export. |
| 973 | `download` | Force Download | formatter_csv | **Drop** | Paid | - | An export is always a download. The REST API (paid) answers directly. |
| 974 | `tmpl_list`, `tmpl_full` | List template; Full template | formatter_csv, formatter_ini, formatter_json, formatter_xml | Merge | Paid | planned | **Layout choice** of the export. INI is an example layout. |

#### Update server for Joomla extensions (mint/formatter_joomlaupdate)

Makes the update file of your own extensions. 21 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 975 | `type_id`, `field_type`, `field_element`, `field_folder`, `field_client`, `field_version`, `field_tag`, `field_down`, `field_descr`, `field_changelog` | Type ID; System Name; Element; Folder; Client; Version; Version tag; Download field; Extension description; Changelog URL field | Keep | Paid | planned | Type and fields with the data. It becomes a paid App package. |
| 976 | `server_name`, `maintainer`, `maintainerurl` | Update server name; Maintainer; Maintainer URL | Keep | Paid | planned | Name and address in the file. |
| 977 | `targetplatform`, `php_minimum`, `db_mysql`, `db_mariadb` | Target Joomla version (regex); Minimum PHP version; Minimum MySQL version; Minimum MariaDB version | Keep | Paid | planned | What the extension needs. |
| 978 | `security`, `checksums` | Security level; Add SHA checksums | Keep | Paid | planned | Update level, and check sums for the download. |
| 979 | `list_tpl`, `record_tpl` | List template; Record template | Merge | Paid | planned | **Layout choice**. |

### Packs and templates

#### Pack

A pack holds Apps to install on another site. In 7 it is an App export or an App package. 17 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 980 | `id`, `checked_out`, `checked_out_time`, `ctime`, `mtime` | ID; Locked by; Locked since; Created Date; Modified Date | **Drop** | Free | - | 7 makes the file directly. It does not store a list of packs. |
| 981 | `name`, `author_email`, `author_url`, `author_name`, `copyright`, `version`, `description` | Pack name; Author email; Author url; Author name; Copyright; Version; Description | Merge | Free | done | They are in the manifest of the App package. |
| 982 | `key` | Key | Merge | Free | done | The alias of the App package. |
| 983 | `add_files` | Additional Files | Merge | Free | done | The folder `media/` of the App package. |
| 984 | `addkey` | Add key to templates | **Drop** | Free | - | Layouts stay in their package, so names can't clash. |
| 985 | `demo` | Install demo content on update | Merge | Free | planned | A choice in the import: "Also add the example records". |
| 986 | `user` | Users | Merge | Free | planned | A choice in the import: who becomes the author of the records. |

#### App in a pack

7 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 987 | `id`, `pack_id`, `section_id` | ID; Pack; Section | Merge | Free | done | You export the App itself. |
| 988 | `tmpl_markup`, `tmpl_list`, `tmpl_category`, `tmpl_compare` | Markup; Record list; Category Index; Compare | Merge | Free | planned | The export has one switch "With layouts". |

#### Type in a pack

8 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 989 | `tmpl_article`, `tmpl_articleform`, `rating`, `tmpl_comment`, `tmpl_category`, `copy_field_templates`, `copy_field_record_templates` | Article; Submision Form; Ratings; Comment; Category select; Copy Field Templates; Copy field's records template | Merge | Free | planned | The export has one switch "With layouts". |
| 990 | `copy_content` | Copy Content | Merge | Free | planned | The export has one switch "With records". |

#### Template editor

2 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 991 | `ident`, `source` | File, Source | Merge | Free | planned | Joomla's template manager changes the override files. |

### Tools

#### Move or merge categories (catmove)

3 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 992 | `section_id`, `cat_from`, `cat_to` | Within Section; From category ID; To category ID | Keep | Free | planned | Move all records of a category to another one. |

#### Change the type of an App (typemove)

3 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 993 | `type_id`, `sect_from`, `sect_to` | For Type; From Section; To Section | Keep | Free | planned | Move all records of a type to another App. |

#### Change or delete a user (useridreplace)

4 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 994 | `user_from`, `user_to`, `action` | User ID; Move to another user ID; What to do | Keep | Free | planned | Give the records to another user, or delete them. |
| 995 | `user_delete` | Delete user after process | **Drop** | Free | - | Delete the user in Joomla's user manager. |

#### Clean up files (delfiles)

3 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 996 | `deleted_articles`, `unsaved_articles`, `unlinked` | Deleted article; Unsaved articles; Unlinked files | Keep | Free | planned | Delete files of deleted records, of forms that were not saved, and files without a record. Uploads that were not saved go by themselves after a day, or with their draft. |

#### Rebuild the index (reindex)

1 setting.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 997 | `types` | Reindex types | Keep | Free | planned | Types to index again. |

#### Change prices from a file (price)

4 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 998 | `section_id`, `field_id_price`, `field_id_article`, `file` | Section; Price field; Article field; JSON File | Merge | Free | planned | The new import can update records it finds by any field. |

#### Database (dbtools)

2 settings.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 999 | `db_action`, `db_tables` | Operation; Tables | **Drop** | Free | - | Joomla checks and repairs the tables of its extensions. Other work belongs in the database tool of your host. |

#### Old location fields (geo)

1 setting.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 1000 | `field_id_geo` | Field with position source | **Drop** | Free | - | It moved data from a very old version. The upgrade does this. |

#### Forum imports (kunena, smf)

8 settings.

| No. | Setting | Label in 6 | In | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|---|
| 1001 | `section_id`, `type_id`, `text_field`, `categories` | Forum Section; Topic Type; Body text field; Category conversion | kunena, smf | **Drop** | Free | - | They read Kunena 2 and SMF 2 only. Use the new CSV and JSON import. |

### Settings without a form in 6

#### Hidden settings

6 reads these values, but no form shows them. They are not part of the count.

| No. | Setting | Label in 6 | Mark | Edition | In 7 | What it becomes |
|---|---|---|---|---|---|---|
| 1002 | `general.access_msg` | No access text | Keep | Free | planned | Text when a visitor has no access to the App. |
| 1003 | `general.country_limit` | Country limit | **Drop** | Free | - | Left from an old version. |
| 1004 | `more.search_category` | Search category names | Merge | Free | planned | "Search in" gets the choice "category". |
| 1005 | `properties.allow_archive` | Author can archive | Keep | Free | planned | Authors can archive their own records. |
| 1006 | `tmpl_core.form_label_ucategory`, `tmpl_core.form_ucategory_icon` | Personal category: label, icon | Merge | Free | planned | **Texts** and **Icons**. |
| 1007 | `tmpl_core.description_html` | Description without HTML | **Drop** | Free | - | The editor of the App sets the format. |
| 1008 | `tmpl_params.map_records` | Most markers on the map | Merge | Paid | planned | "Records per page" of the App. |
| 1009 | `tmpl_params.background_color`, `params.thumbs_bg`, `params.thumbs_list_bg` | Background of a picture | Merge | Free | planned | CSS variable of the picture. |
| 1010 | `params.grow_min_height`, `params.field_size` | Smallest height, Size of the box | **Drop** | Free | - | The boxes fit the form. |
| 1011 | `params.min_strokes` | Fewest strokes | **Drop** | Paid | - | One stroke is enough for a signature. |
| 1012 | `params.title_id` | Title field | Merge | Free | planned | **Social and Schema.org**: which field gives the title. |
| 1013 | `params.user_strict` | Only own records | Merge | Free | planned | **Record picker**: whose records can be chosen. |
| 1014 | `params.cat_id` | Category of connected records | **Drop** | Free | - | Left from an old version. |
| 1015 | `params.pattern_area` | Format area code | Merge | Free | planned | "Number format" of the phone field. |
| 1016 | `params.age_*`, `params.date_*`, `params.notify_*`, `params.show_days`, `params.computation` | Old date display (17 values) | **Drop** | Free | - | They belong to an older date display. The layouts "age" and "countdown" stay. |
| 1017 | `params.theme`, `params.allow_comments`, `params.allow_info`, `params.rate_access` and 13 more | Old gallery viewer (17 values) | **Drop** | Free | - | They belong to an older gallery viewer. |
| 1018 | `params.btn_label` | Text above the payment button | Merge | Paid | planned | **Texts**. |
| 1019 | `pay.adaptive`, `pay.minimum_amount` | Adaptive payment, Smallest amount | **Drop** | Free | - | They belong to a PayPal service that is closed. |
| 1020 | `search_archived` | Search archived records | **Drop** | Free | - | It belongs to the Classic Search plugin. |
| 1021 | `cat_style` | Style | Merge | Free | planned | **Layout choice** of the module "Categories". |

# Following and messages

People follow what they care about, and JoomCCK tells them what is new: on the website, and by mail.

## What people can follow

| What | They hear of |
|---|---|
| An App | All new records in it |
| A category | New records in it, and in the categories below it |
| A record | What happens to it: changes, comments, ratings |
| An author | New records of this person in the App |

The button **Follow** is on the page of the App, the category and the record. Who writes a comment can follow the record with
a tick in the form. Authors always hear of their own records.

Who follows an App can leave out single categories and authors: there the button says **Unfollow**.

In the settings of the App you choose **What people can follow** and **Who can follow**. Only people with an account can.

## My messages

Messages are on the page **My messages**. Make a menu item of the type "My messages" for it. It has three parts:

- **New ones**: what happened, with a link to the record or the comment. Opening it there marks it as read.
- **What I follow**: everything in one list, to remove it again.
- **Settings**: how often mails come, in which language, and what to hear of each App.

People only hear of what they may see. When somebody can't see a record any more, its messages only say so. Messages that were
read go after 90 days, all others after a year.

The pages of an App show a link to the messages when there are new ones.

## What an App tells

The box **Messages** in the settings of the App has one line for everything that can happen to a record or a comment:

- **Who is told**: followers, the author, the people who can approve it, or nobody.
- **Your own text**, in every language of the website. It can use these words:

| Word | What it becomes |
|---|---|
| `{title}` | The title of the record, with its link |
| `{app}` | The name of the App |
| `{user}` | Who did it |
| `{author}` | Who wrote the record |
| `{stars}` | The rating that was given |
| `{fields.city}` | The answer of a field, when the reader may see it |

- **Also as a mail**. Changes, ratings and tags are only on the website until you switch this on, because they can come often.

With **People can choose** switched off, people can't leave out single things. How often mails come stays their choice.

## Mails

Everything that is new for a person comes in one mail: at once, daily, weekly, monthly or every three months. In each mail is
a link that stops them. It works without logging in, and so does the button of the mail program.

### The scheduled task

The task **JoomCCK: messages and dates** sends them. It is made when JoomCCK is installed and runs every five minutes. You
find it in **System > Scheduled Tasks**. It also tells when a planned record gets public, when the time of a record is over,
and when it is not featured any more.

Joomla runs such tasks while people visit the website. With few visitors, or many mails, a cron job of your server is better:

```
*/5 * * * * php /path/to/website/cli/joomla.php scheduler:run --all --live-site=https://www.example.com
```

The command line does not know the address of your website, so it needs `--live-site`, or `$live_site` in
`configuration.php`. Without it no mail is sent, the messages wait, and the log of the task says why.

A mail that does not get out is tried again later, each time after a longer break. After twelve tries nobody tries any more
until there is something new.

### The text of the mail

It is a mail template of Joomla: **System > Mail Templates > JoomCCK: new messages**, one for each language. Whether mails are
plain text or HTML is a setting of the mail templates too.

| Tag | What it becomes |
|---|---|
| `{NAME}`, `{SITENAME}` | The name of the person, and of the website |
| `{SUMMARY}`, `{COUNT}` | "3 new messages", or what happened when it is only one; and the number |
| `{MESSAGES}` ... `{/MESSAGES}` | What is between them comes once for each message |
| `{TEXT}`, `{URL}`, `{DATE}` | In there: what happened, the link and the time |
| `{QUOTES}{QUOTE}{/QUOTES}` | In there: the start of the comment, when it is about one |
| `{LISTURL}`, `{SETTINGSURL}`, `{STOPURL}` | Links to all messages, to the settings, and to stop the mails |

## Change how it looks

| Layout | What it is |
|---|---|
| `messages/page.php` | The page around the three parts |
| `messages/list.php` | The messages |
| `messages/following.php` | What somebody follows |
| `messages/settings.php` | The settings |
| `messages/action.php` | A button |
| `messages/link.php` | The link on the pages of an App, with the number of new messages |
| `messages/stop.php` | The page behind the link in a mail |

Copy one to `templates/<template>/html/com_joomcck/layouts/messages/` and change it there.

To send what happens somewhere else, such as a chat, write a small plugin: see [hear what happens](events.md).

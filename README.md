# JoomCCK 7

JoomCCK builds directories, catalogues, blogs and other Apps for Joomla, with your own fields and layouts.

This branch (`v7`) is the complete rewrite for Joomla 4.4, 5 and 6 with PHP 8.1 or later. It is in
development: do not install it on a live site. Version 6 is on the `main` branch.

## Work on it

| What | Command |
|---|---|
| Build the management app | `npm install` once, then `npm run build` in `media/com_joomcck/app` |
| Check the PHP syntax | `bash tests/lint.sh` |
| Build the package | `php build/build.php 7.0.0-dev1` |
| Build it and update the three local test sites | `bash build/install-dev.sh 7.0.0-dev1` |
| Test accounts, once per site | `bash tests/users.sh` |
| End-to-end and security test | `node tests/e2e.mjs [part ...] [site ...]` |
| Browser and accessibility test | `node tests/browser.mjs jcck-j62` |
| Remove it from the test sites and install it again | `bash build/reinstall-dev.sh 7.0.0-dev1` |
| Copy the data of version 6 | `php cli/joomla.php joomcck:upgrade` ([how it works](docs/migration.md)) |

The test sites are `jcck-j44`, `jcck-j54` and `jcck-j62`, next to this folder.

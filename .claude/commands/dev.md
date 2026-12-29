---
description: Start (or stop, restart, check) the Vite dev server of the JoomCCK 7 app
argument-hint: "[stop|restart|status]"
allowed-tools: Read, Bash, PowerShell, TaskStop
---

Manage the dev server of JoomCCK 7. One server serves the admin app, the site scripts and the form engine.
The verb comes from `$ARGUMENTS`; without one it is `start`.

The app folder is `media/com_joomcck/app` in the source folder of JoomCCK 7. While the server runs, its real address is
in `media/com_joomcck/app/.hot`: port 5188 is only the first choice, Vite takes the next free one. A website that runs
from the source (`build/dev-site.sh`) reads that file and takes our scripts from there (`src/Developer/DevServer.php`).

## start

1. **Already running?** If `.hot` exists, ask the address in it for `@vite/client` and `src/main.ts`.
   - Both answer 200: say `already running on <address>` and stop here.
   - Only the first answers 200: the server runs with an old `vite.config.ts`. Do `restart`.
   - Nothing answers: the file is left over from a server that was killed. Delete it, or every page asks a dead server.
   Never judge by the port alone: another project may be on 5188.
2. **No `node_modules`?** Run `npm install` in the app folder first.
3. **Start it** in the background (`run_in_background: true`): `npm --prefix media/com_joomcck/app run dev`
4. **Wait** until `.hot` is there and `<address>src/main.ts` answers 200, 30 seconds at most. If it does not come up, show
   the error of the background task; don't just try again.
5. **Report** the address, the background task and the pages to open: `http://localhost/<source folder>/` and
   `http://localhost/<source folder>/administrator/index.php?option=com_joomcck`.

## stop

Stop the background task if this session started it. Otherwise find the process by the port in `.hot`, check that its
command line belongs to this source folder, and stop that one only. Then make sure `.hot` is gone: the website uses the
built files again.

## restart

`stop`, then `start`. Needed after a change in `vite.config.ts` or in the packages.

## status

Step 1 of `start`, without changing anything.

## Good to know

- Changes in `media/com_joomcck/app/src` show at once. PHP and language files need a reload of the page.
- `npm run build` refuses to run while the server is up. Build last: `stop`, then build, then test the installed package.
- New tables or plugins: `bash build/dev-site.sh`.

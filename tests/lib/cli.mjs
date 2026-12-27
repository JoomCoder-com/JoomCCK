// Joomla's command line and the database of a local test site.
import { execFile } from 'node:child_process';
import { resolve } from 'node:path';

const PHP = process.env.PHP83 ?? 'E:/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe';
const MYSQL = process.env.MYSQL ?? 'E:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysql.exe';
export const folderOf = (site) => resolve(import.meta.dirname, '../../..', site);

const run = (file, args, options, input = '') => new Promise((done) => {
  const child = execFile(file, args, { ...options, env: { ...process.env, XDEBUG_MODE: 'off' }, timeout: 40000 }, (error, stdout, stderr) => {
    done({ code: error ? error.code ?? 1 : 0, text: (stdout + stderr).replace(/\s+/g, ' ').trim(), raw: stdout });
  });
  child.stdin.end(input);
});

export const joomla = (site, args, input) => run(PHP, ['cli/joomla.php', ...args, '--no-ansi'], { cwd: folderOf(site) }, input);
/** Runs a script of tests/fixtures with the classes of this site. */
export const php = (site, script, input) => run(PHP, [resolve(import.meta.dirname, '../fixtures', script), folderOf(site)], {}, input);
export const sql = async (site, query) => (await run(MYSQL, ['-uroot', '--default-character-set=utf8mb4', '-N', '-e', query, site.replace('-', '_')], {})).raw.trim();
/** For long SQL with #__ as the prefix. */
export const sqlFile = (site, text) => run(MYSQL, ['-uroot', '--default-character-set=utf8mb4', '-N', site.replace('-', '_')], {}, text.replaceAll('#__', 'jc7_'));

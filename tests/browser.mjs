// Drives the management app and the public pages in a real browser on one site: node tests/browser.mjs [site] [folder for pictures]
// It uses the Playwright of another project, so this one needs no copy: set PLAYWRIGHT_FROM to its package.json.
import { mkdirSync } from 'node:fs';
import { createRequire } from 'node:module';
import { resolve } from 'node:path';
import { PASSWORD } from './lib/browser.mjs';
import { joomla, sql, sqlFile } from './lib/cli.mjs';
import { version6 } from './lib/version6.mjs';

const from = process.env.PLAYWRIGHT_FROM ?? resolve(import.meta.dirname, '../../nextboards/media/com_nextboards/app/package.json');
const { chromium } = createRequire(from)('playwright');
const axe = createRequire(resolve(import.meta.dirname, '../media/com_joomcck/app/package.json')).resolve('axe-core/axe.min.js');
const site = process.argv[2] ?? 'jcck-j62';
const pictures = process.argv[3];
const base = `http://localhost/${site}`;
const admin = `${base}/administrator/index.php?option=com_joomcck`;
const stamp = Date.now().toString(36);
const results = [];
const check = (name, ok, detail = '') => results.push({ name, ok: Boolean(ok), detail });

if (pictures) mkdirSync(pictures, { recursive: true });

// The full Chromium: the small headless one hangs on pictures of Joomla's admin template.
const browser = await chromium.launch({ channel: 'chromium' });
const noise = [];

async function open(viewport, colorScheme = 'light') {
  const context = await browser.newContext({ viewport, colorScheme, reducedMotion: 'reduce', acceptDownloads: true });
  const page = await context.newPage();
  page.setDefaultTimeout(9000);
  page.on('console', (message) => { if (['error', 'warning'].includes(message.type())) noise.push(`${message.text().slice(0, 200)} @ ${page.url()}`); });
  page.on('pageerror', (error) => noise.push(`${error.message} @ ${page.url()}`));

  return page;
}

/** Accessibility rules of WCAG 2.1 A and AA, on our part of the page only. A picture, when a folder is given. */
async function look(page, name, part) {
  await page.addScriptTag({ path: axe });
  const found = await page.evaluate(async (selector) => {
    const { violations } = await window.axe.run(selector, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'] });
    return violations.map((item) => `${item.id}: ${item.nodes.slice(0, 2).map((node) => node.html.slice(0, 120)).join(' | ')}`);
  }, part);
  check(`${name}: accessible`, found.length === 0, found.join('\n         '));
  const wide = await page.evaluate(() => document.documentElement.scrollWidth - innerWidth);
  check(`${name}: no sideways scroll`, wide <= 0, `${wide} px`);
  if (pictures) await page.screenshot({ path: `${pictures}/${name}.png`, timeout: 8000 }).catch(() => console.log('no picture:', name));
}

async function login(page) {
  await page.goto(`${base}/administrator/index.php`);
  await page.fill('#mod-login-username', 'admin');
  await page.fill('#mod-login-password', PASSWORD);
  await page.click('#btn-login-submit');
  await page.waitForSelector('a[href*="task=logout"]', { state: 'attached' });
  await page.waitForLoadState('networkidle');
}

const save = (page) => page.click('button[type=submit].jcck-btn-primary');
const APP = '.jcck-app';

async function manage() {
  const page = await open({ width: 1360, height: 1000 });
  await login(page);
  await page.goto(admin);
  await page.locator(APP).getByRole('link', { name: 'New App' }).first().waitFor();
  await look(page, 'apps', APP);

  // ---- An empty App, a type, fields
  await page.getByRole('link', { name: 'New App' }).click();
  await page.waitForSelector('text=Empty App');
  await page.waitForSelector('button:has-text("Events")');
  await look(page, 'new-app', APP);
  await page.getByRole('link', { name: /Empty App/ }).click();
  await page.getByRole('textbox', { name: 'Title' }).fill(`Recipes ${stamp}`);
  check('settings of a list layout show with that layout', await page.getByLabel('Cards next to each other').isVisible());
  await page.getByLabel('Layout', { exact: true }).selectOption('table');
  check('and hide with another one', await page.getByLabel('Cards next to each other').isHidden());
  await look(page, 'app-form', APP);
  await save(page);
  await page.waitForURL(/#\/types\/\d+/);
  await page.getByRole('button', { name: 'Add a field' }).click();
  await page.getByRole('button', { name: 'Choice list' }).click();
  await page.getByRole('textbox', { name: 'Label' }).fill('Course');
  await page.getByRole('textbox', { name: 'Choices' }).fill('starter | Starter\nmain | Main course');
  await page.getByLabel('Offer as a filter').check();
  await look(page, 'field-form', APP);
  await page.locator('section form button[type=submit]').first().click();
  await page.waitForSelector('code:has-text("course")');
  await page.getByRole('button', { name: 'Add a field' }).click();
  await page.getByRole('button', { name: 'Number' }).click();
  await page.getByRole('textbox', { name: 'Label' }).fill('Minutes');
  await page.locator('section form button[type=submit]').first().click();
  await page.waitForSelector('code:has-text("minutes")');
  await page.getByRole('button', { name: 'Move Minutes up' }).click();
  await page.waitForFunction(() => document.querySelector('.jcck-rows-list code')?.textContent === 'minutes');
  check('fields are added and moved', (await page.locator('.jcck-rows-list code').allTextContents()).join() === 'minutes,course');
  check('the tab of the page is marked', await page.getByRole('link', { name: 'Content types' }).first().evaluate((link) => link.className.includes('bg-slate-900!')));
  await look(page, 'type', APP);

  // ---- An App from a package, exported and imported again
  await page.goto(`${admin}#/apps/new`);
  await page.getByRole('button', { name: /Events/ }).click();
  await page.waitForURL(/#\/apps\/\d+$/);
  await page.waitForSelector('text=Made from: Events');
  check('the settings of its layout are there', await page.getByLabel('Group by month').isVisible());
  await look(page, 'events-form', APP);
  const eventsId = page.url().match(/apps\/(\d+)$/)[1];
  const [download] = await Promise.all([page.waitForEvent('download'), page.getByRole('button', { name: 'Export' }).click()]);
  const file = await download.path();
  check('an App downloads as a file', /^events(-\d+)?\.json$/.test(download.suggestedFilename()), download.suggestedFilename());
  await page.goto(`${admin}#/apps/new`);
  await page.setInputFiles('#jcck-import', file);
  await page.waitForURL(/#\/apps\/\d+$/);
  check('and the file makes a new App', page.url().match(/apps\/(\d+)$/)[1] !== eventsId, page.url());

  return { page, eventsId };
}

async function visit(eventsId) {
  const page = await open({ width: 1280, height: 900 });
  const list = `${base}/index.php?option=com_joomcck&view=records&app_id=${eventsId}`;
  await page.goto(`${base}/index.php?option=com_users&view=login`);
  await page.locator('.com-users-login #username').fill('admin');
  await page.locator('.com-users-login #password').fill(PASSWORD);
  await page.locator('.com-users-login button[type=submit]').click();
  await page.waitForSelector('text=Hi Admin');

  for (const [title, day, hours, ok] of [['Harbour concert', '2027-06-12', '20:00 - 23:30', true], ['Book fair', '2027-05-03', '9.30', true], ['Night market', '2027-06-26', '18:00-24:00', false], ['Night market', '2027-06-26', '18:00-23:00', true]]) {
    // Once with the button of the list, then with an address that names the App only, as a menu item does.
    await page.goto(title === 'Harbour concert' ? list : list.replace('view=records', 'view=form'));
    if (title === 'Harbour concert') await page.locator('.jcck-header a').first().click();
    await page.waitForSelector('.jcck-form');
    if (title === 'Harbour concert') await look(page, 'site-form', '.com-joomcck');
    await page.getByLabel('Title').fill(title);
    await page.getByLabel('Day').fill(day);
    await page.getByLabel('Time').fill(hours);
    await page.getByLabel('Place').fill('Old town');
    await page.getByLabel('Price').fill('12.5');
    await page.getByRole('button', { name: 'Save' }).click();
    await page.waitForSelector(ok ? '.jcck-record' : '#system-message-container .alert, joomla-alert');
    check(`"${title}" at ${hours}: ${ok ? 'saved' : 'refused, and nothing typed is lost'}`, ok || (await page.getByLabel('Title').inputValue() === title && await page.getByLabel('Place').inputValue() === 'Old town'), page.url());
    if (!ok) await look(page, 'site-form-refused', '.com-joomcck');
  }

  const guest = await open({ width: 1280, height: 900 });
  await guest.goto(list);
  check('the agenda has the three events in order', (await guest.locator('.jcck-agenda h3').allTextContents()).map((text) => text.trim()).join() === 'Book fair,Harbour concert,Night market');
  await look(guest, 'site-agenda', '.com-joomcck');
  await guest.locator('.jcck-agenda h3 a').first().click();
  await guest.waitForSelector('.jcck-record');
  await look(guest, 'site-record', '.com-joomcck');

  const phone = await open({ width: 390, height: 800 });
  await phone.goto(list);
  check('on a phone the filters are folded', await phone.getByLabel('Place').isHidden() && await phone.getByRole('searchbox').isVisible());
  await look(phone, 'phone', '.com-joomcck');
  const button = phone.getByRole('button', { name: 'Filters' });
  await button.click();
  check('and open with the button', await phone.getByLabel('Place').isVisible() && await button.getAttribute('aria-expanded') === 'true');
  await look(phone, 'phone-filters', '.com-joomcck');

  await page.goto(`${base}/index.php?option=com_joomcck&view=manage`);
  await page.waitForSelector(`${APP} ul li`);
  await look(page, 'site-manage', APP);
}

/** The upgrade from version 6, from the notice on the first page to taking it back. */
async function upgrade() {
  const page = await open({ width: 1280, height: 1000 });
  // A run before this one may have stopped half way.
  await joomla(site, ['joomcck:upgrade', '--undo'], 'yes\n');
  await sqlFile(site, version6(1, 30));
  await login(page);
  await page.goto(admin);
  await page.waitForSelector('text=This site has data of JoomCCK 6');
  await look(page, 'upgrade-found', APP);
  await page.locator(`${APP} .jcck-panel`).getByRole('link', { name: 'Upgrade' }).click();
  await page.waitForSelector('text=Copy the data of JoomCCK 6');
  await look(page, 'upgrade-ready', APP);
  await page.getByRole('button', { name: 'Start the upgrade' }).click();
  await page.waitForSelector('text=The upgrade is finished');
  await look(page, 'upgrade-done', APP);
  await page.locator(APP).getByRole('link', { name: 'Apps' }).last().click();
  await page.waitForSelector('text=Old Homes');
  check('the notice is gone after the upgrade', await page.locator('text=This site has data of JoomCCK 6').count() === 0);
  await page.goto(`${admin}#/types/900001`);
  await page.waitForSelector('text=Stars');
  await look(page, 'upgrade-type', APP);
  const front = await open({ width: 1280, height: 1000 });
  await front.goto(`${base}/index.php?option=com_joomcck&view=record&id=900001`);
  await look(front, 'upgrade-record', '.com-joomcck');
  await page.goto(`${admin}#/upgrade`);
  await page.locator(`${APP} summary`).click();
  await page.getByRole('button', { name: 'Remove the copied data' }).click();
  await page.waitForSelector('button:has-text("Start the upgrade")');
  await sql(site, 'DROP TABLE jc7_js_res_sections, jc7_js_res_types, jc7_js_res_fields, jc7_js_res_record, jc7_js_res_moderators');
}

async function dark(page) {
  // Joomla's admin template has its own switch; the app follows the attribute it sets.
  await page.evaluate(() => { document.documentElement.dataset.bsTheme = 'dark'; document.documentElement.dataset.colorScheme = 'dark'; });
  for (const [name, path, wait] of [['dark-apps', '#/apps', 'ul li'], ['dark-new-app', '#/apps/new', 'button'], ['dark-types', '#/types', ':is(li, table)']]) {
    await page.evaluate((hash) => { location.hash = hash; }, path);
    await page.waitForSelector(`${APP} ${wait}`);
    await page.waitForTimeout(250);
    await look(page, name, APP);
  }
}

try {
  const { page, eventsId } = await manage();
  await Promise.all([visit(eventsId), dark(page)]);
  await upgrade();
} catch (error) {
  check('the test ran to its end', false, error.stack.split('\n').slice(0, 6).join('\n         '));
  // What every open page shows, to see where it stopped.
  for (const page of browser.contexts().flatMap((context) => context.pages())) {
    check(`open page ${page.url()}`, false, (await page.locator('main, #content').first().innerText().catch(() => '')).replace(/\s+/g, ' ').slice(0, 400));
  }
}

check('no errors in the console', noise.length === 0, [...new Set(noise)].join('\n         '));
await browser.close();
const bad = results.filter((result) => !result.ok);
console.log(`${site} browser: ${results.length - bad.length} passed, ${bad.length} failed`);
for (const { name, detail } of bad) console.log(`  FAILED ${name}\n         ${detail}`);
process.exit(bad.length ? 1 : 0);

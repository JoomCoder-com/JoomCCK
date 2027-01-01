// Drives the management app and the public pages in a real browser on one site: node tests/browser.mjs [site] [folder for pictures] [parts, such as forms,tags]
// It uses the Playwright of another project, so this one needs no copy: set PLAYWRIGHT_FROM to its package.json.
import { mkdirSync, readFileSync, rmdirSync, rmSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { dirname, resolve } from 'node:path';
import { PASSWORD } from './lib/browser.mjs';
import { folderOf, joomla, sql, sqlFile } from './lib/cli.mjs';
import { animation, film, pdf, photo, png, sound } from './lib/files.mjs';
import { forms6, uploads6, version6 } from './lib/version6.mjs';
import { world } from './lib/world.mjs';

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
/** Waits for what a page works out with the server, like a preview: how long that takes depends on the computer. */
const settles = async (test) => {
  for (const end = Date.now() + 9000; Date.now() < end; await new Promise((next) => { setTimeout(next, 100); })) if (await test()) return true;
  return false;
};

if (pictures) mkdirSync(pictures, { recursive: true });

// The full Chromium: the small headless one hangs on pictures of Joomla's admin template.
// The dev server is another address of this computer, and pages with changed answers may not ask it otherwise.
const browser = await chromium.launch({ channel: 'chromium', args: ['--disable-features=LocalNetworkAccessChecks'] });
const noise = [];
/** The address and the words of a server error: the console only says that there was one. */
const listen = (page) => page.on('response', async (response) => {
  if (response.status() < 500) return;
  const text = await response.text().catch(() => '');
  noise.push(`${response.status()} ${response.url()}: ${text.replace(/<(style|script)[\s\S]*?<\/\1>|<[^>]+>/g, ' ').replace(/\s+/g, ' ').slice(0, 500)}`);
});

async function open(viewport, colorScheme = 'light') {
  const context = await browser.newContext({ viewport, colorScheme, reducedMotion: 'reduce', acceptDownloads: true });
  const page = await context.newPage();
  page.setDefaultTimeout(9000);
  page.on('console', (message) => { if (['error', 'warning'].includes(message.type())) noise.push(`${message.text().slice(0, 200)} @ ${page.url()}`); });
  listen(page);
  page.on('pageerror', (error) => noise.push(`${error.message} @ ${page.url()}`));

  return page;
}

/** Accessibility rules of WCAG 2.1 A and AA, on our part of the page only: the fancy lists and the editor are Joomla's own, and the samples of own themes have the colours somebody chose. A picture, when a folder is given. */
async function look(page, name, part) {
  await page.addScriptTag({ path: axe });
  const found = await page.evaluate(async (selector) => {
    const { violations } = await window.axe.run({ include: [selector], exclude: ['.choices', '.tox', '[aria-labelledby="jcck-OWN_THEMES"] .jcck-theme-samples'] }, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'] });
    return violations.map((item) => `${item.id}: ${item.nodes.slice(0, 2).map((node) => node.html.slice(0, 120)).join(' | ')}`);
  }, part);
  check(`${name}: accessible`, found.length === 0, found.join('\n         '));
  const wide = await page.evaluate(() => document.documentElement.scrollWidth - innerWidth);
  check(`${name}: no sideways scroll`, wide <= 0, `${wide} px`);
  if (pictures) await page.screenshot({ path: `${pictures}/${name}.png`, timeout: 8000 }).catch(() => console.log('no picture:', name));
}

/** Logs in on our own page: Joomla's dashboard asks its update servers and keeps the session busy meanwhile. */
async function login(page) {
  await page.goto(admin);
  await page.fill('#mod-login-username', 'admin');
  await page.fill('#mod-login-password', PASSWORD);
  await page.click('#btn-login-submit');
  await page.locator(APP).getByRole('link', { name: 'New App' }).first().waitFor();
}

const save = (page) => page.click('button[type=submit].jcck-btn-primary');
const APP = '.jcck-app';

async function manage() {
  const page = await open({ width: 1360, height: 1000 });
  await login(page);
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
  await page.getByLabel('Records per page').fill('0');
  await page.getByRole('navigation', { name: 'On this page' }).getByRole('button', { name: 'Tags' }).click();
  check('the list of its parts leads to them', await page.evaluate(() => document.activeElement.textContent.trim()) === 'Tags' && await page.getByRole('heading', { name: 'Tags' }).isVisible());
  await save(page);
  await page.waitForSelector('.jcck-form-errors');
  check('a mistake is shown at its question, which gets the focus', await page.evaluate(() => { const { activeElement: input } = document; return input.getAttribute('aria-invalid') === 'true' && document.getElementById(input.getAttribute('aria-describedby').split(' ').at(-1)).textContent.trim() !== ''; }));
  check('and nothing covers it', await page.evaluate(() => { const box = document.activeElement.getBoundingClientRect(); return document.elementFromPoint(box.left + 20, box.top + box.height / 2) === document.activeElement; }));
  await look(page, 'app-form-refused', APP);
  await page.getByLabel('Records per page').fill('6');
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
  const typeTitle = page.locator('#jcck-type-title');
  await typeTitle.fill(`Dish ${stamp}`);
  await page.getByRole('button', { name: 'Add a field' }).click();
  await page.getByRole('button', { name: 'Number' }).click();
  await page.getByRole('textbox', { name: 'Label' }).fill('Minutes');
  await page.locator('section form button[type=submit]').first().click();
  await page.waitForSelector('code:has-text("minutes")');
  await page.getByRole('button', { name: 'Move Minutes up' }).click();
  await page.waitForFunction(() => document.querySelector('.jcck-list code')?.textContent === 'minutes');
  check('fields are added and moved', (await page.locator('.jcck-list code').allTextContents()).join() === 'minutes,course');
  check('what was typed in the settings below is still there', await typeTitle.inputValue() === `Dish ${stamp}`);
  await save(page);
  await page.waitForSelector('.jcck-saved:has-text("Saved")');
  check('and is saved', await page.getByRole('heading', { name: `Dish ${stamp}` }).isVisible() && await typeTitle.inputValue() === `Dish ${stamp}`);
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

/** The categories of an App: made, moved and set up in the app, then used on the website. */
async function categories() {
  const page = await open({ width: 1280, height: 1000 });
  await login(page);
  await page.goto(`${admin}#/apps/0`);
  await page.getByRole('textbox', { name: 'Title' }).fill(`Guide ${stamp}`);
  await save(page);
  await page.waitForURL(/#\/types\/\d+/);
  await page.goto(`${admin}#/apps`);
  await page.locator(`${APP} li`, { hasText: `Guide ${stamp}` }).getByRole('link', { name: 'Categories' }).click();
  await page.waitForSelector('text=This App has no categories yet');
  const appId = page.url().match(/apps\/(\d+)/)[1];
  await page.getByRole('button', { name: 'Add categories' }).click();
  await page.keyboard.type('Food & drink\n- Cafés\n- Restaurants\nMuseums\nParks');
  await look(page, 'categories-add', APP);
  await page.locator('form').getByRole('button', { name: 'Add categories' }).click();
  const rows = () => page.locator('.jcck-list > li').evaluateAll((items) => items.map((item) => '-'.repeat(Math.round((parseFloat(item.style.paddingInlineStart) - 1) / 1.75)) + item.querySelector('a').textContent).join());
  const becomes = (wanted) => page.waitForFunction((text) => [...document.querySelectorAll('.jcck-list > li')].map((item) => '-'.repeat(Math.round((parseFloat(item.style.paddingInlineStart) - 1) / 1.75)) + item.querySelector('a').textContent).join() === text, wanted).then(() => true, () => false);
  check('categories are added as a tree', await becomes('Food & drink,-Cafés,-Restaurants,Museums,Parks'), await rows());
  await page.getByRole('button', { name: 'Move Parks up' }).click();
  check('a button moves one up', await becomes('Food & drink,-Cafés,-Restaurants,Parks,Museums'), await rows());
  await page.getByRole('button', { name: 'Move Parks below the one before' }).click();
  check('or into the one before', await becomes('Food & drink,-Cafés,-Restaurants,-Parks,Museums'), await rows());
  await page.getByRole('button', { name: 'Move Cafés one level up' }).click();
  check('or out of it', await becomes('Food & drink,-Restaurants,-Parks,Cafés,Museums'), await rows());
  const row = (name) => page.locator('.jcck-list > li', { hasText: name });
  await row('Museums').dragTo(row('Restaurants'), { targetPosition: { x: 300, y: 3 } });
  check('it can be dragged between others', await becomes('Food & drink,-Museums,-Restaurants,-Parks,Cafés'), await rows());
  await row('Cafés').dragTo(row('Museums'), { targetPosition: { x: 300, y: 20 } });
  check('and into one', await becomes('Food & drink,-Museums,--Cafés,-Restaurants,-Parks'), await rows());
  await row('Food').dragTo(row('Cafés'), { targetPosition: { x: 300, y: 20 } });
  check('but not into what is below it', await rows() === 'Food & drink,-Museums,--Cafés,-Restaurants,-Parks', await rows());
  await look(page, 'categories', APP);
  await page.getByRole('searchbox').fill('caf');
  check('a search shows where the match is', await rows() === 'Food & drink,-Museums,--Cafés', await rows());
  await page.getByRole('searchbox').fill('');
  await row('Parks').getByRole('button', { name: 'Trash' }).click();
  await row('Parks').getByRole('button', { name: 'Delete for good' }).click();
  check('an empty one can be deleted', await becomes('Food & drink,-Museums,--Cafés,-Restaurants'), await rows());

  // ---- Its settings, with the picture chosen in Joomla's own dialog
  await page.getByRole('link', { name: 'Museums' }).click();
  await page.getByRole('textbox', { name: 'Description', exact: true }).fill('<p>Art, history and <em>more</em>.</p>');
  await page.locator('joomla-field-media .button-select').click();
  const dialog = page.frameLocator('dialog iframe, .modal.show iframe').first();
  await dialog.locator('.media-browser-item', { hasText: 'joomla_black.png' }).first().click();
  await look(page, 'category-form', APP);
  await page.locator('dialog, .modal.show').getByRole('button', { name: /select/i }).first().click();
  await page.waitForFunction(() => document.querySelector('joomla-field-media input')?.value.startsWith('images/joomla_black.png'));
  await save(page);
  await page.waitForSelector('text=Saved');
  await page.reload();
  await page.waitForSelector('joomla-field-media');
  check('the picture is chosen in the media manager and saved', (await page.locator('joomla-field-media input').first().inputValue()).startsWith('images/joomla_black.png'));
  await look(page, 'category-form-saved', APP);

  // ---- On the website
  const front = await open({ width: 1280, height: 900 });
  const list = `${base}/index.php?option=com_joomcck&view=records&app_id=${appId}`;
  await front.goto(`${base}/index.php?option=com_users&view=login`);
  await front.locator('.com-users-login #username').fill('admin');
  await front.locator('.com-users-login #password').fill(PASSWORD);
  await front.locator('.com-users-login button[type=submit]').click();
  await front.waitForSelector('text=Hi Admin');
  await front.goto(list);
  await look(front, 'site-categories', '.com-joomcck');
  await front.getByRole('link', { name: 'Food & drink' }).click();
  await front.waitForSelector('h1:has-text("Food & drink")');
  await front.locator('.jcck-header a').first().click();
  await front.waitForSelector('.jcck-form .jcck-input');
  const category = front.getByLabel('Category');
  check('a record starts in the open category', (await category.locator('option:checked').innerText()).includes('Food & drink'));
  await look(front, 'site-form-category', '.com-joomcck');
  await front.getByLabel('Title').first().fill('City museum');
  await category.selectOption({ label: 'Museums' });
  await front.getByRole('button', { name: 'Save' }).click();
  await front.waitForSelector('.jcck-record');
  await look(front, 'site-record-category', '.com-joomcck');
  await front.locator('.jcck-record-categories a').click();
  await front.waitForSelector('h1:has-text("Museums")');
  await look(front, 'site-category', '.com-joomcck');
  const phone = await open({ width: 390, height: 800 });
  await phone.goto(list);
  await look(phone, 'phone-categories', '.com-joomcck');
  await phone.goto(front.url());
  await look(phone, 'phone-category', '.com-joomcck');
  await page.goto(`${admin}#/apps/${appId}/categories`);
  await page.waitForSelector(`${APP} ul li`);
  await page.setViewportSize({ width: 390, height: 800 });
  await look(page, 'phone-manage-categories', APP);
  await page.setViewportSize({ width: 1280, height: 900 });
  await page.evaluate(() => { document.documentElement.dataset.bsTheme = 'dark'; document.documentElement.dataset.colorScheme = 'dark'; });
  await page.waitForTimeout(250);
  await look(page, 'dark-categories', APP);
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
    await page.waitForSelector('.jcck-form .jcck-input');
    if (title === 'Harbour concert') await look(page, 'site-form', '.com-joomcck');
    await page.getByLabel('Title').fill(title);
    await page.getByLabel('Day').fill(day);
    await page.getByLabel('Time').fill(hours);
    await page.getByLabel('Place').fill('Old town');
    await page.getByLabel('Price').fill('12.5');
    await page.getByRole('button', { name: 'Save' }).click();
    await page.waitForSelector(ok ? '.jcck-record' : '.jcck-form-errors a');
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
  await phone.getByRole('button', { name: 'Filters' }).click();
  check('and open with the button', await phone.getByRole('dialog', { name: 'Filters' }).getByLabel('Place').isVisible());
  await look(phone, 'phone-filters', '.com-joomcck');

  await page.goto(`${base}/index.php?option=com_joomcck&view=manage`);
  await page.waitForSelector(`${APP} ul li`);
  await look(page, 'site-manage', APP);
}

/** Pictures, sound, videos and files: chosen and sorted in the form, then looked at on the website. */
async function media() {
  const w = await world(site, results, 'bm');
  const made = await w.makeApp(`Media ${stamp}`);
  const ids = { appId: made.data.id, typeId: made.data.types[0] };
  await w.call('types.save', { id: ids.typeId, values: { title: 'Trip', state: '1', params: { submit_access: '2', autopublish: '1', default_access: '1' } } });
  for (const [type, label, params] of [
    ['image', 'Cover', { list_width: '640', list_height: '360', list_crop: '1', titles: '1', enlarge: ['record'] }],
    ['gallery', 'Pictures', { titles: '1', texts: '1', row_height: '160', style: 'rows' }], ['audio', 'Sound', { style: 'player', tags: ['artist'] }],
    ['video', 'Videos', { titles: '1', start: 'click' }], ['file', 'Papers', { titles: '1', in_record: ['size', 'text', 'downloads'] }],
  ]) await w.field(ids.typeId, type, label, { searchable: '0' }, params);

  const page = await open({ width: 1280, height: 1000 });
  await login(page);
  await page.goto(`${admin}#/types/${ids.typeId}`);
  await page.locator('.jcck-list li', { hasText: 'Pictures' }).locator('a, button').filter({ hasText: 'Pictures' }).first().click();
  await page.waitForSelector('text=Picture sizes');
  check('settings of the grid hide with rows', await page.getByLabel('Height of a row in pixels').isVisible() && await page.getByLabel('Width on the record page').isHidden());
  await look(page, 'field-form-gallery', APP);

  await page.goto(`${base}/index.php?option=com_users&view=login`);
  await page.locator('.com-users-login #username').fill('admin');
  await page.locator('.com-users-login #password').fill(PASSWORD);
  await page.locator('.com-users-login button[type=submit]').click();
  await page.waitForSelector('text=Hi Admin');
  await page.goto(`${base}/index.php?option=com_joomcck&view=form&app_id=${ids.appId}`);
  await page.getByLabel('Title').first().fill('A week at the sea');
  const area = (label) => page.locator(`[data-jcck-path="fields.${label.toLowerCase()}"]`);
  const file = (name, buffer, mimeType = 'application/octet-stream') => ({ name, mimeType, buffer });
  const names = (label) => area(label).locator('.jcck-file-name').allTextContents().then((all) => all.map((name) => name.trim()));
  const done = (label, count) => page.waitForFunction(([path, wanted]) => {
    const rows = [...document.querySelectorAll(`[data-jcck-path="${path}"] .jcck-file:not(.jcck-file-failed)`)];
    return rows.length === wanted && !rows.some((row) => row.querySelector('progress'));
  }, [`fields.${label.toLowerCase()}`, count]).then(() => true, () => false);

  await area('Pictures').locator('input[type=file]').setInputFiles([file('beach.png', png(1200, 800), 'image/png'), file('tower.jpg', photo(), 'image/jpeg'), file('wide.png', png(1600, 500), 'image/png'), file('notes.txt', Buffer.from('x'))]);
  check('several files upload at once', await done('Pictures', 3), (await names('Pictures')).join());
  check('a wrong one says why, and stays out', (await area('Pictures').locator('[role=alert]:visible').textContent()).includes('jpg, jpeg, png'));
  await look(page, 'site-form-files', '.com-joomcck');
  await area('Pictures').getByRole('button', { name: 'Remove: notes.txt' }).click();
  await area('Pictures').getByRole('button', { name: 'Move up: wide.png' }).click();
  check('the buttons sort and remove', (await names('Pictures')).join() === 'beach.png,wide.png,tower.jpg', (await names('Pictures')).join());
  check('and keep the focus', await page.evaluate(() => document.activeElement?.getAttribute('aria-label')) === 'Move up: wide.png');
  // Like a hand: grab, move over the first row, and let go.
  await area('Pictures').locator('li').nth(0).scrollIntoViewIfNeeded();
  await area('Pictures').locator('li').nth(2).locator('.jcck-file-preview').hover();
  await page.mouse.down();
  const target = await area('Pictures').locator('li').nth(0).boundingBox();
  await page.mouse.move(target.x + 120, target.y + target.height / 2 + 5, { steps: 6 });
  await page.mouse.move(target.x + 120, target.y + 6, { steps: 4 });
  await page.mouse.up();
  check('a picture can be dragged to its place', (await names('Pictures')).join() === 'tower.jpg,beach.png,wide.png', (await names('Pictures')).join());
  await area('Pictures').locator('li').first().getByLabel('Title').fill('The tower');
  await area('Pictures').locator('li').first().getByLabel('Description').fill('Seen from the harbour.');
  await area('Cover').locator('input[type=file]').setInputFiles(file('old.png', png(300, 300), 'image/png'));
  await done('Cover', 1);
  await area('Cover').locator('input[type=file]').setInputFiles(file('cover.png', png(1000, 700), 'image/png'));
  check('a new picture takes the place of the only one', await done('Cover', 1) && (await names('Cover')).join() === 'cover.png', (await names('Cover')).join());
  await page.evaluate(() => {
    const data = new DataTransfer();
    data.items.add(new File(['%PDF-1.4 plan'], 'dropped.pdf', { type: 'application/pdf' }));
    document.querySelector('#jcck-fields-papers').closest('.jcck-files').dispatchEvent(new DragEvent('drop', { bubbles: true, cancelable: true, dataTransfer: data }));
  });
  check('files can be dropped', await done('Papers', 1), (await names('Papers')).join());
  await area('Videos').getByRole('button', { name: 'Add a link' }).click();
  await page.keyboard.type('https://youtu.be/dQw4w9WgXcQ');
  await area('Videos').locator('input[type=file]').setInputFiles(file('own.mp4', film(), 'video/mp4'));
  await done('Videos', 2);

  // ---- The form waits for uploads that still run, and one that failed on the way is sent again
  let lost = 0;
  await page.route(/task=file\.upload/, async (route) => {
    if (lost++ === 0) return route.abort();
    await new Promise((resolve_) => { setTimeout(resolve_, 700); });
    return route.continue();
  });
  await area('Sound').locator('input[type=file]').setInputFiles([file('one.mp3', sound('One', 'The Band'), 'audio/mpeg'), file('two.mp3', sound('Two', 'The Band'), 'audio/mpeg')]);
  await page.getByRole('button', { name: 'Save' }).click();
  check('the form waits for the uploads', (await page.locator('jcck-errors [role=status]').textContent()).includes('still uploading'), await page.locator('jcck-errors [role=status]').textContent());
  await page.waitForSelector('.jcck-record');
  check('and is sent when they are done', lost >= 3 && await page.locator('.jcck-tracks li').count() === 2, String(lost));
  // The browser itself tells about the request that was cut off for this test.
  noise.splice(0, noise.length, ...noise.filter((line) => !line.includes('ERR_FAILED')));

  // ---- On the website
  const guest = await open({ width: 1280, height: 1000 });
  await guest.goto(page.url());
  await guest.locator('.jcck-gallery').scrollIntoViewIfNeeded();
  await guest.locator('.jcck-gallery img').first().evaluate((image) => image.complete || new Promise((resolve_) => { image.onload = resolve_; }));
  await look(guest, 'site-record-media', '.com-joomcck');
  const heights = await guest.locator('.jcck-gallery img').evaluateAll((images) => images.map((image) => Math.round(image.getBoundingClientRect().height)));
  check('the pictures of a row are equally high', Math.max(...heights) - Math.min(...heights) <= 2, heights.join());
  const link = guest.locator('.jcck-gallery a').nth(1);
  await link.click();
  await guest.waitForSelector('dialog.jcck-viewer[open]');
  await guest.locator('dialog img').evaluate((image) => image.complete || new Promise((resolve_) => { image.onload = resolve_; }));
  check('a click opens the large picture', (await guest.locator('.jcck-viewer-place').textContent()) === '2 of 3' && await guest.locator('dialog img').evaluate((image) => image.naturalWidth) === 1200, await guest.locator('.jcck-viewer-place').textContent());
  await look(guest, 'site-viewer', 'dialog');
  await guest.keyboard.press('ArrowLeft');
  check('the arrow keys go through the gallery', (await guest.locator('.jcck-viewer-title').textContent()) === 'The tower' && (await guest.locator('.jcck-viewer-about').textContent()).includes('Seen from the harbour.'));
  await guest.keyboard.press('Escape');
  check('Esc closes it, and the focus goes back', await guest.locator('dialog.jcck-viewer[open]').count() === 0 && await link.evaluate((element) => element === document.activeElement));
  const asked = [];
  await guest.route(/youtube/, (route) => { asked.push(route.request().url()); return route.fulfill({ contentType: 'text/html', body: '<p>Player</p>' }); });
  check('no other website is asked before a click', asked.length === 0 && await guest.locator('.jcck-videos iframe').count() === 0);
  await guest.locator('.jcck-video-ask').click();
  await guest.waitForSelector('.jcck-videos iframe');
  await guest.waitForTimeout(200);
  check('the player of the other website loads after it', asked[0]?.startsWith('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1'), asked.join());
  await guest.locator('.jcck-track-title').nth(1).click();
  check('a title in the list plays', await guest.locator('.jcck-audio audio').evaluate((player) => player.src) === await guest.locator('.jcck-track-title').nth(1).evaluate((item) => item.href) && await guest.locator('.jcck-track-title').nth(1).getAttribute('aria-current') === 'true');
  const list = `${base}/index.php?option=com_joomcck&view=records&app_id=${ids.appId}`;
  await guest.goto(list);
  await guest.locator('.jcck-card-cover img').evaluate((image) => image.complete || new Promise((resolve_) => { image.onload = resolve_; }));
  await look(guest, 'site-cards-cover', '.com-joomcck');
  const phone = await open({ width: 390, height: 800 });
  await phone.goto(page.url());
  await look(phone, 'phone-record-media', '.com-joomcck');
  await page.goto(`${page.url().includes('?') ? list : list}`);
  await page.locator('.jcck-card-title a').click();
  await page.locator('.jcck-actions a').first().click();
  await page.waitForSelector('.jcck-form .jcck-input');
  await page.setViewportSize({ width: 390, height: 800 });
  await look(page, 'phone-form-files', '.com-joomcck');
}

/** The form of a record: mistakes, keys, Joomla's own parts, own scripts, and every style in light and dark. */
/** The examples of docs/forms.md have to work as they stand there. */
async function examples() {
  const w = await world(site, results, 'bx');
  const made = (await w.makeApp(`Examples ${stamp}`)).data;
  const [appId, typeId] = [made.id, made.types[0]];
  await w.call('types.save', { id: typeId, values: { title: 'Home', state: '1', params: { submit_access: '2', autopublish: '1', default_access: '1' } } });
  for (const [type, label, params] of [['number', 'Price', { min: '5', max: '150' }], ['number', 'Fee', {}], ['select', 'Kind', { options: 'flat\nhouse', look: 'list' }], ['text', 'Garden', {}]]) {
    await w.field(typeId, type, label, { required: label === 'Garden' ? '1' : '0', description: label === 'Garden' ? 'How large it is.' : '' }, params);
  }
  const alias = (await w.call('apps.list')).data.find((row) => row.id === appId).alias;
  const text = readFileSync(new URL('../docs/forms.md', import.meta.url), 'utf8').replaceAll('\r\n', '\n');
  const blocks = [...text.matchAll(/```(\w+)\n([\s\S]*?)```/g)].map(([, language, code]) => ({ language, code }));
  const block = (language, part) => blocks.find((one) => one.language === language && one.code.includes(part)).code;
  const base7 = `${folderOf(site)}/templates/cassiopeia/html/com_joomcck`;
  const theme = `doc${stamp}`;
  const put = (path, code) => { mkdirSync(dirname(`${base7}/${path}`), { recursive: true }); writeFileSync(`${base7}/${path}`, code); };
  put(`apps/${alias}/fields/price/input.js`, block('js', 'type="range"'));
  put(`apps/${alias}/fields/fee/input.js`, block('js', 'inputs.number'));
  put(`apps/${alias}/form/parts/field.js`, block('js', 'useField(props)'));
  put(`apps/${alias}/form/fields.php`, block('php', '<jcck-field name="title">'));
  put(`themes/${theme}/theme.json`, block('json', 'based_on'));

  try {
    await sql(site, `UPDATE jc7_joomcck_apps SET params = JSON_SET(params, '$.theme', '${theme}', '$.color_mode', 'light') WHERE id = ${appId}`);
    const page = await open({ width: 1280, height: 1000 });
    await logIn(page);
    const url = `${base}/index.php?option=com_joomcck&view=form&app_id=${appId}&type_id=${typeId}`;
    // The settings of a field have no conditions yet, so this one is added on the way.
    await page.route(/view=form/, async (route) => {
      const answer = await route.fetch();
      await route.fulfill({ response: answer, body: (await answer.text()).replace(/"fields\.garden":\{/, '$&"when":["is","fields.kind",["house"]],') });
    });
    await page.goto(url);
    await page.waitForSelector('[data-jcck-path="fields.fee"] .jcck-button');
    const field = (path) => page.locator(`[data-jcck-path="${path}"]`);
    check('the layout of the docs places two questions', await page.locator('.row .col-md-8 [data-jcck-path=title]').count() === 1 && await page.locator('.row .col-md-4 [data-jcck-path="fields.price"]').count() === 1);
    check('and the others follow, once each', await page.locator('jcck-fields [data-jcck-path="fields.fee"]').count() === 1 && await field('title').count() === 1);
    check('the theme of the docs is used', await page.evaluate(() => getComputedStyle(document.querySelector('.com-joomcck')).getPropertyValue('--jcck-radius').trim()) === '0.75rem' && (await page.evaluate(() => getComputedStyle(document.querySelector('.jcck-button-primary')).backgroundColor)) === 'rgb(77, 91, 31)');
    await field('fields.price').locator('input[type=range]').fill('55');
    check('the slider of the docs answers', await field('fields.price').locator('output').innerText() === '55');
    await field('fields.fee').getByRole('button', { name: 'Free' }).click();
    check('ours can be wrapped', await field('fields.fee').locator('input').inputValue() === '0');

    check('a question waits for its condition', !(await field('fields.garden').isVisible()));
    await field('fields.kind').getByText('house').click();
    check('and appears with it', await field('fields.garden').isVisible());
    await page.getByLabel('Title').fill('A home');
    await page.getByRole('button', { name: 'Save' }).click();
    await page.waitForSelector('#jcck-fields-garden-error');
    const [mistake, help] = await Promise.all(['error', 'help'].map((name) => page.locator(`#jcck-fields-garden-${name}`).boundingBox()));
    check('the own part puts the help last', mistake.y < help.y, JSON.stringify([mistake, help]));
    await look(page, 'form-examples', '.com-joomcck');
    await field('fields.garden').locator('input').fill('Large');
    await page.getByRole('button', { name: 'Save' }).click();
    await page.waitForSelector('.jcck-record');
    const saved = await page.locator('.jcck-record').innerText();
    check('and all of it is saved', ['55', 'house', 'Large'].every((part) => saved.includes(part)), saved);
  } finally {
    rmSync(`${base7}/apps/${alias}`, { recursive: true, force: true });
    rmSync(`${base7}/themes/${theme}`, { recursive: true, force: true });
    for (const name of ['/apps', '/themes', '']) try { rmdirSync(base7 + name); } catch { /* not empty */ }
  }
}

async function logIn(page) {
  await page.goto(`${base}/index.php?option=com_users&view=login`);
  await page.locator('.com-users-login #username').fill('admin');
  await page.locator('.com-users-login #password').fill(PASSWORD);
  await page.locator('.com-users-login button[type=submit]').click();
  await page.waitForSelector('text=Hi Admin');
}

async function forms() {
  const w = await world(site, results, 'bf');
  // Not with the stamp: the part about tags counts those.
  const trip = `Trip ${[...stamp].reverse().join('')}`;
  const made = (await w.makeApp(`Forms ${stamp}`)).data;
  const [appId, typeId] = [made.id, made.types[0]];
  await w.call('types.save', { id: typeId, values: { title: 'Visit', state: '1', params: { submit_access: '2', autopublish: '1', default_access: '1', tags_access: '1' } } });
  const countries = ['Algeria', 'Égypte', 'France', 'Libya', 'Mauritania', 'Morocco', 'Senegal', 'Spain', 'Tunisia'].join('\n');
  for (const [type, label, extra, params] of [
    ['text', 'City', { required: '1', description: 'Where it was.' }, { maxlength: '20' }], ['number', 'Price', {}, { min: '1', max: '500', decimals: '2', prefix: '€ ' }], ['date', 'Day'], ['email', 'Contact'],
    ['select', 'Mood', { required: '1' }, { options: 'good | Good\nbad | Bad' }], ['select', 'Season', {}, { options: 'spring\nsummer', look: 'buttons' }], ['select', 'Month', {}, { options: 'may\njune', look: 'select' }],
    ['select', 'Countries', {}, { options: countries, multiple: '1', look: 'search' }], ['url', 'Links', {}, { max: '3', labels: '1' }], ['textarea', 'Notes'], ['html', 'Story'], ['image', 'Picture', {}, { source: 'media' }],
    ['text', 'Own'], ['text', 'Broken'],
  ]) {
    const answer = await w.field(typeId, type, label, extra, params);
    if (answer.status !== 200) throw new Error(`${label}: ${answer.raw}`);
  }

  // ---- Own scripts, as somebody would write them without a build tool
  const alias = (await w.call('apps.list')).data.find((row) => row.id === appId).alias;
  const folder = `${folderOf(site)}/templates/cassiopeia/html/com_joomcck/apps/${alias}`;
  const script = (name, text) => { mkdirSync(`${folder}/fields/${name}`, { recursive: true }); writeFileSync(`${folder}/fields/${name}/input.js`, text); };
  script('own', `import { ref } from '@joomcck/vue';
    import { useForm } from '@joomcck/forms';
    export default {
      props: ['path', 'input', 'modelValue', 'attrs'], emits: ['update:modelValue'],
      setup() { return { presses: ref(0), form: useForm() }; },
      template: '<button type="button" class="own" :id="attrs.id" @click="presses++; $emit(\\'update:modelValue\\', \\'pressed \\' + presses)">{{ modelValue || form.text("add") }}</button>',
    };`);
  script('broken', 'export const nothing = 1;');

  try {
    const page = await open({ width: 1280, height: 1000 });
    await logIn(page);
    const url = `${base}/index.php?option=com_joomcck&view=form&app_id=${appId}&type_id=${typeId}`;
    const start = async (who = page) => { await who.goto(url); await who.waitForSelector('.jcck-form .tox-edit-area, .jcck-form .own'); await who.waitForSelector('.jcck-form .tox-edit-area'); };
    const button = page.getByRole('button', { name: 'Save' });
    const field = (path) => page.locator(`[data-jcck-path="${path}"]`);
    const focused = () => page.evaluate(() => document.activeElement?.id || document.activeElement?.className);
    await start();
    check('an own script draws its field, with a template and our tools', await page.locator('.own').innerText() === 'Add another', await field('fields.own').innerHTML());
    check('one that does not work leaves ours', await field('fields.broken').locator('input').isVisible() && noise.some((line) => line.includes('fields/broken/input.js')), await field('fields.broken').innerHTML());
    noise.splice(0, noise.length, ...noise.filter((line) => !line.includes('fields/broken/input.js')));
    rmSync(`${folder}/fields/broken`, { recursive: true });

    // ---- Mistakes
    await field('fields.price').locator('input').fill('9.555');
    await button.click();
    await page.waitForSelector('.jcck-form-errors a');
    check('the first mistake gets the focus', await focused() === 'jcck-title', await focused());
    check('all of them are listed with links', (await page.locator('.jcck-form-errors a').allInnerTexts()).join() === 'Title,City,Price,Mood', (await page.locator('.jcck-form-errors a').allInnerTexts()).join());
    check('and said to people who do not see it', (await page.locator('jcck-errors [role=status]').textContent()).includes('Not saved'));
    const city = field('fields.city').locator('input');
    check('a field names its help and its mistake', await city.getAttribute('aria-describedby') === 'jcck-fields-city-help jcck-fields-city-error' && await city.getAttribute('aria-invalid') === 'true' && (await page.locator('#jcck-fields-city-error').innerText()).includes('City'));
    await look(page, 'form-mistakes', '.com-joomcck');
    await page.locator('.jcck-form-errors a', { hasText: 'City' }).click();
    check('a link of the list leads to the field', await focused() === 'jcck-fields-city', await focused());
    await page.keyboard.type('Rabat');
    check('the message goes while the answer is typed', await page.locator('#jcck-fields-city-error').count() === 0 && await city.getAttribute('aria-invalid') === null);

    // ---- A message that appears moves the page: the click still counts
    await field('fields.price').locator('input').fill('9.50');
    await field('fields.contact').locator('input').fill('nobody');
    await field('fields.mood').getByText('Good').click();
    await page.locator('#jcck-fields-contact-error').waitFor().catch(() => {});
    check('a click counts while a message appears', await field('fields.mood').getByLabel('Good').isChecked() && await page.locator('#jcck-fields-contact-error').isVisible());
    await field('fields.contact').locator('input').fill('me@example.com');

    // ---- With the keyboard only
    const box = page.getByRole('combobox', { name: 'Countries' });
    await box.focus();
    await page.keyboard.type('egy');
    check('the list finds words without their accents', await box.getAttribute('aria-expanded') === 'true' && (await field('fields.countries').getByRole('option').allInnerTexts()).join() === 'Égypte', (await field('fields.countries').getByRole('option').allInnerTexts()).join());
    await page.keyboard.press('ArrowDown');
    check('the active choice is told', await box.getAttribute('aria-activedescendant') === 'jcck-fields-countries-option-0');
    await page.keyboard.press('Enter');
    for (const key of ['ArrowDown', 'ArrowDown', 'Enter', 'Escape']) await page.keyboard.press(key);
    check('two are chosen, and Escape closes the list', (await field('fields.countries').locator('.jcck-picked li').count()) === 2 && await box.getAttribute('aria-expanded') === 'false');
    await page.keyboard.press('Shift+Tab');
    await page.keyboard.press('Space');
    check('one is taken away again, and the focus stays', (await field('fields.countries').locator('.jcck-picked li').count()) === 1 && await focused() === 'jcck-fields-countries', await focused());
    await field('fields.season').getByLabel('spring').focus();
    await page.keyboard.press('ArrowRight');
    check('the arrows move between buttons', await field('fields.season').getByLabel('summer').isChecked());
    await field('fields.season').getByRole('button', { name: 'No answer' }).click();
    check('an answer can be taken back', !(await field('fields.season').getByLabel('summer').isChecked()));

    // ---- Rows
    const links = field('fields.links');
    await links.getByLabel('Address').fill('https://one.example');
    await links.getByRole('button', { name: 'Add another' }).click();
    check('a new row gets the focus', await focused() === 'jcck-fields-links-1-url', await focused());
    await page.keyboard.type('two.example');
    await links.getByRole('button', { name: 'Add another' }).click();
    check('no more rows than allowed', await links.getByRole('button', { name: 'Add another' }).count() === 0 && await links.locator('.jcck-rows-row').count() === 3);
    await page.getByLabel('Title').fill('A visit');
    await button.click();
    await page.waitForSelector('#jcck-fields-links-1-url-error');
    check('a mistake in a row is shown there', await focused() === 'jcck-fields-links-1-url', await focused());
    await links.locator('#jcck-fields-links-1-url').fill('https://two.example');
    await links.getByRole('button', { name: 'Move up: Entry 2' }).click();
    check('rows change places', await links.locator('#jcck-fields-links-0-url').inputValue() === 'https://two.example');

    // ---- Joomla's own parts
    await page.frameLocator('.jcck-editor iframe').locator('body').fill('Written in the editor');
    await field('fields.picture').locator('joomla-field-media').evaluate((element) => element.setValue('images/joomla_black.png'));
    await field('fields.picture').getByLabel(/What the picture shows/).fill('The logo');
    await page.locator('.own').click();
    await page.getByRole('combobox', { name: 'Tags' }).fill(trip);

    // ---- The session got a new token meanwhile: the form tries again by itself
    let sent = 0;
    await page.route(/task=record\.save/, (route) => (sent++ ? route.continue() : route.continue({ headers: { ...route.request().headers(), 'x-csrf-token': '0'.repeat(32) } })));
    await button.click();
    await page.waitForSelector('.jcck-record');
    const text = await page.locator('.jcck-record').innerText();
    check('everything arrives, also what was typed last', sent === 2 && ['A visit', 'Rabat', '€ 9.50', 'Good', 'Written in the editor', 'pressed 1', `${trip}`].every((part) => text.includes(part)) && await page.locator('.jcck-record img[alt="The logo"]').count() === 1, `${sent} ${text}`);
    noise.splice(0, noise.length, ...noise.filter((line) => !line.includes('403')));

    // ---- Logged out in another tab: nothing that was typed is lost
    await start();
    await page.getByLabel('Title').fill('Kept');
    await city.fill('Fes');
    await field('fields.mood').getByText('Bad').click();
    const cookies = await page.context().cookies();
    await page.context().clearCookies();
    await button.click();
    await page.waitForSelector('.jcck-form-errors p');
    check('after logging out, the form says so and keeps everything', (await page.locator('.jcck-form-errors').innerText()).length > 20 && await page.getByLabel('Title').inputValue() === 'Kept', await page.locator('.jcck-form-errors').innerText());
    noise.splice(0, noise.length, ...noise.filter((line) => !line.includes('403')));
    await page.context().clearCookies();
    await page.context().addCookies(cookies);

    // ---- Every style, in light and dark
    for (const [theme, mode] of ['clean', 'soft', 'compact', 'underline'].flatMap((name) => [[name, 'light'], [name, 'dark']])) {
      await sql(site, `UPDATE jc7_joomcck_apps SET params = JSON_SET(params, '$.theme', '${theme}', '$.color_mode', '${mode}') WHERE id = ${appId}`);
      await start();
      await field('fields.contact').locator('input').fill('nobody');
      await field('fields.mood').getByText('Good').click();
      await page.waitForSelector('#jcck-fields-contact-error');
      await look(page, `form-${theme}-${mode}`, '.com-joomcck');
      const weak = await page.evaluate(contrasts);
      check(`${theme}, ${mode}: edges and messages stand out`, weak.length === 0, weak.join(', '));
    }
    await page.setViewportSize({ width: 360, height: 800 });
    await look(page, 'phone-form', '.com-joomcck');
    const small = await page.evaluate(() => [...document.querySelectorAll('.jcck-form :is(.jcck-control, .jcck-button, .jcck-choice)')].filter((element) => element.offsetParent && element.getBoundingClientRect().height < 40).map((element) => element.outerHTML.slice(0, 90)));
    check('everything is large enough for a finger', small.length === 0, small.join(' | '));
  } finally {
    rmSync(folder, { recursive: true, force: true });
    for (const name of ['com_joomcck/apps', 'com_joomcck']) try { rmdirSync(`${folderOf(site)}/templates/cassiopeia/html/${name}`); } catch { /* not empty */ }
  }
}

/** Runs in the page: which edges and texts of the form have too little contrast with what is around them. */
function contrasts(inside = '.jcck-form-box') {
  const canvas = Object.assign(document.createElement('canvas'), { width: 1, height: 1 }).getContext('2d', { willReadFrequently: true });
  const root = document.querySelector('.com-joomcck');
  const mix = (...colors) => {
    canvas.fillStyle = '#fff';
    canvas.fillRect(0, 0, 1, 1);
    for (const color of colors) { canvas.fillStyle = color; canvas.fillRect(0, 0, 1, 1); }
    return [...canvas.getImageData(0, 0, 1, 1).data].slice(0, 3);
  };
  const light = (rgb) => rgb.map((part) => part / 255).map((part) => (part <= 0.04045 ? part / 12.92 : ((part + 0.055) / 1.055) ** 2.4)).reduce((sum, part, i) => sum + part * [0.2126, 0.7152, 0.0722][i], 0);
  const ratio = (one, two) => { const [low, high] = [light(one), light(two)].sort((a, b) => a - b); return (high + 0.05) / (low + 0.05); };
  const probe = root.appendChild(document.createElement('i'));
  const value = (name) => { probe.style.color = `var(--jcck-${name})`; return getComputedStyle(probe).color; };
  const under = [];
  for (let element = document.querySelector(inside); element; element = element.parentElement) under.unshift(getComputedStyle(element).backgroundColor);
  const surface = mix(...under);
  const control = document.querySelector(`${inside} input.jcck-control`);
  const box = getComputedStyle(control);
  const found = [
    ['border of a field', ratio(mix(...under, box.borderBottomColor), surface), 3], ['focus', ratio(mix(...under, value('focus')), surface), 3],
    ['danger', ratio(mix(...under, value('danger')), surface), 4.5], ['muted', ratio(mix(...under, value('muted')), surface), 4.5],
    ['text in a field', ratio(mix(...under, box.backgroundColor, box.color), mix(...under, box.backgroundColor)), 4.5],
    ['text on the accent', ratio(mix(value('accent-text')), mix(value('accent'))), 4.5],
  ].filter(([, is, wanted]) => is < wanted);
  probe.remove();
  return found.map(([name, is, wanted]) => `${name} ${is.toFixed(2)} of ${wanted}`);
}

/** The upgrade from version 6, from the notice on the first page to taking it back. */
async function upgrade() {
  const page = await open({ width: 1280, height: 1000 });
  // A run before this one may have stopped half way.
  await joomla(site, ['joomcck:upgrade', '--undo'], 'yes\n');
  uploads6.write(site);
  forms6.write(site);
  const loaded = await sqlFile(site, version6(1, 30));
  if (loaded.code) throw new Error(`The data of version 6 could not be loaded: ${loaded.text}`);
  await login(page);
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
  await front.goto(`${base}/index.php?option=com_users&view=login`);
  await front.locator('.com-users-login #username').fill('admin');
  await front.locator('.com-users-login #password').fill(PASSWORD);
  await front.locator('.com-users-login button[type=submit]').click();
  await front.waitForLoadState();
  await front.goto(`${base}/index.php?option=com_joomcck&view=form&app_id=900001&type_id=900001`);
  await front.locator('.jcck-tabs .fa-house').waitFor();
  check('the groups of version 6 are tabs with icons', await front.locator('.jcck-tabs button:visible').allInnerTexts().then((all) => all.map((one) => one.trim()).join()) === 'Your home,Contact,Inside,Search engines,Publishing');
  await look(front, 'upgrade-form', '.com-joomcck');
  await front.getByRole('tab', { name: 'Inside' }).click();
  await look(front, 'upgrade-form-group', '.com-joomcck');
  await page.goto(`${admin}#/types/900001/forms/main`);
  await page.locator('.jcck-part').first().waitFor();
  await look(page, 'upgrade-form-builder', APP);
  await page.goto(`${admin}#/upgrade`);
  await page.locator(`${APP} summary`).click();
  await page.getByRole('button', { name: 'Remove the copied data' }).click();
  await page.waitForSelector('button:has-text("Start the upgrade")');
  await sql(site, 'DROP TABLE jc7_js_res_sections, jc7_js_res_types, jc7_js_res_fields, jc7_js_res_fields_group, jc7_js_res_record, jc7_js_res_moderators, jc7_js_res_categories, jc7_js_res_record_category, jc7_js_res_files, jc7_js_res_tags, jc7_js_res_tags_history, jc7_js_res_vote');
  uploads6.remove(site);
  forms6.remove(site);
}

async function tags() {
  const page = await open({ width: 1280, height: 900 });
  await login(page);
  const w = await world(site, results, 'bt');
  const made = (await w.makeApp(`Notes ${stamp}`)).data;
  const [appId, typeId] = [made.id, made.types[0]];
  await w.call('filters.save', { appId, values: { state: '1' }, layout: { blocks: ['search', 'tag', 'sort'].map((path) => ({ is: 'input', path })) } });
  await w.call('types.save', { id: typeId, values: { title: `Note ${stamp}`, state: '1', params: { submit_access: '2', autopublish: '1', tags_access: '1', tags_size: 'records', tags_number: 'both', rating_access: '2', rating_own: '1', rating_lines: 'Price\nService' } } });
  const front = await page.context().newPage();
  listen(front);
  front.setDefaultTimeout(9000);
  front.on('console', (message) => { if (['error', 'warning'].includes(message.type())) noise.push(`${message.text().slice(0, 200)} @ ${front.url()}`); });
  await front.goto(`${base}/index.php?option=com_users&view=login`);
  await front.locator('.com-users-login #username').fill('admin');
  await front.locator('.com-users-login #password').fill(PASSWORD);
  await front.locator('.com-users-login button[type=submit]').click();
  await front.waitForLoadState();

  const write = async (title, words) => {
    await front.goto(`${base}/index.php?option=com_joomcck&view=form&app_id=${appId}&type_id=${typeId}`);
    await front.getByLabel('Title').fill(title);
    const box = front.getByRole('combobox', { name: 'Tags' });
    for (const word of words) { await box.fill(word); await front.waitForTimeout(400); await box.press('Enter'); }
    return box;
  };
  const box = await write('Bread', [`Baking ${stamp}`, `Slow ${stamp}`]);
  check('and the list does not hide the rest of the form', await box.getAttribute('aria-expanded') === 'false');
  check('typed tags are chosen', await front.locator('.jcck-picked li').count() === 2, await front.locator('.jcck-picked').innerText());
  await look(front, 'tags-form', '.com-joomcck');
  await front.locator('form button[type=submit].jcck-button-primary').click();
  await front.waitForSelector('.jcck-tag');
  await write('Cake', []);
  await box.fill('bak');
  const offer = front.getByRole('option', { name: `Baking ${stamp}`, exact: true });
  await offer.waitFor();
  await offer.click();
  await front.locator('form button[type=submit].jcck-button-primary').click();
  await front.waitForSelector('.jcck-tag');
  check('a suggestion can be chosen', (await front.locator('.jcck-tag-list').first().innerText()).includes(`Baking ${stamp}`));

  // ---- Stars
  const price = front.getByLabel('Price', { exact: true });
  const area = await price.boundingBox();
  await price.hover({ position: { x: area.width * 0.6, y: area.height / 2 } });
  await look(front, 'rating-choose', '.com-joomcck');
  await price.click({ position: { x: area.width * 0.6, y: area.height / 2 } });
  check('a click on the third star is three', await price.inputValue() === '3' && await price.getAttribute('aria-valuetext') === '3 of 5 stars', await price.inputValue());
  await price.press('ArrowRight');
  check('and the keyboard works', await price.inputValue() === '4');
  await front.getByLabel('Service').click({ position: { x: area.width - 5, y: area.height / 2 } });
  await front.getByRole('button', { name: 'Rate', exact: true }).click();
  await front.waitForSelector('text=Thank you for your rating');
  check('the result has the stars', (await front.locator('.jcck-rating-result').innerText()).replace(/\s+/g, ' ').includes('4.5 1 rating'), await front.locator('.jcck-rating-result').innerText());
  await front.locator('.jcck-rate summary').click();
  await look(front, 'rating-result', '.com-joomcck');

  // ---- On the page
  await front.locator('.jcck-tag-tools summary').click();
  const more = front.locator('.jcck-tag-tools input.choices__input--cloned');
  // A suggestion under the mouse would be taken instead of the typed word.
  await front.mouse.move(2, 2);
  await more.fill(`Sweet ${stamp}`);
  await front.waitForTimeout(400);
  await more.press('Enter');
  await front.locator('.jcck-tag-tools').getByRole('button', { name: 'Add tags' }).click();
  await front.waitForSelector(`.jcck-tag-list a:has-text("Sweet ${stamp}")`);
  await front.locator('.jcck-tag-tools summary').click();
  await look(front, 'tags-record', '.com-joomcck');
  await front.getByRole('button', { name: `Remove the tag Sweet ${stamp}` }).click();
  await front.waitForLoadState();
  check('a tag can be taken off on the page', await front.locator(`.jcck-tag-list a:has-text("Sweet ${stamp}")`).count() === 0 && await front.locator(`.jcck-tag-list a:has-text("Baking ${stamp}")`).count() === 1);
  await front.locator(`.jcck-tag-list a:has-text("Baking ${stamp}")`).click();
  await front.waitForSelector('.jcck-chosen');
  check('a tag opens its records', await front.locator('.jcck-card').count() === 2);
  await look(front, 'tags-list', '.com-joomcck');
  await front.setViewportSize({ width: 390, height: 800 });
  await look(front, 'tags-list-phone', '.com-joomcck');

  // ---- The people who manage them
  await page.locator(APP).getByRole('link', { name: 'Ratings', exact: true }).click();
  await page.locator(`${APP} h2:text-is("Ratings")`).waitFor();
  await page.locator(APP).getByRole('searchbox').fill('Cake');
  await page.keyboard.press('Enter');
  await page.waitForFunction(() => { const rows = [...document.querySelectorAll('.jcck-list li')]; return rows.length > 0 && rows.every((row) => row.textContent.includes('Cake')); });
  const rows = await page.locator('.jcck-list li').count();
  await page.locator('.jcck-list li', { hasText: `Notes ${stamp}` }).first().getByRole('checkbox').check();
  await look(page, 'ratings-manage', APP);
  await page.getByRole('button', { name: 'Delete for good' }).click();
  await page.getByRole('button', { name: 'Delete for good' }).click();
  await page.waitForFunction((before) => document.querySelectorAll('.jcck-list li').length === before - 1, rows);
  check('a rating can be deleted', true);
  await page.locator(APP).getByRole('link', { name: 'Tags', exact: true }).click();
  await page.locator(`${APP} h2:text-is("Tags")`).waitFor();
  await page.locator(APP).getByRole('searchbox').fill(stamp);
  await page.keyboard.press('Enter');
  await page.waitForFunction(() => document.querySelectorAll('.jcck-list li').length === 3);
  const row = (name) => page.locator('.jcck-list li', { hasText: `${name} ${stamp}` });
  await row('Slow').getByRole('button', { name: /Rename/ }).click();
  await page.keyboard.type(`Patient ${stamp}`);
  await page.keyboard.press('Enter');
  await row('Patient').waitFor();
  await row('Patient').getByRole('checkbox').check();
  await row('Baking').getByRole('checkbox').check();
  await page.getByRole('button', { name: 'Merge', exact: true }).click();
  await look(page, 'tags-manage', APP);
  await page.locator('form').getByRole('button', { name: 'Merge', exact: true }).click();
  await page.waitForFunction(() => document.querySelectorAll('.jcck-list li').length === 2);
  check('merging keeps the one with more records', await row('Baking').count() === 1 && (await row('Baking').innerText()).includes('2'), await page.locator('.jcck-list').innerText());
  await page.getByRole('button', { name: 'Add tags' }).click();
  await page.keyboard.type(`Quick ${stamp}`);
  await look(page, 'tags-add', APP);
  await page.locator('form').getByRole('button', { name: 'Add tags' }).click();
  await row('Quick').waitFor();
  await row('Quick').getByRole('checkbox').check();
  await page.getByRole('button', { name: 'Delete for good' }).click();
  await page.locator('section').getByRole('button', { name: 'Delete for good' }).last().click();
  await row('Quick').waitFor({ state: 'detached' });
  check('a tag can be added and deleted', await row('Baking').count() === 1);
}

/** Arranges a form with the mouse and the keyboard, and fills it in on the website. */
async function builder() {
  const w = await world(site, results, 'bb');
  const ids = await w.homes('Builder');
  const page = await open({ width: 1500, height: 1000 });
  await login(page);
  const part = (key) => page.locator(`[data-part="${key}"]`);
  const row = (key) => part(key).locator('.jcck-part-row').first();
  const order = () => page.locator('.jcck-part').evaluateAll((all) => all.map((one) => one.dataset.part.replace(/^part-\d+$/, '#').replace('fields.', '')).join(' '));
  const focused = () => page.evaluate(() => document.activeElement?.getAttribute('aria-label') ?? document.activeElement?.textContent.trim().slice(0, 80));
  const add = async (kind) => { await page.getByRole('button', { name: 'Add a part' }).click(); await page.locator('#jcck-palette button', { hasText: kind }).click(); };
  const preview = page.frameLocator('.jcck-preview iframe');
  const field = (path) => preview.locator(`[data-jcck-path="${path}"]`);

  await page.goto(`${admin}#/types/${ids.typeId}`);
  await page.getByRole('link', { name: 'Main form' }).click();
  await field('fields.city').waitFor();
  check('the builder shows the form as the website does', await order() === '# title categories city about price garden free_from kind contact website secret tags # # state access featured # publish_up publish_down' && await field('fields.price').innerText().then((text) => text.includes('Price')), await order());
  check('a box is named by its words', (await page.locator('.jcck-part-name').allInnerTexts()).some((text) => text.includes('Box: Publishing')));
  check('questions about publishing start as on the website', await field('state').getByRole('combobox').inputValue() === '1' && await field('featured').getByRole('radio', { name: 'No' }).isChecked());
  await look(page, 'builder', APP);

  // ---- Settings of a question
  await row('fields.city').locator('.jcck-part-name').click();
  await page.getByLabel('Label in this form').fill('Which town?');
  await preview.getByText('Which town?').waitFor();
  check('what is typed shows at once', (await row('fields.city').innerText()).includes('Which town?'));
  await page.getByRole('button', { name: 'Only when' }).click();
  await page.getByLabel('Question').selectOption({ label: 'Kind' });
  await page.waitForTimeout(600);
  check('a rule that is not finished does nothing yet', await field('fields.city').isVisible() && await page.locator('.jcck-alert').count() === 0);
  await page.locator('.jcck-rule-choices').getByText('Flat').click();
  await field('fields.city').waitFor({ state: 'hidden' });
  await field('fields.kind').getByText('Flat').click();
  await field('fields.city').waitFor();
  check('the preview can be tried out', true);
  await look(page, 'builder-rule', APP);

  // ---- Moving. The settings are closed first, so that both rows are in the window.
  await page.locator('.jcck-part-name[aria-expanded="true"]').click();
  await row('title').evaluate((element) => element.scrollIntoView({ block: 'center' }));
  const [from, to] = [await row('fields.contact').locator('.jcck-part-handle').boundingBox(), await row('title').boundingBox()];
  await page.mouse.move(from.x + 8, from.y + 15);
  await page.mouse.down();
  await page.mouse.move(to.x + 40, to.y + 60, { steps: 6 });
  await page.waitForTimeout(100);
  check('a line shows where it would come', await page.locator('.jcck-drop').isVisible());
  await page.mouse.up();
  check('a part is dragged to another place', (await order()).startsWith('# title contact categories') && await focused() === 'Move Contact', `${await order()} | ${await focused()}`);
  const now = await order();
  await page.mouse.down();
  const handle = await row('fields.price').locator('.jcck-part-handle').boundingBox();
  await page.mouse.up();
  await page.mouse.move(handle.x + 8, handle.y + 15);
  await page.mouse.down();
  await page.mouse.move(handle.x + 8, handle.y - 120, { steps: 5 });
  await page.keyboard.press('Escape');
  await page.mouse.up();
  check('Escape leaves it where it was', await order() === now, await order());
  await row('title').locator('.jcck-part-handle').focus();
  await page.keyboard.press('ArrowUp');
  await page.waitForFunction(() => document.querySelector('.jcck-app p[role="status"].jcck-unseen:not(:empty)'));
  check('the arrow keys move it too, and say where it is', (await order()).startsWith('title #') && await focused() === 'Move Title' && (await page.locator('.jcck-builder p[role="status"]').innerText()).includes('number 1 of 3 in: the form'), `${await order()} | ${await page.locator('.jcck-builder p[role="status"]').textContent()}`);
  check('at the end of the way the button says so', await row('title').locator('[data-way="-1"]').getAttribute('aria-disabled') === 'true');
  await page.keyboard.press('Control+z');
  check('Ctrl+Z takes it back', await order() === now, await order());
  await page.keyboard.press('Control+y');
  check('and Ctrl+Y does it again', (await order()).startsWith('title #'));

  // ---- Out of the form, and back into tabs
  await row('fields.website').locator('.jcck-part-name').click();
  await page.getByRole('button', { name: 'Take out' }).click();
  await field('fields.website').waitFor({ state: 'detached' });
  await add('Tabs');
  await page.getByRole('button', { name: 'Add Website' }).click();
  await page.waitForTimeout(100);
  check('a question goes into the tab that is empty', (await order()).endsWith('# # website #'), await order());
  await page.getByRole('button', { name: '+ Add a tab' }).click();
  await page.waitForTimeout(100);
  check('there can be more tabs', (await order()).endsWith('# # website # #'), await order());
  await page.getByRole('button', { name: 'Remove this part' }).click();
  check('and one goes again', (await order()).endsWith('# # website #'));
  await add('Steps');
  await preview.locator('.jcck-steps').waitFor();
  check('steps take in what is there', (await order()).startsWith('# # title # contact') && await page.locator('#jcck-palette button', { hasText: 'Steps' }).isDisabled(), await order());
  await look(page, 'builder-steps', APP);

  // ---- A click in the preview opens the part
  await field('title').getByRole('textbox').click();
  await page.waitForTimeout(200);
  check('a click in the preview opens the settings', await row('title').locator('.jcck-part-name').getAttribute('aria-expanded') === 'true');

  // ---- Going away, saving, somebody else
  await page.locator(APP).getByRole('link', { name: 'Tags' }).click();
  await page.getByText('not saved yet').waitFor();
  await look(page, 'builder-leave', APP);
  await page.getByRole('button', { name: 'Stay here' }).click();
  check('changes are not lost by leaving', page.url().endsWith('/forms/main'));
  await page.getByRole('button', { name: 'Save', exact: true }).click();
  await page.locator('.jcck-saved', { hasText: 'Saved' }).waitFor();
  const server = async () => (await w.call('forms.get', { typeId: ids.typeId, alias: 'main' })).data;
  check('it is saved', (await server()).layout.blocks[0].is === 'steps' && (await server()).layout.inputs['fields.city'].label === 'Which town?');
  const { layout } = await server();
  await w.call('forms.save', { typeId: ids.typeId, alias: 'main', layout: { ...layout, inputs: {} } });
  await row('title').locator('[data-way="1"]').click();
  await page.getByRole('button', { name: 'Save', exact: true }).click();
  await page.getByRole('button', { name: 'Load it again' }).waitFor();
  check('somebody else changed it: nothing is written over', await page.getByText('Somebody else').isVisible());
  noise.splice(0, noise.length, ...noise.filter((line) => !line.includes('status of 409')));
  await page.getByRole('button', { name: 'Load it again' }).click();
  await page.waitForFunction(() => !document.querySelector('.jcck-app .jcck-alert'));

  // ---- Another form
  await page.goto(`${admin}#/types/${ids.typeId}`);
  await page.getByRole('button', { name: 'New form' }).click();
  await page.keyboard.type('Quick');
  await page.getByLabel('Start with').selectOption('');
  await look(page, 'type-forms', APP);
  await page.getByRole('button', { name: 'Create' }).click();
  await part('title').waitFor();
  check('a new form starts with the title', await order() === '# title' && page.url().endsWith('/forms/quick'));
  await page.getByText('Name, who gets it, heading, buttons, and what happens after saving').click();
  await page.getByLabel('Used').selectOption('0');
  await page.getByRole('combobox', { name: 'User groups' }).fill('Author');
  await page.getByRole('option', { name: 'Author' }).click();
  await look(page, 'builder-who', APP);
  await page.getByRole('button', { name: 'Save', exact: true }).click();
  await page.locator('.jcck-saved', { hasText: 'Saved' }).waitFor();
  await page.getByLabel('People go to').selectOption({ label: 'Another address' });
  await page.getByLabel('Send an e-mail').selectOption({ label: 'For new records' });
  await page.getByRole('textbox', { name: 'E-mail address' }).fill('nobody');
  await page.getByRole('button', { name: 'Save', exact: true }).click();
  await page.locator('.jcck-form-who .jcck-error').first().waitFor();
  check('an address and a real e-mail address are needed', await page.locator('.jcck-form-who [aria-invalid="true"]').count() === 2 && await page.evaluate(() => document.activeElement?.closest('[data-jcck-path]')?.dataset.jcckPath) === 'params.after_url', (await page.locator('.jcck-form-who .jcck-error').allInnerTexts()).join(' '));
  await look(page, 'builder-after', APP);
  await page.getByLabel('People go to').selectOption({ label: 'The page of the record' });
  await page.getByLabel('Send an e-mail').selectOption({ label: 'Never' });
  await page.getByRole('button', { name: 'Save', exact: true }).click();
  await page.locator('.jcck-saved', { hasText: 'Saved' }).waitFor();
  const quick = (await w.call('forms.get', { typeId: ids.typeId, alias: 'quick' })).data.settings.values;
  check('who gets it is saved with it', quick.params.by_link === '0' && quick.params.groups.join() === '3', JSON.stringify(quick));
  await page.setViewportSize({ width: 390, height: 844 });
  await row('title').locator('.jcck-part-name').click();
  await row('title').evaluate((element) => element.scrollIntoView({ block: 'start' }));
  await page.evaluate(() => scrollBy(0, -140));
  await look(page, 'phone-builder', APP);
  const small = await page.evaluate(() => [...document.querySelectorAll('.jcck-part-handle, .jcck-part-name')].filter((element) => element.getBoundingClientRect().height < 40).length);
  check('rows are large enough for a finger', small === 0, small);
  await page.setViewportSize({ width: 1500, height: 1000 });
  await page.evaluate(() => { document.documentElement.dataset.bsTheme = 'dark'; document.documentElement.dataset.colorScheme = 'dark'; });
  await look(page, 'dark-builder', APP);
  await page.getByRole('button', { name: 'Delete this form' }).click();
  await page.getByRole('button', { name: 'Delete for good' }).click();
  await page.getByRole('button', { name: 'New form' }).waitFor();
  check('a form is deleted', await page.getByRole('link', { name: 'Quick' }).count() === 0);

  await walk(w, ids);
}

/** Tabs, steps and parts that open, as people meet them on the website. */
async function walk(w, ids) {
  const input = (path) => ({ is: 'input', path });
  const box = (is, title, ...blocks) => ({ is, props: { title }, blocks });
  const page = await open({ width: 1100, height: 900 });
  await logIn(page);
  const url = `${base}/${ids.formUrl}`;
  const field = (path) => page.locator(`[data-jcck-path="${path}"]`);
  const layout = (blocks, inputs = {}) => w.call('forms.save', { typeId: ids.typeId, alias: 'main', layout: { blocks, inputs, unused: ['fields.secret'] } });
  const focused = () => page.evaluate(() => document.activeElement?.closest('[data-jcck-path]')?.dataset.jcckPath ?? document.activeElement?.textContent.trim());
  const button = (name) => page.locator('.jcck-form').getByRole('button', { name, exact: true });

  // ---- Steps
  await layout([{ is: 'steps', blocks: [box('page', 'Where', input('title'), input('fields.city')), box('page', 'Money', input('fields.price')), box('page', 'Extra', input('fields.kind'), input('fields.garden'))] }], { 'fields.price': { required: '1' } });
  await page.goto(url);
  await page.waitForSelector('.jcck-steps');
  check('one step is open, and it can not be saved yet', await field('title').isVisible() && await field('fields.price').isHidden() && await button('Save').count() === 0 && await button('Back').count() === 0);
  await look(page, 'form-steps', '.com-joomcck');
  await field('title').getByRole('textbox').fill('Step by step');
  await page.keyboard.press('Enter');
  await page.waitForSelector('#jcck-fields-city-error');
  check('Enter goes on only when the step is right', await focused() === 'fields.city', await focused());
  await page.keyboard.type('Rabat');
  await page.waitForTimeout(500);
  await button('Next').click();
  await field('fields.price').waitFor();
  check('the next step says where people are', await focused() === 'Money Step 2 of 3' && await page.locator('.jcck-steps [aria-current]').innerText() === 'Money', await focused());
  await field('fields.price').getByRole('textbox').or(field('fields.price').locator('input')).first().fill('5');
  await page.waitForTimeout(500);
  await button('Next').dblclick();
  await field('fields.garden').waitFor();
  await page.waitForTimeout(600);
  check('a double click does not save by accident', await field('fields.garden').isVisible() && await page.locator('.jcck-form-errors').count() === 0);
  check('the last step has the button to save', await button('Save').count() === 1 && await button('Next').count() === 0);
  await button('Back').click();
  await field('fields.price').waitFor();
  await field('fields.price').locator('input').fill('');
  await page.locator('.jcck-steps').getByRole('button', { name: 'Extra' }).click();
  await button('Save').click();
  await page.waitForSelector('#jcck-fields-price-error');
  check('a mistake in another step opens it', await field('fields.price').isVisible() && await focused() === 'fields.price' && (await page.locator('.jcck-steps li').nth(1).innerText()).includes('something is missing'), `${await focused()} ${await page.locator('.jcck-steps').innerText()}`);
  await page.keyboard.type('7');
  await page.locator('.jcck-steps').getByRole('button', { name: 'Extra' }).click();
  await button('Save').click();
  await page.waitForSelector('.jcck-record');
  check('and at the end it is saved', (await page.locator('.jcck-record').innerText()).includes('Step by step'));

  // ---- Tabs and a part that opens
  await layout([input('title'), { is: 'tabs', blocks: [box('page', 'Place', input('fields.city')), box('page', 'Money', input('fields.price')), { ...box('page', 'Garden', input('fields.about')), when: ['is', 'fields.garden', ['1']] }] }, box('fold', 'More', input('fields.garden'), input('fields.contact'))]);
  await page.goto(url);
  await page.waitForSelector('[role=tablist]');
  const tab = (name) => page.getByRole('tab', { name });
  check('a tab with nothing to answer is not there', await tab('Garden').isHidden());
  await tab('Place').focus();
  await page.keyboard.press('ArrowRight');
  check('the arrows open the next tab, past the end the first', await field('fields.price').isVisible() && await tab('Money').getAttribute('aria-selected') === 'true');
  await page.keyboard.press('ArrowRight');
  check('without stopping at the hidden one', await tab('Place').getAttribute('aria-selected') === 'true' && await field('fields.city').isVisible());
  await tab('Money').click();
  await look(page, 'form-tabs', '.com-joomcck');
  await field('title').getByRole('textbox').fill('In tabs');
  await page.getByText('More', { exact: true }).click();
  await field('fields.garden').locator('input').first().click();
  check('an answer brings the tab', await tab('Garden').isVisible());
  await field('fields.contact').locator('input').fill('nobody');
  await page.getByText('More', { exact: true }).click();
  await button('Save').click();
  await page.waitForSelector('.jcck-form-errors a');
  check('the first mistake opens its tab', await field('fields.city').isVisible() && await focused() === 'fields.city', await focused());
  await page.locator('.jcck-form-errors a', { hasText: 'Contact' }).click();
  check('and one in a closed part opens that', await field('fields.contact').isVisible() && await focused() === 'fields.contact', await focused());
  await page.setViewportSize({ width: 360, height: 780 });
  await look(page, 'phone-form-tabs', '.com-joomcck');
  await w.call('forms.delete', { typeId: ids.typeId, alias: 'main' });
}

/** Questions that are locked, filled in by themselves, or have fewer choices: made in the builder, then used on the website. */
/** The same texts in the other languages of the website: where they are written, and what the preview shows. */
async function languages() {
  const w = await world(site, results, 'bl');
  const ids = await w.homes('Languages');
  const page = await open({ width: 1500, height: 1000 });
  await login(page);
  const cityId = (await w.call('types.get', { id: ids.typeId })).data.fields.find(({ name }) => name === 'city').id;
  const kindId = (await w.call('types.get', { id: ids.typeId })).data.fields.find(({ name }) => name === 'kind').id;
  const saved = async (id) => (await w.call('fields.get', { id })).data.form.values.params.languages?.['de-DE'];
  const form = page.locator('section form').first();
  const openField = async (name) => { await page.goto(`${admin}#/types/${ids.typeId}`); await page.getByRole('button', { name: new RegExp(`^${name}`) }).click(); await form.locator('[data-jcck-path="label"]').waitFor(); };
  const foldOf = (path) => form.locator(`[data-jcck-path="${path}"] .jcck-languages`);
  const store = () => form.locator('button[type=submit]').first().click();

  // ---- Settings
  await openField('City');
  const label = foldOf('label');
  check('a text has its other languages closed below it', await form.locator('.jcck-languages').count() === 3 && !await label.getByRole('textbox').isVisible() && (await label.locator('summary').innerText()).replace(/\s+/g, ' ') === 'In other languages 0 of 1', await label.innerText());
  await label.locator('summary').press('Enter');
  const german = label.getByRole('textbox', { name: 'Label in German (Germany)' });
  await german.waitFor();
  check('they open with the keyboard, and show the first text as an example', await german.getAttribute('placeholder') === 'City', await german.getAttribute('placeholder'));
  await german.fill('Stadt');
  check('it says how many are written', (await label.locator('summary').innerText()).includes('1 of 1'));
  await look(page, 'languages-settings', APP);
  await store();
  await form.locator('[data-jcck-path="label"]').waitFor({ state: 'detached' });
  check('they are saved with the rest', (await saved(cityId))?.label === 'Stadt', JSON.stringify(await saved(cityId)));
  await openField('City');
  await label.locator('summary').click();
  check('and are there again', await german.inputValue() === 'Stadt');
  await german.evaluate((element) => element.removeAttribute('maxlength'));
  await german.fill('x'.repeat(300));
  await label.locator('summary').click();
  await store();
  await german.waitFor();
  check('a mistake in one opens it again', await german.isVisible() && (await label.locator('.jcck-error').innerText()).length > 0 && await german.evaluate((element) => element === document.activeElement), await label.innerText());
  await form.getByRole('button', { name: 'Cancel' }).click();

  await openField('Kind');
  const choices = foldOf('params.options');
  await choices.locator('summary').click();
  // Joomla's admin template lets it appear slowly.
  await choices.getByRole('textbox').waitFor();
  check('lines with values say how they are written', (await choices.innerText()).includes('value | Its text in this language'), await choices.innerText());
  await choices.getByRole('textbox').fill('flat | Wohnung');
  await store();
  await choices.waitFor({ state: 'detached' });
  check('and are saved', (await saved(kindId))?.params?.option_texts === 'flat | Wohnung', JSON.stringify(await saved(kindId)));

  // ---- The builder
  await page.goto(`${admin}#/types/${ids.typeId}`);
  await page.getByRole('link', { name: 'Main form' }).click();
  const preview = page.frameLocator('.jcck-preview iframe');
  await preview.locator('[data-jcck-path="fields.city"]').waitFor();
  const language = page.getByLabel('Language of the preview');
  check('the preview starts in the language of the website', await language.inputValue() === 'en-GB' && await preview.getByLabel('City').isVisible(), await language.inputValue());
  await preview.getByLabel('City').fill('Fes');
  await language.selectOption({ label: 'German (Germany)' });
  await preview.getByLabel('Stadt').waitFor();
  check('it shows another one, with its choices, and keeps what was typed', await preview.getByText('Wohnung').isVisible() && await preview.getByLabel('Stadt').inputValue() === 'Fes' && await preview.locator('[data-jcck-preview]').getAttribute('lang') === 'de-DE');
  await page.locator('[data-part="fields.city"] .jcck-part-name').first().click();
  const own = page.locator('.jcck-input', { has: page.getByLabel('Label in this form', { exact: true }) }).first().locator('.jcck-languages');
  await own.locator('summary').click();
  await own.getByRole('textbox').fill('Welche Stadt?');
  await preview.getByLabel('Welche Stadt?').waitFor();
  check('a text of the form itself shows at once', true);
  await look(page, 'languages-builder', APP);
  await page.locator('.jcck-savebar').getByRole('button', { name: 'Save' }).click();
  await page.locator('.jcck-saved').waitFor();
  const { inputs } = (await w.call('forms.get', { typeId: ids.typeId, alias: 'main' })).data.layout;
  check('and is saved', JSON.stringify(inputs['fields.city']) === '{"languages":{"de-DE":{"label":"Welche Stadt?"}}}', JSON.stringify(inputs));
  await page.reload();
  await page.locator('[data-part="fields.city"] .jcck-part-name').first().click();
  check('it is there when somebody comes back', await own.locator('summary').innerText().then((text) => text.includes('1 of 1')) && await own.locator('input').inputValue() === 'Welche Stadt?', await own.innerText());

  // ---- A phone
  await page.setViewportSize({ width: 390, height: 800 });
  await openField('City');
  await label.locator('summary').click();
  await look(page, 'languages-phone', APP);
  await page.context().close();
}

async function answers() {
  const w = await world(site, results, 'ba');
  const ids = await w.homes('Answers');
  await w.field(ids.typeId, 'html', 'Story');
  await w.field(ids.typeId, 'gallery', 'Photos');
  await w.field(ids.typeId, 'select', 'Heating', {}, { options: 'gas | Gas\noil | Oil\nsun | Sun' });
  const page = await open({ width: 1500, height: 1000 });
  await login(page);
  const row = (key) => page.locator(`[data-part="${key}"] .jcck-part-row`).first();
  const openPart = (key) => row(key).locator('.jcck-part-name').click();
  const preview = page.frameLocator('.jcck-preview iframe');
  const shown = (path) => preview.locator(`[data-jcck-path="${path}"]`);
  const layout = async () => (await w.call('forms.get', { typeId: ids.typeId, alias: 'main' })).data.layout;
  const saved = async () => {
    await page.getByRole('button', { name: 'Save', exact: true }).click();
    await page.waitForFunction(() => !/not saved/i.test(document.querySelector('.jcck-savebar')?.textContent ?? ''));
    await page.waitForTimeout(300);
  };

  await page.goto(`${admin}#/types/${ids.typeId}/forms/main`);
  await shown('fields.city').waitFor();

  // ---- A text with answers in it
  await openPart('fields.about');
  await page.getByRole('button', { name: 'Fill in by itself' }).click();
  const text = page.getByRole('textbox', { name: 'Filled in with' });
  check('the new rule is ready to type in', await text.evaluate((element) => element === document.activeElement));
  await page.keyboard.type('A home in , really');
  for (let i = 0; i < ', really'.length; i++) await page.keyboard.press('ArrowLeft');
  await page.getByRole('combobox', { name: 'Insert an answer' }).selectOption({ label: 'City' });
  await page.keyboard.type('!');
  check('an answer goes in where the caret is', await text.inputValue() === 'A home in {fields.city}!, really', await text.inputValue());
  await shown('fields.city').getByRole('textbox').fill('Rabat');
  const about = async (wanted) => await shown('fields.about').getByRole('textbox').inputValue() === wanted;
  check('the preview fills it in', await settles(() => about('A home in Rabat!, really')), await shown('fields.about').getByRole('textbox').inputValue());
  await text.fill('Home: {fields.city}');
  check('and again when the rule changes', await settles(() => about('Home: Rabat')) && await shown('fields.city').getByRole('textbox').inputValue() === 'Rabat', await shown('fields.about').getByRole('textbox').inputValue());
  await look(page, 'builder-fill', APP);

  // ---- Fewer choices, and locked
  await openPart('fields.heating');
  await page.getByRole('button', { name: 'Offer fewer choices' }).click();
  await page.getByRole('group', { name: 'Choices that are offered' }).getByText('Gas').click();
  await page.getByRole('group', { name: 'Choices that are offered' }).getByText('Oil').click();
  const heating = () => shown('fields.heating').locator('select option, .jcck-choice').allInnerTexts();
  check('the preview offers fewer choices', await settles(async () => { const now = (await heating()).join(' '); return !now.includes('Sun') && now.includes('Gas') && now.includes('Oil'); }), JSON.stringify(await heating()));
  await openPart('fields.price');
  await page.getByLabel('People can change it').selectOption({ label: 'No, it is only shown' });
  check('a locked question is shown and can not be changed', await settles(async () => await shown('fields.price').locator('input').isDisabled() && (await shown('fields.price').innerText()).includes("can't be changed")), await shown('fields.price').innerText());
  check('the list says what is special about a question', (await row('fields.price').innerText()).includes("people can't change it") && (await row('fields.about').innerText()).includes('filled in by itself'), `${await row('fields.price').innerText()} ${await row('fields.about').innerText()}`);
  await look(page, 'builder-lock', APP);
  await saved();
  const { inputs } = await layout();
  check('the rules are saved', inputs['fields.about'].fill[0].value === 'Home: {fields.city}' && inputs['fields.price'].lock === true && inputs['fields.heating'].only[0].options.join() === 'gas,oil', JSON.stringify(inputs));
  await page.reload();
  await shown('fields.city').waitFor();
  await openPart('fields.about');
  check('and open again as they were', await text.inputValue() === 'Home: {fields.city}');
  await page.getByRole('button', { name: 'Remove this rule' }).click();
  await page.waitForTimeout(200);
  check('a rule goes away again', await text.count() === 0 && await page.getByRole('button', { name: 'Fill in by itself' }).evaluate((element) => element === document.activeElement));
  await page.getByRole('button', { name: 'Fill in by itself' }).click();
  await text.fill('{fields.nope}');
  await page.getByRole('button', { name: 'Save', exact: true }).click();
  await page.locator('.jcck-answer-rules .jcck-error').waitFor();
  check('a mistake shows at its rule', (await page.locator('.jcck-answer-rules .jcck-error').innerText()).includes('fields.nope'), await page.locator('.jcck-answer-rules .jcck-error').innerText());
  noise.splice(0, noise.length, ...noise.filter((line) => !line.includes('status of 422')));

  // ---- On the website
  const blocks = [{ is: 'box', blocks: ['title', 'fields.city', 'fields.kind', 'fields.garden', 'fields.price', 'fields.about', 'fields.heating', 'fields.free_from', 'fields.story', 'fields.photos'].map((path) => ({ is: 'input', path })) }];
  const unused = ['fields.contact', 'fields.website', 'fields.secret', 'tags'];
  const flat = ['is', 'fields.kind', ['flat']];
  const answer = await w.call('forms.save', { typeId: ids.typeId, alias: 'main', layout: { blocks, unused, inputs: {
    title: { fill: [{ value: '{fields.kind} in {fields.city}' }] },
    'fields.price': { lock: 'when', lock_when: flat, fill: [{ value: '900', when: flat }] },
    'fields.garden': { lock: 'when', lock_when: flat },
    'fields.about': { fill: [{ value: 'From {fields.free_from} for {fields.price}' }] },
    'fields.heating': { only: [{ options: ['gas', 'oil'], when: flat }] },
    'fields.story': { lock: 'when', lock_when: flat },
    'fields.photos': { lock: 'when', lock_when: flat },
  } } });
  check('control: the form for the website is saved', answer.status === 200, answer.raw);
  await page.goto('about:blank');
  const site2 = await open({ width: 1100, height: 1000 });
  await logIn(site2);
  await site2.goto(`${base}/${ids.formUrl}`);
  const field = (path) => site2.locator(`[data-jcck-path="${path}"]`);
  const value = (path) => field(path).locator('input, textarea').first().inputValue();
  const kind = (name) => field('fields.kind').getByText(name, { exact: true }).click();
  const heat = () => field('fields.heating').locator('select option, .jcck-choice').allInnerTexts();
  await field('fields.city').waitFor();
  check('nothing is filled in before there is an answer', await value('title') === '' && await value('fields.about') === '', `${await value('title')} ${await value('fields.about')}`);
  await field('fields.city').getByRole('textbox').fill('Fes');
  await field('fields.price').locator('input').fill('5');
  await field('fields.heating').getByText('Sun').click().catch(() => field('fields.heating').locator('select').selectOption('sun'));
  await field('fields.garden').getByRole('radio', { name: 'Yes' }).check();
  check('it is filled in while people type', await value('title') === 'in Fes' && await value('fields.about') === 'From for 5', `${await value('title')} | ${await value('fields.about')}`);
  await kind('Flat');
  check('a rule fills in and locks', await value('fields.price') === '900' && await field('fields.price').locator('input').isDisabled() && await value('title') === 'Flat in Fes' && await value('fields.about') === 'From for 900', `${await value('fields.price')} | ${await value('title')} | ${await value('fields.about')}`);
  check('a choice that is not offered any more is taken back', !(await heat()).some((one) => one.includes('Sun')) && await field('fields.heating').locator('input:checked').count() === 0 && (await field('fields.heating').locator('select').count() === 0 || await field('fields.heating').locator('select').inputValue() === ''), JSON.stringify(await heat()));
  check('a locked question goes back to what it was', await field('fields.garden').locator('input[value="1"]').isChecked() === false && await field('fields.garden').locator('input').first().isDisabled());
  const frame = field('fields.story').frameLocator('iframe').locator('body');
  await frame.waitFor();
  await site2.waitForTimeout(500);
  const write = async () => { await frame.click(); await site2.keyboard.type('x'); await site2.waitForTimeout(100); return (await frame.innerText()).trim(); };
  check('the editor is locked too', await write() === '');
  check('and files', await field('fields.photos').locator('input[type=file], button').count() === 0);
  await look(site2, 'form-locked', '.com-joomcck');
  await kind('Flat');
  await site2.waitForTimeout(300);
  check('and all of it opens again', await write() === 'x' && await field('fields.photos').locator('input[type=file]').isEnabled() && await field('fields.price').locator('input').isEnabled() && (await heat()).some((one) => one.includes('Sun')), `${await frame.innerText()} ${JSON.stringify(await heat())}`);
  await field('title').getByRole('textbox').fill('My own name');
  await kind('Flat');
  check('what people typed is not written over', await value('title') === 'My own name');
  await field('title').getByRole('textbox').fill('');
  await field('fields.city').getByRole('textbox').fill('Sale');
  check('until they empty it', await value('title') === 'Flat in Sale', await value('title'));
  await site2.locator('.jcck-form').getByRole('button', { name: 'Save', exact: true }).click();
  await site2.waitForSelector('.jcck-record');
  const heatingRule = { 'fields.heating': { lock: 'hidden', fill: [{ value: 'gas' }], only: [{ options: ['oil'] }] } };
  await w.call('forms.save', { typeId: ids.typeId, alias: 'main', layout: { blocks, unused, inputs: heatingRule } });
  const third = await open({ width: 1100, height: 1000 });
  await logIn(third);
  await third.goto(`${base}/${ids.formUrl}`);
  await third.locator('[data-jcck-path="title"]').getByRole('textbox').fill('Third');
  await third.locator('[data-jcck-path="fields.city"]').getByRole('textbox').fill('Fes');
  await third.locator('.jcck-form').getByRole('button', { name: 'Save', exact: true }).click();
  await third.locator('.jcck-form-errors').waitFor();
  check('a mistake in a question nobody sees says which one it is', (await third.locator('.jcck-form-errors').innerText()).includes('Heating: '), await third.locator('.jcck-form-errors').innerText());
  check('the record has it all', /Flat in Sale/.test(await site2.locator('.jcck-record').innerText()) && /900/.test(await site2.locator('.jcck-record').innerText()), (await site2.locator('.jcck-record').innerText()).slice(0, 200));
}

/** Sets of filters: built in the management app, used on the website, on a phone, and without scripts. */
async function filters() {
  const w = await world(site, results, 'bf');
  const ids = await w.homes('Search');
  const { appId, typeId } = ids;
  await w.call('types.save', { id: typeId, values: { title: `Home ${stamp}`, state: '1', params: { submit_access: '2', autopublish: '1', default_access: '1', categories_max: '2', category_access: '1', category_required: '0', rating_access: '1' } } });
  for (const args of [['select', 'Region', {}, { options: 'n | North\ns | South\ne | East' }], ['select', 'Second region', {}, { options: 'n | North\ns | South\ne | East' }], ['select', 'Colour', {}, { options: Array.from({ length: 14 }, (_, i) => `c${i} | Colour ${i}`).join('\n'), multiple: '1' }]]) await w.field(typeId, ...args);
  const cat = Object.fromEntries((await w.call('categories.add', { appId, parentId: 0, titles: 'Coast\n- Beach\nHills' })).data.items.map((row) => [row.title.toLowerCase(), String(row.id)]));
  const author = await w.person('author1');
  const homes = [['Villa', 'n', 500, 'beach'], ['Studio', 's', 90, 'hills'], ['Loft', 'e', 200, 'coast'], ['Cabin', 'n', 60, 'hills'], ['Tower', 's', 800, 'coast']];
  await Promise.all(homes.map(([title, region, price, category], i) => w.submit(ids, author, w.home(`${title} ${w.stamp}`, { 'fields.region': region, 'fields.price': String(price), 'fields.kind': ['flat'], 'fields.colour': [`c${i}`], categories: [cat[category]] }))));
  const settings = (await w.call('apps.get', { id: appId })).data.form.values;
  await w.call('apps.save', { id: appId, values: { ...settings, params: { ...settings.params, limit: '3', sort: 'title' } } });

  // ---- Building one
  const page = await open({ width: 1500, height: 1000 });
  await login(page);
  await page.goto(`${admin}#/apps/${appId}`);
  await page.getByRole('heading', { name: 'Filters', exact: true }).waitFor();
  await look(page, 'app-filters', APP);
  await page.getByRole('link', { name: 'Main filters' }).click();
  const row = (path) => page.locator(`[data-part="${path}"] .jcck-part-row`).first();
  const preview = page.frameLocator('.jcck-preview iframe');
  const drawn = (path) => preview.locator(`[data-jcck-key="${path}"]`);
  await drawn('fields.region').waitFor();
  check('the builder shows the filters as the website does', await drawn('fields.region').getByRole('combobox').isVisible() && await drawn('search').getByRole('searchbox').isVisible() && await page.getByRole('heading', { name: 'Not in this set' }).isVisible());
  await look(page, 'filters-builder', APP);
  await row('fields.region').locator('.jcck-part-name').click();
  await page.getByLabel('Look', { exact: true }).selectOption({ label: 'Buttons' });
  await page.getByRole('switch', { name: 'People can choose several' }).or(page.getByLabel('People can choose several')).first().click();
  await preview.locator('.jcck-choices-buttons input[type="checkbox"]').first().waitFor({ state: 'attached' });
  check('a look and several choices show at once', await drawn('fields.region').locator('input[type="checkbox"]').count() === 3);
  check('nothing about filling in or locking', await page.getByText('Filled in with').count() === 0 && await page.getByText('Locked').count() === 0);
  await page.locator('.jcck-part-name[aria-expanded="true"]').click();
  await page.getByText('One filter for several fields').click();
  await page.getByRole('checkbox', { name: 'Region', exact: true }).check();
  check('only fields that fit can share one', await page.getByRole('checkbox', { name: 'City' }).isDisabled() && await page.getByRole('checkbox', { name: 'Second region' }).isEnabled());
  await page.getByRole('checkbox', { name: 'Second region' }).check();
  await look(page, 'filters-combine', APP);
  await page.getByRole('button', { name: 'Add this filter' }).click();
  await drawn('fields.region,second_region').waitFor();
  check('one filter for several fields', (await row('fields.region,second_region').innerText()).includes('Region, Second region'));
  await page.getByRole('button', { name: 'Undo' }).click();
  await drawn('fields.region,second_region').waitFor({ state: 'detached' });
  await page.getByRole('button', { name: 'Add Category' }).click();
  await drawn('category').waitFor();
  await row('fields.price').locator('.jcck-part-name').click();
  await page.getByRole('button', { name: 'Only when' }).click();
  await page.getByLabel('Question').selectOption({ label: 'Category' });
  await page.locator('.jcck-rule-choices').getByText('Coast').click();
  await drawn('fields.price').waitFor({ state: 'hidden' });
  await drawn('category').getByRole('combobox').selectOption({ label: 'Coast' });
  await drawn('fields.price').waitFor();
  check('rules can be tried out in the preview', true);
  await drawn('fields.city').getByRole('textbox').click();
  await page.waitForTimeout(200);
  check('a click in the preview opens the filter', await row('fields.city').locator('.jcck-part-name').getAttribute('aria-expanded') === 'true');
  await page.getByText('Where it is, who gets it, and how it works').click();
  await page.getByLabel('When a choice counts').selectOption({ label: 'At once' });
  await page.getByLabel('Place', { exact: true }).selectOption({ label: 'Left of the list' });
  await preview.locator('.jcck-preview-narrow').waitFor();
  check('beside the list there is less room', await preview.locator('.jcck-page').evaluate((element) => element.offsetWidth) <= 320);
  await look(page, 'filters-where', APP);
  await page.getByRole('button', { name: 'Save', exact: true }).click();
  await page.locator('.jcck-saved', { hasText: 'Saved' }).waitFor();
  const stored = (await w.call('filters.get', { appId })).data;
  check('it is saved', stored.settings.values.params.place === 'start' && stored.settings.values.params.apply === 'live' && stored.layout.inputs['fields.region'].look === 'buttons', JSON.stringify(stored.settings.values));

  // ---- Another set, for a search page
  await page.goto(`${admin}#/apps/${appId}`);
  await page.getByRole('button', { name: 'New set of filters' }).click();
  await page.keyboard.type('Quick');
  await page.getByLabel('Start with').selectOption('');
  await page.getByRole('button', { name: 'Create set' }).click();
  await drawn('search').waitFor();
  check('a new set starts with the words', page.url().endsWith('/filters/quick') && await page.locator('.jcck-part').count() === 1, page.url());
  await page.getByRole('button', { name: 'Delete this set' }).click();
  await page.getByRole('button', { name: 'Delete for good' }).click();
  await page.getByRole('button', { name: 'New set of filters' }).waitFor();
  check('and is deleted', await page.getByRole('link', { name: 'Quick' }).count() === 0);

  // ---- On the website: every choice counts at once
  const input = (path) => ({ is: 'input', path });
  const inputs = { 'fields.region': { look: 'buttons', several: '1' }, 'fields.colour': { several: '1' }, category: { look: 'list' }, 'fields.price': { when: ['is', 'category', [cat.coast]] } };
  const set = (params, more = inputs) => w.call('filters.save', { appId, values: { state: '1', params: { place: 'start', pages: '', groups: [], apply: 'live', sheet: '1', ...params } }, layout: { blocks: ['search', 'fields.region', 'fields.colour', 'category', 'fields.price', 'rating', 'sort'].map(input), inputs: { ...more, rating: { look: 'stars' } }, unused: ['fields.city', 'fields.about', 'fields.garden', 'fields.free_from', 'fields.kind', 'fields.secret', 'fields.contact', 'fields.website', 'fields.second_region'] } });
  check('a set for the website', (await set({})).status === 200);
  const front = await open({ width: 1300, height: 950 });
  let loads = 0;
  front.on('load', () => { loads += 1; });
  const url = `${base}/${ids.listUrl}`;
  await front.goto(url);
  await front.locator('form[data-jcck-live]').waitFor();
  const titles = () => front.locator('[data-jcck-results] .jcck-card-title').allInnerTexts().then((all) => all.map((text) => text.split(' ')[0]).join());
  const until = async (wanted) => { await front.waitForFunction((text) => [...document.querySelectorAll('[data-jcck-results] .jcck-card-title')].map((one) => one.textContent.trim().split(' ')[0]).join() === text, wanted, { timeout: 5000 }).catch(() => {}); return await titles() === wanted; };
  check('the filters stand beside the list', await front.evaluate(() => document.querySelector('.jcck-side-start').getBoundingClientRect().right <= document.querySelector('.jcck-main').getBoundingClientRect().left) && await titles() === 'Cabin,Loft,Studio', await titles());
  check('nothing to press', await front.getByRole('button', { name: 'Show results' }).isHidden() && await front.getByLabel('Price: From').isHidden());
  await look(front, 'filters-side', '.com-joomcck');
  const [before, form] = [loads, front.locator('form[data-jcck-filters]')];
  await form.getByRole('checkbox', { name: 'North' }).click();
  check('a choice counts at once', await until('Cabin,Villa') && loads === before && decodeURIComponent(front.url()).includes('filter[region]=n'), `${await titles()} ${front.url()}`);
  check('screen readers hear how many there are', await front.locator('.com-joomcck p[role="status"]').innerText() === '2 results', await front.locator('.com-joomcck p[role="status"]').innerText());
  await form.getByRole('checkbox', { name: 'South' }).click();
  check('and another one with it', await until('Cabin,Studio,Tower') && await front.locator('.jcck-chosen li').count() === 2, await titles());
  await front.goBack();
  check('Back goes one choice back', await until('Cabin,Villa') && await form.getByRole('checkbox', { name: 'North' }).isChecked() && !(await form.getByRole('checkbox', { name: 'South' }).isChecked()) && loads === before, await titles());
  await front.goForward();
  check('and Forward again', await until('Cabin,Studio,Tower') && await form.getByRole('checkbox', { name: 'South' }).isChecked());
  await front.locator('.jcck-pagination a, .pagination a').filter({ hasText: '2' }).first().click();
  check('the pages of the list come at once too', await until('Villa') && loads === before && /start=3/.test(front.url()), `${await titles()} ${front.url()} ${loads - before}`);
  await front.locator('.jcck-chosen').getByRole('link', { name: 'Remove Region: South' }).click();
  check('what is chosen can be taken back, and starts at the first page', await until('Cabin,Villa') && !front.url().includes('start=') && !(await form.getByRole('checkbox', { name: 'South' }).isChecked()), front.url());
  check('the focus is not lost', await front.evaluate(() => document.activeElement?.matches('[data-jcck-results]')));
  await form.getByRole('radio', { name: 'Coast' }).click();
  await until('');
  await front.getByLabel('Price: From').waitFor();
  check('a filter comes with a choice', await until('Villa'), await titles());
  await look(front, 'filters-chosen', '.com-joomcck');
  await front.locator('.jcck-chosen').getByRole('link', { name: 'Clear all' }).click();
  check('everything goes at once', await until('Cabin,Loft,Studio') && await front.getByLabel('Price: From').isHidden() && !front.url().includes('filter'), front.url());
  const words = form.getByRole('searchbox', { name: 'Search', exact: true });
  await words.pressSequentially('villa', { delay: 60 });
  check('words are looked for while people type', await until('Villa') && await front.evaluate(() => document.activeElement.type) === 'search' && await words.inputValue() === 'villa', await titles());
  await words.fill('');
  await until('Cabin,Loft,Studio');
  await form.locator('.jcck-menu summary').click();
  const box = form.locator('.jcck-menu-box');
  await box.getByRole('searchbox').fill('11');
  check('a long list can be searched', await box.locator('.jcck-choice:visible').count() === 1);
  await box.getByRole('searchbox').fill('');
  await box.getByText('Colour 0', { exact: true }).click();
  await box.getByText('Colour 1', { exact: true }).click();
  check('a menu with several choices says what is chosen', await until('Studio,Villa') && await form.locator('.jcck-menu-text').innerText() === 'Colour 0, Colour 1' && await box.isVisible(), await form.locator('.jcck-menu-text').innerText());
  await look(front, 'filters-menu', '.com-joomcck');
  await front.keyboard.press('Escape');
  check('and Escape closes it', await box.isHidden() && await front.evaluate(() => document.activeElement.tagName) === 'SUMMARY');
  await form.getByLabel('Sort by').selectOption({ label: 'Newest first' });
  await front.waitForFunction(() => location.search.includes('sort=newest'));
  const shared = await open({ width: 1300, height: 950 });
  await shared.goto(front.url());
  check('the address can be shared', await shared.locator('.jcck-card').count() === 2 && await shared.getByLabel('Sort by').inputValue() === 'newest');

  // ---- On a phone
  await front.setViewportSize({ width: 390, height: 780 });
  await front.goto(url);
  await front.locator('.jcck-filters-open').waitFor();
  check('on a phone the list comes first', await front.locator('.jcck-card').first().evaluate((card) => card.getBoundingClientRect().top < innerHeight) && await form.getByRole('checkbox', { name: 'North' }).isHidden());
  await look(front, 'phone-filters', '.com-joomcck');
  await front.getByRole('button', { name: 'Filters', exact: true }).click();
  const sheet = front.getByRole('dialog', { name: 'Filters' });
  await sheet.waitFor();
  await sheet.getByRole('checkbox', { name: 'North' }).click();
  check('behind the filters the list follows', await until('Cabin,Villa') && await sheet.isVisible(), await titles());
  await look(front, 'phone-filters-open', '.com-joomcck');
  await sheet.getByRole('button', { name: 'Show results' }).click();
  await sheet.waitFor({ state: 'hidden' });
  check('the button says how many are in use', await front.getByRole('button', { name: 'Filters (1)' }).isVisible() && await front.evaluate(() => document.activeElement.className).then((name) => name.includes('jcck-filters-open')));
  await front.getByRole('button', { name: 'Filters (1)' }).click();
  await sheet.waitFor();
  await front.mouse.click(190, 20);
  await sheet.waitFor({ state: 'hidden' });
  check('a click beside it closes it, and the choice stays', await form.locator('input[value="n"]').first().isChecked());

  // ---- With a button, in the dark, and without scripts
  await set({ apply: 'button', place: 'above' });
  const night = await open({ width: 1300, height: 950 }, 'dark');
  await sql(site, `UPDATE jc7_joomcck_apps SET params = JSON_SET(params, '$.color_mode', 'dark') WHERE id = ${appId}`);
  await night.goto(url);
  await look(night, 'dark-filters', '.com-joomcck');
  const weak = await night.evaluate(contrasts, '.jcck-filters');
  check('filters in the dark: edges and texts stand out', weak.length === 0, weak.join(', '));
  await night.getByRole('checkbox', { name: 'North' }).click();
  await night.waitForTimeout(700);
  check('with a button nothing happens before it', !night.url().includes('filter'));
  await Promise.all([night.waitForURL(/filter/), night.getByRole('button', { name: 'Show results' }).click()]);
  check('the address holds only what is chosen', decodeURIComponent(new URL(night.url()).search) === '?filter[region]=n', night.url());
  const context = await browser.newContext({ viewport: { width: 390, height: 780 }, javaScriptEnabled: false });
  const plain = await context.newPage();
  await plain.goto(url);
  check('without scripts every filter is there', await plain.getByRole('checkbox', { name: 'North' }).isVisible() && await plain.locator('.jcck-filters-open').isHidden());
  await plain.getByRole('checkbox', { name: 'North' }).click();
  await plain.getByRole('button', { name: 'Show results' }).click();
  await plain.waitForLoadState();
  check('and works', await plain.locator('.jcck-card').count() === 2, plain.url());
  if (pictures) await plain.screenshot({ path: `${pictures}/filters-plain.png` }).catch(() => {});
}

/** Somebody is faster than Joomla's editor: its parts come only after the form was sent. */
async function editor() {
  const w = await world(site, results, 'be');
  const slow = await w.homes('Slow');
  await w.field(slow.typeId, 'html', 'Story');
  const made = await w.submit(slow, await w.person('member1'), { title: 'Slow', 'fields.city': 'Fes', 'fields.story': '<p>Written before</p>' });
  check('control: there is a record with a text', made.text.includes('Written before'), made.text.slice(0, 200));
  const page = await open({ width: 1100, height: 1000 });
  await logIn(page);
  let come;
  const wait = new Promise((resolve) => { come = resolve; });
  await page.route('**/tinymce/themes/**', async (route) => { await wait; await route.continue().catch(() => {}); });
  await page.goto(new URL(made.text.match(/href="([^"]*view=form[^"]*|[^"]*\/form\?[^"]*)"/)[1].replaceAll('&amp;', '&'), base).href, { waitUntil: 'domcontentloaded' });
  await page.waitForFunction(() => window.tinymce?.get().length > 0);
  check('control: the editor is not there yet', await page.evaluate(() => !window.tinymce.get()[0].initialized));
  await page.locator('[data-jcck-path="title"]').getByRole('textbox').fill('Slow, but saved');
  await page.locator('.jcck-form').getByRole('button', { name: 'Save', exact: true }).click();
  const isSaved = await page.locator('.jcck-record').waitFor({ timeout: 5000 }).then(() => true, () => false);
  come();
  check('a form can be saved before the editor is there, and keeps its text', isSaved && /Slow, but saved[^]*Written before/.test(await page.locator('.jcck-record').innerText()), isSaved ? await page.locator('.jcck-record').innerText() : 'it was not saved');
}

async function themes() {
  const w = await world(site, results, 'bt');
  const app = (await w.makeApp(`Themed ${stamp}`)).data;
  const page = await open({ width: 1500, height: 1000 });
  await login(page);
  const named = `Harbour ${stamp}`;
  const frame = page.frameLocator('.jcck-preview iframe');
  const css = (selector, property) => frame.locator(selector).first().evaluate((element, name) => getComputedStyle(element)[name], property);
  /** The preview follows a moment later. */
  const until = async (selector, property, wanted) => {
    for (let i = 0; i < 40 && await css(selector, property).catch(() => '') !== wanted; i++) await page.waitForTimeout(100);
    return await css(selector, property) === wanted;
  };
  const color = (label) => page.getByRole('textbox', { name: label, exact: true });
  const button = '.jcck-button-primary';

  // ---- The list
  await page.locator(APP).getByRole('link', { name: 'Themes', exact: true }).click();
  // Ready themes come last, and an own one can have the same title.
  const card = (title) => page.locator('.jcck-themes > li').filter({ has: page.getByRole('heading', { name: title, exact: true }) }).last();
  await card('Soft').waitFor();
  const samples = async () => (await card('Clean').locator('.jcck-theme-samples span').evaluateAll((all) => all.map((one) => getComputedStyle(one).backgroundColor))).join(' ');
  check('a theme shows a light and a dark sample', await samples() === 'rgb(29, 78, 216) rgb(157, 184, 255)', await samples());
  await page.emulateMedia({ forcedColors: 'active' });
  check('also in the high contrast mode of Windows', await samples() === 'rgb(29, 78, 216) rgb(157, 184, 255)', await samples());
  await page.emulateMedia({ forcedColors: null });
  await look(page, 'themes', APP);
  await card('Compact').getByRole('button', { name: 'Make your own from Compact' }).click();
  check('making an own one starts with its name', await page.evaluate(() => document.activeElement.id) === 'jcck-new-theme' && await page.getByLabel('Start with').inputValue() === 'compact');
  await page.keyboard.type(named);
  await page.keyboard.press('Enter');

  // ---- The editor
  await page.locator('.jcck-theme-form form').waitFor();
  await frame.locator('.jcck-error').first().waitFor();
  check('the examples have the theme, and one answer is wrong', await until('.jcck-control', 'paddingTop', '6px') && (await frame.locator('.jcck-error').first().innerText()).includes('e-mail'), await css('.jcck-control', 'paddingTop'));
  check('nothing is hard to read in a ready theme', await page.locator('.jcck-theme-weak').count() === 0, (await page.locator('.jcck-theme-weak li').allInnerTexts()).join(' '));
  await look(page, 'theme', APP);
  const shownColors = () => Promise.all(['Buttons, links and what is chosen', 'Text on buttons', 'Frame of fields'].map((label) => color(label).getAttribute('placeholder')));
  const usual = (await shownColors()).join(' ');
  await page.emulateMedia({ forcedColors: 'active' });
  await page.reload();
  await frame.locator('.jcck-error').first().waitFor();
  await page.waitForTimeout(600);
  check('the high contrast mode of Windows does not change what is measured', (await shownColors()).join(' ') === usual && await page.locator('.jcck-theme-weak').count() === 0, `${usual} / ${(await shownColors()).join(' ')} ${(await page.locator('.jcck-theme-weak li').allInnerTexts()).join(' ')}`);
  await page.emulateMedia({ forcedColors: null });
  await page.reload();
  await frame.locator('.jcck-error').first().waitFor();
  await color('Buttons, links and what is chosen').fill('#ffcc00');
  check('a colour shows at once', await until(button, 'backgroundColor', 'rgb(255, 204, 0)'));
  await page.locator('.jcck-theme-weak').waitFor();
  check('a colour some people can not read is said', (await page.locator('.jcck-theme-weak li').allInnerTexts()).some((text) => text.includes('text on buttons')), (await page.locator('.jcck-theme-weak').innerText()));
  await look(page, 'theme-weak', APP);
  await color('Buttons, links and what is chosen').fill('#zz');
  await color('Buttons, links and what is chosen').blur();
  await page.getByText('Enter a colour, like').waitFor();
  check('a wrong one is said, and the preview waits', await css(button, 'backgroundColor') === 'rgb(255, 204, 0)');
  await page.getByLabel('Pick a colour: Buttons, links and what is chosen').first().evaluate((input) => { input.value = '#00695c'; input.dispatchEvent(new Event('input', { bubbles: true })); });
  check('a colour can be picked', await until(button, 'backgroundColor', 'rgb(0, 105, 92)') && await color('Buttons, links and what is chosen').inputValue() === '#00695c');
  await page.locator('.jcck-theme-weak').waitFor({ state: 'detached' });

  const corners = page.getByRole('slider', { name: 'Round corners of boxes' });
  const before = await corners.evaluate((slider) => slider.getBoundingClientRect().width);
  await corners.focus();
  await page.keyboard.press('End');
  check('a slider works with the keyboard, and says its value', await until('.jcck-card', 'borderTopLeftRadius', '32px') && await corners.getAttribute('aria-valuetext') === '2rem');
  check('and stays as long as it was', await corners.evaluate((slider) => slider.getBoundingClientRect().width) === before);
  await page.getByRole('button', { name: 'Round corners of boxes: like the theme it is based on' }).click();
  check('it goes back to the theme below, and the focus stays', await until('.jcck-card', 'borderTopLeftRadius', '4px') && await page.evaluate(() => document.activeElement.getAttribute('aria-label')) === 'Write the size: Round corners of boxes');
  await page.getByLabel('Write the size: Round corners of boxes').fill('24px');
  check('a size can be written', await until('.jcck-card', 'borderTopLeftRadius', '24px') && await corners.inputValue() === '1.5');
  await page.getByRole('radio', { name: 'Dark' }).check();
  await page.getByText('The site template has no dark version').waitFor();
  check('dark colours are shown, also when the template has none', await until('.jcck-page', 'backgroundColor', 'rgb(15, 20, 29)') && await page.getByLabel('With the colours of the site template').isDisabled(), await css('.jcck-page', 'backgroundColor'));
  await color('Buttons, links and what is chosen').fill('#80cbc4');
  check('and have their own values', await until(button, 'backgroundColor', 'rgb(128, 203, 196)'));
  await look(page, 'theme-dark', APP);
  await page.getByRole('radio', { name: 'Light' }).check();
  check('light is as it was', await until(button, 'backgroundColor', 'rgb(0, 105, 92)') && await page.getByLabel('With the colours of the site template').isChecked());
  await frame.locator(button).first().click();
  check('the examples lead nowhere', await frame.locator('.jcck-card').count() === 2 && page.url().includes('#/themes/'));
  await page.getByLabel('Page in the preview').selectOption({ label: `Themed ${stamp}` });
  await frame.locator('.jcck-empty').waitFor();
  check('the preview can be an App', await until('.jcck-empty', 'borderTopLeftRadius', '24px'));
  await page.getByRole('button', { name: 'Phone' }).click();
  await save(page);
  await page.locator('.jcck-savebar').getByText('Saved', { exact: false }).waitFor();

  // ---- Somebody else changed it meanwhile
  const name = new URL(page.url()).hash.split('/').pop();
  const theirs = (await w.call('themes.get', { name })).data.form.values;
  await w.call('themes.save', { name, values: { ...theirs, title: `${named} two` } });
  await color('Text on buttons').fill('#fff');
  await save(page);
  await page.getByRole('button', { name: 'Load it again' }).click();
  await page.getByRole('heading', { name: `${named} two` }).waitFor();
  check('a change of somebody else is not lost', await color('Buttons, links and what is chosen').inputValue() === '#00695c' && await color('Text on buttons').inputValue() === '');

  // ---- As a file, for an App, and gone
  const [file] = await Promise.all([page.waitForEvent('download'), page.getByRole('button', { name: 'Download' }).click()]);
  const text = readFileSync(await file.path(), 'utf8');
  check('it is a theme.json', file.suggestedFilename() === 'theme.json' && JSON.parse(text).colors.accent.join() === '#00695c,#80cbc4', text);
  await page.locator(APP).getByRole('link', { name: 'Themes', exact: true }).first().click();
  await card(`${named} two`).waitFor();
  await page.getByLabel('Add a theme from a file').setInputFiles({ name: 'theme.json', mimeType: 'application/json', buffer: Buffer.from(text.replace(`${named} two`, `Copy ${stamp}`)) });
  await card(`Copy ${stamp}`).waitFor();
  check('and comes in again', (await page.locator('.jcck-saved').innerText()).includes(`Copy ${stamp}`));
  await page.getByLabel('Add a theme from a file').setInputFiles({ name: 'x.json', mimeType: 'application/json', buffer: Buffer.from('no') });
  await page.getByRole('alert').getByText('can\'t be read').waitFor();
  await page.getByLabel(`Use ${named} two for an App`).selectOption({ label: `Themed ${stamp}` });
  await card(`${named} two`).getByText(`Used by: Themed ${stamp}`).waitFor();
  const front = await open({ width: 1200, height: 900 });
  await front.goto(`${base}/index.php?option=com_joomcck&view=records&app_id=${app.id}`);
  check('the App has it on the website', await front.locator('.jcck-empty').evaluate((element) => getComputedStyle(element).borderTopLeftRadius) === '24px');
  // The preview is still being drawn when it is deleted: it must not ask for a theme that is gone.
  const drawing = (request) => request.url().includes('themes.draw') || (request.postData() ?? '').includes('themes.draw');
  await page.route((url) => url.href.includes('com_joomcck'), async (route) => { if (drawing(route.request())) await page.waitForTimeout(1200); await route.continue().catch(() => {}); });
  await page.getByRole('link', { name: `${named} two` }).click();
  await page.getByRole('button', { name: 'Delete this theme' }).click();
  await page.getByRole('button', { name: 'Delete for good' }).click();
  await card(`Copy ${stamp}`).waitFor();
  check('a theme can be deleted', await card(`${named} two`).count() === 0);
  await page.waitForTimeout(1500);
  await page.unrouteAll({ behavior: 'wait' });

  // ---- On a phone, in the dark
  await page.evaluate(() => { Object.assign(document.documentElement.dataset, { bsTheme: 'dark', colorScheme: 'dark' }); });
  await look(page, 'dark-themes', APP);
  await page.setViewportSize({ width: 390, height: 844 });
  await page.getByRole('link', { name: `Copy ${stamp}` }).click();
  await frame.locator('.jcck-error').first().waitFor();
  await look(page, 'phone-theme', APP);
}

/** Drafts: what was typed is there again, and nobody leaves a page without knowing what is lost. */
async function drafts() {
  const w = await world(site, results, 'd');
  const ids = await w.homes('Drafts');
  await w.field(ids.typeId, 'html', 'Story', { required: '0' });
  const form = `${base}/${ids.formUrl}`;
  const draft = (page) => page.locator('.jcck-draft');
  const kept = (page) => page.locator('.jcck-draft-kept');
  const title = (page) => page.getByRole('textbox', { name: 'Title' });
  /** Leaves the page, and says whether the browser asked first. */
  const leaves = async (page, how) => {
    let isAsked = false;
    const answer = (dialog) => { isAsked = true; void dialog.accept(); };
    page.on('dialog', answer);
    await how();
    page.off('dialog', answer);
    return !isAsked;
  };
  const home = (page) => page.goto(`${base}/index.php`);

  const page = await open({ width: 1200, height: 900 });
  await logIn(page);
  await page.goto(form);
  const frame = page.frameLocator('.jcck-editor iframe').locator('body');
  await frame.waitFor();
  await page.waitForTimeout(2600);
  check('a form nobody touched has no draft', await kept(page).count() === 0 && await leaves(page, () => page.reload()));
  await frame.waitFor();
  await frame.click();
  await page.keyboard.type('Only in the editor');
  await kept(page).waitFor();
  check('a text in the editor is kept, and people read when', /^Draft kept at \d\d:\d\d$/.test(await kept(page).innerText()), await kept(page).innerText());
  check('who only hears the page hears it once', await page.locator('jcck-errors [role=status]').innerText() === await kept(page).innerText());
  await title(page).fill('Typed just before leaving');
  await frame.click();
  await page.keyboard.press('Control+End');
  await page.keyboard.type(', also at the end');
  check('the browser does not ask when all of it is kept', await leaves(page, () => home(page)));
  await page.goto(form);
  await draft(page).waitFor();
  await frame.getByText('Only in the editor, also at the end').waitFor();
  check('everything is there again, also what was typed last', await title(page).inputValue() === 'Typed just before leaving', await title(page).inputValue());
  await look(page, 'draft', '.com-joomcck');
  await page.getByRole('button', { name: 'Start again' }).click();
  await draft(page).waitFor({ state: 'detached' });
  await title(page).waitFor();
  check('people can start again', await title(page).inputValue() === '');
  await title(page).fill('Typed');
  await kept(page).waitFor();
  await title(page).fill('');
  await kept(page).waitFor({ state: 'detached' });
  check('an empty form is no draft', (await sql(site, `select count(*) from jc7_joomcck_drafts where app_id=${ids.appId}`)) === '0');

  // The server is away for a moment.
  await page.route('**/*record.draft*', (route) => route.abort());
  await title(page).fill('Not kept');
  await page.locator('.jcck-draft-failed').waitFor();
  check('people are told when a draft could not be kept, and asked before they leave', !await leaves(page, () => page.reload()));
  noise.splice(0, noise.length, ...noise.filter((line) => !line.includes('ERR_FAILED')));
  await page.unroute('**/*record.draft*');

  // Saving while a draft is on its way
  await title(page).fill('Saved at once');
  await page.getByRole('textbox', { name: 'City' }).fill('Fes');
  await kept(page).waitFor();
  await title(page).fill('Saved at once!');
  await frame.click();
  await page.keyboard.type('With a text');
  check('a form that is saved does not ask either', await leaves(page, async () => { await page.getByRole('button', { name: 'Save', exact: true }).click(); await page.locator('.jcck-record').waitFor(); }));
  check('with the text of the editor', (await page.locator('.jcck-record').innerText()).includes('With a text'));
  await page.waitForTimeout(400);
  check('and leaves no draft behind', (await sql(site, `select count(*) from jc7_joomcck_drafts where app_id=${ids.appId}`)) === '0');

  // ---- A record that is there already
  const edit = `${form}&id=${page.url().match(/(\d+)-saved/)[1]}`;
  await page.goto(edit);
  await title(page).fill('Changed on the way');
  await kept(page).waitFor();
  await page.goto(edit);
  await page.getByText('You changed this on').waitFor();
  check('the changes are offered', await title(page).inputValue() === 'Saved at once!');
  await look(page, 'draft-offered', '.com-joomcck');
  await title(page).fill('Something else');
  await page.waitForTimeout(2600);
  check('until people decide, nothing is written over them, and the browser asks', await kept(page).count() === 0 && !await leaves(page, () => page.reload()));
  await page.getByRole('link', { name: 'Go on with it' }).click();
  await page.getByText('These are your changes of').waitFor();
  check('they go on with them', await title(page).inputValue() === 'Changed on the way');
  await page.setViewportSize({ width: 390, height: 844 });
  await look(page, 'draft-phone', '.com-joomcck');
  await page.getByRole('button', { name: 'Delete the draft' }).click();
  await draft(page).waitFor({ state: 'detached' });
  check('or delete them', await title(page).inputValue() === 'Saved at once!' && !page.url().includes('draft='), page.url());

  // ---- Guests
  await w.call('types.save', { id: ids.typeId, values: { params: { submit_access: '1' } } });
  const guest = await open({ width: 1200, height: 900 });
  await guest.goto(form);
  await title(guest).waitFor();
  check('the browser does not ask guests who typed nothing', await leaves(guest, () => guest.reload()));
  await title(guest).fill('Of a guest');
  await guest.waitForTimeout(2300);
  check('but it asks who did, because nothing is kept for them', await kept(guest).count() === 0 && !await leaves(guest, () => home(guest)));
}

/** The preview: the page of the record over the form, which keeps its place and its answers. */
async function preview() {
  const w = await world(site, results, 'v');
  const ids = await w.homes('Previews');
  await w.field(ids.typeId, 'image', 'Photo');
  const page = await open({ width: 1200, height: 900 });
  await logIn(page);
  await page.goto(`${base}/${ids.formUrl}`);
  const title = page.getByRole('textbox', { name: 'Title' });
  const dialog = page.getByRole('dialog', { name: 'Preview' });
  const inside = page.frameLocator('.jcck-preview-dialog iframe');
  const button = page.getByRole('button', { name: 'Preview' });
  await title.fill('Looked at before');
  await page.getByRole('textbox', { name: 'About' }).fill('As it will be');
  await page.locator('input[type=file]').first().setInputFiles({ name: 'Sea.png', mimeType: 'image/png', buffer: png(400, 300) });
  await button.click();
  await inside.getByText('As it will be').waitFor();
  check('the preview opens over the form', await dialog.isVisible() && await inside.locator('h1').innerText() === 'Looked at before');
  check('with what is left out', (await inside.locator('body').innerText()).includes('not right there: City'), await inside.locator('body').innerText());
  check('and with the picture that was just sent', await inside.locator('.jcck-record img').first().evaluate(async (img) => { img.loading = 'eager'; await img.decode(); return img.naturalWidth > 0; }));
  check('it looks like the page of a record', await inside.locator('.jcck-fields dt').first().evaluate((dt) => getComputedStyle(dt).color) !== 'rgb(0, 0, 0)');
  await look(page, 'preview', '.com-joomcck');
  await inside.locator('.jcck-back a').click();
  await page.waitForTimeout(400);
  check('a link in it leads nowhere', await inside.locator('h1').innerText() === 'Looked at before');
  await page.keyboard.press('Escape');
  await dialog.waitFor({ state: 'hidden' });
  check('Escape closes it, also from the page inside, and the form is as it was', await title.inputValue() === 'Looked at before' && await page.evaluate(() => document.activeElement?.textContent?.trim()) === 'Preview');
  check('the form shows no mistakes yet', await page.locator('.jcck-error').count() === 0);
  await title.fill('Looked at again');
  await button.click();
  await inside.getByText('Looked at again').waitFor();
  await page.setViewportSize({ width: 390, height: 844 });
  check('it fits on a phone', await dialog.evaluate((box) => box.getBoundingClientRect().right <= innerWidth && box.scrollWidth <= box.clientWidth));
  await look(page, 'preview-phone', '.com-joomcck');
  await page.getByRole('button', { name: 'Close' }).click();
  check('nothing is saved', await sql(site, `select count(*) from jc7_joomcck_records where app_id=${ids.appId}`) === '0');

  // The session is over while people write.
  await page.context().clearCookies();
  await button.click();
  await page.getByText('You are not logged in any more.').waitFor();
  check('people read why there is no preview, and keep their answers', !await dialog.isVisible() && await title.inputValue() === 'Looked at again');
  // An open page goes on trying to keep the draft.
  await page.close();
  noise.splice(0, noise.length, ...noise.filter((line) => !line.includes('403')));
}

/** Heading, text for guests and own buttons: made in the builder, then used. */
async function frame() {
  const w = await world(site, results, 'u');
  const ids = await w.homes('Buttons');
  const page = await open({ width: 1500, height: 1000 });
  await login(page);
  await page.goto(`${admin}#/types/${ids.typeId}/forms/main`);
  const drawn = page.frameLocator('.jcck-builder-page iframe, .jcck-builder iframe').first();
  await drawn.getByRole('button', { name: 'Save', exact: true }).waitFor();
  check('the builder shows the heading and the buttons', (await drawn.locator('h1').innerText()).includes('Home') && await drawn.getByRole('link', { name: 'Cancel' }).isVisible());
  await page.getByText('Heading, buttons, and what happens after saving').click();
  await page.getByLabel('Heading', { exact: true }).selectOption({ label: 'My own' });
  await page.getByLabel('Text of the heading').fill('Tell us about your home');
  await page.getByLabel('Text for people who are not signed in').fill('<p>You can <b>not</b> change it later.</p>');
  await drawn.getByRole('heading', { name: 'Tell us about your home' }).waitFor();
  check('and follows while somebody types', await settles(() => drawn.locator('.jcck-form-note b').isVisible()));
  const rows = page.locator('[data-jcck-path="params.buttons"]');
  for (const [i, [does, text]] of [['Save and continue', ''], ['Save and add another', 'One more'], ['Save as copy', ''], ['Cancel', '']].entries()) {
    await rows.getByRole('button', { name: /^Add/ }).click();
    await rows.getByRole('combobox', { name: 'Button' }).nth(i).selectOption({ label: does });
    if (text) await rows.getByRole('textbox', { name: 'Text' }).nth(i).fill(text);
  }
  await page.getByLabel('The buttons are').selectOption({ label: 'Above and below' });
  check('the buttons too', await settles(async () => await drawn.getByRole('button', { name: 'One more' }).count() === 2 && await drawn.getByRole('button', { name: 'Save', exact: true }).count() === 0));
  await look(page, 'builder-buttons', APP);
  await drawn.locator('h1').scrollIntoViewIfNeeded();
  await look(page, 'builder-heading', APP);
  await page.locator('.jcck-part-row').filter({ hasText: /^Box/ }).first().locator('.jcck-part-name').click();
  await page.locator('.jcck-part').first().getByLabel('Title', { exact: true }).first().fill('Your home');
  const icon = page.getByRole('combobox', { name: 'Icon' }).first();
  await icon.fill('house');
  await page.getByRole('option', { name: 'house' }).waitFor();
  await look(page, 'builder-icons', APP);
  await page.getByRole('option', { name: 'house' }).click();
  check('a box gets an icon', await settles(() => drawn.locator('.jcck-form-title .fa-house').isVisible()) && await drawn.locator('.fa-house').evaluate((one) => getComputedStyle(one, '::before').fontFamily).then((font) => /awesome/i.test(font)));
  await page.getByRole('button', { name: 'Save', exact: true }).click();
  await page.locator('.jcck-saved', { hasText: 'Saved' }).waitFor();
  await page.close();

  const visitor = await open({ width: 1200, height: 900 });
  await logIn(visitor);
  await visitor.goto(`${base}/${ids.formUrl}`);
  const title = visitor.getByRole('textbox', { name: 'Title' });
  const city = visitor.getByRole('textbox', { name: 'City' });
  await title.fill('Blue house');
  const actions = visitor.locator('.jcck-form .jcck-actions');
  check('the buttons are above and below the questions', await actions.count() === 2 && (await actions.first().boundingBox()).y < (await title.boundingBox()).y && (await actions.last().boundingBox()).y > (await city.boundingBox()).y);
  check('the first one is the main one', (await actions.last().locator('.jcck-button-primary').allInnerTexts()).join() === 'Save and continue');
  await look(visitor, 'form-buttons', '.com-joomcck');
  check('the page shows the icon', await visitor.locator('.jcck-form-title .fa-house').evaluate((one) => one.getBoundingClientRect().width > 0 && /awesome/i.test(getComputedStyle(one, '::before').fontFamily)));
  // Mistakes come between the buttons above and the questions, and are read first.
  await actions.first().getByRole('button', { name: 'One more' }).click();
  await visitor.locator('.jcck-form-errors').waitFor();
  await city.fill('Fes');
  await city.press('Enter');
  await visitor.waitForURL(/id=\d+|\/\d+/);
  await visitor.getByText('Saved.').first().waitFor();
  check('Enter presses the first button that saves: people go on with the record', await title.inputValue() === 'Blue house' && await visitor.getByRole('button', { name: 'Save as copy' }).first().isVisible());
  await city.fill('Tetouan');
  await actions.last().getByRole('button', { name: 'Save as copy' }).click();
  await visitor.getByText('Now you are changing the copy.').waitFor();
  check('a copy is made, and people are in it', await title.inputValue() === 'Blue house (2)' && await city.inputValue() === 'Tetouan');
  await look(visitor, 'form-copied', '.com-joomcck');
  await actions.last().getByRole('button', { name: 'One more' }).click();
  check('one more: an empty form', await settles(async () => !/[?&]id=/.test(visitor.url()) && await title.inputValue() === ''), visitor.url());
  check('two records were saved', await sql(site, `select count(*) from jc7_joomcck_records where app_id=${ids.appId}`) === '2');
  await visitor.setViewportSize({ width: 390, height: 844 });
  await look(visitor, 'form-buttons-phone', '.com-joomcck');
  await visitor.close();
}

/** One answer, changed on the page of the record and in a list. */
async function change() {
  const w = await world(site, results, 'c');
  const ids = await w.homes('Pencils');
  await w.field(ids.typeId, 'image', 'Photo');
  await w.field(ids.typeId, 'text', 'Mood');
  await w.call('types.save', { id: ids.typeId, values: { params: { change_in: 'both', rating_access: '1', rating_own: '1' } } });
  const admin = await w.person('admin');
  const photo = (await w.call('types.get', { id: ids.typeId })).data.fields.find((one) => one.name === 'photo').id;
  const sea = await w.upload(admin, { ids, field: photo, name: 'Sea.png', bytes: png(400, 300) });
  const more = { state: '1', access: '1', 'fields.mood': 'calm' };
  const record = (await w.submit(ids, admin, w.home('Harbour house', { ...more, 'fields.photo': [{ file: sea.id }] }))).url;
  await w.submit(ids, admin, w.home('Garden flat', more));
  const alias = (await w.call('apps.list')).data.find((row) => row.id === ids.appId).alias;
  const folder = `${folderOf(site)}/templates/cassiopeia/html/com_joomcck/apps/${alias}`;
  mkdirSync(`${folder}/fields/mood`, { recursive: true });
  writeFileSync(`${folder}/fields/mood/input.js`, `import { ref } from '@joomcck/vue';
    export default { props: ['path', 'input', 'modelValue', 'attrs'], emits: ['update:modelValue'],
      setup: () => ({ presses: ref(0) }),
      template: '<button type="button" class="own-mood" :id="attrs.id" @click="presses++; $emit(\\'update:modelValue\\', \\'pressed \\' + presses)">{{ modelValue }}</button>' };`);

  try {
    const page = await open({ width: 1200, height: 900 });
    const dialog = page.getByRole('dialog');
    const pencil = (name) => page.getByRole('link', { name, exact: true });
    const status = page.locator('.jcck-changed');
    const go = async (address) => { await page.goto(address); await status.waitFor({ state: 'attached' }); };
    const press = async (name) => { await pencil(name).click(); await dialog.waitFor(); await dialog.locator('.jcck-input').waitFor(); };
    const gone = () => dialog.waitFor({ state: 'detached' });
    const focused = () => page.evaluate(() => document.activeElement?.getAttribute('aria-label') ?? document.activeElement?.id);
    const answer = (name) => page.locator(`.jcck-record .jcck-field-${name} dd`).innerText();
    const fits = () => dialog.evaluate((box) => { const { left, right, top, bottom } = box.getBoundingClientRect(); return left >= 0 && right <= innerWidth && top >= 0 && bottom <= innerHeight && box.scrollWidth <= box.clientWidth; });
    await logIn(page);
    await go(record);
    await look(page, 'change-page', '.com-joomcck');

    // ---- Giving up
    await press('Change City');
    const box = dialog.getByRole('textbox', { name: 'City' });
    check('a pencil opens one question, ready to type', await focused() === 'jcck-change-fields-city' && await box.inputValue() === 'Rabat' && await dialog.locator('.jcck-input').count() === 1 && await fits(), await focused());
    await look(page, 'change-dialog', '.jcck-change-dialog');
    await page.keyboard.press('Escape');
    await gone();
    check('Escape closes it at once when nothing was typed, and people are where they were', await focused() === 'Change City', await focused());
    await press('Change City');
    await box.fill('');
    await dialog.getByRole('button', { name: 'Save' }).click();
    await dialog.locator('.jcck-error').first().waitFor();
    check('a mistake is said at the question', await dialog.isVisible() && await focused() === 'jcck-change-fields-city' && await box.getAttribute('aria-invalid') === 'true');
    await look(page, 'change-mistake', '.jcck-change-dialog');
    await page.keyboard.press('Escape');
    await dialog.getByText('This is not saved yet.').waitFor();
    check('what was typed is not given up by one Escape', await dialog.isVisible());
    await page.keyboard.press('Escape');
    await gone();
    await press('Change City');
    await box.fill('Never saved');
    await dialog.getByRole('link', { name: 'Cancel' }).click();
    await gone();
    check('Cancel leaves the page and the answer as they are', page.url() === record && await answer('city') === 'Rabat' && await focused() === 'Change City', `${page.url()} ${await focused()}`);

    // ---- Saving
    await page.evaluate(() => { window.isSamePage = true; scrollTo(0, 120); });
    await press('Change City');
    await box.fill('Fes');
    await page.keyboard.press('Enter');
    await gone();
    await page.locator('.jcck-field-city dd', { hasText: 'Fes' }).waitFor();
    check('it is saved, and the page shows it without loading again', await page.evaluate(() => window.isSamePage && scrollY === 120));
    check('people read that it is saved, and are where they were', await status.innerText() === 'Saved.' && await status.isVisible() && await focused() === 'Change City', `${await status.innerText()} ${await focused()}`);
    const stars = page.locator('input.jcck-stars').first();
    await stars.focus();
    await page.keyboard.press('ArrowRight');
    check('the stars of the page still work', /^\d of 5 stars$/.test(await stars.getAttribute('aria-valuetext') ?? ''), await stars.getAttribute('aria-valuetext'));
    await pencil('Change Title').focus();
    await page.keyboard.press('Enter');
    await dialog.getByRole('textbox', { name: 'Title' }).fill('Harbour palace');
    await page.keyboard.press('Enter');
    await gone();
    await page.locator('h1', { hasText: 'Harbour palace' }).waitFor();
    check('a new title is everywhere on the page', (await page.title()).includes('Harbour palace') && !(await page.locator('.mod-breadcrumbs').innerText()).includes('house'), await page.title());
    await press('Change Kind');
    await dialog.getByLabel('Flat').uncheck();
    await dialog.getByRole('button', { name: 'Save' }).click();
    await gone();
    await page.locator('.jcck-field-kind dd', { hasNotText: 'Flat' }).waitFor();
    check('choices', await answer('kind') === 'House & garden', await answer('kind'));
    await press('Change Mood');
    await dialog.locator('.own-mood').click();
    await dialog.getByRole('button', { name: 'Save' }).click();
    await gone();
    await page.locator('.jcck-field-mood dd', { hasText: 'pressed 1' }).waitFor();
    check('an own script asks in it too', true);
    await press('Change Photo');
    await dialog.locator('input[type=file]').first().setInputFiles({ name: 'Hill.png', mimeType: 'image/png', buffer: png(300, 200) });
    await dialog.getByRole('button', { name: 'Save' }).click();
    await gone();
    await page.locator('.jcck-field-photo img[width="300"]').waitFor();
    check('a picture is sent and replaced', await page.locator('.jcck-field-photo img').count() === 1);

    // ---- Meanwhile somebody else changes it
    await press('Change City');
    await sql(site, `update jc7_joomcck_records set version = version + 1 where id = ${record.match(/record\/(\d+)/)[1]}`);
    await box.fill('Sale');
    await dialog.getByRole('button', { name: 'Save' }).click();
    await dialog.locator('.jcck-form-errors').waitFor();
    check('people hear that somebody else changed the record', await box.inputValue() === 'Sale' && await answer('city') === 'Fes');
    await dialog.getByRole('button', { name: 'Save' }).click();
    await gone();
    await page.locator('.jcck-field-city dd', { hasText: 'Sale' }).waitFor();
    check('and the next try counts', true);

    // ---- In a list
    await go(`${base}/${ids.listUrl}`);
    await look(page, 'change-cards', '.com-joomcck');
    await press('Change City: Garden flat');
    await box.fill('Tangier');
    await page.keyboard.press('Enter');
    await gone();
    await page.locator('.jcck-card', { hasText: 'Tangier' }).waitFor();
    check('in a list too, and people are where they were', await focused() === 'Change City: Garden flat' && await page.locator('.jcck-card').count() === 2, await focused());
    await w.call('apps.save', { id: ids.appId, values: { params: { list_layout: 'table' } } });
    await go(`${base}/${ids.listUrl}&filter[city]=Tangier`);
    const row = page.locator('.jcck-table tbody tr').first();
    const high = () => row.evaluate((tr) => tr.offsetHeight);
    const clear = () => pencil('Change City: Garden flat').evaluate((link) => getComputedStyle(link).opacity);
    await page.mouse.move(0, 0);
    const [away, before] = [await clear(), await high()];
    await row.hover();
    check('in a table the pencils come with the mouse, and nothing moves', away === '0' && await clear() === '1' && await high() === before, `${away} ${await clear()}`);
    await page.mouse.move(0, 0);
    await pencil('Change City: Garden flat').focus();
    check('or with the keyboard', await clear() === '1');
    const covered = await row.evaluate((tr) => [...tr.querySelectorAll('.jcck-change')].filter((link) => { const { left, top, width, height } = link.getBoundingClientRect(); return left + width < innerWidth && [0.2, 0.5, 0.8].some((part) => { const hit = document.elementFromPoint(left + width * part, top + height / 2); return hit?.closest('.jcck-table-wrap') && hit !== link; }); }).map((link) => link.ariaLabel));
    check('nothing lies over them', covered.length === 0, covered.join());
    await look(page, 'change-table', '.com-joomcck');
    if (await page.locator('.jcck-table tbody tr').count() === 1) {
      await press('Change City: Garden flat');
      await box.fill('Agadir');
      await page.keyboard.press('Enter');
      await gone();
      await page.locator('.jcck-empty').waitFor();
      check('a record that does not fit the filter any more leaves the list, and people stay at the list', await page.evaluate(() => document.activeElement?.matches('[data-jcck-results]')), await page.evaluate(() => document.activeElement?.outerHTML.slice(0, 100)));
    } else check('the list is filtered', false, page.url());

    // ---- On a phone
    await page.setViewportSize({ width: 390, height: 844 });
    await go(record);
    await press('Change Kind');
    check('it fits on a phone', await fits());
    await look(page, 'change-phone', '.jcck-change-dialog');

    // ---- The session is over
    await page.context().clearCookies();
    await dialog.getByLabel('room').check();
    await dialog.getByRole('button', { name: 'Save' }).click();
    await dialog.getByText('You are not logged in any more.').waitFor();
    check('people read that they are not logged in any more, and keep their answer', await dialog.getByLabel('room').isChecked());
    noise.splice(0, noise.length, ...noise.filter((line) => !/status of (403|422)/.test(line)));
  } finally {
    rmSync(folder, { recursive: true, force: true });
  }
}

/** A repeatable group: its owner makes one, and people add entries. */
async function groups() {
  const w = await world(site, results, 'g');
  const app = (await w.makeApp(`Contacts ${stamp}`)).data;
  const [appId, typeId] = [app.id, app.types[0]];
  await w.call('types.save', { id: typeId, values: { title: 'Contact', state: '1', params: { submit_access: '2', autopublish: '1', default_access: '1', change_in: 'record' } } });
  const page = await open({ width: 1280, height: 1000 });
  const at = (path) => page.locator(`[data-jcck-path="${path}"]`);
  const focused = () => page.evaluate(() => document.activeElement?.name || document.activeElement?.ariaLabel || document.activeElement?.innerText);
  const folder = `${folderOf(site)}/templates/cassiopeia/html/com_joomcck/apps/${(await w.call('apps.list')).data.find((row) => row.id === appId).alias}`;

  try {
    // ---- Its owner makes one
    await login(page);
    await page.goto(`${admin}#/types/${typeId}`);
    await page.getByRole('button', { name: 'Add a field' }).click();
    await page.getByRole('button', { name: 'Repeatable group' }).click();
    await at('label').locator('input').first().fill('People');
    const list = at('params.questions');
    const card = (i) => list.locator('.jcck-rows-row').nth(i);
    const add = list.getByRole('button', { name: 'Add a question' });
    const say = (i, name) => at(`params.questions.${i}.${name}`).locator('.jcck-control, .jcck-switch').first();
    const save = page.locator('.jcck-panel').getByRole('button', { name: 'Save', exact: true });
    await save.click();
    await at('params.questions').locator('.jcck-error').first().waitFor();
    check('a group needs a question, and there is one to write in', await page.locator('.jcck-form-errors li').innerText() === 'Questions' && await focused() === 'params.questions.0.label', await focused());
    await say(0, 'label').fill('Name');
    await say(0, 'required').check();
    await add.click();
    check('a new question is open and has the focus', await focused() === 'params.questions.1.label', await focused());
    await page.keyboard.type('Mail');
    await say(1, 'type').selectOption('email');
    check('a kind has its own settings', await at('params.questions.1.params.maxlength').count() === 0 && await at('params.questions.0.params.maxlength').isVisible());
    await add.click();
    await page.keyboard.type('Price');
    await say(2, 'type').selectOption('number');
    await say(2, 'params.decimals').fill('9');
    await say(2, 'type').selectOption('select');
    check('another kind starts new', await say(2, 'params.options').inputValue() === '' && await at('params.questions.2.params.decimals').count() === 0);
    await say(2, 'type').selectOption('number');
    check('and who comes back finds what was there', await say(2, 'params.decimals').inputValue() === '9');
    for (const i of [2, 0]) await card(i).locator('summary').first().click();
    check('a closed one says what it is', (await card(2).locator('summary').first().innerText()).replace(/\s+/g, ' ') === 'Price Number' && await say(2, 'label').isHidden(), await card(2).locator('summary').first().innerText());
    await save.click();
    await page.locator('#jcck-field-params-questions-2-params-decimals-error').waitFor();
    check('a mistake opens the question it is in, and no other', await focused() === 'params.questions.2.params.decimals' && await say(0, 'label').isHidden() && (await page.locator('.jcck-form-errors li').innerText()) === 'Questions, Entry 3: Decimals', `${await focused()} ${await page.locator('.jcck-form-errors li').innerText()}`);
    await look(page, 'group-settings', APP);
    await say(2, 'params.decimals').fill('2');
    await card(2).getByRole('button', { name: 'Move up: Price' }).click();
    check('questions change places, open ones stay open', await say(1, 'label').inputValue() === 'Price' && await say(1, 'params.decimals').isVisible() && await focused() === 'Move up: Price', await focused());
    await save.click();
    await page.locator('.jcck-list li', { hasText: 'People' }).waitFor();
    const fieldId = (await w.call('types.get', { id: typeId })).data.fields.find((field) => field.name === 'people').id;
    const kept = async () => (await w.call('fields.get', { id: fieldId })).data.form.values.params.questions.map(({ name, type, required, params }) => [name, type, required, params?.decimals].filter(Boolean).join(' ')).join();
    check('it is saved', await kept() === 'name text 1,price number 0 2,mail email 0', await kept());
    await page.locator('.jcck-list li', { hasText: 'People' }).getByRole('button', { name: /^People/ }).click();
    await card(2).waitFor();
    check('next time all are closed', await list.locator('details.jcck-rows-body[open]').count() === 0 && await list.locator('.jcck-rows-row').count() === 3);

    const question = (label, type, params = {}) => ({ label, type, required: '0', params });
    const second = await w.field(typeId, 'group', 'Hours', {}, { min: '2', max: '3', add_text: 'Add a season', questions: [question('Season', 'text'), question('From', 'date'), question('Days', 'select', { options: 'Monday\nTuesday', multiple: '1' }), question('Pages', 'url', { max: '2', labels: '1' })] });
    if (second.status !== 200) throw new Error(second.raw);
    mkdirSync(`${folder}/fields/people/mail`, { recursive: true });
    writeFileSync(`${folder}/fields/people/mail/input.js`, `export default { props: ['path', 'input', 'modelValue', 'attrs'], emits: ['update:modelValue'],
      template: '<button type="button" class="own-mail" :id="attrs.id" @click="$emit(\\'update:modelValue\\', path.split(\\'.\\')[2] + \\'@example.com\\')">{{ modelValue || "none" }}</button>' };`);

    // ---- People fill it in
    await logIn(page);
    await page.goto(`${base}/index.php?option=com_joomcck&view=form&app_id=${appId}&type_id=${typeId}`);
    await page.locator('.own-mail').waitFor();
    await look(page, 'group-form', '.com-joomcck');
    const lines = at('fields.people').locator('.jcck-rows-row');
    const places = () => lines.first().locator('.jcck-input').evaluateAll((all) => all.map((one) => Math.round(one.getBoundingClientRect().left)).join());
    const before = await places();
    await at('fields.people.0.price').locator('input').click();
    await page.keyboard.type('12');
    check('the first letter makes an entry, and nobody loses their place', await focused() === 'fields.people.0.price' && await at('fields.people.0.price').locator('input').inputValue() === '12' && await places() === before, `${await focused()} ${before} ${await places()}`);
    await at('fields.people').getByRole('button', { name: 'Add an entry' }).click();
    await page.keyboard.type('Sara');
    await page.locator('.own-mail').nth(1).click();
    check('an own script draws one question in every entry', (await page.locator('.own-mail').allInnerTexts()).join() === 'none,1@example.com', (await page.locator('.own-mail').allInnerTexts()).join());
    const hours = at('fields.hours').locator('.jcck-rows-cards > li');
    check('the form starts with as many entries as there have to be', await hours.count() === 2);
    await at('fields.hours.1.season').locator('input').fill('Summer');
    await at('fields.hours.1.days').getByLabel('Tuesday').check();
    await at('fields.hours.1.pages.0.url').locator('input').fill('example.com');
    await page.getByLabel('Title').first().fill('A house');
    await page.getByRole('button', { name: 'Save' }).click();
    await page.locator('.jcck-form-errors li').first().waitFor();
    const named = await page.locator('.jcck-form-errors li').allInnerTexts();
    check('mistakes are named with their entry', named.join() === 'People, Entry 1: Name,Hours,Hours: Address' && await focused() === 'fields.people.0.name', `${named} ${await focused()}`);
    await page.locator('.jcck-form-errors li a').last().click();
    check('a link leads into an entry of an entry', await focused() === 'fields.hours.0.pages.0.url', await focused());
    await at('fields.hours.0.pages.0.url').locator('input').fill('https://example.com');
    await at('fields.hours.0.pages').getByRole('button', { name: 'Add another' }).click();
    check('rows inside have their own button', await at('fields.hours.0.pages.1.url').isVisible() && await hours.count() === 2);
    await at('fields.hours.1.season').locator('input').fill('Winter');
    await at('fields.hours').getByRole('button', { name: 'Add a season' }).click();
    check('no more entries than allowed', await hours.count() === 3 && await at('fields.hours').getByRole('button', { name: 'Add a season' }).count() === 0);
    await at('fields.hours').getByRole('button', { name: 'Move up: Entry 2' }).click();
    check('entries change places with what is in them', await at('fields.hours.0.season').locator('input').inputValue() === 'Winter' && await at('fields.hours.1.days').getByLabel('Tuesday').isChecked() && await at('fields.hours.1.pages.0.url').locator('input').inputValue() === 'https://example.com' && !await at('fields.hours.0.days').getByLabel('Tuesday').isChecked());
    await at('fields.hours').getByRole('button', { name: 'Remove: Entry 3' }).click();
    check('after one is removed, the next one is there to go on', await hours.count() === 2 && await focused() === 'Remove: Entry 2', await focused());
    await at('fields.people.0.name').locator('input').fill('Omar');
    await page.setViewportSize({ width: 360, height: 800 });
    await look(page, 'phone-group-form', '.com-joomcck');
    const small = await page.evaluate(() => [...document.querySelectorAll('.jcck-rows-input :is(.jcck-control, .jcck-button, .jcck-choice)')].filter((one) => one.offsetParent && one.getBoundingClientRect().height < 40).map((one) => one.outerHTML.slice(0, 90)));
    check('everything in an entry is large enough for a finger', small.length === 0, small.join(' | '));
    await page.setViewportSize({ width: 1280, height: 1000 });
    await page.getByRole('button', { name: 'Save' }).click();
    await page.waitForSelector('.jcck-record');
    const row = (i) => page.locator('.jcck-field-people tbody tr').nth(i).innerText().then((text) => text.replace(/\s+/g, ' ').trim());
    check('the record has a table', await row(0) === 'Omar 12.00' && await row(1) === 'Sara 1@example.com', `${await row(0)} / ${await row(1)}`);
    await look(page, 'group-record', '.com-joomcck');
    await page.setViewportSize({ width: 360, height: 800 });
    await look(page, 'phone-group-record', '.com-joomcck');
    await page.setViewportSize({ width: 1280, height: 1000 });

    // ---- Later, with the pencil next to it
    await page.getByRole('link', { name: 'Change People', exact: true }).click();
    const dialog = page.getByRole('dialog');
    await dialog.getByRole('button', { name: 'Remove: Entry 1' }).click();
    await dialog.getByRole('button', { name: 'Add an entry' }).click();
    await page.keyboard.type('Lina');
    await look(page, 'group-dialog', '.jcck-change-dialog');
    await dialog.getByRole('button', { name: 'Save' }).click();
    await dialog.waitFor({ state: 'detached' });
    await page.locator('.jcck-field-people td', { hasText: 'Lina' }).waitFor();
    check('a pencil changes the entries where they are', await row(0) === 'Sara 1@example.com' && await row(1) === 'Lina', `${await row(0)} / ${await row(1)}`);

    // ---- In the dark
    const record = page.url();
    await sql(site, `UPDATE jc7_joomcck_apps SET params = JSON_SET(params, '$.color_mode', 'dark') WHERE id = ${appId}`);
    await page.goto(record);
    await look(page, 'dark-group-record', '.com-joomcck');
    await page.locator('.jcck-record').getByRole('link', { name: 'Edit', exact: true }).click();
    await hours.first().waitFor();
    await look(page, 'dark-group-form', '.com-joomcck');
    const weak = await page.evaluate(contrasts);
    check('entries in the dark: edges and texts stand out', weak.length === 0, weak.join(', '));
  } finally {
    rmSync(folder, { recursive: true, force: true });
    for (const name of ['com_joomcck/apps', 'com_joomcck']) try { rmdirSync(`${folderOf(site)}/templates/cassiopeia/html/${name}`); } catch { /* not empty */ }
  }
}

/** Comments with the script of the page: nothing loads the page again, and nothing that is typed gets lost. */
async function comments() {
  const w = await world(site, results, 'co');
  const ids = await w.homes('Chat');
  const [author, member, moderator] = await Promise.all(['author1', 'member1', 'admin'].map((name) => w.person(name)));
  const settings = (more = {}) => w.call('types.save', { id: ids.typeId, values: { params: {
    submit_access: '2', autopublish: '1', review_edits: '0', default_access: '1', comments_by: 'comments', comments_access: '1', comments_write_access: '1', comments_approve: 'guests', comments_edit_own: '1', comments_delete_own: '1',
    comments_author_moderates: '0', comments_author_closes: '1', comments_level_access: '0', comments_private_write_access: '2', comments_private_access: '0', comments_private_author: '1', comments_vote_access: '2', comments_votes_access: '1',
    comments_unpublish_at: '0', comments_show: ['title', 'name', 'date', 'avatar'], comments_sort: 'oldest', comments_limit: '20', comments_limit_choice: '0', comments_depth: '5', comments_fold: '0', comments_editor: '0',
    comments_files_access: '0', comments_files_formats: 'png, pdf', comments_files_size: '1', comments_files_most: '3', comments_files_show: ['size', 'downloads'], ...more } } });
  await settings();
  await sql(site, 'update jc7_joomcck_comments set created=created - interval 1 hour');
  const made = async (title) => (await w.submit(ids, author, w.home(title))).url;
  const [home, flat] = [await made('House by the sea'), await made('Flat in town')];
  // Nobody votes for what they wrote, so these are of somebody else.
  for (const [url, text] of [[home, 'Ask me anything'], [flat, 'Ask me too']]) {
    const { form, send } = w.formIn(await author.go(url));
    await author.go(new URL(send.url, base).href, { method: 'POST', headers: { 'X-CSRF-Token': send.token }, body: new URLSearchParams({ ...send.with, data: JSON.stringify({ ...form.values, text }) }) });
  }

  const size = { width: 1200, height: 900 };
  /** A page of somebody who is logged in already. */
  const as = async (who, viewport = size, colorScheme = 'light') => {
    const page = await open(viewport, colorScheme);
    if (who) await page.context().addCookies([...who.jar].map(([name, value]) => ({ name, value, url: base })));
    return page;
  };
  /** What is done with the comments of one page. */
  const on = (page) => {
    const all = page.locator('[data-jcck-comments]');
    const main = all.locator('[data-jcck-part=form]');
    const status = page.locator('.jcck-changed');
    const comment = (text) => all.locator('.jcck-comment').filter({ has: page.locator(':scope > .jcck-comment-body > .jcck-comment-text', { hasText: text }) });
    const body = (text) => comment(text).locator(':scope > .jcck-comment-body');
    const inside = (text) => comment(text).locator(':scope > [data-jcck-at] form');
    return {
      all, main, comment, body, inside, status,
      go: async (url) => { await page.goto(url); await page.evaluate(() => { window.isSamePage = true; }); await all.waitFor(); },
      write: async (form, text) => { await form.locator('textarea').fill(text); await form.getByRole('button', { name: /Send the comment|Save/ }).click(); },
      tool: (text, name) => body(text).locator('.jcck-comment-tool').filter({ hasText: new RegExp(`^\\s*${name}`) }),
      like: (text) => body(text).locator('.jcck-comment-like'),
      says: (words) => status.filter({ hasText: words }).waitFor(),
      isSame: () => page.evaluate(() => window.isSamePage === true),
      focused: () => page.evaluate(() => { const at = document.activeElement; return at?.dataset.jcckKey?.split('-')[0] ?? (at?.matches('.jcck-comment') ? at.querySelector('.jcck-comment-text')?.textContent.trim() : at?.firstChild?.textContent.trim() || at?.tagName); }),
    };
  };

  // ---- Somebody who is logged in
  const page = await as(member);
  const at = on(page);
  await at.go(home);
  await at.main.locator('textarea').waitFor();
  await at.main.getByRole('button', { name: 'Send the comment' }).click();
  await at.main.locator('.jcck-error').first().waitFor();
  check('an empty comment is refused at the question', await at.main.locator('textarea').evaluate((box) => box === document.activeElement && box.getAttribute('aria-invalid') === 'true'));
  await at.write(at.main, 'Is the garden shared?');
  await at.comment('Is the garden shared?').waitFor();
  await at.says('Thank you');
  check('a comment appears without loading the page, and people are at it', await at.isSame() && await at.focused() === 'Is the garden shared?' && page.url().includes('#comment-'), `${await at.focused()} ${page.url()}`);
  check('the form is empty for the next one', await settles(async () => await at.main.locator('textarea').inputValue() === '') && await at.main.locator('.jcck-error').count() === 0);
  await at.write(at.main, 'And where do we park?');
  await at.comment('And where do we park?').waitFor();

  await at.main.locator('textarea').fill('Half a thought');
  await at.like('Ask me anything').click();
  await at.body('Ask me anything').locator('.jcck-comment-like[aria-pressed=true]').waitFor();
  const voted = [await at.like('Ask me anything').innerText(), await at.focused(), await at.main.locator('textarea').inputValue()];
  check('a vote counts at once; people stay at the button, and what they typed stays', /^\D*1$/.test(voted[0].trim()) && voted[1] === 'vote' && voted[2] === 'Half a thought' && await at.isSame(), voted.join(' | '));

  await at.tool('Is the garden shared?', 'Answer').click();
  await at.inside('Is the garden shared?').locator('textarea').waitFor();
  check('the form to answer opens at the comment, ready to type', await at.focused() === 'TEXTAREA' && await at.inside('Is the garden shared?').locator('textarea:focus').count() === 1 && await at.isSame());
  const twice = await page.evaluate(() => { const ids = [...document.querySelectorAll('[data-jcck-comments] [id]')].map((one) => one.id); return ids.filter((id, index) => ids.indexOf(id) !== index).join(); });
  check('no id is on the page twice', twice === '', twice);
  await look(page, 'comments-answer', '[data-jcck-comments]');
  await page.keyboard.type('We have a dog');
  await at.tool('And where do we park?', 'Edit').click();
  const edit = at.inside('And where do we park?');
  await edit.locator('textarea').waitFor();
  check('a comment that is changed shows its text in the form only', await edit.locator('textarea').inputValue() === 'And where do we park?' && !await at.body('And where do we park?').locator('.jcck-comment-text').isVisible());
  await at.write(edit, 'And where do we park the car?');
  await at.comment('And where do we park the car?').waitFor();
  const open2 = at.inside('Is the garden shared?').locator('textarea');
  check('saving one form keeps what is typed in the other ones', await open2.inputValue() === 'We have a dog' && await at.main.locator('textarea').inputValue() === 'Half a thought' && await at.isSame(), `${await open2.inputValue()} | ${await at.main.locator('textarea').inputValue()}`);
  await at.write(at.inside('Is the garden shared?'), 'We have a dog and a cat');
  await at.comment('Is the garden shared?').locator('.jcck-comment', { hasText: 'We have a dog and a cat' }).waitFor();
  check('an answer stands below what it answers, and its form is gone', await at.inside('Is the garden shared?').count() === 0 && await at.focused() === 'We have a dog and a cat', await at.focused());
  await at.tool('We have a dog and a cat', 'Edit').click();
  await at.inside('We have a dog and a cat').getByRole('link', { name: 'Cancel' }).click();
  check('Cancel closes the form and goes back to the link', await at.inside('We have a dog and a cat').count() === 0 && await at.focused() === 'Edit' && await at.body('We have a dog and a cat').locator('.jcck-comment-text').isVisible() && await at.isSame(), await at.focused());

  await at.tool('And where do we park the car?', 'Delete').click();
  const ask = at.body('And where do we park the car?').locator('.jcck-ask form');
  const { x, width } = await ask.boundingBox();
  check('deleting asks first, inside the page', await ask.isVisible() && x >= 0 && x + width <= size.width);
  await ask.getByRole('button').click();
  await at.comment('And where do we park the car?').waitFor({ state: 'detached' });
  check('a deleted comment is gone at once, and the number is right', /\b3 comments/.test(await at.all.locator('.jcck-comments-title').innerText()) && await at.isSame(), await at.all.locator('.jcck-comments-title').innerText());
  await look(page, 'comments-page', '[data-jcck-comments]');
  const [tab] = await Promise.all([page.context().waitForEvent('page'), at.tool('Is the garden shared?', 'Answer').click({ modifiers: ['ControlOrMeta'] })]);
  await tab.locator('[data-jcck-at]:not([data-jcck-at="0"]) textarea').waitFor();
  check('the link to answer works in a new tab too', new URL(tab.url()).searchParams.get('answer') > 0 && await at.inside('Is the garden shared?').count() === 0, tab.url());
  await tab.close();

  // ---- Files with a comment
  await settings({ comments_files_access: '2' });
  await at.go(flat);
  await at.main.locator('input[type=file]').setInputFiles([{ name: 'The plan.pdf', mimeType: 'application/pdf', buffer: pdf() }, { name: 'View.png', mimeType: 'image/png', buffer: png(60, 40) }]);
  await at.main.getByText('View.png is uploaded.').or(at.main.getByText('The plan.pdf is uploaded.')).first().waitFor();
  await at.main.evaluate((form) => form.scrollIntoView());
  await look(page, 'comments-files-form', '[data-jcck-comments]');
  await at.write(at.main, 'With a plan and a view');
  await at.comment('With a plan and a view').waitFor();
  const links = at.body('With a plan and a view').locator('.jcck-comment-files a');
  check('files are sent with a comment, and the form is empty again', (await links.allInnerTexts()).join() === 'The plan.pdf,View.png' && await settles(async () => await at.main.locator('.jcck-file').count() === 0) && await at.isSame(), (await links.allInnerTexts()).join());
  await at.tool('With a plan and a view', 'Edit').click();
  await at.inside('With a plan and a view').locator('.jcck-file', { hasText: 'The plan.pdf' }).locator('[data-do=remove]').click();
  check('while it is changed, the files are in the form only', await at.inside('With a plan and a view').locator('.jcck-file').count() === 1 && !await links.first().isVisible());
  await at.write(at.inside('With a plan and a view'), 'Only with a view');
  await at.comment('Only with a view').waitFor();
  check('a file can be taken out', (await at.body('Only with a view').locator('.jcck-comment-files a').allInnerTexts()).join() === 'View.png' && await at.isSame());
  await look(page, 'comments-files', '[data-jcck-comments]');
  await settings();

  // ---- A guest, whose comment waits
  const visitor = await as(null);
  const out = on(visitor);
  await out.go(home);
  await out.main.getByRole('textbox', { name: 'Name' }).fill('Zoe');
  await out.main.getByRole('textbox', { name: 'Email' }).fill('zoe@example.com');
  await out.write(out.main, 'Lovely photos');
  await out.says(/check|approve|publish/i);
  check('a guest reads that the comment waits, and sees no tools', await out.comment('Lovely photos').count() === 0 && await out.all.locator('.jcck-comment-tool').count() === await out.all.locator('a[data-jcck-open]').count() && await out.isSame(), await out.status.innerText());

  // ---- Somebody who looks after the page, with the answers folded
  await settings({ comments_fold: '1' });
  const desk = await as(moderator);
  const mod = on(desk);
  await mod.go(home);
  await mod.tool('Lovely photos', 'Publish').click();
  await mod.tool('Lovely photos', 'Unpublish').waitFor();
  check('a waiting comment is published at once', await mod.isSame() && await mod.comment('Lovely photos').locator('.jcck-badge-warning').count() === 0);
  const fold = mod.comment('Is the garden shared?').locator('details.jcck-comment-fold');
  check('answers can start folded', !await mod.comment('We have a dog and a cat').isVisible() && /1 answer/.test(await fold.locator('summary').first().innerText()), await fold.locator('summary').first().innerText());
  await fold.locator('summary').first().click();
  await mod.like('We have a dog and a cat').click();
  await mod.body('We have a dog and a cat').locator('.jcck-comment-like[aria-pressed=true]').waitFor();
  check('what was unfolded stays open', await mod.comment('We have a dog and a cat').isVisible());
  await mod.all.getByRole('button', { name: 'Close the comments' }).click();
  await mod.main.locator('form').waitFor({ state: 'detached' });
  check('closing takes the form away at once', await mod.all.locator('.jcck-comments-note').isVisible() && await mod.isSame());
  await mod.all.getByRole('button', { name: 'Open the comments' }).click();
  await mod.main.locator('textarea').waitFor();
  check('opening brings it back, and it works', await mod.isSame());
  await mod.write(mod.main, 'Open again');
  await mod.comment('Open again').waitFor();

  // ---- A page that is not the one people write on
  await settings({ comments_limit: '2', comments_limit_choice: '1' });
  await at.go(home);
  await at.write(at.main, 'On the last page');
  await at.comment('On the last page').waitFor();
  check('a new comment on another page of the comments is shown with that page', await at.all.locator('[aria-current=page]').innerText() === '3' && await at.isSame(), await at.all.locator('.jcck-comment-pages').innerText());
  await look(page, 'comments-pages', '[data-jcck-comments]');

  // ---- With an editor the page loads again: only then the scripts of the editor are there
  await settings({ comments_editor: '1' });
  await at.go(flat);
  const editor = at.main.locator('iframe').contentFrame().locator('body#tinymce');
  await editor.click();
  await editor.fill('Written in the editor');
  await at.main.getByRole('button', { name: 'Send the comment' }).click();
  await at.comment('Written in the editor').waitFor();
  check('a comment from the editor is sent and shown', await at.comment('Written in the editor').locator('.jcck-comment-text p').count() === 1);
  await at.tool('Written in the editor', 'Edit').click();
  await page.locator('[data-jcck-edits] iframe').waitFor();
  check('changing it opens the editor with the text', await settles(async () => (await page.locator('[data-jcck-edits] iframe').contentFrame().locator('body#tinymce').innerText().catch(() => '')).includes('Written in the editor')));
  await settings();

  // ---- Without a script
  const context = await browser.newContext({ viewport: size, javaScriptEnabled: false });
  await context.addCookies([...member.jar].map(([name, value]) => ({ name, value, url: base })));
  const plain = await context.newPage();
  plain.setDefaultTimeout(9000);
  listen(plain);
  // Keys: without scripts the browser can't tell the test whether a button stands still.
  const bare = on(plain);
  await plain.goto(flat);
  await bare.main.locator('textarea').fill('Without any script');
  await bare.main.getByRole('button', { name: 'Send the comment' }).press('Enter');
  await bare.comment('Without any script').waitFor();
  await bare.tool('Without any script', 'Answer').press('Enter');
  await bare.inside('Without any script').locator('textarea').fill('The answer too');
  await bare.inside('Without any script').getByRole('button', { name: 'Send the comment' }).press('Enter');
  await bare.comment('The answer too').waitFor();
  await bare.like('Ask me too').press('Enter');
  await bare.body('Ask me too').locator('.jcck-comment-like[aria-pressed=true]').waitFor();
  await plain.waitForTimeout(500);
  if (pictures) await plain.screenshot({ path: `${pictures}/comments-plain.png`, fullPage: true });
  check('writing, answering and voting work without a script', /^\D*1$/.test((await bare.like('Ask me too').innerText()).trim()));
  await context.close();

  // ---- The people who look after all comments
  const office = await open(size);
  await login(office);
  await sql(site, `UPDATE jc7_joomcck_comments SET state = 0, user_id = 0, name = 'Zoe', email = 'zoe@example.com' WHERE text LIKE '%Without any script%' AND record_id IN (SELECT id FROM jc7_joomcck_records WHERE app_id = ${ids.appId})`);
  await office.goto(`${admin}#/comments`);
  const manage = office.locator(APP);
  const lines = manage.locator('.jcck-list > li');
  await manage.getByRole('searchbox').fill('any script');
  await office.keyboard.press('Enter');
  const waits = lines.filter({ hasText: 'Without any script' }).first();
  await waits.getByText('Unpublished', { exact: true }).waitFor();
  await manage.getByRole('combobox', { name: 'State' }).selectOption('hidden');
  await waits.getByRole('checkbox').check();
  await look(office, 'comments-manage', APP);
  await manage.getByRole('button', { name: 'Publish', exact: true }).click();
  await manage.getByText('No comment matches.').waitFor();
  check('a waiting comment is published from the page of all comments', await manage.getByRole('button', { name: 'Publish', exact: true }).count() === 0);
  await manage.getByRole('combobox', { name: 'State' }).selectOption('');
  await manage.getByRole('searchbox').fill('The answer too');
  await office.keyboard.press('Enter');
  const goes = lines.filter({ hasText: 'The answer too' });
  await office.waitForFunction(() => { const lines = [...document.querySelectorAll('.jcck-list > li')]; return lines.length > 0 && lines.every((line) => line.textContent.includes('The answer too')); });
  const rows = await goes.count();
  await goes.first().getByRole('checkbox').check();
  await manage.getByRole('button', { name: 'Delete for good' }).click();
  await manage.getByText('Delete the chosen comments with their files?').waitFor();
  await manage.getByRole('button', { name: 'Delete for good' }).click();
  await office.waitForFunction((before) => document.querySelectorAll('.jcck-list > li').length === before - 1, rows);
  await manage.getByRole('searchbox').fill('');
  await office.keyboard.press('Enter');
  await office.waitForFunction(() => document.querySelectorAll('.jcck-list > li').length > 2);
  await look(office, 'comments-manage-all', APP);
  await office.setViewportSize({ width: 360, height: 740 });
  await look(office, 'comments-manage-phone', APP);
  check('and one is deleted after a question', true);

  // ---- A phone, and the dark look
  await sql(site, `UPDATE jc7_joomcck_apps SET params = JSON_SET(params, '$.color_mode', 'dark') WHERE id = ${ids.appId}`);
  const phone = await as(author, { width: 360, height: 740 }, 'dark');
  await phone.goto(home);
  await on(phone).main.locator('textarea').waitFor();
  await on(phone).all.evaluate((all) => all.scrollIntoView());
  await look(phone, 'comments-phone-dark', '[data-jcck-comments]');
}

async function dark(page, eventsId) {
  // Joomla's admin template has its own switch; the app follows the attribute it sets.
  await page.evaluate(() => { document.documentElement.dataset.bsTheme = 'dark'; document.documentElement.dataset.colorScheme = 'dark'; });
  for (const [name, path, wait] of [['dark-apps', '#/apps', 'ul li'], ['dark-new-app', '#/apps/new', 'button'], ['dark-types', '#/types', ':is(li, table)'], ['dark-tags', '#/tags', 'form'], ['dark-app', `#/apps/${eventsId}`, '.jcck-savebar']]) {
    await page.evaluate((hash) => { location.hash = hash; }, path);
    await page.waitForSelector(`${APP} ${wait}`);
    await page.waitForTimeout(250);
    await look(page, name, APP);
  }
  await page.setViewportSize({ width: 390, height: 844 });
  await page.waitForTimeout(250);
  await look(page, 'phone-app-form', APP);
  check('Save is always in reach, also on a phone', await page.locator('.jcck-savebar button').first().evaluate((button) => { const box = button.getBoundingClientRect(); return document.elementFromPoint(box.left + box.width / 2, box.top + box.height / 2) === button; }));
}

/** Following, the messages about it, and what people want to hear. */
async function messages() {
  const w = await world(site, results, 'ms');
  const ids = await w.homes('Loud');
  const [author, member] = await Promise.all([w.person('author1'), w.person('member1')]);
  await w.call('types.save', { id: ids.typeId, values: { params: { submit_access: '2', autopublish: '1', default_access: '1', comments_by: 'comments', comments_access: '1', comments_write_access: '2', comments_approve: 'none' } } });
  const list = `${base}/index.php?option=com_joomcck&view=records&app_id=${ids.appId}`;
  const mine = `${base}/index.php?option=com_joomcck&view=messages`;
  const as = async (who, viewport = { width: 1200, height: 900 }, colorScheme = 'light') => {
    const page = await open(viewport, colorScheme);
    await page.context().addCookies([...who.jar].map(([name, value]) => ({ name, value, url: base })));
    return page;
  };
  const line = (page, text) => page.locator('.jcck-message').filter({ hasText: text });
  await sql(site, `DELETE FROM jc7_joomcck_messages WHERE user_id = ${await sql(site, "SELECT id FROM jc7_users WHERE username='member1'")}`);

  // ---- The button
  const page = await as(member);
  await page.goto(list);
  const at = page.url();
  const button = page.locator('[data-jcck-follow] button');
  await button.focus();
  await page.keyboard.press('Enter');
  await page.locator('[data-jcck-follow] button', { hasText: 'Unfollow' }).waitFor();
  const said = await page.locator('[role="status"]').allInnerTexts();
  check('following needs no new page, and is said aloud', page.url() === at && said.join().includes('You are told about new records here.') && await button.evaluate((one) => one === document.activeElement), said.join(' | '));
  await page.reload();
  check('it is still so on the next visit', (await button.innerText()).trim() === 'Unfollow');

  // ---- What happened meanwhile
  for (const title of ['House with a tower', 'Flat above a bakery']) await w.submit(ids, author, w.home(title));
  await page.reload();
  const link = page.locator('.jcck-messages-link');
  check('the App says that there is something new', (await link.innerText()).trim() === '2 new messages');
  await look(page, 'messages-link', '.jcck-page');
  await link.click();
  await line(page, 'House with a tower').waitFor();
  check('both are in the list, as new ones', await page.locator('.jcck-message-new').count() === 2 && (await page.locator('.jcck-tab[aria-current]').innerText()).trim() === 'New ones (2)', await page.locator('.jcck-message-list').innerText());
  await look(page, 'messages', '.jcck-page');
  await line(page, 'House with a tower').getByRole('link', { name: 'House with a tower' }).click();
  await page.locator('[data-jcck-comments]').waitFor();
  await page.goBack();
  await page.reload();
  check('who opened it has read it', await page.locator('.jcck-message-new').count() === 1 && await line(page, 'House with a tower').count() === 0);
  await page.getByRole('button', { name: 'Mark all as read' }).click();
  await page.getByText('There are no new messages any more.').waitFor();
  check('all at once works too', await page.locator('.jcck-message-new').count() === 0);
  await page.locator('.jcck-tab', { hasText: 'All' }).click();
  await line(page, 'Flat above a bakery').getByRole('button', { name: /^Delete: .*Flat above a bakery/ }).click();
  await page.getByText('Deleted.').waitFor();
  check('one is deleted, the other one stays', await line(page, 'Flat above a bakery').count() === 0 && await line(page, 'House with a tower').count() === 1);

  // ---- What I follow, and the settings
  await page.locator('.jcck-tab', { hasText: 'What I follow' }).click();
  await line(page, 'All new records').first().waitFor();
  await look(page, 'messages-following', '.jcck-page');
  await page.locator('.jcck-tab', { hasText: 'Settings' }).click();
  const form = page.locator('[data-jcck-form]');
  await form.getByLabel('How often').selectOption({ label: 'Once a week' });
  await look(page, 'messages-settings', '.jcck-page');
  const fold = form.locator('.jcck-form-fold', { has: page.locator(`[data-jcck-path="app_${ids.appId}"]`) });
  const box = fold.getByRole('checkbox', { name: 'New records' });
  await fold.locator('summary').click();
  await box.uncheck();
  await form.locator('button[type="submit"]').first().click();
  await page.getByText('Your settings are saved.').waitFor();
  await fold.locator('summary').click();
  check('choices stay', await form.getByLabel('How often').evaluate((menu) => menu.selectedOptions[0].textContent.trim()) === 'Once a week' && !(await box.isChecked()));
  await w.submit(ids, author, w.home('House nobody hears of'));
  await page.goto(mine);
  check('and nobody is told what they left out', await line(page, 'House nobody hears of').count() === 0);
  const told = await as(author);
  await told.goto(mine);
  check('a page without messages says so', await told.locator('.jcck-empty, .jcck-message-list').count() === 1);

  // ---- Who looks after the App says who is told
  const office = await open({ width: 1360, height: 1000 });
  await login(office);
  await office.goto(`${admin}#/apps/${ids.appId}`);
  const settings = office.locator(APP);
  const records = settings.locator('details', { has: office.locator('summary', { hasText: /^\s*Records\s*$/ }) }).last();
  await records.locator('summary').click();
  const who = records.getByLabel('New record', { exact: false }).first();
  const texts = () => records.getByLabel('Your own text').locator('visible=true').count();
  const before = await texts();
  await who.selectOption({ label: 'Nobody' });
  const isGone = await settles(async () => await texts() === before - 1);
  await who.selectOption({ label: 'Followers' });
  check('an own text is only asked for when somebody reads it', isGone && await settles(async () => await texts() === before), `${before} ${await texts()}`);
  await records.getByLabel('Your own text').first().fill('{user} offers {title}');
  await look(office, 'messages-app', APP);
  await save(office);
  await settles(async () => (await sql(site, `SELECT params->>'$.messages.record_new.text' FROM jc7_joomcck_apps WHERE id=${ids.appId}`)) === '{user} offers {title}');
  await office.reload();
  check('the text of the App is stored', await sql(site, `SELECT params->>'$.messages.record_new.text' FROM jc7_joomcck_apps WHERE id=${ids.appId}`) === '{user} offers {title}');
  await office.setViewportSize({ width: 360, height: 740 });
  await records.locator('summary').click();
  await look(office, 'messages-app-phone', APP);

  // ---- A phone in the dark
  await sql(site, `DELETE FROM jc7_joomcck_message_choices WHERE user_id = (SELECT id FROM jc7_users WHERE username='member1')`);
  await w.submit(ids, author, w.home('House at night with a very long name that needs more than one line on a phone'));
  const phone = await as(member, { width: 360, height: 740 }, 'dark');
  await phone.goto(mine);
  check('the own words of the App are used', (await line(phone, 'House at night').innerText()).includes('author1 offers House at night'), await phone.locator('.jcck-page').innerText());
  await look(phone, 'messages-phone-dark', '.jcck-page');
}

/** The second language of the test sites: see tests/german.sh. */
const speaksGerman = (does) => sql(site, `update jc7_languages set published=${does ? 1 : 0} where lang_code='de-DE'`);

/** Five at a time. All at once is too much for a computer that does other things too: pages then take longer than a check waits. */
async function inTurn(jobs) {
  const waiting = [...jobs];
  await Promise.all(Array.from({ length: 5 }, async () => { while (waiting.length) await waiting.shift()(); }));
}

try {
  const parts = { categories, media, tags, forms, groups, examples, builder, answers, editor, drafts, preview, frame, change, comments, messages, filters, themes, upgrade };
  const only = (process.argv[4] ?? '').split(',').filter(Boolean);

  // Most websites have one language, so everything is looked at like that. The other tests have both all the time.
  await speaksGerman(false);

  if (only.length) {
    await inTurn(only.filter((name) => name !== 'languages').map((name) => parts[name]));
  } else {
    const { page, eventsId } = await manage();
    const { upgrade: last, ...others } = parts;
    await inTurn([() => visit(eventsId), () => dark(page, eventsId), ...Object.values(others)]);
    await last();
  }

  await speaksGerman(true);
  if (!only.length || only.includes('languages')) await languages();
} catch (error) {
  check('the test ran to its end', false, error.stack.split('\n').slice(0, 6).join('\n         '));
  // What every open page shows, to see where it stopped.
  for (const page of browser.contexts().flatMap((context) => context.pages())) {
    check(`open page ${page.url()}`, false, (await page.locator('main, #content').first().innerText().catch(() => '')).replace(/\s+/g, ' ').slice(0, 400));
  }
}

// The browser writes down every refused form as well.
const odd = [...new Set(noise)].filter((line) => !/status of 422 .* @ .*(view=form|\/form)|status of 409 .* @ .*#\/themes\//.test(line));
check('no errors in the console', odd.length === 0, odd.join('\n         '));
await browser.close();
await speaksGerman(true);
const bad = results.filter((result) => !result.ok);
console.log(`${site} browser: ${results.length - bad.length} passed, ${bad.length} failed`);
for (const { name, detail } of bad) console.log(`  FAILED ${name}\n         ${detail}`);
process.exit(bad.length ? 1 : 0);

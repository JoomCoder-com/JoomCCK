// Drives the management app and the public pages in a real browser on one site: node tests/browser.mjs [site] [folder for pictures]
// It uses the Playwright of another project, so this one needs no copy: set PLAYWRIGHT_FROM to its package.json.
import { mkdirSync } from 'node:fs';
import { createRequire } from 'node:module';
import { resolve } from 'node:path';
import { PASSWORD } from './lib/browser.mjs';
import { joomla, sql, sqlFile } from './lib/cli.mjs';
import { animation, film, pdf, photo, png, sound } from './lib/files.mjs';
import { uploads6, version6 } from './lib/version6.mjs';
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

if (pictures) mkdirSync(pictures, { recursive: true });

// The full Chromium: the small headless one hangs on pictures of Joomla's admin template.
const browser = await chromium.launch({ channel: 'chromium' });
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

/** Accessibility rules of WCAG 2.1 A and AA, on our part of the page only: the fancy lists are Joomla's own. A picture, when a folder is given. */
async function look(page, name, part) {
  await page.addScriptTag({ path: axe });
  const found = await page.evaluate(async (selector) => {
    const { violations } = await window.axe.run({ include: [selector], exclude: ['.choices'] }, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'] });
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
  const rows = () => page.locator('.jcck-rows-list > li').evaluateAll((items) => items.map((item) => '-'.repeat(Math.round((parseFloat(item.style.paddingInlineStart) - 1) / 1.75)) + item.querySelector('a').textContent).join());
  const becomes = (wanted) => page.waitForFunction((text) => [...document.querySelectorAll('.jcck-rows-list > li')].map((item) => '-'.repeat(Math.round((parseFloat(item.style.paddingInlineStart) - 1) / 1.75)) + item.querySelector('a').textContent).join() === text, wanted).then(() => true, () => false);
  check('categories are added as a tree', await becomes('Food & drink,-Cafés,-Restaurants,Museums,Parks'), await rows());
  await page.getByRole('button', { name: 'Move Parks up' }).click();
  check('a button moves one up', await becomes('Food & drink,-Cafés,-Restaurants,Parks,Museums'), await rows());
  await page.getByRole('button', { name: 'Move Parks below the one before' }).click();
  check('or into the one before', await becomes('Food & drink,-Cafés,-Restaurants,-Parks,Museums'), await rows());
  await page.getByRole('button', { name: 'Move Cafés one level up' }).click();
  check('or out of it', await becomes('Food & drink,-Restaurants,-Parks,Cafés,Museums'), await rows());
  const row = (name) => page.locator('.jcck-rows-list > li', { hasText: name });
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
  await front.waitForSelector('.jcck-form');
  check('a record starts in the open category', (await front.locator('.jcck-form .choices__inner, .jcck-form select[name*=categories]').first().innerText()).includes('Food & drink'));
  await look(front, 'site-form-category', '.com-joomcck');
  await front.getByLabel('Title').first().fill('City museum');
  await front.locator('.jcck-form .choices').first().click();
  await front.locator('.choices__list--dropdown .choices__item', { hasText: 'Museums' }).first().click();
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
  await page.locator('.jcck-rows-list li', { hasText: 'Pictures' }).locator('a, button').filter({ hasText: 'Pictures' }).first().click();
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
  const area = (label) => page.locator('.control-group', { hasText: label }).locator('.jcck-files').first();
  const file = (name, buffer, mimeType = 'application/octet-stream') => ({ name, mimeType, buffer });
  const names = (label) => area(label).locator('[data-jcck-name]').allTextContents();
  const done = (label, count) => page.waitForFunction(([id, wanted]) => [...document.querySelectorAll(`[id="${id}"]`)].some((input) => [...input.closest('.jcck-files').querySelectorAll('[data-jcck-rows] input[type=hidden]')].filter((hidden) => Number(hidden.value) > 0).length === wanted), [`jform_fields_${label.toLowerCase()}`, count]).then(() => true, () => false);

  await area('Pictures').locator('input[type=file]').setInputFiles([file('beach.png', png(1200, 800), 'image/png'), file('tower.jpg', photo(), 'image/jpeg'), file('wide.png', png(1600, 500), 'image/png'), file('notes.txt', Buffer.from('x'))]);
  check('several files upload at once', await done('Pictures', 3), (await names('Pictures')).join());
  check('a wrong one says why, and stays out', (await area('Pictures').locator('[role=alert]:visible').textContent()).includes('jpg, jpeg, png'));
  await look(page, 'site-form-files', '.com-joomcck');
  await area('Pictures').getByRole('button', { name: 'Remove notes.txt' }).click();
  await area('Pictures').getByRole('button', { name: 'Move wide.png up' }).click();
  check('the buttons sort and remove', (await names('Pictures')).join() === 'beach.png,wide.png,tower.jpg', (await names('Pictures')).join());
  check('and keep the focus', await page.evaluate(() => document.activeElement?.getAttribute('aria-label')) === 'Move wide.png up');
  // Like a hand: grab, move over the first row, and let go.
  await area('Pictures').locator('li').nth(0).scrollIntoViewIfNeeded();
  await area('Pictures').locator('li').nth(2).locator('[data-jcck-preview]').hover();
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
    document.querySelector('#jform_fields_papers').closest('[data-jcck-files]').dispatchEvent(new DragEvent('drop', { bubbles: true, cancelable: true, dataTransfer: data }));
  });
  check('files can be dropped', await done('Papers', 1), (await names('Papers')).join());
  await area('Videos').getByRole('button', { name: 'Add a link' }).click();
  await page.keyboard.type('https://youtu.be/dQw4w9WgXcQ');
  await area('Videos').locator('input[type=file]').setInputFiles(file('own.mp4', film(), 'video/mp4'));
  await done('Videos', 1);

  // ---- The form waits for uploads that still run, and one that failed on the way is sent again
  let lost = 0;
  await page.route(/task=file\.upload/, async (route) => {
    if (lost++ === 0) return route.abort();
    await new Promise((resolve_) => { setTimeout(resolve_, 700); });
    return route.continue();
  });
  await area('Sound').locator('input[type=file]').setInputFiles([file('one.mp3', sound('One', 'The Band'), 'audio/mpeg'), file('two.mp3', sound('Two', 'The Band'), 'audio/mpeg')]);
  await page.getByRole('button', { name: 'Save' }).click();
  check('the form waits for the uploads', (await area('Sound').locator('[data-jcck-status]').textContent()).includes('still uploading'));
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
  await page.waitForSelector('.jcck-form');
  await page.setViewportSize({ width: 390, height: 800 });
  await look(page, 'phone-form-files', '.com-joomcck');
}

/** The upgrade from version 6, from the notice on the first page to taking it back. */
async function upgrade() {
  const page = await open({ width: 1280, height: 1000 });
  // A run before this one may have stopped half way.
  await joomla(site, ['joomcck:upgrade', '--undo'], 'yes\n');
  uploads6.write(site);
  await sqlFile(site, version6(1, 30));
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
  await page.goto(`${admin}#/upgrade`);
  await page.locator(`${APP} summary`).click();
  await page.getByRole('button', { name: 'Remove the copied data' }).click();
  await page.waitForSelector('button:has-text("Start the upgrade")');
  await sql(site, 'DROP TABLE jc7_js_res_sections, jc7_js_res_types, jc7_js_res_fields, jc7_js_res_record, jc7_js_res_moderators, jc7_js_res_categories, jc7_js_res_record_category, jc7_js_res_files, jc7_js_res_tags, jc7_js_res_tags_history, jc7_js_res_vote');
  uploads6.remove(site);
}

async function tags() {
  const page = await open({ width: 1280, height: 900 });
  await login(page);
  const w = await world(site, results, 'bt');
  const made = (await w.makeApp(`Notes ${stamp}`, { tag_filter: '1' })).data;
  const [appId, typeId] = [made.id, made.types[0]];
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
    await front.fill('[name="jform[title]"]', title);
    const box = front.locator('.jcck-tag-input input.choices__input--cloned');
    for (const word of words) { await box.fill(word); await front.waitForTimeout(400); await box.press('Enter'); }
    return box;
  };
  const box = await write('Bread', [`Baking ${stamp}`, `Slow ${stamp}`]);
  check('typed tags are chosen', await front.locator('.jcck-tag-input .choices__item--selectable[data-item]').count() === 2, await front.locator('.jcck-tag-input').innerText());
  await look(front, 'tags-form', '.com-joomcck');
  await front.locator('form button[type=submit].jcck-button-primary').click();
  await front.waitForSelector('.jcck-tag');
  await write('Cake', []);
  await box.fill('bak');
  const offer = front.locator('.jcck-tag-input .choices__list--dropdown .choices__item', { hasText: `Baking ${stamp}` }).first();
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
  await page.waitForFunction(() => { const rows = [...document.querySelectorAll('.jcck-rows-list li')]; return rows.length > 0 && rows.every((row) => row.textContent.includes('Cake')); });
  const rows = await page.locator('.jcck-rows-list li').count();
  await page.locator('.jcck-rows-list li', { hasText: `Notes ${stamp}` }).first().getByRole('checkbox').check();
  await look(page, 'ratings-manage', APP);
  await page.getByRole('button', { name: 'Delete for good' }).click();
  await page.getByRole('button', { name: 'Delete for good' }).click();
  await page.waitForFunction((before) => document.querySelectorAll('.jcck-rows-list li').length === before - 1, rows);
  check('a rating can be deleted', true);
  await page.locator(APP).getByRole('link', { name: 'Tags', exact: true }).click();
  await page.locator(`${APP} h2:text-is("Tags")`).waitFor();
  await page.locator(APP).getByRole('searchbox').fill(stamp);
  await page.keyboard.press('Enter');
  await page.waitForFunction(() => document.querySelectorAll('.jcck-rows-list li').length === 3);
  const row = (name) => page.locator('.jcck-rows-list li', { hasText: `${name} ${stamp}` });
  await row('Slow').getByRole('button', { name: /Rename/ }).click();
  await page.keyboard.type(`Patient ${stamp}`);
  await page.keyboard.press('Enter');
  await row('Patient').waitFor();
  await row('Patient').getByRole('checkbox').check();
  await row('Baking').getByRole('checkbox').check();
  await page.getByRole('button', { name: 'Merge', exact: true }).click();
  await look(page, 'tags-manage', APP);
  await page.locator('form').getByRole('button', { name: 'Merge', exact: true }).click();
  await page.waitForFunction(() => document.querySelectorAll('.jcck-rows-list li').length === 2);
  check('merging keeps the one with more records', await row('Baking').count() === 1 && (await row('Baking').innerText()).includes('2'), await page.locator('.jcck-rows-list').innerText());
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

async function dark(page) {
  // Joomla's admin template has its own switch; the app follows the attribute it sets.
  await page.evaluate(() => { document.documentElement.dataset.bsTheme = 'dark'; document.documentElement.dataset.colorScheme = 'dark'; });
  for (const [name, path, wait] of [['dark-apps', '#/apps', 'ul li'], ['dark-new-app', '#/apps/new', 'button'], ['dark-types', '#/types', ':is(li, table)'], ['dark-tags', '#/tags', 'form']]) {
    await page.evaluate((hash) => { location.hash = hash; }, path);
    await page.waitForSelector(`${APP} ${wait}`);
    await page.waitForTimeout(250);
    await look(page, name, APP);
  }
}

try {
  const { page, eventsId } = await manage();
  await Promise.all([visit(eventsId), dark(page), categories(), media(), tags()]);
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

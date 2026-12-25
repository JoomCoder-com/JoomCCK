// End-to-end test over HTTP: node tests/e2e.mjs [site ...]
// Run tests/users.sh once before. Every run makes its own App, so it can run again and again.
import { existsSync, mkdirSync, rmSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';

const SITES = process.argv.slice(2).length ? process.argv.slice(2) : ['jcck-j44', 'jcck-j54', 'jcck-j62'];
const PASSWORD = 'local-test-password';
const WWW = resolve(import.meta.dirname, '../..');

class Browser {
  constructor(base) { this.base = base; this.jar = new Map(); }

  async go(path, options = {}) {
    let url = path.startsWith('http') ? path : `${this.base}/${path.replace(/^\//, '')}`;
    let request = { ...options };

    for (let hop = 0; hop < 6; hop++) {
      const response = await fetch(url, {
        ...request,
        redirect: 'manual',
        headers: { ...request.headers, Cookie: [...this.jar].map(([k, v]) => `${k}=${v}`).join('; ') },
      });

      for (const cookie of response.headers.getSetCookie()) {
        const [, name, value] = cookie.match(/^([^=]+)=([^;]*)/);
        this.jar.set(name, value);
      }

      const next = response.headers.get('location');

      if (!next || response.status < 300 || response.status > 399) {
        return { status: response.status, text: await response.text(), url };
      }

      url = new URL(next, url).href;
      request = {};
    }

    throw new Error(`Too many redirects: ${path}`);
  }

  post(path, fields) {
    return this.go(path, { method: 'POST', body: new URLSearchParams(fields) });
  }

  static token(html) {
    return html.match(/"csrf\.token":"([a-f0-9]{32})"/)?.[1] ?? html.match(/name="([a-f0-9]{32})" value="1"/)?.[1];
  }

  async login(name) {
    const page = await this.go('index.php?option=com_users&view=login');
    const answer = await this.post('index.php?option=com_users&task=user.login', {
      username: name, password: PASSWORD, [Browser.token(page.text)]: '1',
    });

    if (!/user\.logout|view=profile|Log out/i.test(answer.text)) throw new Error(`${name} could not log in`);

    return this;
  }

  async loginAdmin(name) {
    const page = await this.go('administrator/index.php');
    await this.post('administrator/index.php', {
      username: name, passwd: PASSWORD, option: 'com_login', task: 'login', return: 'aW5kZXgucGhw', [Browser.token(page.text)]: '1',
    });

    return this;
  }

  /** Calls the management API of the website or, with lane = "administrator/", of the backend. */
  async api(action, data = {}, { lane = '', token } = {}) {
    if (token === undefined) {
      const page = await this.go(`${lane}index.php${lane ? '?option=com_joomcck' : '?option=com_users&view=login'}`);
      this.boot = page.text.match(/data-boot="([^"]*)"/)?.[1];
      token = this.boot ? JSON.parse(decode(this.boot)).token : Browser.token(page.text);
    }

    const answer = await this.go(`${lane}index.php?option=com_joomcck&task=api.run&format=json`, {
      method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': token ?? '' }, body: JSON.stringify({ action, data }),
    });
    let body = {};
    try { body = JSON.parse(answer.text); } catch { /* an error page */ }

    return { status: answer.status, ...body, raw: answer.text };
  }
}

const decode = (text) => text.replace(/&quot;/g, '"').replace(/&#0?39;/g, "'").replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&amp;/g, '&');

async function run(site, results) {
  const base = `http://localhost/${site}`;
  const check = (name, ok, detail = '') => results.push({ name, ok: Boolean(ok), detail: String(detail).replace(/\s+/g, ' ').slice(0, 260) });
  const stamp = Date.now().toString(36);
  const NOTICE = /(<b>(Warning|Notice|Deprecated|Fatal error)<\/b>|(Warning|Notice|Deprecated|Fatal error): )[^<]{0,200}/;
  const clean = (name, page) => check(`${name}: no PHP errors`, !NOTICE.test(page.text), page.text.match(NOTICE)?.[0]);

  const [admin, author, other, member, manager] = await Promise.all([
    new Browser(base).loginAdmin('admin'),
    new Browser(base).login('author1'),
    new Browser(base).login('author2'),
    new Browser(base).login('member1'),
    new Browser(base).loginAdmin('manager1'),
  ]);
  const guest = new Browser(base);
  const call = (action, data) => admin.api(action, data, { lane: 'administrator/' });

  // ---- Building an App
  const page = await admin.go('administrator/index.php?option=com_joomcck');
  check('admin page opens', page.status === 200 && page.text.includes('id="joomcck-app"'), page.status);
  clean('admin page', page);
  const js = page.text.match(/src="([^"]*com_joomcck\.app(?:\.min)?\.js[^"]*)"/)?.[1];
  check('app script loads', js && (await admin.go(`http://localhost${js}`)).status === 200, js);

  const schema = await call('apps.get', { id: 0 });
  check('App form is described from its XML', schema.data?.form?.some((set) => set.fields.some((f) => f.path === 'params.list_layout' && f.options.length === 3)), schema.raw);
  const noTitle = await call('apps.save', { id: 0, values: { title: '' } });
  check('App without a title is refused by the Joomla form', noTitle.status === 422, noTitle.raw);

  const makeApp = (title, params = {}) => call('apps.save', { id: 0, values: { title, description: 'Demo', access: '1', state: '1', params: { list_layout: 'cards', limit: '12', sort: 'newest', featured_first: '1', show_search: '1', ...params } } });
  const app = await makeApp(`Homes ${stamp}`);
  check('App is created with a content type', app.data?.types.length === 1, app.raw);
  if (!app.data) return;
  const second = await makeApp(`Second ${stamp}`, { list_layout: 'table' });
  const appId = app.data.id;
  const typeId = app.data.types[0];

  const kinds = await call('fields.types');
  check('eight field types are installed', kinds.data?.length === 8, JSON.stringify(kinds.data));

  const field = (type, label, extra = {}, params = {}) => call('fields.save', { id: 0, type, typeId, values: { label, state: '1', required: '0', show_list: '1', show_record: '1', searchable: '1', filterable: '1', sortable: '1', access_view: '1', access_edit: '1', ...extra, params } });
  const made = [];
  for (const args of [
    ['text', 'City', { required: '1' }, { maxlength: '40' }],
    ['textarea', 'About'],
    ['number', 'Price', {}, { min: '0', max: '1000000', decimals: '2', prefix: '€ ' }],
    ['boolean', 'Garden'],
    ['date', 'Free from'],
    ['select', 'Kind', {}, { options: 'flat | Flat\nhouse | House & garden\nroom', multiple: '1' }],
    ['email', 'Contact'],
    ['url', 'Website'],
    // Level 6 is Super Users. Authors are in 3 (Special) on a default Joomla.
    ['text', 'Secret', { access_view: '6', access_edit: '6' }],
  ]) made.push(await field(...args));
  check('fields are saved', made.every((answer) => answer.status === 200), made.find((a) => a.status !== 200)?.raw);

  const type = await call('types.get', { id: typeId });
  const names = type.data?.fields.map((f) => f.name).join();
  check('field names come from the labels', names === 'city,about,price,garden,free_from,kind,contact,website,secret', names);
  const ids = type.data.fields.map((f) => f.id);
  await call('fields.order', { typeId, ids: [ids[2], ids[0], ids[1], ...ids.slice(3)] });
  const ordered = await call('types.get', { id: typeId });
  check('fields can be reordered', ordered.data.fields[0].name === 'price', ordered.raw);
  check('an incomplete order is refused', (await call('fields.order', { typeId, ids: ids.slice(1) })).status === 409);
  await call('types.save', { id: typeId, values: { title: `Home ${stamp}`, state: '1', params: { submit_access: '2', autopublish: '1', review_edits: '0', default_access: '1' } } });

  // ---- Adding records on the website
  const formUrl = `index.php?option=com_joomcck&view=form&app_id=${appId}&type_id=${typeId}`;
  const listUrl = `index.php?option=com_joomcck&view=records&app_id=${appId}`;
  const form = await author.go(formUrl);
  check('author gets the form', form.status === 200 && form.text.includes('jform[fields][city]'), form.status);
  clean('form', form);
  check('a field the author may not see is not in the form', !form.text.includes('secret'));
  check('state, access and featured are not offered to an author', !/jform\[(state|access|featured)\]/.test(form.text));

  const submit = async (who, values, url = formUrl, extra = {}) => {
    const html = (await who.go(url)).text;
    const hidden = Object.fromEntries([...html.matchAll(/<input type="hidden" name="(task|app_id|type_id|id)" value="([^"]*)"/g)].map((m) => [m[1], m[2]]));
    const body = new URLSearchParams({ ...hidden, task: 'record.save', app_id: String(appId), type_id: String(typeId), ...extra });
    body.append(Browser.token(html), '1');
    for (const [name, value] of Object.entries(values)) for (const item of [value].flat()) body.append(name, item);

    return who.go('index.php?option=com_joomcck', { method: 'POST', body });
  };
  const home = (title, more = {}) => ({
    'jform[title]': title, 'jform[fields][city]': 'Rabat', 'jform[fields][about]': 'Line one\nLine two & 100% fair + more', 'jform[fields][price]': '1250.5',
    'jform[fields][garden]': '1', 'jform[fields][free_from]': '2027-02-28', 'jform[fields][kind][]': ['flat', 'house'],
    'jform[fields][contact]': 'owner@example.com', 'jform[fields][website]': 'https://www.example.com/', ...more,
  });

  const one = await submit(author, home(`Sea view ${stamp}`));
  check('record is saved and shown', one.text.includes('jcck-record') && one.text.includes(`Sea view ${stamp}`), one.url);
  clean('record', one);
  check('number is formatted', one.text.includes('€ 1,250.50'), one.text.match(/jcck-field-price[\s\S]{0,200}/)?.[0]);
  check('choice labels are escaped', one.text.includes('Flat, House &amp; garden'), one.text.match(/jcck-field-kind[\s\S]{0,200}/)?.[0]);
  check('line breaks are kept', /Line one<br \/>\s*Line two/.test(one.text));
  check('date is shown as the day entered', /28 February 2027/.test(one.text), one.text.match(/jcck-field-free_from[\s\S]{0,200}/)?.[0]);
  await submit(author, home(`Cheap room ${stamp}`, { 'jform[fields][price]': '300', 'jform[fields][city]': 'Agadir', 'jform[fields][garden]': '0', 'jform[fields][kind][]': ['room'], 'jform[fields][free_from]': '2027-06-01' }));

  const typed = await submit(author, home(`Broken ${stamp}`, { 'jform[fields][price]': 'abc', 'jform[fields][website]': 'javascript:alert(1)', 'jform[fields][free_from]': '2027-02-31', 'jform[fields][kind][]': ['castle'] }));
  check('wrong values are refused, and what was typed is kept', typed.text.includes('jform[title]') && typed.text.includes(`Broken ${stamp}`), typed.url);
  const lists = async (who, query) => (await who.go(`${listUrl}&${query}`)).text;
  const has = (html, title) => html.includes(`${title} ${stamp}`);
  check('the broken record was not stored', !has(await lists(author, `q=Broken`), 'Broken').valueOf() || !/jcck-card-title[\s\S]{0,200}Broken/.test(await lists(author, 'q=Broken')));

  // Each of these is refused by the field itself, one mistake at a time.
  for (const [what, value] of Object.entries({ website: 'javascript:alert(1)', price: '-5', free_from: '2027-02-31', contact: 'nobody', city: 'x'.repeat(41) })) {
    const answer = await submit(author, home(`Bad ${what} ${stamp}`, { [`jform[fields][${what}]`]: value }));
    check(`a wrong ${what} is refused`, answer.text.includes('jform[title]') && !answer.text.includes('jcck-record'), answer.url);
  }

  // ---- List, search, filters, sorting
  const list = await guest.go(listUrl);
  check('guest sees both records', list.status === 200 && has(list.text, 'Sea view') && has(list.text, 'Cheap room'), list.status);
  clean('list', list);
  const tests = {
    'search in a field': ['q=Agadir', false, true], 'number range': ['filter[price][min]=1000', true, false],
    'number range, both ends': ['filter[price][min]=200&filter[price][max]=400', false, true], 'choice filter': ['filter[kind]=flat', true, false],
    'yes/no filter': ['filter[garden]=0', false, true], 'date range': ['filter[free_from][min]=2027-05-01', false, true],
    'text filter': ['filter[city]=rab', true, false], 'a "%" is an ordinary character': ['q=R%25t', false, false], 'control: the same letters without it': ['q=Rabat', true, false],
  };
  await Promise.all(Object.entries(tests).map(async ([name, [query, sea, cheap]]) => {
    const html = await lists(new Browser(base), query);
    check(name, has(html, 'Sea view') === sea && has(html, 'Cheap room') === cheap, `${query} ${has(html, 'Sea view')} ${has(html, 'Cheap room')}`);
  }));
  const up = await lists(guest, 'sort=price.asc');
  const down = await lists(guest, 'sort=price.desc');
  check('sorting by a number field', up.indexOf('Cheap room') < up.indexOf('Sea view') && down.indexOf('Cheap room') > down.indexOf('Sea view'));

  // ---- Attacks. Each has a control that shows the same thing works when allowed.
  const adminForm = await admin.login('admin').then(() => submit(admin, home(`Vault ${stamp}`, { 'jform[fields][secret]': `hush${stamp}`, 'jform[state]': '1', 'jform[featured]': '0', 'jform[access]': '1' })));
  check('control: someone with access sees the hidden field', adminForm.text.includes(`hush${stamp}`), adminForm.url);
  const vault = adminForm.url.match(/(?:id=|\/)(\d+)[:-]?/g);
  const adminList = await call('records.list', { appId });
  const idOf = (title) => adminList.data.items.find((item) => item.title === `${title} ${stamp}`)?.id;
  const recordUrl = (id) => `index.php?option=com_joomcck&view=record&id=${id}&app_id=${appId}`;
  const guestVault = await guest.go(recordUrl(idOf('Vault')));
  check('hidden field: not on the record page', guestVault.status === 200 && !guestVault.text.includes(`hush${stamp}`) && !/jcck-field-secret/.test(guestVault.text), vault);
  check('hidden field: search does not find it', !has(await lists(guest, `q=hush${stamp}`), 'Vault'));
  check('control: search finds it for someone with access', has(await lists(admin, `q=hush${stamp}`), 'Vault'));
  const secretFilter = await lists(guest, 'filter[secret]=zzzz');
  check('hidden field: filter is ignored', has(secretFilter, 'Vault') && !secretFilter.includes('name="filter[secret]'));
  const offered = await lists(admin, '');
  check('control: filter and sort are offered to someone with access', offered.includes('name="filter[secret]') && offered.includes('value="secret.asc"'));
  check('hidden field: sort is not offered', !(await lists(guest, 'sort=secret.asc')).includes('value="secret.asc"'));

  const forged = await submit(author, home(`Forged ${stamp}`, { 'jform[fields][secret]': 'planted', 'jform[featured]': '1', 'jform[access]': '3', 'jform[created_by]': '1', 'jform[hits]': '99' }));
  const forgedRow = (await call('records.list', { appId, search: 'Forged' })).data.items[0];
  check('extra form values are dropped', forgedRow && !forgedRow.featured && !(await admin.go(recordUrl(forgedRow.id))).text.includes('planted'), forged.url);

  await call('records.state', { id: idOf('Vault'), state: 0 });
  check('unpublished record is 404 for a guest', (await guest.go(recordUrl(idOf('Vault')))).status === 404);
  check('unpublished record is 404 for another author', (await other.go(recordUrl(idOf('Vault')))).status === 404);
  check('unpublished record is not in the list', !has((await guest.go(listUrl)).text, 'Vault'));
  check('control: a manager of the App still opens it', (await admin.go(recordUrl(idOf('Vault')))).status === 200);

  const editUrl = `${formUrl}&id=${idOf('Sea view')}`;
  check('control: the author can edit the own record', (await author.go(editUrl)).text.includes('jform[title]'));
  check('another author gets no edit form', (await other.go(editUrl)).status === 403);
  const stolen = await submit(other, home(`Stolen ${stamp}`), formUrl, { id: String(idOf('Sea view')) });
  check('another author cannot save it', stolen.status === 403 && has((await guest.go(listUrl)).text, 'Sea view'), stolen.status);
  const trashed = await submit(other, { id: String(idOf('Sea view')) }, formUrl, { task: 'record.trash', id: String(idOf('Sea view')) });
  check('another author cannot trash it', trashed.status === 403 && has((await guest.go(listUrl)).text, 'Sea view'), trashed.status);
  check('a member without the Create permission gets no form', (await member.go(formUrl)).status === 403);
  check('a guest is sent to the login page', /view=login|\/login|user\.login/.test((await guest.go(formUrl)).text));
  const moved = await submit(author, home(`Sea view ${stamp}`, { 'jform[fields][city]': 'Tangier' }), editUrl, { id: String(idOf('Sea view')), app_id: String(second.data.id) });
  check('an edit keeps the record in its own App', moved.text.includes('Tangier') && has((await guest.go(listUrl)).text, 'Sea view'), moved.url);
  const noToken = await author.post('index.php?option=com_joomcck', { task: 'record.save', app_id: appId, type_id: typeId, 'jform[title]': `CSRF ${stamp}`, 'jform[fields][city]': 'X' });
  check('saving without the form token does nothing', !has((await admin.go(listUrl)).text, 'CSRF'), noToken.status);

  const xss = await submit(author, home(`XSS ${stamp} <img src=x onerror=alert(1)>`, { 'jform[fields][city]': '"><script>alert(1)</script>' }));
  const xssList = (await guest.go(`${listUrl}&q=${encodeURIComponent('"><script>alert(2)</script>')}`)).text + (await guest.go(listUrl)).text;
  check('scripts in values and in the search box do not run', !/<img src=x|<script>alert\(/.test(xss.text + xssList));
  for (const query of ["sort=price.asc,(select sleep(3))", "sort=title' or 1=1--", "filter[price][min]=1 or 1=1", "filter[kind]=flat')) or 1=1-- ", "filter[city]=' or '1'='1", 'filter[price]=x&filter[kind][a][b]=1&filter=1', "q=\\' or 1=1 -- "]) {
    const started = Date.now();
    const answer = await new Browser(base).go(`${listUrl}&${encodeURI(query)}`);
    check(`SQL in the address is harmless: ${query}`, answer.status === 200 && Date.now() - started < 2800 && !has(answer.text, 'Vault') && !NOTICE.test(answer.text), `${answer.status} ${answer.text.match(NOTICE)?.[0] ?? ''}`);
  }

  // ---- The management API
  const actions = ['apps.list', 'apps.get', 'apps.save', 'types.list', 'types.get', 'types.save', 'fields.types', 'fields.get', 'fields.save', 'fields.order', 'records.list', 'records.state'];
  for (const [name, who] of [['guest', guest], ['member', member], ['author', author]]) {
    const answers = await Promise.all(actions.map((action) => who.api(action, { id: appId, appId, typeId, type: 'text' })));
    check(`every API action is refused for a ${name}`, answers.every((a) => a.status === 403 && !a.data), answers.map((a) => a.status).join());
  }
  const lane = await manager.api('apps.list', {}, { lane: 'administrator/' });
  check('backend login without "manage" on JoomCCK is refused', lane.status === 403 && !lane.data, lane.status);
  check('control: the website lane works for an administrator', (await admin.api('apps.list')).data?.length >= 2);
  check('API without the token is refused', (await admin.api('apps.list', {}, { lane: 'administrator/', token: '' })).status === 403);
  check('an unknown action is refused', (await call('apps.destroy')).status === 404);
  const manage = await admin.go('index.php?option=com_joomcck&view=manage');
  check('management page works on the website and calls the website API', manage.status === 200 && decode(manage.text.match(/data-boot="([^"]*)"/)?.[1] ?? '').replaceAll('\\/', '/').includes(`"api":"/${site}/index.php`), manage.status);
  check('management page is refused for an author', (await author.go('index.php?option=com_joomcck&view=manage')).status === 403);

  // ---- Closed Apps and odd addresses
  await call('apps.save', { id: second.data.id, values: { title: `Second ${stamp}`, access: '1', state: '0', params: { list_layout: 'table', limit: '12', sort: 'newest', featured_first: '1', show_search: '1' }, types: [String(typeId)] } });
  check('an unpublished App is 404', (await guest.go(`index.php?option=com_joomcck&view=records&app_id=${second.data.id}`)).status === 404);
  check('the component without a view is a clean 404', (await guest.go('index.php?option=com_joomcck')).status === 404);

  // ---- Template overrides
  const appRow = (await call('apps.list')).data.find((row) => row.id === appId);
  const template = `${WWW}/${site}/templates/cassiopeia/html/com_joomcck`;
  const existed = existsSync(template);
  if (existed) check('template override test', false, `${template} exists already; not touched`);
  else {
    try {
      mkdirSync(`${template}/apps/${appRow.alias}/fields/city`, { recursive: true });
      mkdirSync(`${template}/layouts/list`, { recursive: true });
      writeFileSync(`${template}/apps/${appRow.alias}/fields/city/output.php`, "<?php defined('_JEXEC') or die; ?>CITY-OVERRIDE <?php echo $this->escape($displayData['texts'][0]); ?>");
      writeFileSync(`${template}/layouts/list/empty.php`, "<?php defined('_JEXEC') or die; ?>EMPTY-OVERRIDE");
      const third = await makeApp(`Third ${stamp}`);
      check('override of one field in one App', (await guest.go(listUrl)).text.includes('CITY-OVERRIDE'));
      check('override for every App', (await guest.go(`index.php?option=com_joomcck&view=records&app_id=${third.data.id}`)).text.includes('EMPTY-OVERRIDE'));
      await call('apps.save', { id: third.data.id, values: { title: `Third ${stamp}`, access: '1', state: '0', types: third.data.types.map(String), params: {} } });
    } finally {
      rmSync(template, { recursive: true, force: true });
    }
    check('without the override the core layout is back', !(await guest.go(listUrl)).text.includes('CITY-OVERRIDE'));
  }

  for (const style of ['rows', 'table']) {
    await call('apps.save', { id: appId, values: { title: `Homes ${stamp}`, alias: appRow.alias, access: '1', state: '1', types: [String(typeId)], params: { list_layout: style, limit: '2', sort: 'title', featured_first: '1', show_search: '1' } } });
    const html = await guest.go(listUrl);
    check(`"${style}" layout`, html.text.includes(`jcck-${style}`) && has(html.text, 'Cheap room'));
    clean(`"${style}" layout`, html);
  }
  const odd = '& 100% fair + more';
  const paged = await guest.go(`${listUrl}&filter[price][min]=1&q=${stamp}&filter[about]=${encodeURIComponent(odd)}&filter[secret]=x`);
  const next = [...paged.text.matchAll(/href="([^"]*start=2[^"]*)"/g)].map((m) => decode(m[1]))[0];
  check('page links keep search and filters', next && [['q', stamp], ['filter[about][0]', odd], ['filter[price][min]', '1']].every(([k, v]) => new URL(next, base).searchParams.get(k) === v), next);
  check('page links leave out filters that do not exist', next && !next.includes('secret'), next);
  if (next) {
    const two = await guest.go(new URL(next, `${base}/`).href);
    check('page two opens, with other records', two.text.includes('jcck-table') && has(two.text, 'Sea view') !== has(paged.text, 'Sea view'), next);
  }

}

let failed = 0;
const all = await Promise.all(SITES.map(async (site) => {
  const results = [];
  // A crash still shows the checks before it: the first failure is usually the reason.
  try { await run(site, results); } catch (error) { results.push({ name: 'the test ran to its end', ok: false, detail: error.stack }); }
  return [site, results];
}));

for (const [site, results] of all) {
  const bad = results.filter((result) => !result.ok);
  failed += bad.length;
  console.log(`${site}: ${results.length - bad.length} passed, ${bad.length} failed`);
  for (const { name, detail } of bad) console.log(`  FAILED ${name}\n         ${detail}`);
}

process.exit(failed ? 1 : 0);

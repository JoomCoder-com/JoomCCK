// Sets of filters: what they find, who gets which, where they are, and the preview of the builder.
import { createHmac } from 'node:crypto';
import { mkdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { decode } from '../lib/browser.mjs';
import { folderOf, joomla, sql } from '../lib/cli.mjs';
import { removeOverride } from '../lib/files.mjs';

const input = (path) => ({ is: 'input', path });
const inputs = (...paths) => paths.map(input);
const link = (query) => `index.php?option=com_joomcck&${query}`;

export default async function (w) {
  const { site, check, clean, call, guest, submit, stamp, field, has, makeApp } = w;
  const [admin, member, author] = await Promise.all(['admin', 'member1', 'author1'].map((name) => w.person(name)));
  const word = (name) => `${name} ${stamp}`;

  // ---- Two content types in one App, with fields of the same name
  const made = await makeApp(`Filters ${stamp}`, { sort: 'title', limit: '20', show_rating: 'both' });
  const { id: appId } = made.data;
  const [homeType] = made.data.types;
  const alias = await sql(site, `SELECT alias FROM jc7_joomcck_apps WHERE id=${appId}`);
  const shopType = (await call('types.save', { id: 0, values: { title: `Shop ${stamp}`, state: '1', params: { submit_access: '2', autopublish: '1', default_access: '1', category_required: '0' } } })).data.id;
  await call('types.save', { id: homeType, values: { title: `Home ${stamp}`, state: '1', params: { submit_access: '2', autopublish: '1', review_edits: '0', default_access: '1', tags_access: '1', tags_add_access: '2', rating_access: '1', rating_own: '1', categories_max: '2', category_access: '1' } } });
  const setApp = (params = {}, more = {}) => call('apps.save', { id: appId, values: { title: `Filters ${stamp}`, access: '1', state: '1', types: [String(homeType), String(shopType)], params: { list_layout: 'rows', limit: '20', sort: 'title', show_rating: 'both', ...params }, ...more } });
  await setApp();
  const REGIONS = { options: 'n | North\ns | South\ne | East' };
  for (const args of [[homeType, 'text', 'City'], [shopType, 'text', 'City'], [homeType, 'number', 'Price'], [homeType, 'date', 'Open'], [homeType, 'select', 'Region', {}, REGIONS], [homeType, 'select', 'Second', {}, REGIONS], [shopType, 'select', 'Region', {}, REGIONS], [homeType, 'select', 'Extras', {}, { options: 'pool | Pool\ngarden | Garden\nbalcony | Balcony', multiple: '1' }], [homeType, 'text', 'Hidden', { access_view: '6', access_edit: '6' }]]) await field(...args);
  const cat = Object.fromEntries((await call('categories.add', { appId, parentId: 0, titles: 'Coast\n- Beach\nHills\nClosed' })).data.items.map((row) => [row.title.toLowerCase(), row.id]));
  await sql(site, `UPDATE jc7_joomcck_categories SET access=6 WHERE id=${cat.closed}`);

  const add = (typeId, title, values, who = author) => submit({ appId, typeId }, who, { title: word(title), ...values });
  await Promise.all([
    add(homeType, 'Villa', { 'fields.city': 'Rabat', 'fields.price': '500', 'fields.open': '2027-05-01', 'fields.region': 'n', 'fields.extras': ['pool', 'garden'], categories: [String(cat.beach)], tags: [word('Quiet')] }),
    add(homeType, 'Studio', { 'fields.city': 'Fes', 'fields.price': '90', 'fields.open': '2027-06-15', 'fields.region': 's', 'fields.second': 'n', 'fields.extras': ['pool'], categories: [String(cat.hills)] }),
    add(homeType, 'Loft', { 'fields.city': 'Agadir', 'fields.price': '200', 'fields.region': 'e', categories: [String(cat.coast)], tags: [word('Quiet'), word('New')] }),
  ]);
  const shop = await add(shopType, 'Bakery', { 'fields.city': 'Rabat', 'fields.region': 's' });
  check('a record of the other type', has(shop.text, 'Bakery'), JSON.stringify(shop.errors ?? shop.url));
  const TITLES = ['Villa', 'Studio', 'Loft', 'Bakery'];
  const listUrl = link(`view=records&app_id=${appId}`);
  const open = (query = '', who = guest) => who.go(`${listUrl}${query}`);
  const found = async (query, who = guest) => { const page = await open(query, who); return TITLES.filter((title) => has(page.text, title)).join(); };

  // ---- What is found
  const cases = {
    'no filter': ['', 'Villa,Studio,Loft,Bakery'],
    'the same name in two types looks in both': ['&filter[city]=rabat', 'Villa,Bakery'],
    'one choice': ['&filter[region]=s', 'Studio,Bakery'],
    'several choices: one is enough': ['&filter[region][]=s&filter[region][]=n', 'Villa,Studio,Bakery'],
    'several choices of one record: one is enough': ['&filter[extras][]=pool&filter[extras][]=garden', 'Villa,Studio'],
    'or all of them': ['&filter[extras][]=pool&filter[extras][]=garden&filter[extras][match]=all', 'Villa'],
    'one filter for several fields': ['&filter[region,second]=n', 'Villa,Studio'],
    'with several choices too': ['&filter[region,second][]=n&filter[region,second][]=e', 'Villa,Studio,Loft'],
    'a category with what is below it': [`&category=${cat.coast}`, 'Villa,Loft'],
    'two categories': [`&category=${cat.beach},${cat.hills}`, 'Villa,Studio'],
    'a category people may not see finds nothing': [`&category=${cat.closed}`, ''],
    'numbers from and to': ['&filter[price][min]=100&filter[price][max]=300', 'Loft'],
    'until a day has that day in it': ['&filter[open][max]=2027-06-15', 'Villa,Studio'],
    'several filters at once': [`&filter[city]=rabat&filter[region]=n&category=${cat.coast}`, 'Villa'],
    'a choice that is not there is no filter': ['&filter[region]=west', 'Villa,Studio,Loft,Bakery'],
    'a field people may not see is no filter': ['&filter[hidden]=x', 'Villa,Studio,Loft,Bakery'],
  };
  const answers = await Promise.all(Object.values(cases).map(([query]) => found(query)));
  Object.entries(cases).forEach(([name, [, wanted]], i) => check(name, answers[i] === wanted, `${answers[i]} instead of ${wanted}`));
  const tagOf = async (name) => Number(await sql(site, `SELECT id FROM jc7_joomcck_tags WHERE title='${word(name)}'`));
  const [quiet, fresh] = [await tagOf('Quiet'), await tagOf('New')];
  check('two tags: both, unless one is enough', await found(`&tag=${quiet},${fresh}`) === 'Loft' && await found(`&tag[]=${quiet}&tag[]=${fresh}&tag[match]=any`) === 'Villa,Loft', await found(`&tag[]=${quiet}&tag[]=${fresh}&tag[match]=any`));
  await sql(site, `UPDATE jc7_joomcck_records SET rating=80, votes=1 WHERE app_id=${appId} AND title='${word('Villa')}'; UPDATE jc7_joomcck_records SET rating=45, votes=1 WHERE app_id=${appId} AND title='${word('Loft')}'`);
  check('stars and more', await found('&rating=4') === 'Villa' && await found('&rating=2') === 'Villa,Loft' && await found('&rating=9') === 'Villa,Studio,Loft,Bakery', await found('&rating=2'));
  const odd = ['&q[]=x', '&filter=x', '&filter[city][x][y]=1', '&sort[]=title', '&category[]=abc', '&tag[x][y]=1', '&filter[price]=5', '&filter[open][min]=2027-13-45', '&filter[region][match]=all', '&rating[]=x', '&filter[,]=1', "&filter[region,price]=n", `&category=${Array.from({ length: 60 }, (_, i) => i + 1)}`];
  const strange = await Promise.all(odd.map((query) => open(query)));
  check('strange addresses open the list', strange.every((page) => page.status === 200), odd.filter((_, i) => strange[i].status !== 200).join(' '));
  strange.forEach((page, i) => { if (/Warning<\/b>|Fatal|Notice<\/b>|Deprecated<\/b>/.test(page.text)) clean(odd[i], page); });

  // ---- The set as people get it
  const set = (page, name = 'main') => page.text.match(new RegExp(`<form[^>]*jcck-filters-${name}"[\\s\\S]*?</form>`))?.[0] ?? '';
  const first = await open();
  const order = [...set(first).matchAll(/jcck-label[^>]*>([^<]+)</g)].map((m) => m[1]);
  check('nobody has to build one: words, fields, order', order.join() === 'Search,City,Price,Open,Region,Second,Extras,Sort by', order.join());
  check('a field people may not see is not there', !set(first).includes('hidden]') && set(await open('', admin)).includes('filter[hidden]'));
  clean('list with filters', first);
  const layout = (blocks, changes = {}, unused = []) => ({ blocks, inputs: changes, unused });
  const save = (more, name = 'main') => call('filters.save', { appId, alias: name, values: { state: '1', params: {} }, ...more });
  const combined = await call('filters.combine', { appId, fields: ['region', 'second'] });
  check('the builder can make one filter for several fields', combined.data?.path === 'fields.region,second' && combined.data.label === 'Region, Second' && combined.data.choices.length === 3, combined.raw);
  const refused = await Promise.all([['region', 'price'], ['region', 'nope'], ['city'], ['city', '../x'], []].map((fields) => call('filters.combine', { appId, fields })));
  check('only of fields that fit', refused.every((answer) => answer.status === 422), refused.map((answer) => answer.status).join());

  const wide = [
    { is: 'row', props: { widths: '1-2' }, blocks: inputs('search', 'sort') },
    { is: 'box', props: { title: `Where <b>&</b> "${stamp}"`, icon: 'map' }, blocks: inputs('fields.region,second', 'category', 'tag') },
    ...inputs('fields.extras', 'rating', 'fields.price'),
  ];
  const changes = {
    'fields.region,second': { label: 'Part of the country', look: 'list', several: '1' },
    'fields.extras': { look: 'buttons', several: '1', match: 'all', when: ['is', 'category', [String(cat.coast)]] },
    category: { several: '1', help: 'Several <i>are</i> fine' },
    tag: { several: '1', match: 'any' },
    'fields.price': { bare: '1', when: ['filled', 'fields.region,second', []] },
  };
  const saved = await save({ layout: layout(wide, changes, ['fields.city']) });
  check('a set is saved', saved.status === 200, saved.raw);
  const back = (await call('filters.get', { appId })).data;
  check('and comes back as it was', back.subject.id === appId && back.layout.inputs.tag.match === 'any' && back.layout.blocks.slice(0, 2).map(({ is }) => is).join() === 'row,box' && back.fields.some(({ name }) => name === 'region') && back.questions.every(({ canFill }) => canFill === false), JSON.stringify(back.layout).slice(0, 400));
  const page = await open(`&filter[region,second][]=n&category=${cat.beach}`);
  const html = set(page);
  check('looks and labels', /Part of the country/.test(html) && (html.match(/type="checkbox"[^>]*name="filter\[region,second\]\[\]"/g) ?? []).length === 3 && /jcck-choices-buttons/.test(html) && /class="jcck-label jcck-unseen"[^>]*>Price/.test(html), html.slice(0, 300));
  check('texts are texts', html.includes(`Where &amp; &quot;${stamp}&quot;`) && html.includes('>Several are fine<'), html.match(/jcck-form-title[^<]*<|jcck-help[\s\S]{0,80}/g)?.join(' '));
  check('the way several count goes along', html.includes('name="tag[match]" value="any"') && html.includes('name="filter[extras][match]" value="all"'));
  check('what is chosen is chosen', /value="n" checked/.test(html) && new RegExp(`value="${cat.beach}[^"]*" checked`).test(html));
  const closed = (text, name) => { const part = text.split('<div class="jcck-when"').find((piece) => piece.includes(`filter[${name}]`)) ?? ''; return / hidden>/.test(part.slice(0, part.indexOf('>') + 1)) && /<fieldset[^>]* disabled>/.test(part); };
  const bare = set(await open());
  check('parts wait for a choice', closed(bare, 'extras') && closed(bare, 'price') && !closed(html, 'price'));
  check('a rule is about what is chosen, not about what is above it', closed(html, 'extras') && !closed(set(await open(`&category=${cat.coast}`)), 'extras'));
  check('on the page of a category, those above count too', !closed(set(await guest.go(link(`view=category&id=${cat.beach}`))), 'extras'));
  check('everything that is chosen can be taken back', (page.text.match(/data-jcck-list aria-label="Remove /g) ?? []).length === 2 && page.text.includes('Part of the country') === true && page.text.includes('Clear all'), page.text.match(/<div class="jcck-chosen">[\s\S]{0,600}/)?.[0]);
  const back1 = decode(page.text.match(/href="([^"]*)"[^>]*aria-label="Remove Category/)?.[1] ?? '');
  check('one by one', back1.includes('region') && !back1.includes('category=') && has((await guest.go(new URL(back1, w.base).href)).text, 'Studio'), back1);
  clean('a set with everything', page);

  // ---- What can not be
  const wrong = {
    'a look that is not there': { 'fields.extras': { look: 'range' } },
    'a rule about itself': { tag: { when: ['filled', 'tag', []] } },
    'a choice that is not there': { 'fields.extras': { only: [{ options: ['roof'] }] } },
  };
  const no = await Promise.all(Object.values(wrong).map((one) => save({ layout: layout(wide, one) })));
  check('what can not be is refused at its place', no.every((answer) => answer.status === 422), no.map((answer) => `${answer.status} ${Object.keys(answer.errors ?? {})}`).join('; '));
  const stolen = await save({ layout: layout([...inputs('search'), { is: 'tabs', blocks: [{ is: 'page', props: { title: 'x' }, blocks: [] }] }]) });
  check('parts that are only for forms too', stolen.status === 422, stolen.raw);
  const oldVersion = await save({ version: 'x', layout: layout(inputs('search')) });
  check('nobody undoes the change of somebody else unseen', oldVersion.status === 409, oldVersion.raw);

  // ---- Several sets: where they are, and who gets them
  const make = async (title, params, blocks = inputs('fields.city'), more = {}) => {
    const name = (await call('filters.add', { appId, title, from: '' })).data.alias;
    const answer = await call('filters.save', { appId, alias: name, values: { title, alias: name, state: '1', params: { place: 'above', pages: '', groups: [], apply: 'button', sheet: '1', ...params }, ...more }, layout: layout(blocks) });
    if (answer.status !== 200) check(`set ${title}`, false, answer.raw);
    return name;
  };
  const side = await make('Beside', { place: 'start', apply: 'live' });
  const start = await make('Start only', { place: 'end', pages: 'home' });
  const staff = await make('Staff', { place: 'above', groups: ['8'] });
  const own = await make('Find a home', { place: 'own', sheet: '0' }, inputs('search', 'fields.city'));
  const off = await make('Off', { place: 'above' }, inputs('fields.city'), { state: '0' });
  const [home, inCategory, byAdmin] = await Promise.all([open(), guest.go(link(`view=category&id=${cat.coast}`)), open('', admin)]);
  const shown = (one) => [side, start, staff, own, off].filter((name) => set(one, name) !== '').join();
  check('each set is where it should be', shown(home) === [side, start].join() && shown(inCategory) === side && shown(byAdmin) === [side, start, staff].join(), [shown(home), shown(inCategory), shown(byAdmin)].join(' | '));
  check('beside the list', /jcck-columns-start-end/.test(home.text) && /jcck-side-start[\s\S]*jcck-side-end[\s\S]*data-jcck-results/.test(home.text) && set(home, side).includes('data-jcck-filters="live"') && set(home).includes('data-jcck-filters="button"'));
  const kept = await open('&filter[city]=rabat&filter[region]=n');
  check('a set keeps what is chosen in the others', set(kept).includes('type="hidden" name="filter[city]" value="rabat"') && set(kept, side).includes('type="hidden" name="filter[region]" value="n"') && !set(kept, side).includes('type="hidden" name="filter[city]"'), [set(kept), set(kept, side)].map((one) => one.match(/<input type="hidden"[^>]*>/g)?.join('')).join(' | '));
  const rows = (await call('apps.get', { id: appId })).data.filters;
  check('the App lists its sets', rows.length === 6 && rows[0].isMain && rows.find((row) => row.alias === own).place === 'own', JSON.stringify(rows).slice(0, 300));
  await call('filters.order', { appId, ids: [rows[2].id, rows[1].id] });
  check('and keeps their order', (await call('apps.get', { id: appId })).data.filters[1].id === rows[2].id);
  await setApp({ show_chosen: '0' });
  check('what is chosen can stay out of sight', !(await open('&filter[city]=rabat')).text.includes('class="jcck-chosen"'));
  await setApp();

  // ---- A search page of its own, and a module
  const menu = async (name, query) => {
    await sql(site, `INSERT INTO jc7_menu (menutype,title,alias,path,link,type,published,parent_id,level,component_id,access,params,language,client_id,img,note,lft,rgt) SELECT 'mainmenu','${word(name)}','${name.toLowerCase()}-${stamp}','${name.toLowerCase()}-${stamp}','index.php?option=com_joomcck&${query}','component',1,1,1,extension_id,1,'{}','*',0,'','',1,2 FROM jc7_extensions WHERE element='com_joomcck'`);
    return Number(await sql(site, `SELECT id FROM jc7_menu WHERE alias='${name.toLowerCase()}-${stamp}'`));
  };
  const items = [await menu('Finder', `view=search&app_id=${appId}&set=${own}`), await menu('Citysearch', `view=search&app_id=${appId}&set=${side}`), await menu('Listing', `view=records&app_id=${appId}`), await menu('Elsewhere', `view=records&app_id=${(await makeApp(`Other ${stamp}`)).data.id}`)];
  let moduleId = 0;

  try {
    const search = await guest.go(`index.php?Itemid=${items[0]}`);
    check('a search page starts with the filters only', search.status === 200 && set(search, own) !== '' && set(search) === '' && !TITLES.some((title) => has(search.text, title)) && search.text.includes(`<h1 class="jcck-title">${word('Finder')}`), search.text.match(/<h1[\s\S]{0,200}/)?.[0]);
    const action = decode(set(search, own).match(/action="([^"]*)"/)?.[1] ?? '');
    check('at its own address', action.endsWith(`/finder-${stamp}`), action);
    const hits = await guest.go(new URL(`${action}?filter[city]=rabat`, w.base).href);
    check('and lists what is found there', has(hits.text, 'Villa') && has(hits.text, 'Bakery') && !has(hits.text, 'Loft') && set(hits, own).includes('value="rabat"'), hits.url);
    const other = await guest.go(link(`view=search&app_id=${appId}&set=${side}`));
    check('two search pages keep their addresses', decode(set(other, side).match(/action="([^"]*)"/)?.[1] ?? '').endsWith(`/citysearch-${stamp}`), set(other, side).match(/action="([^"]*)"/)?.[1]);
    const gone = await Promise.all([guest.go(link(`view=search&app_id=${appId}&set=nothing`)), guest.go(link(`view=search&app_id=${appId}&set=${staff}`)), guest.go(link(`view=search&app_id=${appId}&set=${off}`)), admin.go(link(`view=search&app_id=${appId}&set=${staff}`))]);
    check('only for those who get the set', gone.map((one) => one.status).join() === '404,404,404,200', gone.map((one) => one.status).join());
    clean('search page', search);

    const params = JSON.stringify({ app_id: String(appId), set: own, target: 'app' }).replaceAll('"', '\\"');
    await sql(site, `INSERT INTO jc7_modules (title,note,content,ordering,position,checked_out,published,module,access,showtitle,params,client_id,language) VALUES ('${word('Module')}','','',1,'sidebar-right',NULL,1,'mod_joomcck_filters',1,1,'${params}',0,'*')`);
    moduleId = Number(await sql(site, `SELECT id FROM jc7_modules WHERE title='${word('Module')}'`));
    await sql(site, `INSERT INTO jc7_modules_menu (moduleid,menuid) VALUES (${moduleId},${items[2]}),(${moduleId},${items[3]})`);
    const [onList, away] = [await guest.go(`index.php?Itemid=${items[2]}&filter[city]=rabat&filter[region]=n`), await guest.go(`index.php?Itemid=${items[3]}&filter[city]=rabat`)];
    check('a module has a set too', set(onList, own) !== '' && onList.text.includes(word('Module')), onList.url);
    check('on the list it belongs to this list', set(onList, own).includes('name="filter[city]" value="rabat"') && set(onList, own).includes('type="hidden" name="filter[region]"'));
    check('elsewhere it leads there', set(away, own).includes(`action="/${site}/index.php/listing-${stamp}"`) && !set(away, own).includes('value="rabat"'), set(away, own).slice(0, 400));
    clean('page with the module', onList);
    clean('module elsewhere', away);
    await sql(site, `UPDATE jc7_modules SET params='${params.replace(own, staff)}' WHERE id=${moduleId}`);
    check('without a set for this person there is no module', !(await guest.go(`index.php?Itemid=${items[3]}`)).text.includes(word('Module')) && (await admin.go(`index.php?Itemid=${items[3]}`)).text.includes(word('Module')));
  } finally {
    await sql(site, `DELETE FROM jc7_menu WHERE id IN (${items}); DELETE FROM jc7_modules WHERE id=${moduleId}; DELETE FROM jc7_modules_menu WHERE moduleid=${moduleId}`);
  }

  // ---- The preview: the website draws a set nobody has saved
  const view = (who, sealed) => who.go(link('task=preview.filters&format=raw'), { method: 'POST', body: new URLSearchParams({ draft: sealed }) });
  const drawn = await call('filters.draw', { appId, layout: layout([{ is: 'box', key: 'part-1', props: { title: 'New box' }, blocks: inputs('fields.city') }]) });
  const seen = await view(guest, drawn.data.sealed);
  check('the website draws a set that is not saved', seen.status === 200 && seen.text.includes('New box') && seen.text.includes('data-jcck-key="part-1"') && seen.text.includes('data-jcck-key="fields.city"') && !(await open()).text.includes('New box'), seen.text.slice(0, 300));
  clean('preview of a set', seen);
  const secret = readFileSync(`${folderOf(site)}/configuration.php`, 'utf8').match(/\$secret = '([^']+)'/)[1];
  const seal = (content) => { const text = Buffer.from(JSON.stringify(content)).toString('base64'); return `${text}.${createHmac('sha256', secret).update(`joomcck-draft:${text}`).digest('hex')}`; };
  const content = JSON.parse(Buffer.from(drawn.data.sealed.split('.')[0], 'base64').toString());
  const memberId = Number(await sql(site, "SELECT id FROM jc7_users WHERE username='member1'"));
  const [text, sign] = drawn.data.sealed.split('.');
  const seals = { nothing: '', 'a changed one': `${Buffer.from(JSON.stringify({ ...content, by: content.by, draft: { ...content.draft, alias: 'x' } })).toString('base64')}.${sign}`, 'one without its end': `${text}.`, 'an old one': seal({ ...content, until: Math.floor(Date.now() / 1000) - 5 }), 'one of somebody who may not build': seal({ ...content, by: memberId }), 'one of nobody': seal({ ...content, by: 0 }), 'one of a form': seal({ ...content, draft: { ...content.draft, kind: 'form' } }), 'one for no App': seal({ ...content, draft: { ...content.draft, subject: 0 } }) };
  const tries = await Promise.all(Object.values(seals).map((one) => view(admin, one)));
  check('it draws nothing else', tries.every((answer) => answer.status === 403 && answer.text.trim() === ''), Object.keys(seals).map((name, i) => `${name}: ${tries[i].status}`).join('; '));
  check('control: the same seal made here works', (await view(guest, seal(content))).status === 200);

  // ---- A new name for a field, and a copy of the App
  const fieldRow = (await call('types.get', { id: homeType })).data.fields.find(({ name }) => name === 'second');
  await call('fields.save', { id: fieldRow.id, type: 'select', typeId: homeType, values: { label: 'Second', name: 'other', state: '1', filterable: '1', access_view: '1', access_edit: '1', params: REGIONS } });
  const renamed = (await call('filters.get', { appId })).data.layout;
  check('a set follows a field to its new name', JSON.stringify(renamed).includes('fields.region,other') && !JSON.stringify(renamed).includes('second'), JSON.stringify(renamed).slice(0, 300));
  await setApp();
  const file = (await call('apps.export', { id: appId })).data;
  check('a file of the App has its sets', file.filters?.length === 6 && !JSON.stringify(file.filters).includes(`"${cat.coast}"`), JSON.stringify(file.filters?.map(({ alias: name }) => name)));
  const copy = await call('apps.import', { blueprint: file });
  const copied = copy.data?.id ? (await call('apps.get', { id: copy.data.id })).data.filters : [];
  check('and a copy gets them', copied.length === 6 && copied.find((row) => row.alias === own)?.place === 'own' && copied.find((row) => row.alias === off)?.state === 0, copy.raw?.slice(0, 300));

  // ---- Own layouts, for this App only
  const own1 = `${folderOf(site)}/templates/cassiopeia/html/com_joomcck/apps/${alias}`;
  mkdirSync(`${own1}/filters/style`, { recursive: true });
  try {
    const php = (name, body) => writeFileSync(`${own1}/filters/${name}.php`, `<?php \\defined('_JEXEC') or die; ?>${body}`);
    php('filter-price', '<p>PRICE-OVERRIDE</p>');
    php(`set-${own}`, '<p>SET-OVERRIDE</p>');
    php('style/slider', '<p>SLIDER-LOOK <?php echo $this->escape($displayData["name"]); ?></p>');
    writeFileSync(`${own1}/filters/style/slider.settings.php`, "<?php \\defined('_JEXEC') or die; return ['label' => 'Slider', 'for' => ['range']];");
    const [list, page1] = [await open('&filter[region,other][]=n'), await guest.go(link(`view=search&app_id=${appId}&set=${own}`))];
    check('a template can have its own filter and its own set', list.text.includes('PRICE-OVERRIDE') && page1.text.includes('SET-OVERRIDE'), page1.text.match(/<main>[\s\S]{0,300}/)?.[0]);
    const kinds = (await call('filters.get', { appId })).data.questions.find(({ path }) => path === 'fields.price');
    check('and a look everybody can choose', JSON.stringify(kinds.form).includes('Slider'), JSON.stringify(kinds.form).slice(0, 300));
    rmSync(`${own1}/filters/filter-price.php`);
    const slid = await save({ layout: layout(inputs('search', 'fields.price'), { 'fields.price': { look: 'slider' } }) });
    check('that is used then', slid.status === 200 && (await open()).text.includes('SLIDER-LOOK filter[price]'), slid.raw);

    // ---- The example of docs/filters.md, as it is printed there
    const blocks = [...readFileSync(new URL('../../docs/filters.md', import.meta.url), 'utf8').replaceAll('\r\n', '\n').matchAll(/```php\n([\s\S]*?)```/g)].map(([, code]) => code);
    writeFileSync(`${own1}/filters/style/swatches.php`, blocks.find((code) => code.includes('swatch-')));
    writeFileSync(`${own1}/filters/style/swatches.settings.php`, blocks.find((code) => code.includes("'Colours'")));
    const report = await joomla(site, ['joomcck:check', `templates/cassiopeia/html/com_joomcck/apps/${alias}/filters/style`]);
    check('the example of the docs is safe', !report.raw.includes('swatches'), report.raw);
    await save({ layout: layout(inputs('search', 'fields.region'), { 'fields.region': { look: 'swatches', several: '1' } }) });
    const swatches = await open('&filter[region][]=n');
    check('and works', /name="filter\[region\]\[\]" value="n"\s+checked[^>]*>\s*<span class="swatch swatch-n">/.test(swatches.text), swatches.text.match(/swatch[\s\S]{0,300}/)?.[0]);
  } finally {
    removeOverride(own1);
  }
  check('without the look the usual one is back', (await open()).text.includes('name="filter[price][min]"'));

  // ---- Back to the start
  await call('filters.delete', { appId, alias: 'main' });
  await call('filters.delete', { appId, alias: side });
  const last = await open();
  check('what somebody changed can be taken back', set(last).includes('filter[city]') && set(last, side) === '' && (await call('filters.get', { appId, alias: side })).status === 404);
  await Promise.all([appId, copy.data?.id].filter(Boolean).map((id) => sql(site, `UPDATE jc7_joomcck_apps SET state=0 WHERE id=${id}`)));
}

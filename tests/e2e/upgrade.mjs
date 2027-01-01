// Takes over the data of JoomCCK 6: every kind of value, rights that must not grow, old addresses, and back again.
import { existsSync } from 'node:fs';
import { folderOf, joomla, sql, sqlFile } from '../lib/cli.mjs';
import { png } from '../lib/files.mjs';
import { FIELD, forms6, LOOSE, SECRET, uploads6, version6 } from '../lib/version6.mjs';

const MANY = 450;
const link = (query) => `index.php?option=com_joomcck&${query}`;

export default async function (w) {
  const { site, check, clean, guest, visitor, call, person, submit, stamp } = w;
  const [author1, author2, member] = [await person('author1'), await person('author2'), await person('member1')];
  const builder = await visitor().loginAdmin('builder1');

  // A run before this one may have been stopped half way.
  if ((await call('upgrade.status')).data.state !== 'none') await call('upgrade.undo');

  const owner = Number(await sql(site, "SELECT id FROM jc7_users WHERE username='author2'"));
  const counts = () => sql(site, "SELECT CONCAT_WS(' ', (SELECT COUNT(*) FROM jc7_joomcck_records), (SELECT COUNT(*) FROM jc7_joomcck_values), (SELECT COUNT(*) FROM jc7_joomcck_votes), (SELECT COUNT(*) FROM jc7_joomcck_comments), (SELECT COUNT(*) FROM jc7_joomcck_comment_votes), (SELECT COUNT(*) FROM jc7_joomcck_tags), (SELECT COUNT(*) FROM jc7_joomcck_record_tags), (SELECT COUNT(*) FROM jc7_joomcck_apps), (SELECT COUNT(*) FROM jc7_joomcck_types), (SELECT COUNT(*) FROM jc7_joomcck_fields), (SELECT COUNT(*) FROM jc7_joomcck_app_types), (SELECT COUNT(*) FROM jc7_joomcck_categories), (SELECT COUNT(*) FROM jc7_joomcck_record_categories), (SELECT COUNT(*) FROM jc7_assets WHERE name LIKE 'com_joomcck%'))");
  uploads6.write(site);
  forms6.write(site);
  // What version 6 deleted long ago can have the number of something new: a vote and links that are left lead nowhere.
  const [lostRecord, lostApp] = (await sql(site, 'SELECT CONCAT_WS(" ", (SELECT COALESCE(MAX(id), 900999) FROM jc7_joomcck_records), (SELECT COALESCE(MAX(id), 900999) FROM jc7_joomcck_apps))')).split(' ').map(Number);
  const people = JSON.parse(await sql(site, "SELECT JSON_OBJECTAGG(CASE username WHEN 'member1' THEN 'member' WHEN 'german1' THEN 'german' ELSE 'author' END, id) FROM jc7_users WHERE username IN ('member1','german1','author1')"));
  // What they chose in version 7 would stay.
  const forgetChoices = () => sql(site, `DELETE FROM jc7_joomcck_message_choices WHERE user_id IN (${Object.values(people).join(',')})`);
  await forgetChoices();
  const loaded = await sqlFile(site, version6(owner, MANY, lostRecord, people));
  // These two come back later, like field types that are installed after the upgrade.
  const email = (enabled) => sql(site, `UPDATE jc7_extensions SET enabled=${enabled} WHERE folder='joomcck' AND element IN ('email','audio')`);
  await email(0);
  const component = await sql(site, "SELECT extension_id FROM jc7_extensions WHERE element='com_joomcck'");
  const menu = async (alias, query) => {
    await sql(site, `INSERT INTO jc7_menu (menutype,title,alias,path,link,type,published,parent_id,level,component_id,access,params,language,client_id,img,note,lft,rgt) SELECT 'mainmenu','${alias} ${stamp}','${alias}-${stamp}','${alias}-${stamp}','${link(query)}','component',1,1,1,${component},1,'{}','*',0,'','',MAX(rgt)+1,MAX(rgt)+2 FROM jc7_menu`);
    return Number(await sql(site, `SELECT id FROM jc7_menu WHERE alias='${alias}-${stamp}'`));
  };
  const menuLink = (id) => sql(site, `SELECT link FROM jc7_menu WHERE id=${id}`);
  const items = { list: await menu('uplist', 'view=records&section_id=900001:old-homes'), form: await menu('upform', 'view=form&section_id=900001&type_id=900001'), panel: await menu('uppanel', 'view=cpanel'), cat: await menu('upcat', 'view=records&section_id=900001&cat_id=5'), flats: await menu('upflats', 'view=records&section_id=900001&cat_id=900002:attics'), gone: await menu('upgone', 'view=records&section_id=999999'), news: await menu('upnews', 'view=notifications'), wishes: await menu('upwishes', 'view=options'), lost: await menu('uplost', `view=record&id=${lostRecord}`), lostApp: await menu('uplostapp', `view=records&section_id=${lostApp}`) };
  const before = await counts();

  try {
    // ---- Before the start
    const ready = await call('upgrade.status');
    check('the old data is found', loaded.code === 0 && ready.data?.state === 'ready' && ready.data.preview.records === MANY + 15 && ready.data.preview.categories === 7 && ready.data.preview.files === 12 && ready.data.preview.comments === 241 && ready.data.preview.tags === 6 && ready.data.preview.follows === 13, loaded.text || ready.raw);
    const kind = (type) => ready.data.preview.fieldTypes.filter((item) => item.type === type).map((item) => item.becomes);
    check('it says what becomes of each field', kind('digits')[0] === 'Number' && kind('mystars')[0] === null && kind('select').length === 2 && kind('select').includes(null), JSON.stringify(ready.data.preview.fieldTypes));
    const refused = await Promise.all(['status', 'run', 'undo', 'convert'].flatMap((action) => [builder.api(`upgrade.${action}`, { id: FIELD.stars }, { lane: 'administrator/' }), member.api(`upgrade.${action}`), guest.api(`upgrade.${action}`)]));
    check('only a Super User may upgrade', refused.every((answer) => [401, 403].includes(answer.status)) && (await call('upgrade.status')).data.state === 'ready', refused.map((answer) => answer.status).join(' '));
    check('others are not told about it', !(await member.go(link('view=manage'))).text.includes('&quot;upgrade&quot;:&quot;ready') && (await builder.go('administrator/index.php?option=com_joomcck')).text.includes('&quot;upgrade&quot;:&quot;none&quot;'));

    // ---- Two windows and the command line at the same time
    const runs = await Promise.all([call('upgrade.run'), call('upgrade.run'), joomla(site, ['joomcck:upgrade'])]);
    const done = await call('upgrade.status');
    const rows = done.data.steps.find((step) => step.name === 'records');
    check('it finishes, also when three do it at once', done.data.state === 'done' && done.data.steps.every((step) => step.finished) && rows.done === rows.total && runs[2].code === 0, runs.map((run) => run.raw ?? run.text).join(' | ').slice(0, 250));
    check('every record is there once', await sql(site, 'SELECT COUNT(*) FROM jc7_joomcck_records WHERE id IN (SELECT id FROM jc7_js_res_record)') === String(MANY + 15));
    check('new records get higher numbers', Number(await sql(site, 'SELECT AUTO_INCREMENT FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name="jc7_joomcck_records"')) > 900000 || Number(await sql(site, 'SHOW TABLE STATUS LIKE "jc7_joomcck_records"').then((text) => text.split('\t')[10])) > 900000);

    // ---- Settings
    const one = async (table, id) => JSON.parse(await sql(site, `SELECT JSON_OBJECT(${{ apps: "'title',title,'alias',alias,'state',state,'access',access,'description',description,'params',params", types: "'title',title,'params',params", fields: "'name',name,'type',field_type,'state',state,'view',access_view,'required',required,'list',show_list,'params',params", categories: "'title',title,'alias',alias,'app',app_id,'parent',parent_id,'state',state,'access',access,'language',language,'image',image,'description',description,'metadesc',metadesc,'created',created,'params',params", records: "'title',title,'state',state,'access',access,'language',language,'created',created,'by',created_by,'modified',modified,'up',publish_up,'down',publish_down,'hits',hits,'version',version,'featured',featured,'metadesc',metadesc" }[table]}) FROM jc7_joomcck_${table} WHERE id=${id}`).then((text) => text.replace(/\\\\/g, '\\')));
    const params = (row) => typeof row.params === 'string' ? JSON.parse(row.params) : row.params;
    const [homes, shop, staff] = await Promise.all([900001, 900002, 900003].map((id) => one('apps', id)));
    check('a section is an App with the same settings', homes.title === 'Old Homes' && homes.alias === 'old-homes' && homes.state === 1 && params(homes).sort === 'oldest' && params(homes).featured_first === 1, JSON.stringify(homes));
    check('scripts in its description are gone', homes.description.includes('<h2>Hello</h2>') && !/script|alert/.test(homes.description));
    check('an offline section stays closed, with its own alias', shop.state === 0 && shop.alias !== 'old-homes');
    check('a level that is gone is Nobody', staff.access === 0 && (await one('fields', FIELD.gone)).view === 0);
    const oldType = params(await one('types', 900001));
    check('a type keeps its rules', Number(oldType.submit_access) === 2 && Number(oldType.autopublish) === 0 && Number(oldType.edit_own) === 1 && Number(oldType.delete_own) === 0 && Number(oldType.review_edits) === 0, JSON.stringify(oldType));
    const fields = Object.fromEntries(await Promise.all(Object.entries(FIELD).map(async ([name, id]) => [name, await one('fields', id)])));
    check('fields keep their names, and get another one when it is taken', fields.city.name === 'city' && fields.city.required === 1 && fields.size.name !== 'city' && fields.size.state === 0, JSON.stringify([fields.city.name, fields.size.name, fields.story.name]));
    check('settings grow with the values', params(fields.city).maxlength >= 14 && params(fields.price).decimals === 1 && params(fields.tags).options.includes('typed in') && params(fields.links).max === 2 && params(fields.links).labels === 1, JSON.stringify([fields.city, fields.price, fields.tags, fields.links].map(params)));
    check('a field without a type is kept', fields.stars.type === 'v6:mystars' && fields.sql.type === 'v6:select');

    // ---- Forms
    const arranged = async (id) => JSON.parse((await sql(site, `SELECT JSON_OBJECT('layout', CAST(layout AS JSON), 'params', CAST(params AS JSON)) FROM jc7_joomcck_arrangements WHERE kind='form' AND alias='main' AND subject_id=${id}`)) || 'null');
    const sketch = (blocks) => blocks.map(({ is, path, props = {}, blocks: inside }) => path ?? `${is}${props.title ? `:${props.title}` : ''}${props.icon ? `*${props.icon}` : ''}${inside ? `(${sketch(inside)})` : ''}`).join(' ').replaceAll('fields.', '.');
    const [homeForm, thingForm, tripForm] = await Promise.all([900001, 900002, 899003].map(arranged));
    const expected = `tabs(page:Your home(text title categories .city .notes .color .tags .day .${fields.story.name} .stars .from_sql .no_level .${fields.size.name} .photo .logo .pics .papers .song .film tags) page:Contact*envelope(.mail .links) page:Inside*house(text .price .garden) page:COM_JOOMCCK_FORM_SEARCHING(alias metadesc) page:COM_JOOMCCK_FORM_PUBLISHING(row(state access publish_up) row(publish_down featured_down created_by)))`;
    check('groups of fields are tabs, in their order, with text and icon', sketch(homeForm.layout.blocks) === expected, sketch(homeForm.layout.blocks));
    check('their texts are clean', /<b>everything<\/b>/.test(JSON.stringify(homeForm)) && !/script|alert/.test(JSON.stringify(homeForm)));
    check('questions nobody got are out, and only own labels are kept', homeForm.layout.unused.sort().join() === 'featured,keywords,language,robots' && JSON.stringify(homeForm.layout.inputs) === JSON.stringify({ title: { label: 'Name of the home' }, publish_down: { label: 'Free until' } }), JSON.stringify(homeForm.layout));
    check('heading, text for guests and buttons stay', JSON.stringify(Object.entries(homeForm.params).sort()) === JSON.stringify([['buttons', [{ does: 'save', text: 'Send it' }, { does: 'another', text: '' }, { does: 'preview', text: '' }, { does: 'cancel', text: '' }]], ['buttons_place', 'above'], ['guests_text', 'COM_JOOMCCK_GUESTS_NOTE'], ['heading', 'own'], ['heading_text', 'Offer a home & more']]), JSON.stringify(homeForm.params));
    const [thingType, tripType] = [params(await one('types', 900002)), params(await one('types', 899003))];
    check('who gets which question: the stricter level', [oldType, thingType, tripType].map((type) => `${type.dates_access} ${type.language_access} ${type.address_access}`).join() === '3 0 2,0 0 0,0 0 0', JSON.stringify([oldType, thingType, tripType]));
    check('rules about titles stay', oldType.title_max === 40 && oldType.title_unique === 1 && thingType.title_unique === 0 && tripType.title_max === 255, JSON.stringify(oldType));
    check('an accordion is made of parts that open', sketch(thingForm.layout.blocks) === 'fold:COM_JOOMCCK_FORM_FIRST(title categories tags) fold:COM_JOOMCCK_FORM_PUBLISHING(row(state publish_up publish_down))' && thingForm.layout.blocks.map((fold) => fold.props.open ?? '').join() === '1,' && thingForm.params.heading === 'none' && !('buttons' in thingForm.params), JSON.stringify(thingForm));
    check('no titles: the name of the content type', thingForm.layout.inputs.title.lock === 'hidden' && JSON.stringify(thingForm.layout.inputs.title.fill) === '[{"value":"Old Thing"}]', JSON.stringify(thingForm.layout.inputs));
    check('without saved settings there are still the groups', sketch(tripForm.layout.blocks) === 'tabs(page:COM_JOOMCCK_FORM_FIRST(title categories .town .seen tags) page:Of a trip(.by))' && tripForm.layout.unused.length === 0 && JSON.stringify(tripForm.params) === '{}', JSON.stringify(tripForm));
    check('a pattern for titles becomes a rule', tripForm.layout.inputs.title.fill.map((rule) => rule.value).join('|') === 'From {fields.town} by {fields.by} {fields.town}|Old Trip' && params(await one('apps', 899004)).record_languages === 'own' && params(homes).record_languages === 'all', JSON.stringify(tripForm.layout.inputs));
    const builders = await Promise.all([900001, 900002, 899003].map(async (typeId) => { const { data } = await call('forms.get', { typeId, alias: 'main' }); return (await call('forms.save', { typeId, alias: 'main', layout: data.layout, values: data.settings.values, version: data.version })).status; }));
    check('the form builder takes all three as they are', builders.join() === '200,200,200', builders.join());
    const homePage = await member.go(link('view=form&app_id=900001&type_id=900001'));
    const homeFormNow = w.formIn(homePage);
    check('people get their part of it', /<h1[^>]*>Offer a home &amp; more</.test(homePage.text) && homeFormNow?.form.blocks[0].blocks.map((page) => page.props.title).join() === 'Your home,Contact,Inside,Search engines' && homeFormNow.place === 'above' && homeFormNow.form.inputs.title.label === 'Name of the home', JSON.stringify(homeFormNow?.form.blocks).slice(0, 300));
    clean('upgraded form', homePage);
    const trips = { appId: 899004, typeId: 899003 };
    const went = await submit(trips, member, { 'fields.town': 'Fès', 'fields.by': 'Train' });
    const nowhere = await submit(trips, member, {});
    const titles = await sql(site, 'SELECT GROUP_CONCAT(title ORDER BY id SEPARATOR "|") FROM jc7_joomcck_records WHERE type_id=899003');
    check('new records get their title from it', titles === 'From Fès by Train Fès|Old Trip', `${titles} ${went.url} ${nowhere.url}`);

    // ---- Categories
    const cats = Object.fromEntries(await Promise.all([1, 2, 3, 4, 5, 6].map(async (id) => [id, await one('categories', 900000 + id)])));
    check('categories keep their numbers, places and texts', cats[1].app === 900001 && cats[1].parent === 0 && cats[2].parent === 900001 && cats[1].alias === 'flats' && cats[1].metadesc === 'Flats here' && cats[1].created.startsWith('2019-01-02') && cats[1].image === 'images/joomla_black.png' && cats[1].description.includes('<b>flats</b>') && !cats[1].description.includes('<script'), JSON.stringify(cats[1]));
    check('and their settings', JSON.stringify(params(cats[1])) === JSON.stringify({ submission: 1, inherit_access: 1, types: [900001], sort: 'title', records: 'own', list_layout: 'rows', category_layout: 'none', meta_keywords: 'flat, rent', meta_author: 'Ada', meta_robots: 'noindex, follow' }) && params(cats[2]).records === 'below' && !('sort' in params(cats[2])), JSON.stringify([params(cats[1]), params(cats[2])]));
    check('two with the same address get different ones', cats[5].alias === 'flats-2' && cats[5].image === '', JSON.stringify(cats[5]));
    check('closed ones stay closed', cats[3].state === 0 && cats[4].access === 0 && cats[4].language === 'en-GB');
    check('a parent in another section does not count', cats[6].app === 900002 && cats[6].parent === 0 && await sql(site, 'SELECT COUNT(*) FROM jc7_joomcck_categories WHERE id=900007') === '0');
    check('a record keeps them, the main one first', await sql(site, 'SELECT GROUP_CONCAT(category_id ORDER BY ordering) FROM jc7_joomcck_record_categories WHERE record_id=900001') === '900002,900001');
    const pages = [homes, shop, staff].map(params);
    check('Apps show the same records on their pages', pages.map((page) => page.home_records).join() === 'all,none,all' && pages.map((page) => page.category_records).join() === 'below,own,own' && pages.map((page) => page.category_search).join() === 'category,app,app' && pages.map((page) => page.category_layout).join() === 'index,index,none' && pages[0].category_styles.index.scope === 'all', JSON.stringify(pages));
    check('types keep the rules about them', oldType.category_access === 2 && oldType.category_required === 0 && oldType.categories_max === 4 && oldType.categories_limit === 'except' && oldType.categories_list.join() === '900003' && oldType.categories_below === 1 && oldType.categories_closed === 1, JSON.stringify(oldType));
    const flats = await guest.go(link('view=category&id=900001'));
    check('visitors find them with their records', flats.status === 200 && flats.text.includes('Good home') && !flats.text.includes('Number 1<'), flats.url);
    clean('upgraded category', flats);
    const seen = await Promise.all(['category&id=900003', 'category&id=900004', 'record&id=900013', 'record&id=900014', 'record&id=900015', 'category&id=900002'].map(async (query) => (await guest.go(link(`view=${query}`))).status));
    check('what was hidden with its category still is', seen.join() === '404,404,404,404,200,200', seen.join());

    // ---- Records
    const records = Object.fromEntries(await Promise.all(Array.from({ length: 12 }, (_, i) => 900001 + i).map(async (id) => [id - 900000, await one('records', id)])));
    check('dates, author and numbers stay', records[1].created.startsWith('2020-05-06 07:08:09') && records[1].modified.startsWith('2021-05-06') && records[1].by === owner && records[1].hits === 41 && records[1].version === 3 && records[1].featured === 1 && records[1].metadesc === 'About it', JSON.stringify(records[1]));
    check('archived, hidden and unpublished stay out of sight', records[2].state === 2 && records[3].state === 0 && records[12].state === 0);
    check('a date in the future publishes later, an expired one is over', records[4].up?.startsWith('2099') && records[5].down?.startsWith('2021'));
    check('empty dates and titles get sensible ones', records[6].title === '#900006' && !records[6].created.startsWith('0000') && records[6].down === null && records[6].language === '*' && records[6].version === 1, JSON.stringify(records[6]));

    // ---- Tags
    const tags = await sql(site, "SELECT GROUP_CONCAT(CONCAT(t.id - 900000, ':', t.title, ':', t.hits) ORDER BY t.id SEPARATOR '|') FROM jc7_joomcck_tags t WHERE t.id BETWEEN 900001 AND 900006");
    check('tags that only differ in how they are written are one', tags === '1:Old House:15|2:b Sea & sand /b:1|4:Unused:0|6:Taken off:4', tags);
    const linked = await sql(site, "SELECT GROUP_CONCAT(CONCAT(record_id - 900000, ':', tag_id - 900000, ':', created_by, ':', DATE(created)) ORDER BY record_id, ordering SEPARATOR '|') FROM jc7_joomcck_record_tags WHERE record_id BETWEEN 900001 AND 900020");
    check('a record has the tags it showed, with who added them', linked === `1:2:0:2020-06-07|1:1:${owner}:2020-06-07|2:1:0:2020-06-07`, linked);
    check('the rules about them stay', oldType.tags_access === 1 && oldType.tags_add_access === 3 && oldType.tags_new === 1 && oldType.tags_max === 7 && oldType.tags_size === 'records' && oldType.tags_number === 'hits', JSON.stringify(oldType));
    const thing = params(await one('types', 900002));
    check('no tags stay no tags', thing.tags_access === 0 && thing.tags_add_access === 2 && params(homes).show_tags === 'record' && await sql(site, "SELECT COUNT(*) FROM jc7_joomcck_arrangements WHERE kind='filters' AND subject_id IN (900001,900002)") === '0', JSON.stringify(thing));

    // ---- Ratings
    const votes = await sql(site, "SELECT GROUP_CONCAT(CONCAT(record_id - 900000, ':', line, ':', value, ':', user_id, ':', LENGTH(address), ':', DATE(created)) ORDER BY record_id, line, user_id SEPARATOR '|') FROM jc7_joomcck_votes WHERE record_id BETWEEN 900001 AND 900020");
    check('every rating is copied once, without the address of guests', votes === `1:price:80:0:64:2020-07-08|1:price:100:${owner}:0:2020-07-08|1:service:60:${owner}:0:2020-07-08|10::28:0:64:2020-07-08`, votes);
    check('a vote for a record that is gone is no vote for a new one', await sql(site, `SELECT COUNT(*) FROM jc7_joomcck_votes WHERE record_id=${lostRecord} AND created='2020-07-08 09:10:11'`) === '0');
    check('a record keeps its result', await sql(site, "SELECT CONCAT(rating, ' ', votes) FROM jc7_joomcck_records WHERE id=900001") === '75.00 2');
    check('and a type its rules for them', oldType.rating_access === 2 && oldType.rating_own === 1 && oldType.rating_mode === 'bayesian' && oldType.rating_lines === 'Price\nService' && thing.rating_access === 0 && params(homes).show_rating === 'both', JSON.stringify(oldType));
    const ratedPage = await guest.go(link('view=record&id=900001'));
    check('visitors see both lines', /value="3.75"/.test(ratedPage.text) && /Price<\/dt>/.test(ratedPage.text) && /Service<\/dt>/.test(ratedPage.text), ratedPage.text.match(/<div class="jcck-rating">[\s\S]{0,600}/)?.[0]);

    // ---- Comments
    const comments = await sql(site, "SELECT GROUP_CONCAT(CONCAT_WS(':', id - 900000, parent_id, root_id, state, private, access, user_id, likes, dislikes) ORDER BY id SEPARATOR '|') FROM jc7_joomcck_comments WHERE id BETWEEN 900001 AND 900020");
    check('comments keep their numbers, threads and rights', comments === `1:0:0:1:0:1:${owner}:2:1|2:900001:900001:1:0:1:0:0:0|3:900002:900001:1:0:1:0:0:0|4:0:0:1:1:1:0:0:0|5:0:0:0:0:1:0:0:0|6:0:0:1:0:1:0:0:0|8:0:0:1:0:1:0:0:0|9:0:0:1:0:6:0:0:0|10:0:0:1:0:1:0:0:0|11:0:0:1:0:1:0:0:0`, comments);
    const told = JSON.parse((await sql(site, 'SELECT JSON_OBJECTAGG(id - 900000, JSON_OBJECT("text", text, "name", name, "email", email, "address", LENGTH(address), "language", language, "created", created)) FROM jc7_joomcck_comments WHERE id BETWEEN 900001 AND 900020')).replaceAll('\\\\', '\\'));
    check('their texts are clean, and lines stay lines', told[1].text === 'Nice<br />A <strong>big</strong> house' && told[2].text === '<p>First line<br>Tom &amp; Ann, see <a href="https://example.com/rooms">https://example.com/rooms</a></p>' && told[6].text === '<p>Look [house.jpg] and <a>here</a></p>', JSON.stringify([told[1].text, told[2].text, told[6].text]));
    check('who wrote them stays, without the address', told[1].name === '' && told[1].address === 0 && told[2].name === 'Ann Guest' && told[2].email === 'ann@example.com' && told[2].address === 64 && told[2].language === 'en-GB' && told[3].language === '*' && told[2].created.startsWith('2021-02-03 04:05:06'), JSON.stringify(told));
    check('long talks come over several pieces', await sql(site, 'SELECT CONCAT(COUNT(*), " ", SUM(root_id=900100), " ", SUM(parent_id=900100)) FROM jc7_joomcck_comments WHERE record_id=900102') === '230 229 229');
    check('a record says how many everybody can count', await sql(site, 'SELECT GROUP_CONCAT(comments ORDER BY id) FROM jc7_joomcck_records WHERE id IN (900001,900002,900008,900015,900102)') === '6,0,1,1,230', await sql(site, 'SELECT GROUP_CONCAT(comments ORDER BY id) FROM jc7_joomcck_records WHERE id IN (900001,900002,900008,900015,900102)'));
    check('not those of a record that is gone', await sql(site, `SELECT COUNT(*) FROM jc7_joomcck_comments WHERE id IN (900007) OR (record_id=${lostRecord} AND created='2021-02-03 04:05:06')`) === '0');
    const liked = await sql(site, "SELECT GROUP_CONCAT(CONCAT_WS(':', comment_id - 900000, value, user_id, LENGTH(address), DATE(created)) ORDER BY user_id, value SEPARATOR '|') FROM jc7_joomcck_comment_votes WHERE comment_id > 900000 AND created='2020-07-08 09:10:11'");
    check('votes for them are good or bad', liked === `1:-1:0:64:2020-07-08|1:1:0:64:2020-07-08|1:1:${owner}:0:2020-07-08`, liked);
    const talk = (row) => Object.fromEntries(Object.entries(row).filter(([name]) => name.startsWith('comments_')).map(([name, value]) => [name.slice(9), value]));
    check('a type keeps its rules about them', JSON.stringify(talk(oldType)) === JSON.stringify({ by: 'comments', access: 1, write_access: 2, approve: 'all', edit_own: 1, delete_own: 0, author_moderates: 1, author_closes: 1, level_access: 3, private_write_access: 2, private_access: 0, private_author: 1, vote_access: 2, votes_access: 1, unpublish_at: 5, title: 'What others & I say', show: ['title', 'name', 'date'], sort: 'newest', limit: 15, limit_choice: 0, depth: 2, editor: 0, height: 200, language: 'all', feed: 1, files_access: 2, files_formats: 'pdf, zip, tar', files_size: 3, files_most: 4, files_show: ['size'] }), JSON.stringify(talk(oldType)));
    check('another service stays outside, and none is none', JSON.stringify(talk(thing)) === '{"by":"outside"}' && JSON.stringify(talk(params(await one('types', 899003)))) === '{"by":"none"}', JSON.stringify([thing, tripType].map(talk)));
    check('the settings can be saved as they are', await call('types.get', { id: 900001 }).then(({ data }) => call('types.save', { id: 900001, values: data.form?.values ?? data.values })).then((answer) => answer.status === 200 || answer.raw.slice(0, 300)) === true);
    check('Apps show and search them as before', params(homes).show_comments === 'both' && params(homes).search_comments === 1 && params(shop).show_comments === 'record' && params(shop).search_comments === 0 && params(await one('apps', 899004)).sort === 'comments', JSON.stringify([homes, shop].map(params)));
    const [talkRules, otherRules] = (await Promise.all([900001, 900003].map((id) => sql(site, `SELECT rules FROM jc7_assets WHERE name='com_joomcck.app.${id}'`)))).map((text) => JSON.parse(text));
    check('their own level says who looks after them', !Object.values(talkRules['joomcck.comments'] ?? {}).includes(1) && talkRules['core.edit.state']?.['3'] === 1, JSON.stringify(talkRules));
    check('without comments it is who looks after the records', otherRules['joomcck.comments']?.['3'] === 1, JSON.stringify(otherRules));
    const [talked, mine, staffed] = await Promise.all([guest, author2, await person('admin')].map((who) => who.go(link('view=record&id=900001'))));
    const says = (answer) => ['A <strong>big</strong> house', 'Ann Guest', 'Deep down', 'For your eyes only', 'Waits for approval', 'Staff only', 'With a note'].map((text) => Number(answer.text.includes(text))).join('');
    // Who wrote the record looks after its comments here.
    check('everybody reads what was for them', says(talked) === '1110001' && says(mine) === '1111111' && says(staffed) === '1111111', [talked, mine, staffed].map(says).join());
    check('under the old title', talked.text.includes('What others &amp; I say') && !/alert\(9\)|alert\(10\)|onclick="x/.test(talked.text));
    const closed = await member.go(link('view=record&id=900015'));
    check('comments that were closed stay closed', closed.text.includes('Before it was closed') && closed.text.includes('The comments are closed.') && !closed.text.includes('jcck-comment-form') && /jcck-comment-form/.test((await member.go(link('view=record&id=900102'))).text), closed.url);
    check('the search finds them', (await guest.go(link('view=records&app_id=900001&q=Deep+down'))).text.includes('Good home') && !(await guest.go(link('view=records&app_id=900001&q=Staff+only'))).text.includes('Good home'));
    // Somebody goes on talking in version 7.
    await sql(site, `INSERT INTO jc7_joomcck_comments (record_id, parent_id, root_id, user_id, text, created) VALUES (900001, 900001, 900001, ${owner}, '<p>And now</p>', NOW())`);
    await sql(site, `INSERT INTO jc7_joomcck_comment_votes (comment_id, user_id, value, created) SELECT MAX(id), ${owner}, 1, NOW() FROM jc7_joomcck_comments WHERE record_id=900001`);
    check('new ones get higher numbers', Number(await sql(site, 'SELECT MAX(id) FROM jc7_joomcck_comments WHERE record_id=900001')) > 900329);

    // ---- Following and messages
    const follows = await sql(site, "SELECT GROUP_CONCAT(CONCAT_WS(':', username, app_id - 900000, kind, IF(kind='author', (SELECT username FROM jc7_users w WHERE w.id=target_id), target_id - 900000), muted, IF(f.created > NOW() - INTERVAL 1 DAY, 'now', DATE(f.created))) ORDER BY username, app_id, kind SEPARATOR '|') FROM jc7_joomcck_follows f JOIN jc7_users u ON u.id=f.user_id WHERE app_id BETWEEN 899000 AND 900100");
    check('people follow what they followed, each thing once', follows === 'author1:2:app:2:0:2020-08-09|german1:1:author:author2:0:2020-08-09|german1:1:category:2:0:2020-08-09|member1:1:app:1:0:2020-08-09|member1:1:author:author1:1:2020-08-09|member1:1:category:1:1:2020-08-09|member1:1:record:1:0:now', follows);
    const chosen = await sql(site, `SELECT GROUP_CONCAT(CONCAT_WS(' ', username, schedule, language, muted, mailed) ORDER BY username SEPARATOR '|') FROM jc7_joomcck_message_choices c JOIN jc7_users u ON u.id=c.user_id WHERE user_id IN (${Object.values(people).join(',')})`);
    check('mails come as often as before, and about the same', chosen === 'author1 never  {}|german1 week de-DE {} 2021-02-03 04:05:06|member1 day en-GB {"900001":["record.new","record.rated"]}', chosen);
    const [tellsHomes, toldShop, toldStaff, toldTrips] = await Promise.all([homes, shop, staff, await one('apps', 899004)].map((app) => (({ follow, follow_access: access, messages }) => ({ follow, access, messages }))(params(app))));
    check('an App tells what the section told', JSON.stringify(tellsHomes) === JSON.stringify({ follow: ['app', 'category', 'record', 'author'], access: 2, messages: { choice: 1, record_new: { text: '{user} offers {title} in {fields.city} (now)' }, record_changed: { to: 'nobody' }, record_featured: { to: 'followers' }, record_tagged: { to: 'followers', mail: 1 }, record_rated: { to: 'followers', mail: 1 }, comment_rated: { mail: 1 } } }), JSON.stringify(tellsHomes));
    check('the strictest level says who follows', JSON.stringify([toldShop.follow, toldShop.access, toldShop.messages.choice]) === '[["app","record"],3,0]', JSON.stringify(toldShop));
    check('without following nobody is told', toldStaff.follow.length === 0 && JSON.stringify(toldTrips.follow) === '["app"]' && ['record_approved', 'comment_new', 'comment_answered'].every((name) => toldTrips.messages[name].to === 'nobody') && toldTrips.messages.record_new === undefined, JSON.stringify([toldStaff, toldTrips]));
    check('these settings can be saved as they are', await call('apps.get', { id: 900001 }).then(({ data }) => call('apps.save', { id: 900001, values: data.form?.values ?? data.values })).then((answer) => answer.status === 200 || answer.raw.slice(0, 300)) === true);

    // ---- What people see
    const list = await guest.go(link('view=records&app_id=900001'));
    check('visitors see the published ones, oldest first', list.text.includes('Good home') && !/Archived home|Hidden home|Future home|Expired home|Secret home|Waiting home|Other type/.test(list.text), list.text.match(/(Archived|Hidden|Future|Expired|Secret|Waiting) home|Other type/)?.[0] ?? list.url);
    clean('upgraded list', list);
    const page = await guest.go(link('view=record&id=900001'));
    check('all values are there', ['Fès &amp; Rabat', '<strong>bold</strong>', 'EUR 1,250.5', 'Red', 'typed in', 'example.com/a', 'My &quot;site&quot;', '<em>story</em>', 'Has none'].every((text) => page.text.includes(text)), ['Fès &amp; Rabat', '<strong>bold</strong>', 'EUR 1,250.5', 'Red', 'typed in', 'example.com/a', 'My &quot;site&quot;', '<em>story</em>', 'Has none'].filter((text) => !page.text.includes(text)).join(' ; '));
    check('and nothing dangerous', !/<script[^>]*>\s*alert|onclick="x|javascript:alert/.test(page.text), page.text.match(/.{0,40}(<script[^>]*>\s*alert|onclick="x|javascript:alert).{20}/)?.[0]);
    check('a field without its type is not shown', fields.mail.type === 'v6:email' && !/owner(@|&#64;)/.test((await member.go(link('view=record&id=900001'))).text));
    await email(1);
    const converted = await call('upgrade.convert', { id: FIELD.mail });
    const mail = await one('fields', FIELD.mail);
    check('it can be converted when the type is there', converted.status === 200 && converted.data.waiting.length === 3 && mail.type === 'email' && !JSON.stringify(mail).includes('version6'), converted.raw.slice(0, 200));
    check('the stricter of two levels wins', mail.view === 2);
    check('the address of a person needs its level', !/>\s*Mail\s*</.test(page.text) && !/owner(@|&#64;)/.test(page.text) && />\s*Mail\s*</.test((await member.go(link('view=record&id=900001'))).text));
    check('a value without a field type is for editors only', !/4 of 5|>\s*Stars\s*</.test(page.text) && (await author2.go(link('view=record&id=900001'))).text.includes('4 of 5'));
    clean('upgraded record', page);
    const wrong = await guest.go(link('view=record&id=900008'));
    check('values that do not fit are left out', !/a lot|31\.12\.2020|alert\(4\)/.test(wrong.text) && wrong.text.includes('Long city name'));

    // ---- Files
    const { id: up, bytes } = uploads6;
    const stored = async (record, name) => JSON.parse((await sql(site, `SELECT CONCAT('[', GROUP_CONCAT(value_data ORDER BY ordering), ']') FROM jc7_joomcck_values WHERE record_id=${record} AND field_id=${FIELD[name]}`)).replaceAll("\\\\", "\\").replace(/^NULL$/, "[]"));
    const [pics, photo, logo, papers, films, others, loose] = await Promise.all([[900001, 'pics'], [900001, 'photo'], [900001, 'logo'], [900001, 'papers'], [900001, 'film'], [900012, 'pics'], [900012, 'photo']].map(([record, name]) => stored(record, name)));
    check('uploads keep their numbers and texts', pics.length === 2 && pics[0].file === up(1) && pics[0].title === 'Sea & sand' && pics[0].text === 'In May' && papers[0].file === up(3) && papers[0].name === 'The plan.pdf' && films[0].file === up(5) && films[1].site === 'youtube', JSON.stringify([pics, papers, films]));
    check('what is known comes from the file itself', pics[0].width === 900 && pics[0].height === 600 && pics[0].size === bytes[1].length && pics[1].animated === true, JSON.stringify(pics));
    check('a picture is found by its path', photo[0]?.file === up(6) && photo[0].name === 'My house.jpg' && photo[0].title === 'The "house"' && loose[0]?.name === 'loose.png' && loose[0].width === 200 && loose[0].file > up(10), JSON.stringify([photo, loose]));
    check('one of the media manager stays there', logo[0]?.media === 'images/joomla_black.png' && logo[0].width > 0, JSON.stringify(logo));
    check('two records never share a file', others.length === 1 && others[0].file !== up(1) && await sql(site, `SELECT COUNT(DISTINCT path) FROM jc7_joomcck_files WHERE id IN (${up(1)},${others[0].file})`) === '2', JSON.stringify(others));
    const note = (await sql(site, `SELECT CONCAT_WS(':', record_id, field_id, comment_id, name, hits) FROM jc7_joomcck_files WHERE id IN (${up(12)},${up(13)})`));
    check('a comment has its file, and only its own', note === '900001:0:900010:A note.pdf:3' && await sql(site, `SELECT comment_id FROM jc7_joomcck_files WHERE id=${up(6)}`) === '0', note);
    check('settings let the old ones stay', params(await one('fields', FIELD.pics)).max === 2);
    const get = (who, id, more = '') => who.go(link(`task=file.${more.includes('size') ? 'picture' : 'open'}&format=raw&id=${id}${more}`));
    const [plan, own, large, noted] = await Promise.all([get(guest, up(3)), get(guest, up(5)), get(guest, up(1), '&size=large'), get(guest, up(12))]);
    check('visitors get them', noted.bytes.equals(bytes[12]) && plan.bytes.equals(bytes[3]) && own.bytes.equals(bytes[5]) && large.status === 200 && large.headers.get('content-type').startsWith('image/'), [plan.status, own.status, large.status].join());
    const shut = await Promise.all([guest, author1].flatMap((who) => [get(who, others[0].file, '&size=large'), get(who, loose[0].file, '&size=large')]));
    check('but not those of a record they can not see', shut.map((answer) => answer.status).join() === '404,404,200,200', shut.map((answer) => answer.status).join());
    check('nothing outside the uploads comes along', (await stored(900008, 'papers')).length === 0 && (await stored(900008, 'photo')).length === 0 && await sql(site, `SELECT COUNT(*) FROM jc7_joomcck_files WHERE id IN (${up(2)},${up(8)},${up(9)})`) === '0');
    check('a file without a record is dropped', ['-1', ''].includes(await sql(site, `SELECT state FROM jc7_joomcck_files WHERE id=${up(7)}`)));
    const waits = await sql(site, `SELECT state FROM jc7_joomcck_files WHERE id=${up(4)}`);
    const tuned = await call('upgrade.convert', { id: FIELD.song });
    const song = await stored(900001, 'song');
    check('the file of a field without a type waits for it', waits === '3' && tuned.status === 200 && song[0]?.file === up(4) && song[0].tags?.artist === 'The Band' && (await get(guest, up(4))).bytes.equals(bytes[4]), `${waits} ${tuned.raw?.slice(0, 120)} ${JSON.stringify(song)}`);
    const added = await w.upload(author2, { ids: { appId: 900001, typeId: 900001 }, field: FIELD.pics, name: 'later.png', bytes: png(40, 40), record: 900001 });

    // ---- Rights are the same as before
    const may = async (who, id) => w.formIn(await who.go(link(`view=form&id=${id}`))) !== null;
    check('who could moderate still can', await may(author1, 900001) && await may(author1, 900002));
    check('and nobody finds a record by such a value', !(await guest.go(link('view=records&app_id=900001&q=4+of+5'))).text.includes('Good home') && (await guest.go(link('view=records&app_id=900001&q=Rabat'))).text.includes('Good home'));
    check('others still can not', !(await may(member, 900001)) && !(await may(guest, 900001)));
    const rules = JSON.parse(await sql(site, "SELECT rules FROM jc7_assets WHERE name='com_joomcck.app.900002'"));
    check('nobody gets more than before', rules['core.edit']?.['6'] === 0 && rules['core.edit.state']?.['6'] === 0 && !('8' in rules['core.edit']), JSON.stringify(rules));

    // ---- A saved record keeps what no field type can show
    const form = await author2.go(link('view=form&id=900001'));
    const held = w.formIn(form)?.form.values;
    check('the form opens with the old values', held?.fields.city === 'Fès & Rabat' && !form.text.includes(SECRET), JSON.stringify(held) ?? form.url);
    const saved = await submit({ appId: 900001, typeId: 900001 }, author2, { title: 'Better home', 'fields.city': 'Oujda', ...w.rows('pics', [{ file: added.id }, { file: up(1), title: 'Sea' }]), ...w.rows('papers', [{ file: up(3) }]) }, link('view=form&id=900001'), { id: '900001' });
    const later = await sql(site, `SELECT CONCAT(state, ' ', path) FROM jc7_joomcck_files WHERE id=${added.id}`);
    const disk = (path) => existsSync(`${folderOf(site)}/media/com_joomcck/files/${path}`);
    check('new files join the old ones', later.startsWith('2 ') && disk(later.slice(2)) && (await stored(900001, 'pics')).map((row) => row.file).join() === `${added.id},${up(1)}`, `${added.raw} ${later}`);
    check('a removed one leaves only version 7', await sql(site, `SELECT COUNT(*) FROM jc7_joomcck_files WHERE id=${up(10)}`) === '0' && uploads6.same(site));
    check('it saves', saved.text.includes('Better home') && saved.text.includes('Oujda'), saved.text.match(/alert-message[^<]*<?[^<]*/)?.[0] ?? saved.url);
    check('and keeps the values without a field type', saved.text.includes('4 of 5') && await sql(site, `SELECT COUNT(*) FROM jc7_joomcck_values WHERE record_id=900001 AND field_id IN (${FIELD.stars},${FIELD.sql})`) === '2');

    // ---- Somebody offers something new
    const german = await person('german1');
    await submit({ appId: 900001, typeId: 900001 }, author2, { title: 'Fresh home', 'fields.city': 'Tetouan' });
    const fresh = await sql(site, "SELECT CONCAT(id, ' ', state) FROM jc7_joomcck_records WHERE title='Fresh home' AND app_id=900001");
    if (fresh.endsWith(' 0')) await call('records.state', { id: parseInt(fresh, 10), state: 1 });
    const [heard, quiet, kept] = [await german.go(link('view=messages')), await member.go(link('view=messages')), await member.go(link('view=messages&show=following'))];
    check('who followed hears of it in the words of the section', heard.text.replace(/<[^>]+>/g, '').includes('author2 offers Fresh home in Tetouan (now)'), `${fresh} ${await sql(site, 'SELECT GROUP_CONCAT(CONCAT_WS(" ", user_id, event, title)) FROM jc7_joomcck_messages WHERE app_id=900001')}`);
    check('but not who did not want to hear it', !quiet.text.includes('Fresh home') && kept.text.includes('Old Homes') && kept.text.includes('Better home'));

    // ---- Notes
    const codes = done.data.notes.map((note) => note.code);
    check('the notes name what needs a look', ['field_kept', 'hidden', 'level_gone', 'moderators', 'no_app', 'offline', 'rights_differ', 'right_closed', 'sort', 'template', 'type_not_in_app', 'unreadable', 'file_gone', 'value_lost', 'category_no_app', 'category_picture', 'category_sort', 'index', 'menu', 'menu_left', 'menu_whole_app', 'tags_add', 'form_template', 'form_code', 'title_mask', 'title_none', 'comments_outside', 'comment_file', 'comment_picture', 'follow_levels', 'follow_automatic', 'message_levels', 'message_text', 'mails_new'].every((code) => codes.includes(code)) && done.data.notes.every((note) => !note.text.startsWith('COM_') && !/%\d/.test(note.text)), codes.join(' ') + done.data.notes.find((note) => /^COM_|%\d/.test(note.text))?.text);
    const noteOf = (code) => done.data.notes.find((note) => note.code === code)?.text ?? '';
    check('a comment is counted once in them', /\(1\).*#900001$/.test(noteOf('comment_file')) && /\(1\).*#900001$/.test(noteOf('comment_picture')) && noteOf('comments_outside').includes('"disqus"'), ['comment_file', 'comment_picture', 'comments_outside'].map(noteOf).join(' | '));
    check('they say what is different about messages', noteOf('message_text').includes('[CAT], MY_OWN_TEXT') && noteOf('message_levels').startsWith('Old Homes') && noteOf('follow_automatic').includes('(2)') && noteOf('follow_levels').startsWith('Old Shop'), ['message_text', 'message_levels', 'follow_automatic', 'follow_levels'].map(noteOf).join(' | '));
    check('secrets of old fields are not shown', !JSON.stringify([done.data, (await call('types.get', { id: 900001 })).data, await call('fields.get', { id: FIELD.stars }), (await call('apps.export', { id: 900001 })).data]).includes(SECRET));
    check('control: the other fields are in the file', JSON.stringify((await call('apps.export', { id: 900001 })).data).includes('typed in'));
    check('fields wait for their type', done.data.waiting.length === 4 && done.data.waiting.every((item) => !item.ready) && (await call('upgrade.convert', { id: FIELD.stars })).status === 400);

    // ---- Menu and addresses
    check('menu items lead to the new pages', (await menuLink(items.list)).endsWith('view=records&app_id=900001') && (await menuLink(items.form)).endsWith('view=form&app_id=900001&type_id=900001') && (await menuLink(items.panel)).endsWith('view=manage') && (await menuLink(items.cat)).endsWith('app_id=900001') && (await menuLink(items.flats)).endsWith('view=category&id=900002') && (await menuLink(items.gone)).includes('section_id=999999'));
    check('also those about messages', (await menuLink(items.news)).endsWith('view=messages') && (await menuLink(items.wishes)).endsWith('view=messages&show=settings'));
    check('but not to something new with the number of an old one', (await menuLink(items.lost)).endsWith(`view=record&id=${lostRecord}`) && (await menuLink(items.lostApp)).endsWith(`section_id=${lostApp}`) && codes.filter((code) => code === 'menu_left').length === 3, `${lostRecord} ${lostApp} ${await menuLink(items.lost)} ${await menuLink(items.lostApp)} ${codes.filter((code) => code === 'menu_left')}`);
    const moved = async (path) => { const answer = await fetch(`${w.base}/${path}`, { redirect: 'manual' }); return `${answer.status} ${answer.headers.get('location') ?? ''}`; };
    const old = await Promise.all([link('view=records&section_id=900001:old-homes'), 'index.php/component/joomcck/items/900001-old-homes', 'index.php/component/joomcck/category-items/900001-old-homes/12-flats', 'index.php/component/joomcck/list/featured/900001-old-homes', 'index.php/component/joomcck/item/12-flats/900001-good-home', `index.php/uplist-${stamp}/item/900001-good-home`].map(moved));
    check('old addresses lead to the new ones', old.every((answer) => answer.startsWith('301 ') && !/section_id|version6/.test(answer)) && old.slice(-2).every((answer) => /900001-[a-z]+-home/.test(answer)), old.join(' | '));
    const oldCats = await Promise.all(['index.php/component/joomcck/category-items/900001-old-homes/flats/900002-attics', link('view=records&section_id=900001&cat_id=900002:attics'), 'index.php/component/joomcck/category-items/900001-old-homes/900003-shut'].map(moved));
    check('also those of categories', oldCats.slice(0, 2).every((answer) => /^301 .*(upflats|attics)/.test(answer)) && oldCats[2].startsWith('301 ') && !oldCats[2].includes('shut'), oldCats.join(' | '));
    const hidden = await Promise.all(['index.php/component/joomcck/item/900009-x', 'index.php/component/joomcck/item/999999-x', 'index.php/component/joomcck/items/999999-x', 'index.php/component/joomcck/items/900002-x'].map(moved));
    check('and tell nothing about private ones', hidden.every((answer) => !/secret|shop/i.test(answer) && !answer.startsWith('200')), hidden.join(' | '));
    const followed = await guest.go('index.php/component/joomcck/item/12-flats/900001-good-home');
    check('the new address opens the record', followed.status === 200 && followed.text.includes('Better home'), followed.url);
    const again = await joomla(site, ['joomcck:upgrade']);
    check('a second run changes nothing', again.code === 0 && await sql(site, 'SELECT COUNT(*) FROM jc7_joomcck_records WHERE app_id=900001') === String(MANY + 15), again.text);
  } finally {
    await email(1);
    // ---- And back
    const gone = await sql(site, "SELECT path FROM jc7_joomcck_files WHERE record_id=900001 AND path NOT LIKE 'v6/%' LIMIT 1");
    const undone = await call('upgrade.undo');
    check('it can be taken back', undone.data?.state === 'ready' && await counts() === before, `${undone.raw?.slice(0, 120)} ${before} / ${await counts()}`);
    check('files too, without a trace', await sql(site, "SELECT COUNT(*) FROM jc7_joomcck_files WHERE id BETWEEN 900001 AND 900013 OR record_id BETWEEN 900001 AND 900020 OR path LIKE 'v6/%'") === '0' && !existsSync(`${folderOf(site)}/media/com_joomcck/files/v6`) && (gone === '' || !existsSync(`${folderOf(site)}/media/com_joomcck/files/${gone}`)));
    check('those of version 6 are as they were', uploads6.same(site) && existsSync(`${folderOf(site)}/${LOOSE}`));
    check('nobody follows or hears of it any more, but who wants no mails still gets none', await sql(site, `SELECT CONCAT_WS(' ', (SELECT COUNT(*) FROM jc7_joomcck_follows WHERE app_id BETWEEN 899000 AND 900100), (SELECT COUNT(*) FROM jc7_joomcck_messages WHERE app_id BETWEEN 899000 AND 900100), (SELECT schedule FROM jc7_joomcck_message_choices WHERE user_id=${people.author}))`) === '0 0 never');
    await forgetChoices();
    uploads6.remove(site);
    forms6.remove(site);
    check('the forms are gone with them', await sql(site, "SELECT COUNT(*) FROM jc7_joomcck_arrangements WHERE kind='form' AND subject_id IN (900001,900002,899003)") === '0');
    check('menu items have their old links', (await menuLink(items.list)).includes('section_id=900001:old-homes') && (await menuLink(items.panel)).endsWith('view=cpanel'));
    await sql(site, `DELETE FROM jc7_menu WHERE id IN (${Object.values(items).join(',')}); DROP TABLE jc7_js_res_subscribe, jc7_js_res_subscribe_cat, jc7_js_res_subscribe_user, jc7_js_res_user_options, jc7_js_res_user_options_autofollow, jc7_js_res_notifications, jc7_js_res_sections, jc7_js_res_types, jc7_js_res_fields, jc7_js_res_fields_group, jc7_js_res_record, jc7_js_res_moderators, jc7_js_res_categories, jc7_js_res_record_category, jc7_js_res_files, jc7_js_res_tags, jc7_js_res_tags_history, jc7_js_res_vote, jc7_js_res_comments`);
  }
}

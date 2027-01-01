// The forms of a content type: how they are arranged, who gets which, and what is saved from them.
import { isDeepStrictEqual as same } from 'node:util';
import { sql } from '../lib/cli.mjs';

const input = (path) => ({ is: 'input', path });
const box = (title, ...blocks) => ({ is: 'box', key: title, props: { title }, blocks });
const page = (title, ...blocks) => ({ is: 'page', key: title, props: { title }, blocks });
const pathsIn = (blocks) => blocks.flatMap((block) => (block.path ? [block.path] : pathsIn(block.blocks ?? [])));

export default async function (w) {
  const { site, check, call, submit, formIn, stamp, has, guest, field } = w;
  const [admin, author, other, member] = await Promise.all(['admin', 'author1', 'author2', 'member1'].map((name) => w.person(name)));
  const ids = await w.homes('Forms');
  const { appId, typeId } = ids;
  const get = async (alias = 'main') => (await call('forms.get', { typeId, alias })).data;
  const save = (layout, alias = 'main', values = {}, more = {}) => call('forms.save', { typeId, alias, layout, values, ...more });
  const draw = (layout, alias = 'main', who = undefined) => w.draw('forms', { typeId, alias, appId, layout }, who);
  const formFor = async (who, more = '') => formIn(await who.go(ids.formUrl + more));
  const recordOf = async (title) => (await call('records.list', { appId, search: title })).data.items[0];
  const all = ['title', 'fields.city', 'fields.about', 'fields.price', 'fields.garden', 'fields.free_from', 'fields.kind', 'fields.contact', 'fields.website', 'fields.secret'];

  // ---- The standard form
  const first = await get();
  check('every type has a main form that nobody has to make', first?.isMain && !first.isChanged && pathsIn(first.layout.blocks).join() === ['title', 'categories', ...all.slice(1), 'tags', 'state', 'access', 'featured', 'publish_up', 'publish_down'].join(), JSON.stringify(first?.layout));
  const raw = JSON.stringify(first).match(/"(?:label|title|text|help|kind)":"[A-Z]+_[A-Z_]+"/g) ?? [];
  check('the builder gets words, not their names', raw.filter((text) => !text.includes('FORM_PUBLISHING')).length === 0 && first.words.COM_JOOMCCK_FORM_PUBLISHING === 'Publishing', raw.join());
  const secret = first.questions.find(({ path }) => path === 'fields.secret');
  check('it knows what is required, and what can be chosen', first.questions.find(({ path }) => path === 'fields.city').isRequired && !secret.isRequired && first.questions.find(({ path }) => path === 'fields.kind').choices.map(({ value }) => value).join() === 'flat,house,room');
  check('what is switched off is marked', first.questions.filter(({ isOn }) => !isOn).map(({ path }) => path).join() === 'categories,tags', first.questions.filter(({ isOn }) => !isOn).map(({ path }) => path).join());

  // ---- An own arrangement
  const steps = {
    blocks: [{ is: 'steps', key: 's', blocks: [
      page('Where', input('title'), { is: 'row', key: 'r', props: { widths: '2-1' }, blocks: [input('fields.city'), input('fields.price')] }, { is: 'text', key: 't', props: { title: 'Read this', html: '<p onclick="alert(1)">Prices <b>per month</b></p><script>alert(2)</script>' } }),
      page('More', input('fields.kind'), { is: 'fold', key: 'f', props: { title: 'Contact', open: '1' }, when: ['is', 'fields.garden', ['1']], blocks: [input('fields.contact'), input('fields.website')] }, input('fields.garden')),
    ] }],
    inputs: { 'fields.city': { label: 'Which town?', help: 'Only its name', required: '0' }, 'fields.price': { required: 'when', required_when: ['is', 'fields.kind', ['flat', 'room']], when: ['filled', 'fields.city', []] } },
    unused: ['fields.about'],
  };
  const drawn = await draw(steps);
  check('the preview shows it before it is saved', drawn.data?.form.inputs['fields.city'].label === 'Which town?' && drawn.data.form.blocks[0].key === 's' && !(await get()).isChanged, drawn.raw);
  const saved = await save(steps);
  check('an arrangement is saved', saved.status === 200 && (await get()).isChanged, saved.raw);
  const seen = await formFor(member);
  const [top] = seen.form.blocks;
  check('the website shows it', top.is === 'steps' && top.blocks.map(({ props }) => props.title).join() === 'Where,More' && top.blocks[0].blocks[1].props.widths === '2-1' && !JSON.stringify(seen.form.blocks).includes('"key"'), JSON.stringify(seen.form.blocks));
  check('with its own words, and without what was taken out', seen.form.inputs['fields.city'].label === 'Which town?' && seen.form.inputs['fields.city'].help === 'Only its name' && !seen.form.inputs['fields.city'].required && !('fields.about' in seen.form.inputs), JSON.stringify(seen.form.inputs['fields.city']));
  const builder = await w.visitor().loginAdmin('builder1');
  const text = (await draw(steps, 'main', builder)).data.form.blocks[0].blocks[0].blocks[2].props.html;
  check('HTML in it is cleaned, as Joomla does for the group of a person', text.includes('<b>per month</b>') && !/onclick|script/.test(text), text);
  check('a new field takes its place in the last step by itself', (await field(typeId, 'text', 'Late')).status === 200 && pathsIn([(await formFor(member)).form.blocks[0].blocks[1]]).includes('fields.late'));
  const boss = (await formFor(admin)).form.blocks[0].blocks[1];
  check('so do the questions about publishing', pathsIn([boss]).join().endsWith('state,access,featured,publish_up,publish_down'), pathsIn([boss]).join());
  check('people only get what they may fill in', !('fields.secret' in seen.form.inputs) && 'fields.secret' in (await formFor(admin)).form.inputs);

  // ---- The rules count on the server too
  const values = (title, more = {}) => ({ title: `${title} ${stamp}`, 'fields.city': 'Rabat', 'fields.kind': ['house'], ...more });
  const refused = await submit(ids, member, values('Flat', { 'fields.kind': ['flat'] }));
  check('required only when the rule says so', Object.keys(refused.errors ?? {}).join() === 'fields.price', refused.text);
  const made = await submit(ids, member, values('House', { 'fields.contact': 'a@example.com', 'fields.about': 'Not asked' }));
  check('control: otherwise it is saved', has(made.text, 'House'), made.text.slice(0, 200));
  const stored = async (title) => sql(site, `SELECT GROUP_CONCAT(CONCAT_WS('', v.value_string, v.value_text)) FROM jc7_joomcck_values v WHERE v.record_id = ${(await recordOf(title)).id}`);
  check('what the form does not ask, or hides, is not saved', !/a@example.com|Not asked/.test(await stored('House')), await stored('House'));
  await submit(ids, member, values('Garden', { 'fields.garden': '1', 'fields.contact': 'b@example.com' }));
  check('control: what it shows is', (await stored('Garden')).includes('b@example.com'), await stored('Garden'));

  const old = await recordOf('House');
  await save({ ...steps, unused: [] });
  await submit(ids, admin, { 'fields.about': 'Written before' }, `${ids.formUrl}&id=${old.id}`, { id: String(old.id) });
  await save(steps);
  const changed = await submit(ids, admin, { title: `House two ${stamp}`, 'fields.about': 'Changed' }, `${ids.formUrl}&id=${old.id}`, { id: String(old.id) });
  check('what a record has stays when the form does not ask for it', has(changed.text, 'House two') && changed.text.includes('Written before') && !changed.text.includes('Changed'), changed.text.slice(0, 200));
  check('in a record that exists, every step is open', (await formFor(admin, `&id=${old.id}`)).form.blocks[0].props.free === true);

  // ---- A field gets another name, or is switched off
  const [cityId] = ids.fieldIds;
  const rename = (name, state = '1') => call('fields.save', { id: cityId, values: { name, state } });
  check('a field gets another name', (await rename('town')).status === 200);
  const { layout } = await get();
  check('every form follows', layout.inputs['fields.town']?.label === 'Which town?' && !('fields.city' in layout.inputs) && layout.inputs['fields.price'].when[1] === 'fields.town' && pathsIn(layout.blocks)[1] === 'fields.town', JSON.stringify(layout));
  await rename('city', '0');
  check('a field that is switched off is not asked', !('fields.city' in (await formFor(member)).form.inputs));
  await rename('city');
  check('and comes back to its place', pathsIn((await formFor(member)).form.blocks)[1] === 'fields.city');

  // ---- Forms that can not be
  const bad = async (blocks, inputs = {}) => {
    const answer = await save({ blocks, inputs, unused: [] });
    return `${answer.status} ${Object.keys(answer.errors ?? {}).join()}`;
  };
  const deep = (levels) => (levels ? { is: 'box', key: `d${levels}`, blocks: [deep(levels - 1)] } : input('title'));
  const wrong = {
    'a part nobody knows': [[{ is: 'magic', key: 'm' }], {}, '422 m.is'],
    'a tab without tabs': [[page('Alone')], {}, '422 Alone.is'],
    'steps in a box': [[box('A', { is: 'steps', key: 's', blocks: [] })], {}, '422 s.is'],
    'steps twice': [[{ is: 'steps', key: 's1', blocks: [] }, { is: 'steps', key: 's2', blocks: [] }], {}, '422 s2.is'],
    'a tab without a name': [[{ is: 'tabs', key: 't', blocks: [page('')] }], {}, '422 .title'],
    'too many inside each other': [[deep(12)], {}, '422 '],
    'too many': [Array.from({ length: 501 }, (_, i) => ({ is: 'line', key: `l${i}` })), {}, '422 '],
    'a rule about nothing': [[input('title')], { 'fields.price': { when: ['is', 'fields.nope', ['1']] } }, '422 fields.price.when'],
    'a rule about itself': [[input('title')], { 'fields.price': { when: ['filled', 'fields.price', []] } }, '422 fields.price.when'],
    'a rule without an answer': [[input('title')], { 'fields.price': { required: 'when', required_when: ['is', 'fields.city', []] } }, '422 fields.price.required_when'],
    'a rule about secrets of the server': [[{ is: 'box', key: 'b', when: ['is', '__construct', ['1']] }], {}, '422 b.when'],
  };
  const answers = await Promise.all(Object.values(wrong).map(([blocks, inputs]) => bad(blocks, inputs)));
  check('every mistake is refused at its part', Object.values(wrong).every(([, , wanted], i) => answers[i] === wanted), Object.keys(wrong).map((name, i) => `${name}: ${answers[i]}`).filter((_, i) => answers[i] !== Object.values(wrong)[i][2]).join('; '));
  check('and nothing of it is saved', same((await get()).layout, JSON.parse(JSON.stringify(layout).replaceAll('fields.town', 'fields.city'))));
  const twice = await draw({ blocks: [input('title'), input('title'), input('fields.city'), input('fields.gone')], inputs: { title: { when: ['filled', 'fields.city', []], required: '0' } }, unused: ['title'] });
  check('nothing is asked twice, and the title always', pathsIn(twice.data.form.blocks).filter((path) => path === 'title').length === 1 && twice.data.form.inputs.title.required === true && !twice.data.form.inputs.title.when, twice.raw);
  const evil = await draw({ blocks: [{ is: 'picture', key: 'p', props: { picture: { imagefile: 'javascript:alert(1)', alt_text: 'x' } } }], inputs: {}, unused: [] });
  check('a picture has a real address', !evil.raw.includes('javascript:'), evil.raw);

  // ---- Two people at the same time
  const { version } = await get();
  await save(steps, 'main', {}, { version });
  const late = await save({ ...steps, unused: ['fields.about', 'fields.price'] }, 'main', {}, { version });
  const again = await save({ ...steps, unused: ['fields.about', 'fields.price'] }, 'main', {}, { version: (await get()).version });
  check('a change of somebody else is not lost', late.status === 409 && again.status === 200, `${late.raw} ${again.raw}`);
  await save(steps);

  // ---- Icons
  const pictured = (icon) => ({ blocks: [{ is: 'tabs', key: 't', blocks: [{ ...page('Where', input('title')), props: { title: 'Where', icon } }, page('More', input('fields.city'))] }, { ...box('Box', input('fields.price')), props: { title: 'Box', icon: 'tag' } }], inputs: {}, unused: [] });
  check('no icon that is not there', (await save(pictured('"><script>'))).status === 422);
  check('a tab and a box get an icon', (await save(pictured('house'))).status === 200);
  const iconed = await author.go(ids.formUrl);
  const shownIcons = JSON.stringify(formIn(iconed).form.blocks).match(/"icon":"[^"]*"/g) ?? [];
  check('the form has them, with the style they need', shownIcons.join() === '"icon":"house","icon":"tag"' && iconed.text.includes('joomla-fontawesome'), shownIcons.join());
  await save(steps);

  // ---- Who gets which form
  const add = (title, from = '') => call('forms.add', { typeId, title, from });
  const quick = (await add('Quick form')).data?.alias;
  check('a new form is only for links until somebody decides', quick === 'quick-form' && (await formFor(author)).form.blocks[0].is === 'steps' && (await get(quick)).settings.values.params.by_link === '1');
  await field(typeId, 'text', 'Newest');
  check('new fields do not come into it', pathsIn((await get(quick)).layout.blocks).join() === 'title');
  const forAuthors = { title: 'Quick form', alias: quick, state: '1', params: { by_link: '0', uses: 'new', groups: ['3'], apps: [] } };
  const small = { blocks: [box('Short', input('title'), input('fields.price'))], inputs: {}, unused: [] };
  const given = await save(small, quick, forAuthors);
  const paths = async (who, more) => pathsIn((await formFor(who, more)).form.blocks).filter((path) => !['version', 'categories'].includes(path)).join();
  check('it is for the people of a group', given.status === 200 && await paths(author) === 'title,fields.price' && (await formFor(member)).form.blocks[0].is === 'steps', given.raw);
  const own = await submit(ids, author, { title: `Quick ${stamp}`, 'fields.price': '5', 'fields.city': 'Slipped in' });
  check('and only what it asks is saved', has(own.text, 'Quick') && !own.text.includes('Slipped in'), own.text.slice(0, 200));
  const mine = await recordOf('Quick');
  await call('types.save', { id: typeId, values: { params: { edit_own: '1' } } });
  check('for records that exist they get the main one', (await formFor(author, `&id=${mine.id}`)).form.blocks[0].is === 'steps');
  check('nobody gets it by asking', (await member.go(`${ids.formUrl}&form=${quick}`)).status === 403 && (await member.go(`${ids.formUrl}&form=nope`)).status === 404);
  const posted = await submit(ids, member, values('Asked'), ids.formUrl, { form: quick });
  check('also when it is sent', posted.status === 403 && !await recordOf('Asked'), posted.status);
  await save(small, quick, { ...forAuthors, params: { ...forAuthors.params, apps: ['999999'] } }).then((answer) => check('it is only for Apps with this type', answer.status === 422, answer.raw));

  const linked = (await add('By link', 'main')).data.alias;
  await save({ blocks: [box('L', input('title'), input('fields.kind'))], inputs: {}, unused: [] }, linked, { title: 'By link', state: '1', params: { by_link: '1', uses: 'new' } });
  check('a form by link opens with its link', await paths(member, `&form=${linked}`) === 'title,fields.kind');
  const sent = await submit(ids, member, { title: `Linked ${stamp}`, 'fields.kind': ['room'], 'fields.city': 'Slipped in' }, `${ids.formUrl}&form=${linked}`);
  check('and is saved as that form', has(sent.text, 'Linked') && !sent.text.includes('Slipped in'), sent.text.slice(0, 200));
  const bossSent = await submit(ids, admin, { title: `Boss ${stamp}` }, `${ids.formUrl}&form=${linked}`);
  check('a form without the questions about publishing publishes for those who may', has(bossSent.text, 'Boss') && (await recordOf('Boss')).state === 1, bossSent.text.slice(0, 200));
  await call('types.save', { id: typeId, values: { params: { autopublish: '0' } } });
  await submit(ids, member, { title: `Waits ${stamp}` }, `${ids.formUrl}&form=${linked}`);
  check('and waits for them with all others', (await recordOf('Waits')).state === 0);
  await save({ blocks: [box('L', input('title'))], inputs: {}, unused: [] }, linked, { state: '0' });
  check('an unpublished form is closed', (await member.go(`${ids.formUrl}&form=${linked}`)).status === 403);

  const list = async () => (await call('types.get', { id: typeId })).data.forms.map(({ alias }) => alias).join();
  const numbers = (await call('types.get', { id: typeId })).data.forms.filter(({ isMain }) => !isMain).map(({ id }) => id);
  const before = await list();
  await call('forms.order', { typeId, ids: numbers.reverse() });
  check('forms change their order', before === `main,${quick},${linked}` && await list() === `main,${linked},${quick}`, `${before} ${await list()}`);

  // ---- Into a file and back
  const copyOf = async (change) => {
    const file = JSON.parse(JSON.stringify((await call('apps.export', { id: appId })).data));
    file.app.title = `Copy ${stamp}`;
    change?.(file.types[0]);
    return { file, answer: await call('apps.import', { blueprint: file }) };
  };
  const { file, answer: copy } = await copyOf();
  check('the forms are in the file of an App, with names instead of numbers', file.types[0].forms.map(({ alias }) => alias).join() === `main,${linked},${quick}` && file.types[0].forms[2].params.groups.join() === 'Author' && !JSON.stringify(file.types[0].forms).includes('"key"'), JSON.stringify(file.types[0].forms ?? '').slice(0, 250));
  const [copyType] = copy.data.types;
  const copied = async (alias) => (await call('forms.get', { typeId: copyType, alias })).data;
  check('and come back with it', same((await copied('main')).layout, (await get()).layout) && (await copied(quick)).settings.values.params.groups.join() === '3', JSON.stringify([(await copied('main')).layout.unused, (await copied('main')).layout.inputs, (await get()).layout.inputs, (await copied(quick)).settings.values]));
  const strange = await copyOf((type) => { type.forms[2].params.groups = ['Pilots']; });
  const strangeForm = (await call('forms.get', { typeId: strange.answer.data.types[0], alias: quick })).data;
  check('a form for a group this site does not have stays closed, with a note', strangeForm.settings.values.state === '0' && strange.answer.data.notes.some((note) => note.includes('Pilots')), JSON.stringify(strange.answer.data.notes));
  const broken = await copyOf((type) => { type.forms[0].layout.blocks = [{ is: 'magic' }]; });
  check('a file with a form that can not be makes nothing', broken.answer.status === 422 && broken.answer.raw.includes('magic'), broken.answer.raw);

  // ---- Deleting
  await call('forms.delete', { typeId, alias: quick });
  check('without its own form a group gets the main one', (await formFor(author)).form.blocks[0].is === 'steps' && await list() === `main,${linked}`);
  await call('forms.delete', { typeId, alias: 'main' });
  check('the main form goes back to the standard', !(await get()).isChanged && (await formFor(member)).form.blocks[0].is === 'box' && Number(await sql(site, `SELECT COUNT(*) FROM jc7_joomcck_arrangements WHERE kind = 'form' AND subject_id = ${typeId}`)) === 1);

  // ---- The page of the preview
  const preview = await guest.go(`index.php?option=com_joomcck&view=preview&tmpl=component&app_id=${appId}`);
  check('the preview page is empty for everybody', preview.status === 200 && preview.text.includes('data-jcck-preview') && !preview.text.includes(stamp) && /name="robots" content="noindex/.test(preview.text), preview.text.slice(0, 200));
  w.clean('the preview page', preview);
  check('other people never get to the builder', (await other.api('forms.get', { typeId, alias: 'main' })).status === 403);
}

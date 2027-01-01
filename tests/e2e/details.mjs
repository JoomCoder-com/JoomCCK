// The questions about a record itself: when and for whom it shows, whose it is, its address and what search engines read.
import { sql } from '../lib/cli.mjs';

const input = (path) => ({ is: 'input', path });
const WISHES = ['featured_down', 'created_by', 'alias', 'metadesc', 'keywords', 'robots'];
const DATES = ['publish_up', 'publish_down'];
const later = (days, hours = 0) => new Date(Date.now() + (days * 24 + hours) * 3.6e6).toISOString();
/** As a browser sends it. */
const typed = (iso) => iso.slice(0, 16);
const stored = (iso) => `${iso.slice(0, 10)} ${iso.slice(11, 16)}:00`;

export default async function (w) {
  const { site, check, clean, call, submit, guest, formIn, stamp, has, boss } = w;
  const [admin, author, member] = await Promise.all(['admin', 'author1', 'member1'].map((name) => w.person(name)));
  const ids = await w.homes('Details');
  const { appId, typeId, formUrl, listUrl } = ids;
  const row = async (id, columns) => (await sql(site, `select concat_ws('|', ${columns.split(',').map((one) => `ifnull(${one},'-')`).join()}) from jc7_joomcck_records where id=${id}`)).split('|');
  const idOf = async (title) => (await call('records.list', { appId, search: `${title} ${stamp}` })).data.items[0]?.id;
  const pageOf = (id) => `index.php?option=com_joomcck&view=record&id=${id}`;
  const asked = async (who, url = formUrl) => Object.keys(formIn(await who.go(url))?.form.inputs ?? {});
  const type = (params) => call('types.save', { id: typeId, values: { title: `Detail ${stamp}`, state: '1', params } });
  const add = async (who, title, more = {}) => {
    const answer = await submit(ids, who, { title: `${title} ${stamp}`, 'fields.city': 'Rabat', ...more });
    return { answer, id: answer.errors ? 0 : await idOf(title) };
  };
  const edit = (who, id, more, extra = {}) => submit(ids, who, more, `${formUrl}&id=${id}`, { id: String(id), ...extra });

  // ---- Who is asked
  const plain = await asked(admin);
  check('who publishes is asked for the dates by itself', DATES.every((path) => plain.includes(path)), plain.join());
  check('the others only come where somebody puts them', !WISHES.some((path) => plain.includes(path)) && !plain.includes('language'), plain.join());
  const builder = (await call('forms.get', { typeId, alias: 'main' })).data;
  check('the builder offers them', WISHES.every((path) => builder.questions.some((one) => one.path === path && one.isOn)), builder.questions.map(({ path }) => path).join());
  const layout = { blocks: [...builder.layout.blocks, { is: 'box', props: { title: 'More' }, blocks: WISHES.map(input) }], inputs: {}, unused: [] };
  const saved = await call('forms.save', { typeId, alias: 'main', layout, values: {} });
  check('and puts them in a form', saved.status === 200 && WISHES.every((path) => JSON.stringify(layout.blocks).includes(path)), saved.raw);
  const all = await asked(admin);
  check('then who publishes gets all of them', [...DATES, ...WISHES].every((path) => all.includes(path)), all.join());
  const none = await asked(author);
  check('and others none', ![...DATES, ...WISHES, 'state'].some((path) => none.includes(path)), none.join());

  // ---- Dates
  const [soon, end] = [later(2), later(5)];
  const planned = await add(admin, 'Planned', { publish_up: typed(soon), publish_down: typed(end) });
  check('a record gets a start and an end', (await row(planned.id, 'publish_up,publish_down')).join() === [stored(soon), stored(end)].join(), planned.answer.text.slice(0, 200));
  check('nobody else sees it before', (await guest.go(pageOf(planned.id))).status === 404 && !has((await guest.go(listUrl)).text, 'Planned') && !has((await author.go(listUrl)).text, 'Planned'));
  const seen = await admin.go(pageOf(planned.id));
  clean('a planned record', seen);
  check('who publishes reads when it starts', seen.text.includes('Shows from '), seen.text.match(/<p class="jcck-badge[\s\S]*?<\/p>/)?.[0]);
  const form = formIn(await admin.go(`${formUrl}&id=${planned.id}`)).form;
  check('its form has the dates as they were typed', form.values.publish_up === typed(soon) && form.values.publish_down === typed(end), JSON.stringify(form.values));
  const begun = await edit(admin, planned.id, { publish_up: typed(later(-1)) });
  check('once it has started everybody does', !begun.errors && (await guest.go(pageOf(planned.id))).status === 200 && has((await guest.go(listUrl)).text, 'Planned'), begun.text.slice(0, 200));
  await edit(admin, planned.id, { publish_up: '', publish_down: typed(later(-0.5)) });
  check('a date can be taken away again', (await row(planned.id, 'publish_up'))[0] === '-');
  const over = await admin.go(pageOf(planned.id));
  check('after the end it is gone, and who publishes reads why', (await guest.go(pageOf(planned.id))).status === 404 && over.text.includes('Ended on '), over.text.match(/<p class="jcck-badge[\s\S]*?<\/p>/)?.[0]);

  const backwards = await add(admin, 'Backwards', { publish_up: typed(end), publish_down: typed(soon) });
  check('the end comes after the start', Object.keys(backwards.answer.errors ?? {}).join() === 'publish_down', backwards.answer.text);
  const alsoBackwards = await edit(admin, planned.id, { publish_up: typed(end) });
  check('also when only one of them changes', Object.keys(alsoBackwards.errors ?? {}).join() === 'publish_down', alsoBackwards.text);
  const nonsense = await add(admin, 'Nonsense', { publish_up: '2027-02-30T10:00', featured_down: 'tomorrow' });
  check('a date has to exist', Object.keys(nonsense.answer.errors ?? {}).sort().join() === 'featured_down,publish_up', nonsense.answer.text);

  // ---- Featured for some time
  await add(admin, 'Ordinary');
  const star = await add(admin, 'Star', { featured: '1', featured_down: typed(later(3)) });
  const order = async () => [...(await guest.go(listUrl)).text.matchAll(new RegExp(`(Ordinary|Star|Comet) ${stamp}`, 'g'))].map(([, name]) => name).filter((name, i, names) => names.indexOf(name) === i).join();
  await sql(site, `update jc7_joomcck_records set created='2020-01-01 00:00:00' where id=${star.id}`);
  check('featured until: it comes first', await order() === 'Star,Ordinary', await order());
  await sql(site, `update jc7_joomcck_records set featured_down='2026-01-01 00:00:00' where id=${star.id}`);
  const page = await guest.go(pageOf(star.id));
  check('when that is over it is a record like all others', page.status === 200 && await order() === 'Ordinary,Star' && !(await guest.go(listUrl)).text.includes('jcck-card-featured'), await order());
  // The date stays until the scheduled task told its author.
  check('and is stored like that', (await row(star.id, 'featured,featured_down')).join() === '0,2026-01-01 00:00:00', (await row(star.id, 'featured,featured_down')).join());
  const comet = await add(admin, 'Comet', { featured: '1' });
  check('control: without an end it stays', await order() === 'Comet,Ordinary,Star' && (await row(comet.id, 'featured,featured_down')).join() === '1,-', await order());

  // ---- Whose it is
  const people = async (who, like) => {
    const answer = await who.go(`index.php?option=com_joomcck&task=people.suggest&format=json&app_id=${appId}&like=${encodeURIComponent(like)}`);
    return { status: answer.status, list: answer.status === 200 ? JSON.parse(answer.text) : [], text: answer.text };
  };
  const found = await people(admin, 'author');
  const writer = found.list.find(({ text }) => text.includes('author1'));
  check('people are found by their name', found.status === 200 && writer && found.list.every(({ text }) => /author/i.test(text)), found.text);
  check('only names, no e-mail addresses', !found.text.includes('@'), found.text);
  check('a sign of the database is only a letter here', (await people(admin, '%')).list.length === 0 && (await people(admin, '_')).list.length === 0);
  const closed = await Promise.all([author, member, guest].map((who) => people(who, 'a')));
  check('nobody else can look for people', closed.every(({ status, list }) => status === 403 && !list.length), closed.map(({ status }) => status).join());
  const given = await add(admin, 'Given', { created_by: writer.value });
  check('a record can belong to somebody else', (await row(given.id, 'created_by'))[0] === writer.value && (await author.go(`${formUrl}&id=${given.id}`)).status === 200, given.answer.text.slice(0, 200));
  const shown = formIn(await admin.go(`${formUrl}&id=${given.id}`)).form;
  check('its form knows the name', shown.values.created_by === writer.value && shown.inputs.created_by.options.map(({ text }) => text).join() === writer.text, JSON.stringify(shown.inputs.created_by));
  const nobody = await edit(admin, given.id, { created_by: '99999999' });
  const words = await edit(admin, given.id, { created_by: '1 or 1' });
  check('it has to be somebody', Object.keys(nobody.errors ?? {}).join() === 'created_by' && Object.keys(words.errors ?? {}).join() === 'created_by', nobody.text);
  await sql(site, `update jc7_joomcck_records set created_by=99999999 where id=${given.id}`);
  const gone = await edit(admin, given.id, { 'fields.city': 'Fes' });
  check('an author who is gone stops nobody', !gone.errors && (await row(given.id, 'created_by'))[0] === '99999999', gone.text.slice(0, 200));
  await edit(admin, given.id, { created_by: '' });
  check('a record can also be without one', (await row(given.id, 'created_by'))[0] === '0');

  // Who may publish and not change what others wrote gets everything but this.
  const asset = `com_joomcck.app.${appId}`;
  const rules = await sql(site, `select rules from jc7_assets where name='${asset}'`);
  await sql(site, `update jc7_assets set rules='{"core.edit.state":{"2":1},"core.edit":{"2":0}}' where name='${asset}'`);
  const publisher = await asked(member);
  check('who can not change the records of others can not give one away', publisher.includes('publish_up') && publisher.includes('robots') && !publisher.includes('created_by') && (await people(member, 'a')).status === 403, publisher.join());
  const kept = await add(member, 'Kept', { created_by: writer.value });
  check('also when it is sent', (await row(kept.id, 'created_by'))[0] !== writer.value && (await row(kept.id, 'created_by'))[0] !== '0', (await row(kept.id, 'created_by'))[0]);
  await sql(site, `update jc7_assets set rules='${rules}' where name='${asset}'`);

  // ---- The address and the texts for search engines
  const named = await add(admin, 'Named', { alias: 'My own Address!', metadesc: 'What it "says" <b>', keywords: 'one, two', robots: 'noindex, follow' });
  check('a record has an address of its own', (await row(named.id, 'alias'))[0] === 'my-own-address', named.answer.text.slice(0, 200));
  const head = (await guest.go(pageOf(named.id))).text.match(/<head>[\s\S]*?<\/head>/)?.[0] ?? '';
  check('search engines read what it says', head.includes('content="noindex, follow"') && head.includes('name="keywords" content="one, two"') && /name="description" content="What it &quot;says&quot;/.test(head), head.match(/<meta name[^>]*>/g)?.join());
  const other = (await guest.go(pageOf(comet.id))).text.match(/<head>[\s\S]*?<\/head>/)?.[0] ?? '';
  check('control: not for another record', !/noindex|one, two/.test(other), other.match(/<meta name[^>]*>/g)?.join());
  await edit(admin, named.id, { title: `Renamed ${stamp}`, robots: '' });
  check('it stays when the title changes', (await row(named.id, 'alias'))[0] === 'my-own-address');
  check('one of the texts can go, and the others stay', (await row(named.id, 'params')).join() === '{"keywords": "one, two"}' || (await row(named.id, 'params')).join() === '{"keywords":"one, two"}', (await row(named.id, 'params')).join());
  await edit(admin, named.id, { alias: '' });
  check('empty again, it comes from the title', (await row(named.id, 'alias'))[0] === `renamed-${stamp}`.toLowerCase(), (await row(named.id, 'alias'))[0]);
  await edit(admin, named.id, { title: `Third ${stamp}` });
  check('and follows it', (await row(named.id, 'alias'))[0] === `third-${stamp}`.toLowerCase(), (await row(named.id, 'alias'))[0]);
  const wrong = await edit(admin, named.id, { robots: 'all', metadesc: 'x'.repeat(321) });
  check('only what fits is taken', Object.keys(wrong.errors ?? {}).sort().join() === 'metadesc,robots', wrong.text);

  // ---- Others, when the content type lets them
  const mine = await add(author, 'Mine', { publish_up: typed(soon), alias: 'sneaky', robots: 'noindex, nofollow', state: '2', featured_down: typed(soon) });
  check('what is not asked is not saved', (await row(mine.id, 'publish_up,featured_down,state,alias')).join() === `-,-,1,mine-${stamp}`.toLowerCase(), (await row(mine.id, 'publish_up,featured_down,state,alias')).join());
  const open = await type({ dates_access: '3', address_access: '2' });
  check('a content type can let more people answer', open.status === 200, open.raw);
  const [writers, members] = await Promise.all([asked(author), asked(member)]);
  const address = ['alias', 'metadesc', 'keywords', 'robots'];
  check('each level gets what it is for', [...DATES, ...address].every((path) => writers.includes(path)) && address.every((path) => members.includes(path)) && !DATES.some((path) => members.includes(path)), `${writers.join()} / ${members.join()}`);
  check('and never more than that', !['state', 'access', 'featured', 'featured_down', 'created_by'].some((path) => writers.includes(path) || members.includes(path)));
  await edit(author, mine.id, { publish_up: typed(soon), alias: 'of-the-author' });
  check('then it is saved', (await row(mine.id, 'publish_up,alias')).join() === `${stored(soon)},of-the-author`, (await row(mine.id, 'publish_up,alias')).join());
  check('authors still see what they planned', has((await author.go(listUrl)).text, 'Mine') && !has((await guest.go(listUrl)).text, 'Mine'));
  const limit = await boss.api('types.save', { id: typeId, values: { params: { dates_access: '77' } } }, { lane: 'administrator/' });
  check('only view levels there are', limit.status === 422, limit.raw);

  // ---- Everybody in their own time zone
  const before = await sql(site, "select params from jc7_users where username='manager1'");
  await sql(site, "update jc7_users set params='{\"timezone\":\"Asia/Tokyo\"}' where username='manager1'");
  try {
    const far = await w.visitor().login('manager1');
    const tokyo = await add(far, 'Tokyo', { publish_up: '2027-06-01T09:00' });
    check('a time is meant where the person lives', (await row(tokyo.id, 'publish_up'))[0] === '2027-06-01 00:00:00', `${await row(tokyo.id, 'publish_up')} ${tokyo.answer.text.slice(0, 200)}`);
    const back = [far, admin].map(async (who) => formIn(await who.go(`${formUrl}&id=${tokyo.id}`)).form.values.publish_up);
    check('and comes back like that', (await Promise.all(back)).join() === '2027-06-01T09:00,2027-06-01T00:00', (await Promise.all(back)).join());
  } finally {
    await sql(site, `update jc7_users set params='${before}' where username='manager1'`);
  }
}

// The titles of records: how long they can be, and every title only once.
import { sql } from '../lib/cli.mjs';

export default async function (w) {
  const { site, check, call, submit, formIn, stamp } = w;
  const people = await Promise.all(['admin', 'author1', 'author2', 'member1'].map((name) => w.person(name)));
  const [admin, author, other] = people;
  const ids = await w.homes('Titles');
  const { appId, typeId, formUrl } = ids;
  const type = (params) => call('types.save', { id: typeId, values: { title: `Title ${stamp}`, state: '1', params } });
  const arrange = async (inputs) => {
    const { layout } = (await call('forms.get', { typeId, alias: 'main' })).data;
    const answer = await call('forms.save', { typeId, alias: 'main', layout: { ...layout, inputs }, values: {} });
    if (answer.status !== 200) throw new Error(answer.raw);
  };
  const count = async (title) => Number(await sql(site, `select count(*) from jc7_joomcck_records where type_id=${typeId} and title='${title}'`));
  const idOf = async (title) => Number(await sql(site, `select ifnull(max(id),0) from jc7_joomcck_records where type_id=${typeId} and title='${title}'`));
  const add = (who, title, more = {}) => submit(ids, who, { title, 'fields.city': 'Rabat', ...more });
  const edit = (who, id, values, extra = {}) => submit(ids, who, values, `${formUrl}&id=${id}`, { id: String(id), ...extra });
  const wrong = (answer) => Object.keys(answer.errors ?? {}).join();

  // ---- How long
  const long = 'Long house by the sea';
  await add(author, long);
  const most = async () => formIn(await author.go(formUrl)).form.inputs.title.props?.max ?? formIn(await author.go(formUrl)).form.inputs.title;
  check('by itself a title can have 255 characters', JSON.stringify(await most()).includes('255'), JSON.stringify(await most()));
  check('no number above that, and none below 0', (await type({ title_max: '256' })).status === 422 && (await type({ title_max: '-1' })).status === 422);
  const saved = await type({ title_max: '12' });
  check('a content type can say less', saved.status === 200 && JSON.stringify(await most()).includes('12'), saved.raw);
  const over = await add(author, 'Twelve signs!');
  check('a longer one is refused, with the number', wrong(over) === 'title' && over.text.includes('12'), over.text);
  check('letters count, not bytes', !(await add(author, 'Hôtel été çà')).errors && await count('Hôtel été çà') === 1);
  const old = await idOf(long);
  const pencil = await author.go(`index.php?option=com_joomcck&task=record.question&format=json&id=${old}&path=fields.city`);
  const { page } = JSON.parse(pencil.text).data;
  const body = new URLSearchParams({ ...page.send.with, data: JSON.stringify({ version: page.form.values.version, fields: { city: 'Fes' } }) });
  const changed = await author.go(new URL(page.send.url, w.base).href, { method: 'POST', headers: { 'X-CSRF-Token': page.send.token }, body });
  check('a record from before can still get another answer', changed.status === 200 && await count(long) === 1, changed.text.slice(0, 200));
  await arrange({ title: { lock: 'hidden', fill: [{ value: '{fields.city} by the sea' }] } });
  const filled = await add(author, 'Typed anyway', { 'fields.city': 'Casablanca' });
  check('a title made of answers is cut', !filled.errors && await count('Casablanca b') === 1, filled.text.slice(0, 300));
  await arrange({});
  await type({ title_max: '0' });

  // ---- Every title only once
  await add(author, 'Blue house');
  check('control: without the rule two can be the same', !(await add(other, 'Blue house')).errors && await count('Blue house') === 2);
  await type({ title_unique: '1' });
  const twins = await idOf('Blue house');
  const kept = await edit(other, twins, { 'fields.city': 'Fes' });
  check('records from before keep theirs', !kept.errors && await count('Blue house') === 2, kept.text.slice(0, 200));
  for (const title of ['Blue house', 'BLUE HOUSE', ' Blue house ']) check(`a title that is there is refused: "${title}"`, wrong(await add(author, title)) === 'title' && await count('Blue house') === 2);
  const taken = await add(author, 'Blue house');
  check('people read why', taken.text.includes('There is a record with this title already.'), taken.text);
  check('with all other mistakes at once', wrong(await add(author, 'Blue house', { 'fields.city': '' })).split(',').sort().join() === 'fields.city,title');
  check('another title is fine', !(await add(author, 'Red house')).errors && await count('Red house') === 1);
  const red = await idOf('Red house');
  check('changing a title to one that is there', wrong(await edit(author, red, { title: 'Blue house' })) === 'title' && await count('Red house') === 1);
  const upper = await edit(author, red, { title: 'RED house' });
  check('its own title in other letters', !upper.errors && (await sql(site, `select title from jc7_joomcck_records where id=${red}`)) === 'RED house', upper.text.slice(0, 200));

  const second = await w.makeApp(`Second ${stamp}`);
  const appOf = (await call('apps.get', { id: second.data.id })).data;
  await call('apps.save', { id: second.data.id, values: { title: `Second ${stamp}`, state: '1', access: '1' }, types: [...(appOf.types ?? second.data.types), typeId] });
  const own = second.data.types[0];
  const free = await submit({ appId: second.data.id, typeId: own }, admin, { title: 'RED house' });
  check('another content type has titles of its own', !free.errors, free.text.slice(0, 200));

  const copy = (id, values = {}) => edit(author, id, values, { then: 'copy' });
  await copy(red);
  await copy(red);
  check('copies get the next number that is free', await count('RED house (2)') === 1 && await count('RED house (3)') === 1, await sql(site, `select group_concat(title) from jc7_joomcck_records where type_id=${typeId}`));
  check('a copy with a title that is there is refused too', wrong(await copy(red, { title: 'Blue house' })) === 'title');

  await sql(site, `update jc7_joomcck_records set state=-2 where id=${red}`);
  check('what is in the trash does not count', !(await add(author, 'Red house')).errors);

  await arrange({ title: { lock: 'hidden', fill: [{ value: 'House in {fields.city}' }] } });
  await add(author, '', { 'fields.city': 'Agadir' });
  const again = await add(other, '', { 'fields.city': 'Agadir' });
  check('a title made of answers is checked as well', wrong(again) === 'title' && again.text.includes('already') && await count('House in Agadir') === 1, again.text);
  await arrange({});

  // ---- At the same moment
  const many = await Promise.all([...people, ...people].map((who) => add(who, 'Harbour')));
  check('eight at once: one of them gets it', await count('Harbour') === 1 && many.filter((answer) => wrong(answer) === 'title').length === 7, many.map((answer) => answer.errors ? wrong(answer) + answer.text.slice(0, 60) : 'saved').join(' / '));
  await type({ title_unique: '0' });
  const both = await Promise.all(people.map((who) => add(who, 'Harbour')));
  check('control: without the rule all of them', await count('Harbour') === 5, both.map(({ status }) => status).join());
}

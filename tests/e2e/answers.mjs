// Answers that depend on others: filled in by themselves, locked, and with fewer choices.
import { sql } from '../lib/cli.mjs';

const input = (path) => ({ is: 'input', path });

export default async function (w) {
  const { site, check, call, submit, formIn, stamp, field } = w;
  const [admin, member] = await Promise.all(['admin', 'member1'].map((name) => w.person(name)));
  const ids = await w.homes('Answers');
  const { appId, typeId } = ids;
  await field(typeId, 'select', 'Heating', {}, { options: 'gas | Gas\noil | Oil\nsun | Sun' });
  const paths = ['title', 'fields.city', 'fields.about', 'fields.price', 'fields.garden', 'fields.free_from', 'fields.kind', 'fields.contact', 'fields.heating'];
  const save = (inputs, blocks = [{ is: 'box', key: 'b', blocks: paths.map(input) }]) => call('forms.save', { typeId, alias: 'main', layout: { blocks, inputs, unused: ['fields.website'] } });
  const formFor = async (who, more = '') => formIn(await who.go(ids.formUrl + more)).form;
  const send = (who, values, id = 0) => submit(ids, who, values, id ? `${ids.formUrl}&id=${id}` : undefined, id ? { id: String(id) } : undefined);
  const recordOf = async (title) => (await call('records.list', { appId, search: title })).data.items[0];
  const stored = async (id, name) => sql(site, `SELECT COALESCE(GROUP_CONCAT(COALESCE(v.value_text, v.value_string, v.value_number + 0e0) ORDER BY v.ordering), '') FROM jc7_joomcck_values v JOIN jc7_joomcck_fields f ON f.id = v.field_id WHERE v.record_id = ${id} AND f.name = '${name}'`);
  const titleOf = (id) => sql(site, `SELECT title FROM jc7_joomcck_records WHERE id = ${id}`);

  // ---- What can not be
  const wrong = {
    'nothing to fill in': [{ 'fields.about': { fill: [{ value: ' ' }] } }, 'fields.about.fill.0'],
    'an answer that is not there': [{ 'fields.about': { fill: [{ value: 'In {fields.nope}' }] } }, 'fields.about.fill.0'],
    'its own answer': [{ 'fields.about': { fill: [{ value: 'In {fields.about}' }] } }, 'fields.about.fill.0'],
    'a choice that is not there': [{ 'fields.kind': { fill: [{ value: ['castle'] }] } }, 'fields.kind.fill.0'],
    'no choice at all': [{ 'fields.kind': { only: [{ options: ['castle'] }] } }, 'fields.kind.only.0'],
    'a rule that is not finished': [{ 'fields.about': { fill: [{ value: 'x', when: ['is', 'fields.city', []] }] } }, 'fields.about.fill.0.when'],
    'locked when, without when': [{ 'fields.about': { lock: 'when' } }, 'fields.about.lock_when'],
  };
  const answers = await Promise.all(Object.values(wrong).map(([inputs]) => save(inputs)));
  check('rules that can not be are refused at their place', Object.values(wrong).every(([, at], i) => answers[i].status === 422 && Object.keys(answers[i].errors).join() === at), answers.map((answer, i) => `${Object.keys(wrong)[i]}: ${answer.status} ${Object.keys(answer.errors ?? {})}`).join('; '));

  // ---- A title nobody types, and answers that follow others
  const title = { lock: 'hidden', fill: [{ value: '{fields.kind} in {fields.city}, {fields.free_from}' }] };
  const rules = {
    title,
    'fields.price': { fill: [{ value: '500', when: ['is', 'fields.kind', ['house']] }, { value: '100' }] },
    'fields.garden': { lock: 'when', lock_when: ['is', 'fields.kind', ['flat']], fill: [{ value: '0', when: ['is', 'fields.kind', ['flat']] }] },
    'fields.heating': { only: [{ options: ['gas', 'oil'], when: ['is', 'fields.kind', ['flat']] }, { options: ['sun'], when: ['is', 'fields.garden', ['1']] }] },
    'fields.about': { fill: [{ value: 'Costs {fields.price} ({fields.secret})', when: ['filled', 'fields.price', []] }] },
  };
  const saved = await save(rules);
  check('rules are saved', saved.status === 200, saved.raw);
  const back = (await call('forms.get', { typeId, alias: 'main' })).data;
  check('and come back as they were', JSON.stringify(back.layout.inputs.title) === JSON.stringify(title) && back.layout.inputs['fields.garden'].lock[1] === 'fields.kind' && back.layout.inputs['fields.heating'].only.length === 2, JSON.stringify(back.layout.inputs));
  const form = await formFor(member);
  check('the page does not show what nobody sees, and starts filled in', form.inputs.title.is === 'hidden' && form.values.fields.price === '100' && form.values.fields.about === 'Costs 100 ()' && 'fields.price' in form.first, JSON.stringify([form.inputs.title, form.values, form.first]));

  const flat = { 'fields.city': 'Rabat', 'fields.kind': ['flat'], 'fields.price': '70', 'fields.free_from': '2027-03-01', 'fields.heating': 'gas' };
  const made = await send(member, { ...flat, title: 'My own title', 'fields.garden': '1' });
  const record = await recordOf('Flat in Rabat');
  check('the server fills in the title, whatever was sent', record?.title === 'Flat in Rabat, 2027-03-01' && !made.text.includes('My own title'), `${record?.title} ${made.text.slice(0, 200)}`);
  check('a locked question too', await stored(record.id, 'garden') === '0', await stored(record.id, 'garden'));
  check('what people typed counts where nothing is locked', Number(await stored(record.id, 'price')) === 70, await stored(record.id, 'price'));
  const free = await send(member, { ...flat, 'fields.city': 'Fes', 'fields.kind': ['house'], 'fields.garden': '1', 'fields.heating': 'sun', 'fields.about': '' });
  const house = await recordOf('garden in Fes');
  check('control: without the rule the answer is theirs', await stored(house.id, 'garden') === '1' && await stored(house.id, 'heating') === 'sun', free.text.slice(0, 200));
  check('an emptied answer stays empty', !await stored(house.id, 'about'), await stored(house.id, 'about'));

  // ---- Fewer choices
  const refused = await send(member, { ...flat, 'fields.heating': 'sun' });
  check('a choice that is not offered is refused', Object.keys(refused.errors ?? {}).join() === 'fields.heating', refused.text);
  const both = await send(member, { ...flat, 'fields.city': 'Sale', 'fields.kind': ['flat', 'house'], 'fields.heating': 'oil' });
  check('control: one that is offered is not', Boolean(await recordOf('in Sale')), both.text.slice(0, 200));
  const all = await send(member, { ...flat, 'fields.city': 'Taza', 'fields.kind': ['room'], 'fields.heating': 'sun' });
  check('when no rule fits, everything can be chosen', Boolean(await recordOf('in Taza')), all.text.slice(0, 200));

  // ---- Records that exist
  await call('types.save', { id: typeId, values: { params: { edit_own: '1' } } });
  await sql(site, `UPDATE jc7_joomcck_values v JOIN jc7_joomcck_fields f ON f.id = v.field_id SET v.value_string = 'sun' WHERE v.record_id = ${record.id} AND f.name = 'heating'`);
  const old = await send(member, { ...flat, 'fields.heating': 'sun', 'fields.city': 'Meknes' }, record.id);
  check('a record from before the rule keeps its choice', await titleOf(record.id) === 'Flat in Meknes, 2027-03-01' && await stored(record.id, 'heating') === 'sun', old.text.slice(0, 300));
  const other = await send(member, { ...flat, 'fields.kind': ['room', 'flat'], 'fields.garden': '1', 'fields.heating': 'oil' }, record.id);
  check('a title made of answers follows them', await titleOf(record.id) === 'Flat, room in Rabat, 2027-03-01' || await titleOf(record.id) === 'room, Flat in Rabat, 2027-03-01', `${await titleOf(record.id)} ${other.text.slice(0, 200)}`);

  await save({ 'fields.price': { lock: '1' }, 'fields.city': { lock: 'hidden' }, 'fields.kind': { lock: '1' } });
  const edit = await formFor(member, `&id=${record.id}`);
  check('a locked question shows what the record has', edit.inputs['fields.price'].lock === true && edit.values.fields.price.startsWith('70') && edit.inputs['fields.city'].is === 'hidden', JSON.stringify([edit.inputs['fields.price'], edit.values]));
  await send(member, { title: `Kept ${stamp}`, 'fields.price': '1', 'fields.city': 'Slipped in', 'fields.kind': ['house'] }, record.id);
  check('and the record keeps it', await titleOf(record.id) === `Kept ${stamp}` && Number(await stored(record.id, 'price')) === 70 && await stored(record.id, 'city') === 'Rabat' && (await stored(record.id, 'kind')).includes('flat'), `${await stored(record.id, 'price')} ${await stored(record.id, 'city')}`);
  const empty = await send(member, { title: `Empty ${stamp}`, 'fields.city': 'Slipped in' });
  check('a new record gets nothing in it, also where it is required', Boolean(await recordOf('Empty')) && !await stored((await recordOf('Empty')).id, 'city'), empty.text.slice(0, 200));
  await save({ title: { lock: '1' } });
  const nameless = await send(member, { ...flat, title: 'Typed' });
  check('a record always has a title', Object.keys(nameless.errors ?? {}).join() === 'title', nameless.text);

  // ---- Answers this person is not asked for
  await save({ 'fields.about': { fill: [{ value: 'Code {fields.secret}{fields.contact}' }], lock: '1' } });
  await send(admin, { ...flat, title: `Coded ${stamp}`, 'fields.secret': 'X5{fields.city}' });
  const coded = await recordOf('Coded');
  await sql(site, `UPDATE jc7_joomcck_records SET created_by = (SELECT id FROM jc7_users WHERE username = 'member1') WHERE id = ${coded.id}`);
  check('control: who may see an answer gets it filled in', await stored(coded.id, 'about') === 'Code X5{fields.city}', await stored(coded.id, 'about'));
  await send(member, { ...flat, title: `Coded two ${stamp}` }, coded.id);
  const theirs = await formIn(await member.go(`${ids.formUrl}&id=${coded.id}`));
  check('somebody else does not lose it, and braces in an answer do nothing', await titleOf(coded.id) === `Coded two ${stamp}` && await stored(coded.id, 'about') === 'Code X5{fields.city}', await stored(coded.id, 'about'));
  check('and their page does not say how it is made', theirs.form.inputs['fields.about'].fill[0].secret === true && !JSON.stringify(theirs.form.inputs).includes('X5'), JSON.stringify(theirs.form.inputs['fields.about']));
  await save({ 'fields.city': { lock: 'when', lock_when: ['filled', 'fields.secret', []] }, 'fields.about': { when: ['blank', 'fields.secret', []] } });
  await send(member, { ...flat, title: `Coded three ${stamp}`, 'fields.city': 'Slipped in' }, coded.id);
  const asked = (await formIn(await member.go(`${ids.formUrl}&id=${coded.id}`))).form.inputs;
  check('a rule counts for people who can not see its answer too', await titleOf(coded.id) === `Coded three ${stamp}` && await stored(coded.id, 'city') === 'Rabat' && asked['fields.city'].lock === true && !asked['fields.about'], `${await stored(coded.id, 'city')} ${JSON.stringify(asked['fields.city'])}`);

  // ---- Answers that wait for each other
  await save({ 'fields.about': { lock: '1', fill: [{ value: 'a{fields.contact}' }] }, 'fields.contact': { lock: '1', fill: [{ value: '{fields.about}@example.com' }] } });
  const circle = await send(member, { ...flat, title: `Circle ${stamp}` });
  check('answers in a circle come to an end', circle.status === 200, circle.status);

  // ---- A field gets another name; into a file and back
  const [cityId] = ids.fieldIds;
  await save({ ...rules, 'fields.contact': { when: ['filled', 'categories', []] }, 'fields.price': { fill: [{ value: '5', when: ['is', 'access', ['1']] }] } });
  await call('fields.save', { id: cityId, values: { name: 'town' } });
  const after = (await call('forms.get', { typeId, alias: 'main' })).data.layout;
  check('texts follow the new name of a field', after.inputs.title.fill[0].value === '{fields.kind} in {fields.town}, {fields.free_from}', JSON.stringify(after.inputs.title));
  const file = (await call('apps.export', { id: appId })).data;
  const kept = file.types[0].forms[0].layout.inputs;
  check('rules about numbers of this site are not in a file', kept.title.lock === 'hidden' && !('fields.contact' in kept) && !kept['fields.price']?.fill?.length, JSON.stringify(kept));
  file.app.title = `Copy ${stamp}`;
  const copy = await call('apps.import', { blueprint: file });
  const copied = copy.status === 200 ? (await call('forms.get', { typeId: copy.data.types[0], alias: 'main' })).data.layout.inputs : {};
  check('the others come back with it', JSON.stringify(copied.title) === JSON.stringify(after.inputs.title) && copied['fields.heating']?.only.length === 2, copy.raw.slice(0, 300));
}

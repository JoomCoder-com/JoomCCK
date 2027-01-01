// One answer of a record, changed where people read it: who may do that, and that nothing else changes.
import { changes } from '../lib/changes.mjs';
import { sql } from '../lib/cli.mjs';
import { png } from '../lib/files.mjs';

export default async function (w) {
  const { site, check, clean, call, submit, guest, upload, stamp, field } = w;
  const ids = await w.homes('Changes');
  const { typeId, formUrl, listUrl } = ids;
  const { pencils, ask, change, stateOf, refused, idOf, recordUrl } = changes(w, ids);
  const photo = (await field(typeId, 'image', 'Photo')).data.id;
  await field(typeId, 'html', 'Story');
  await call('types.save', { id: typeId, values: { params: { edit_own: '1', tags_access: '1', tags_add_access: '2', tags_new: '1' } } });
  const [author, other, admin] = await Promise.all(['author1', 'author2', 'admin'].map((name) => w.person(name)));
  const fileOf = (file) => sql(site, `select concat(state, ' ', record_id) from jc7_joomcck_files where id=${file}`);

  const one = await upload(author, { ids, field: photo, name: 'Sea.png', bytes: png(400, 300) });
  const first = await submit(ids, author, w.home('Harbour house', { 'fields.photo': [{ file: one.id }], 'fields.story': '<p>Once</p>', tags: [`sea ${stamp}`] }));
  const id = idOf(first);
  check('control: there is a record', id > 0);
  // Something the author can not see, and an answer that would not be taken any more.
  await submit(ids, admin, { 'fields.secret': 'gold' }, `${formUrl}&id=${id}`, { id });
  await sql(site, `update jc7_joomcck_values v join jc7_joomcck_fields f on f.id = v.field_id set v.value_string = 'nobody' where v.record_id = ${id} and f.name = 'contact'`);

  // ---- Who gets a pencil, and for what
  const [mine, theirs, open, boss, list] = await Promise.all([author, other, guest, admin].map((who) => who.go(recordUrl(id))).concat(author.go(listUrl)));
  clean('a page with pencils', mine);
  clean('the page after saving', first);
  const names = Object.keys(pencils(mine));
  check('the author gets a pencil for every answer', ['Title', 'City', 'About', 'Price', 'Garden', 'Free from', 'Kind', 'Contact', 'Website', 'Photo'].every((name) => names.includes(`Change ${name}`)), names.join());
  check('but not for a text that needs the editor, or one they can not see', !names.includes('Change Story') && !names.includes('Change Secret'), names.join());
  check('without the script it leads to the form', /<a [^>]*href="[^"]*form[^"]*"[^>]*data-jcck-change/.test(mine.text));
  check('nobody else gets one', [open, theirs].every((page) => page.text.includes('jcck-record') && !Object.keys(pencils(page)).length));
  check('control: who may change everything gets all', 'Change Secret' in pencils(boss));
  check('lists have none as long as nobody asks for them', list.text.includes('Harbour house') && !Object.keys(pencils(list)).length);

  // ---- The question
  const city = await ask(author, id, 'fields.city');
  check('it asks for this answer only', Object.keys(city.data?.page.form.inputs ?? {}).sort().join() === 'fields.city,version' && city.data.page.form.values.fields.city === 'Rabat', city.text);
  check('it can be saved and cancelled, whatever buttons the whole form has', city.data.page.buttons.map(({ is }) => is).join() === 'save,cancel', JSON.stringify(city.data.page.buttons));
  check('and says nothing about the others', !/gold|Sea\.png|1250|Line one|nobody/.test(city.text), city.text);
  check('it is a small form without drafts and previews', !city.data.page.draft && !city.data.page.preview && city.data.page.send.url.includes('record.change') && city.data.note === '', city.text);

  // ---- One change
  const before = await stateOf(id);
  check('control: the record holds something wrong', before.answers.contact === 'nobody' && before.answers.secret === 'gold', before.all);
  const saved = await change(author, id, 'fields.city', 'Fes');
  const after = await stateOf(id);
  const without = ({ row: { version: _v, modified_by: _m, ...row }, answers: { city: _c, ...answers } }) => JSON.stringify([row, answers]);
  check('an answer is changed', saved.status === 200 && saved.data.text === 'Saved.' && saved.data.url === '' && after.answers.city === 'Fes', saved.text);
  check('and nothing else, also not what would be refused today', without(after) === without(before), after.all);
  check('tags and files stay', (await author.go(recordUrl(id))).text.includes(`sea ${stamp}`) && await fileOf(one.id) === `2 ${id}`);
  check('it is a new version, and the record says who made it', Number(after.row.version) === Number(before.row.version) + 1 && after.row.modified_by !== before.row.modified_by && after.row.modified_by === await sql(site, "select id from jc7_users where username='author1'"), after.all);
  const same = await change(author, id, 'fields.city', 'Fes');
  check('the same answer again changes nothing', same.status === 200 && (await stateOf(id)).all === after.all, same.text);
  await change(author, id, 'title', 'Harbour palace');
  await change(author, id, 'fields.kind', ['room', 'flat']);
  await change(author, id, 'fields.website', '');
  const slipped = await change(author, id, 'fields.price', '70', { with: { title: 'Slipped in', state: '0', fields: { price: '70', city: 'Slipped in', secret: 'Slipped in' } } });
  const { row, answers } = await stateOf(id);
  check('the title takes its address along', row.title === 'Harbour palace' && row.alias === 'harbour-palace', JSON.stringify(row));
  check('several choices', answers.kind?.split('|').sort().join() === 'flat,room', answers.kind);
  check('an answer can be emptied', !answers.website, answers.website);
  check('answers nobody asked for are not taken', slipped.status === 200 && Number(answers.price) === 70 && answers.city === 'Fes' && answers.secret === 'gold' && row.state === '1', `${slipped.text} ${JSON.stringify(answers)}`);

  // ---- What is refused
  const { 'an answer to an older version': late } = await refused(id, {
    'an answer that is wrong': [() => change(author, id, 'fields.price', 'cheap'), 422, 'fields.price'],
    'a choice that is not there': [() => change(author, id, 'fields.kind', ['castle']), 422, 'fields.kind'],
    'nothing, where an answer is required': [() => change(author, id, 'fields.city', ''), 422, 'fields.city'],
    'no title': [() => change(author, id, 'title', ' '), 422, 'title'],
    'an answer to an older version': [() => change(author, id, 'fields.city', 'Sale', { version: before.row.version }), 422, 'version'],
    'nothing at all': [() => change(author, id, 'fields.about', undefined, { version: '' }), 422, 'version'],
    'an answer with a strange version': [() => change(author, id, 'fields.about', 'x', { version: ['1'] }), 422, 'version'],
    'somebody else': [() => change(other, id, 'fields.city', 'Sale'), 403],
    'a guest': [() => change(guest, id, 'fields.city', 'Sale'), 403],
    'a field they can not see': [() => change(author, id, 'fields.secret', 'Sale'), 403],
    'a forged token': [() => change(author, id, 'fields.city', 'Sale', { token: 'a'.repeat(32) }), 403],
    'a link': [() => change(author, id, 'fields.city', 'Sale', { method: 'GET' }), 403],
    'a record nobody knows': [() => change(author, id, 'fields.city', 'Sale', { extra: { id: 99999999 } }), [403, 404]],
  });
  check('after an older version the next try counts', late.version === row.version, late.text);
  await refused(id, Object.fromEntries(['state', 'access', 'featured', 'categories', 'tags', 'version', 'created_by', 'fields', 'fields.story', 'fields.nothing', ''].map((path) => [`"${path}"`, [() => change(author, id, path, '1'), 403]])));
  const secrets = await Promise.all([ask(other, id, 'fields.city'), ask(guest, id, 'fields.city'), ask(author, id, 'fields.secret'), ask(author, 99999999, 'fields.city'), ask(author, 0, 'title')]);
  check('and who may not answer is not asked', secrets.every((answer) => [403, 404].includes(answer.status) && !/gold|Fes/.test(answer.text)), secrets.map((answer) => `${answer.status} ${answer.text.slice(0, 80)}`).join(' | '));

  // ---- A picture
  const [two, foreign] = await Promise.all([[author, 'Hill.png', id], [other, 'Not yours.png', 0]].map(([who, name, record]) => upload(who, { ids, field: photo, name, bytes: png(300, 200), record })));
  const files = await change(author, id, 'fields.photo', [{ file: two.id }]);
  check('a picture is replaced', files.status === 200 && (await author.go(recordUrl(id))).text.includes(`id=${two.id}`) && await fileOf(two.id) === `2 ${id}`, files.text);
  await refused(id, { 'the file of somebody else': [() => change(author, id, 'fields.photo', [{ file: foreign.id }]), 422, 'fields.photo'] });

  // ---- Without the right
  await call('types.save', { id: typeId, values: { params: { edit_own: '0' } } });
  await refused(id, { 'the author, when they may not change their records': [() => change(author, id, 'fields.city', 'Taza'), 403] });
  check('control: others still may', (await change(admin, id, 'fields.city', 'Taza')).status === 200 && (await stateOf(id)).answers.city === 'Taza');
}

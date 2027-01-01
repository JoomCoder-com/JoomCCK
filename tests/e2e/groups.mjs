// The repeatable group: questions people answer several times, each of the kind of another field.
import { mkdirSync, rmSync, writeFileSync } from 'node:fs';
import { isDeepStrictEqual as same } from 'node:util';
import { folderOf, sql } from '../lib/cli.mjs';
import { changed, dig } from '../lib/settings.mjs';

const question = (label, type = 'text', params = {}, more = {}) => ({ label, type, required: '0', description: '', params, ...more });

export default async function (w) {
  const { site, check, clean, guest, call, submit, formIn, stamp, has } = w;
  const [author, german] = await Promise.all(['author1', 'german1'].map((name) => w.person(name)));
  const made = await w.makeApp(`Groups ${stamp}`);
  const ids = { appId: made.data.id, typeId: made.data.types[0] };
  const formUrl = `index.php?option=com_joomcck&view=form&app_id=${ids.appId}&type_id=${ids.typeId}`;
  const listUrl = `index.php?option=com_joomcck&view=records&app_id=${ids.appId}`;
  await call('types.save', { id: ids.typeId, values: { title: `Place ${stamp}`, state: '1', params: { submit_access: '2', autopublish: '1', review_edits: '0', default_access: '1' } } });

  // ---- What its owner sets up
  const questions = [
    question('Name', 'text', { maxlength: '30' }, { required: '1', description: 'Who answers', languages: { 'de-DE': { label: 'Wer', params: { placeholder: 'z. B. Büro' } } } }),
    question('Phone number', 'text'),
    question('Days', 'select', { options: 'mo | Monday\ntu | Tuesday & later', multiple: '1' }),
    question('Price', 'number', { min: '0', max: '1000', decimals: '2', suffix: ' EUR' }),
    question('Languages', 'boolean'),
    question('Since', 'date'),
    question('Pages', 'url', { max: '3', labels: '1' }),
    question('Notes', 'textarea', { maxlength: '200' }),
  ];
  const answer = await w.field(ids.typeId, 'group', 'People', {}, { questions, max: '4', min: '0', add_text: 'Add somebody' });
  check('a group is made', answer.status === 200, answer.raw);
  const fieldId = answer.data?.id;
  const get = async () => (await call('fields.get', { id: fieldId })).data.form;
  const set = async (change) => call('fields.save', { id: fieldId, values: changed(await get(), change) });
  const own = async () => (await get()).values.params.questions;
  const first = await get();
  const names = first.values.params.questions.map(({ name }) => name);
  check('every question got a name', names.join() === 'name,phone_number,days,price,languages_2,since,pages,notes', names.join());
  const asked = first.inputs['params.questions'];
  const kinds = Object.keys(asked.kinds?.inputs ?? {});
  check('a question can be of these kinds', ['boolean', 'date', 'email', 'number', 'select', 'text', 'textarea', 'url'].every((kind) => kinds.includes(kind)) && asked.kinds.by === 'type', kinds.join());
  check('not of those with files, an editor or groups', !['audio', 'file', 'gallery', 'group', 'html', 'image', 'video'].some((kind) => kinds.includes(kind) || asked.inputs.type.options.some(({ value }) => value === kind)), kinds.join());
  check('with the settings of the kind', asked.kinds.inputs.number['params.decimals']?.label === 'Decimals' && !('params.decimals' in asked.kinds.inputs.text) && asked.kinds.inputs.text['params.maxlength'].start === '255', JSON.stringify(asked.kinds.inputs.text));
  check('texts of a question can be in every language', asked.inputs.label.languages?.includes('languages.de-DE.label') && asked.kinds.inputs.text['params.placeholder'].languages?.includes('languages.de-DE.params.placeholder'), JSON.stringify(asked.inputs.label));
  check('they are stored in the question', first.values.params.questions[0].languages['de-DE'].label === 'Wer' && !('languages' in first.values.params.questions[1]), JSON.stringify(first.values.params.questions.slice(0, 2)));
  const stored = JSON.parse(await sql(site, `select params from jc7_joomcck_fields where id=${fieldId}`)).questions;
  check('a kind only has its own settings', !('decimals' in stored[0].params) && stored[3].params.decimals === 2 && stored[0].required === 1, JSON.stringify(stored[3]));

  const wrong = await set({ 'params.questions': [...first.values.params.questions, question('', 'number', { decimals: '9' }), question('Files', 'file'), question('Choice', 'select')] });
  check('each question is checked', wrong.status === 422 && Object.keys(wrong.errors ?? {}).sort().join() === 'params.questions.10.params.options,params.questions.8.label,params.questions.8.params.decimals,params.questions.9.type', wrong.raw);
  const none = await w.field(ids.typeId, 'group', 'Nothing', {}, { questions: [question('', 'text')] });
  check('a group without questions is refused', none.status === 422 && Object.keys(none.errors ?? {}).join() === 'params.questions', none.raw);

  // ---- The form
  const form = await author.go(formUrl);
  clean('form with a group', form);
  const people = formIn(form).form.inputs['fields.people'];
  check('the form asks its questions in rows', people.is === 'rows' && Object.keys(people.inputs).join() === names.join() && people.inputs.name.required === true && people.inputs.name.help === 'Who answers' && people.props.look === 'cards' && people.props.add === 'Add somebody', JSON.stringify(people));
  check('a question can have rows itself', people.inputs.pages.is === 'rows' && people.inputs.pages.inputs.url.is === 'link', JSON.stringify(people.inputs.pages));
  const theirs = formIn(await german.go(formUrl)).form.inputs['fields.people'];
  check('others read it in their language', theirs.inputs.name.label === 'Wer' && theirs.inputs.name.placeholder === 'z. B. Büro' && theirs.inputs.price.label === 'Price', JSON.stringify(theirs.inputs.name));

  const office = { name: 'Office <i>x</i>', phone_number: '+212 5 & 37', days: ['mo', 'tu'], price: '12,5', languages_2: '1', since: '2027-02-28', pages: [{ url: 'https://example.com/one', label: 'One' }, { url: '', label: '' }], notes: 'Line one\nLine two' };
  const values = (title, entries) => ({ title: `${title} ${stamp}`, 'fields.people': entries });
  const page = await submit(ids, author, values('First', [office, {}, { name: 'Home', phone_number: '', days: [], price: '', languages_2: '', since: '', pages: [], notes: '' }]));
  clean('record with a group', page);
  const said = page.text.match(/<ul class="jcck-entries[\s\S]*?<\/ul>\s*<\/dd>/)?.[0] ?? '';
  check('the record shows what was answered', ['Office x', '+212 5 &amp; 37', 'Monday, Tuesday &amp; later', '12.50 EUR', 'Yes', '28 February 2027', '>One</a>', 'Line one<br', 'Home'].every((text) => said.includes(text)), said || page.url);
  check('with its questions, and only those answered', said.includes('<dt>Phone number</dt>') && (said.match(/<li>/g) ?? []).length === 2 && (said.match(/<dt>/g) ?? []).length === 9, said);
  const id = Number(await sql(site, `select max(id) from jc7_joomcck_records where app_id=${ids.appId}`));
  const rows = (await sql(site, `select value_data from jc7_joomcck_values where record_id=${id} and field_id=${fieldId} order by ordering`)).split('\n').map((row) => JSON.parse(row.replaceAll('\\\\', '\\')));
  check('an entry is one value, with a list for each answer', same(rows, [{ name: ['Office x'], phone_number: ['+212 5 & 37'], days: ['mo', 'tu'], price: ['12.5'], languages_2: ['1'], since: ['2027-02-28 00:00:00'], pages: [{ url: 'https://example.com/one', label: 'One' }], notes: ['Line one\nLine two'] }, { name: ['Home'] }]), JSON.stringify(rows));
  const edit = formIn(await author.go(`${formUrl}&id=${id}`)).form.values.fields.people;
  check('the form gets it back', same(edit[0], { ...office, name: 'Office x', price: '12.5', pages: [office.pages[0]] }) && edit[1].name === 'Home' && edit.length === 2, JSON.stringify(edit));

  // ---- Finding it, and lists
  const [list, ...finds] = await Promise.all([guest.go(listUrl), ...['q=Office', 'filter[people]=212', 'q=languages_2', 'q=nothing'].map((query) => guest.go(`${listUrl}&${query}`))]);
  clean('list with a group', list);
  check('the list says it in short', /jcck-entries-lines[\s\S]*?Office x[\s\S]*?Home/.test(list.text), list.text.match(/jcck-entries[\s\S]{0,300}/)?.[0]);
  check('search finds the answers and not the names', finds.map(({ text }) => has(text, 'First')).join() === 'true,true,false,false', finds.map(({ text }) => has(text, 'First')).join());

  // ---- What is refused
  const refuse = async (entries) => (await submit(ids, author, values('Refused', entries))).errors ?? {};
  const [missing, bad, nested, many] = await Promise.all([
    refuse([office, { phone_number: '1' }]),
    refuse([{ ...office, price: '-1', since: '2027-02-31', days: ['we'], name: 'x'.repeat(31) }]),
    refuse([office, { ...office, pages: [{ url: 'https://a.example/' }, { url: 'javascript:alert(1)' }] }]),
    refuse([office, office, office, office, office]),
  ]);
  check('a required question counts in every entry', Object.keys(missing).join() === 'fields.people.1.name', JSON.stringify(missing));
  check('every answer has the rules of its kind', Object.keys(bad).sort().join() === ['days', 'name', 'price', 'since'].map((name) => `fields.people.0.${name}`).join(), JSON.stringify(bad));
  check('also inside rows of a question', Object.keys(nested).join() === 'fields.people.1.pages.1.url', JSON.stringify(nested));
  check('no more entries than allowed', many['fields.people']?.join() === 'Add 4 entries or fewer.', JSON.stringify(many));
  const strange = await submit(ids, author, values('Strange', ['text', { name: ['a'], unknown: 'x' }, { name: 'Fine', phone_number: { a: 1 }, days: 'mo', pages: 'x', unknown: 'x' }]));
  check('something else causes no error', strange.status === 200 && has(strange.text, 'Strange') && strange.text.includes('Fine') && !strange.text.includes('unknown'), `${strange.status} ${JSON.stringify(strange.errors)}`);

  // ---- The questions change, the answers stay
  const before = await own();
  const moved = await set({ 'params.questions': [question('Name', 'email'), { ...before[1], label: 'Phone' }, before[0], { ...before[3], type: 'boolean' }, { ...before[4], type: 'date' }], 'params.site_look': 'table', 'params.min': '2', 'params.form_look': 'lines' });
  const after = await own();
  check('a name stays with its question', moved.status === 200 && after.map(({ name }) => name).join() === 'name_2,phone_number,name,price,languages_2', moved.raw + after.map(({ name }) => name).join());
  const changedPage = await guest.go(`index.php?option=com_joomcck&view=record&id=${id}`);
  clean('record after its questions changed', changedPage);
  const table = changedPage.text.match(/<table class="jcck-table jcck-entries[\s\S]*?<\/table>/)?.[0] ?? '';
  check('a table has a column for each question with answers', [...table.matchAll(/<th scope="col">([^<]*)/g)].map(([, text]) => text).join() === 'Phone,Name,Price' && table.includes('Office x') && !table.includes('Monday'), table || changedPage.url);
  const folder = `${folderOf(site)}/templates/cassiopeia/html/com_joomcck/apps/${(await call('apps.list')).data.find((row) => row.id === ids.appId).alias}`;

  try {
    mkdirSync(`${folder}/fields/people/name`, { recursive: true });
    writeFileSync(`${folder}/fields/people/name/output.php`, "<?php defined('_JEXEC') or die; ?>OWN <?php echo $this->escape($displayData['texts'][0]);");
    const own = (await guest.go(`index.php?option=com_joomcck&view=record&id=${id}`)).text.match(/<table class="jcck-table jcck-entries[\s\S]*?<\/table>/)?.[0] ?? '';
    check('one question can have a layout of its own', /<td>OWN Office x<\/td>/.test(own) && (own.match(/OWN/g) ?? []).length === (own.match(/<tr>/g) ?? []).length - 1, own);
  } finally {
    rmSync(folder, { recursive: true, force: true });
  }

  const fewer = await refuse([{ name: 'One', phone_number: '1' }]);
  check('at least so many entries', fewer['fields.people']?.join() === 'Add at least 2 entries.', JSON.stringify(fewer));
  const empty = await submit(ids, author, values('Empty', []));
  check('and none when it is not required', has(empty.text, 'Empty') && !empty.text.includes('jcck-entries'), empty.text.slice(0, 200));

  // ---- Elsewhere
  const answers = await call('forms.save', { typeId: ids.typeId, alias: 'main', layout: (await call('forms.get', { typeId: ids.typeId, alias: 'main' })).data.layout, values: { params: { after_text: 'People: {fields.people}.' } } });
  const thanks = await submit(ids, author, values('Thanks', [{ name: 'Ann', phone_number: '1' }, { name: 'Bob', phone_number: '2', price: '1' }]));
  check('a text says all entries', answers.status === 200 && thanks.text.includes('People: 1, Ann; 2, Bob, Yes.'), thanks.text.match(/People: [^<]*/)?.[0] ?? answers.raw);
  const file = await call('apps.export', { id: ids.appId });
  const copy = file.data && await call('apps.import', { blueprint: file.data });
  const copied = copy?.data && (await call('types.get', { id: copy.data.types?.[0] ?? copy.data.typeId ?? 0 })).data;
  const again = copied && dig((await call('fields.get', { id: copied.fields[0].id })).data.form.values, 'params.questions');
  check('the file of an App has the questions', same(again?.map(({ name, type }) => `${name} ${type}`), after.map(({ name, type }) => `${name} ${type}`)), JSON.stringify(again ?? copy?.raw ?? file.raw).slice(0, 300));
}

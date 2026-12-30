// One answer of a record, changed where people read it: the rules of its form, approval, and where the pencils are.
// Its mails are in "aftersave": a site sends its mails to one place at a time.
import { changes } from '../lib/changes.mjs';
import { asked } from '../lib/settings.mjs';

const input = (path) => ({ is: 'input', path });

export default async function (w) {
  const { check, clean, call, submit, guest, field } = w;
  const ids = await w.homes('Changed by rules');
  const { appId, typeId, formUrl, listUrl } = ids;
  const { pencils, ask, change, stateOf, refused, idOf, recordUrl } = changes(w, ids);
  await field(typeId, 'select', 'Heating', {}, { options: 'gas | Gas\noil | Oil\nsun | Sun' });
  const type = (params) => call('types.save', { id: typeId, values: { params } });
  await type({ edit_own: '1' });
  const [author, admin] = await Promise.all(['author1', 'admin'].map((name) => w.person(name)));
  const id = idOf(await submit(ids, author, w.home('Harbour house', { 'fields.kind': ['flat'], 'fields.heating': 'gas' })));
  check('control: there is a record', id > 0);
  const rowOf = async () => (await stateOf(id)).row;

  // ---- Rules of the form
  const paths = ['title', 'fields.city', 'fields.about', 'fields.price', 'fields.garden', 'fields.free_from', 'fields.kind', 'fields.contact', 'fields.heating', 'fields.website', 'fields.secret'];
  const rules = (inputs, places = paths) => call('forms.save', { typeId, alias: 'main', layout: { blocks: [{ is: 'box', key: 'b', blocks: places.map(input) }], inputs, unused: paths.filter((path) => !places.includes(path)) } });
  const ready = await rules({
    title: { lock: 'hidden', fill: [{ value: '{fields.kind} in {fields.city}' }] },
    'fields.price': { lock: 'when', lock_when: ['is', 'fields.kind', ['flat']] },
    'fields.about': { when: ['is', 'fields.kind', ['flat']] },
    'fields.website': { when: ['is', 'fields.kind', ['house']] },
    'fields.heating': { only: [{ options: ['gas', 'oil'], when: ['is', 'fields.kind', ['flat']] }] },
  }, paths.filter((path) => path !== 'fields.garden'));
  check('control: the rules are saved', ready.status === 200, ready.raw);
  const ruled = Object.keys(pencils(await author.go(recordUrl(id))));
  check('no pencil for what nobody can change, or is not in the form', !ruled.includes('Change Title') && !ruled.includes('Change Garden') && ruled.includes('Change City'), ruled.join());
  const heating = await ask(author, id, 'fields.heating');
  check('only what can be chosen is offered', heating.data?.page.form.inputs['fields.heating'].options.map(({ value }) => value).join() === 'gas,oil', heating.text);
  const answers = await refused(id, {
    'a question that is locked for good': [() => change(author, id, 'title', 'Mine'), 403],
    'one that is locked by another answer': [() => change(author, id, 'fields.price', '1'), 403],
    'one that is not shown': [() => change(author, id, 'fields.website', 'https://example.org'), 403],
    'one that is not in the form': [() => change(author, id, 'fields.garden', '0'), 403],
    'a choice that is not offered': [() => change(author, id, 'fields.heating', 'sun'), 422, 'fields.heating'],
    'a change that would empty another answer': [() => change(author, id, 'fields.kind', ['room']), 422, 'fields.kind'],
  });
  const loses = answers['a change that would empty another answer'];
  check('and people read which', loses.errors?.['fields.kind']?.join(' ').includes('About'), loses.text);
  const moved = await change(author, id, 'fields.city', 'Taza');
  const { title, alias } = await rowOf();
  check('answers made of this one follow', moved.status === 200 && title === 'Flat in Taza' && alias === 'flat-in-taza', `${title} ${alias} ${moved.text}`);
  await submit(ids, author, { 'fields.website': '' }, `${formUrl}&id=${id}`, { id });
  await rules({ 'fields.garden': { required: 'when', required_when: ['is', 'fields.kind', ['house']] }, 'fields.contact': { when: ['is', 'fields.kind', ['flat', 'house']] } });
  await change(author, id, 'fields.garden', '');
  await refused(id, { 'a change that makes another answer necessary': [() => change(author, id, 'fields.kind', ['house']), 422, 'fields.garden'] });
  await rules({});

  // ---- Somebody has to approve it
  await type({ review_edits: '1' });
  const [waiting, never] = await Promise.all([author, admin].map((who) => ask(who, id, 'fields.city')));
  check('people read before that it has to be approved', waiting.data.note.includes('approves') && never.data.note === '', waiting.data.note);
  await change(author, id, 'fields.city', 'Taza');
  check('without a change nothing has to be approved', (await rowOf()).state === '1');
  const review = await change(author, id, 'fields.city', 'Asilah');
  check('after a change the record waits, and people read that', review.status === 200 && !['', 'Saved.'].includes(review.data.text) && (await rowOf()).state === '0', review.text);
  const [forAuthor, forGuest] = await Promise.all([author, guest].map((who) => who.go(recordUrl(id))));
  check('who can not see it any more is sent to the list, others stay', forGuest.status !== 200 && (forAuthor.status === 200 ? review.data.url === '' : review.data.url.includes('record')), `${forAuthor.status} ${forGuest.status} ${review.data.url}`);
  const byAdmin = await change(admin, id, 'fields.city', 'Tetouan');
  check('who may publish does not publish by accident', byAdmin.data?.text === 'Saved.' && (await rowOf()).state === '0', byAdmin.text);
  await call('records.state', { id, state: 1 });
  await type({ review_edits: '0' });

  // ---- Where the pencils are
  const setting = asked((await call('types.get', { id: typeId })).data.form)['params.change_in'];
  check('it is a setting of the content type', setting?.value === 'record' && setting.options.map(({ value }) => value).join() === 'none,record,both', JSON.stringify(setting));
  await type({ change_in: 'both' });
  const name = (await rowOf()).title;
  for (const layout of ['cards', 'rows', 'table']) {
    await call('apps.save', { id: appId, values: { params: { list_layout: layout } } });
    const [page, open] = await Promise.all([author, guest].map((who) => who.go(listUrl)));
    clean(`a list with pencils: ${layout}`, page);
    const found = Object.keys(pencils(page));
    check(`in a list they say which record: ${layout}`, found.length > 0 && found.every((one) => one.endsWith(`: ${name}`)), found.join());
    check(`and guests get none: ${layout}`, open.status === 200 && !Object.keys(pencils(open)).length);
  }
  await type({ change_in: 'none' });
  const pages = await Promise.all([author.go(recordUrl(id)), author.go(listUrl)]);
  check('they can be switched off', pages.every((page) => page.status === 200 && !Object.keys(pencils(page)).length));
  await refused(id, { 'everything, when it is switched off': [() => change(author, id, 'fields.city', 'Sale'), 403] });
  await submit(ids, author, { 'fields.city': 'Sale' }, `${formUrl}&id=${id}`, { id });
  check('control: the form still works', (await stateOf(id)).answers.city === 'Sale', (await stateOf(id)).all);
}

// Drafts: what somebody fills in is kept until it is saved, for nobody else, and never longer than needed.
import { png } from '../lib/files.mjs';
import { asked } from '../lib/settings.mjs';
import { sql } from '../lib/cli.mjs';

const PNG = png(400, 300);

export default async function (w) {
  const { site, base, check, clean, call, submit, guest, stamp, upload, formIn } = w;
  const ids = await w.homes('Drafts');
  const { appId, typeId, formUrl } = ids;
  const photo = (await w.field(typeId, 'image', 'Photo')).data.id;
  await w.field(typeId, 'html', 'Story');
  const [author, other, admin] = await Promise.all(['author1', 'author2', 'admin'].map((name) => w.person(name)));

  /** What the page of a form knows. */
  const open = async (who, url = formUrl) => formIn(await who.go(url));
  /** Sends a draft like the page does; answers by path. */
  async function keep(who, answers, { url = formUrl, token, with: more = {}, body = {} } = {}) {
    const page = await open(who, url);
    const data = structuredClone(page?.form.values ?? {});
    for (const [path, value] of Object.entries(answers)) {
      const [first, name] = path.split(/\.(.*)/s);
      if (name === undefined) data[first] = value; else (data[first] ??= {})[name] = value;
    }
    const sent = await who.go('index.php?option=com_joomcck&task=record.draft&format=json', {
      method: 'POST', headers: { 'X-CSRF-Token': token ?? page?.send.token ?? await who.readToken('') },
      body: new URLSearchParams({ app_id: appId, type_id: typeId, ...page?.send.with, ...more, data: JSON.stringify(data), ...body }),
    });
    let answer = {};
    try { answer = JSON.parse(sent.text); } catch { /* an error page */ }
    return { status: sent.status, ...answer, raw: sent.text };
  }
  const drop = (who, more = {}) => keep(who, {}, { ...more, body: { drop: '1' } });
  const count = async (where = `app_id=${appId}`) => Number(await sql(site, `select count(*) from jc7_joomcck_drafts where ${where}`));
  const stored = async () => JSON.parse(await sql(site, `select to_base64(answers) from jc7_joomcck_drafts where app_id=${appId} order by id desc limit 1`).then((text) => Buffer.from(text.replaceAll('\\n', ''), 'base64').toString()));

  // ---- A new record
  const first = await open(author);
  check('the form of somebody who is logged in keeps drafts', first.draft?.url.includes('record.draft') && !first.draft.found, JSON.stringify(first.draft));
  const kept = await keep(author, { title: 'Half a house', 'fields.city': 'A city with a name that is much longer than forty letters', 'fields.price': 'cheap', 'fields.kind': ['flat'], 'fields.story': '<p>Once</p><script>alert(1)</script>', version: '7', captcha: 'x' });
  check('a draft is taken as it is, also with mistakes, and the page hears when', kept.status === 200 && /^Draft kept at \d\d:\d\d$/.test(kept.data), kept.raw);
  const back = await author.go(formUrl);
  const again = formIn(back);
  clean('a form with a draft', back);
  check('it is in the form the next time', again.form.values.title === 'Half a house' && again.form.values.fields.price === 'cheap' && again.form.values.fields.kind.join() === 'flat' && again.form.values.fields.city.endsWith('letters'), JSON.stringify(again.form.values));
  check('with a note, and a way to start again', again.draft.found?.isOpen === true && again.draft.found.isNew && again.draft.found.text.startsWith('This is what you filled in on '), JSON.stringify(again.draft));
  const inside = await stored();
  check('texts are cleaned as when they are saved', inside.fields.story === '<p>Once</p>' || !inside.fields.story.includes('<script'), inside.fields.story);
  check('the check for people and the version stay out of it', !('captcha' in inside) && !('version' in inside), Object.keys(inside).join());
  check('nobody else gets it', (await open(other)).form.values.title === '' && (await open(admin)).form.values.title === '');
  await keep(author, { title: 'Half a home' });
  check('the next one takes its place', await count() === 1 && (await open(author)).form.values.title === 'Half a home');
  check('a draft is no record', !(await guest.go(ids.listUrl)).text.includes('Half a home') && !(await author.go(ids.listUrl)).text.includes('Half a home'));

  // ---- What it may hold
  check('control: there is a field that authors are not asked', !('fields.secret' in again.form.inputs) && 'fields.secret' in (await open(admin)).form.inputs);
  await keep(author, { title: 'Half a home', 'fields.secret': 'gold', 'fields.strange': 'x', state: '1', access: '6', strange: { deep: [1] } });
  const only = await stored();
  check('only what the form asks for is kept', !('secret' in only.fields) && !('strange' in only.fields) && !('state' in only) && !('access' in only) && !('strange' in only), JSON.stringify(only));
  await keep(admin, { title: 'Of the boss', 'fields.secret': 'gold' });
  await sql(site, `update jc7_joomcck_drafts a join jc7_joomcck_drafts b on b.app_id=a.app_id and b.id<>a.id set a.answers=b.answers where a.app_id=${appId} and a.answers like '%Half a home%'`);
  const lost = await author.go(formUrl);
  check('who may not fill in a field any more does not get its answer back', formIn(lost).form.values.title === 'Of the boss' && !lost.text.includes('gold'));
  await Promise.all([drop(admin), drop(author)]);
  check('people can forget it', await count() === 0 && (await open(author)).form.values.title === '' && !(await open(author)).draft.found);

  // ---- Saving ends it
  await keep(author, { title: 'Soon saved' });
  const bad = await submit(ids, author, { title: 'Soon saved', 'fields.city': '' });
  check('a form that is refused keeps its draft', bad.status === 422 && await count() === 1, bad.text);
  const saved = await submit(ids, author, { title: 'Now saved', 'fields.city': 'Rabat' });
  check('a record that is saved has no draft any more', saved.text.includes('Now saved') && await count() === 0);
  const id = Number(saved.url.match(/(\d+)-now-saved/)?.[1] ?? 0);
  check('control: the record has a number', id > 0, saved.url);

  // ---- A record that is there already
  const editUrl = `${formUrl}&id=${id}`;
  const edit = { url: editUrl, with: { id } };
  check('a change is kept too', (await keep(author, { title: 'Changed a bit' }, edit)).status === 200 && await count(`record_id=${id}`) === 1);
  const offered = await open(author, editUrl);
  check('its form shows the record, and offers the draft', offered.form.values.title === 'Now saved' && offered.draft.found?.isOpen === false && offered.draft.found.text.startsWith('You changed this on ') && !offered.draft.found.text.includes('after that'), JSON.stringify(offered.draft));
  const resumed = await open(author, new URL(offered.draft.found.go, base).href);
  check('and puts it in the form when asked', resumed.form.values.title === 'Changed a bit' && resumed.draft.found.isOpen && !resumed.draft.found.back.includes('draft=1'), JSON.stringify(resumed.draft));
  check('the record itself is as it was', (await guest.go(`index.php?option=com_joomcck&view=record&id=${id}`)).text.includes('Now saved'));
  check('a new record has another draft', (await open(author)).form.values.title === '');
  await submit(ids, admin, { title: 'Changed by the boss' }, editUrl, { id });
  check('somebody else can save meanwhile, and my draft stays', await count(`record_id=${id}`) === 1);
  const later = await open(author, editUrl);
  check('the note says that the record was changed since then', later.form.values.title === 'Changed by the boss' && later.draft.found.text.endsWith('The record was changed after that.'), later.draft.found?.text);
  const careful = await submit(ids, author, {}, `${editUrl}&draft=1`, { id });
  check('saving the draft says it once more', careful.status === 422 && 'version' in careful.errors && careful.version !== undefined, careful.text);
  const page = await open(author, `${editUrl}&draft=1`);
  check('and then counts', page.form.values.title === 'Changed a bit' && (await submit(ids, author, { version: careful.version }, `${editUrl}&draft=1`, { id })).text.includes('Changed a bit') && await count(`record_id=${id}`) === 0);

  // ---- Every form has its own
  const quick = (await call('forms.add', { typeId, title: `Quick ${stamp}`, from: 'main' })).data?.alias;
  await keep(author, { title: 'In the quick one' }, { url: `${formUrl}&form=${quick}` });
  check('another form has a draft of its own', (await open(author, `${formUrl}&form=${quick}`)).form.values.title === 'In the quick one' && (await open(author)).form.values.title === '');
  await drop(author, { url: `${formUrl}&form=${quick}` });

  // ---- Who may not
  const before = await count();
  check('guests have no drafts', !(await guest.go(formUrl)).text.includes('record.draft') && [403, 404].includes((await keep(guest, { title: 'Guest' })).status));
  await call('types.save', { id: typeId, values: { params: { submit_access: '1' } } });
  const open1 = await open(guest);
  check('also not where they may add records', open1 !== null && open1.draft === undefined && (await keep(guest, { title: 'Guest' })).status === 403, JSON.stringify(open1?.draft));
  await call('types.save', { id: typeId, values: { params: { submit_access: '2' } } });
  const forged = await keep(author, { title: 'x' }, { token: 'a'.repeat(32) });
  check('a draft needs the token of the session', forged.status === 403 && forged.token?.length === 32, forged.raw);
  check('and the right to change the record', (await keep(other, { title: 'Mine now' }, { with: { id } })).status === 403 && (await drop(other, { with: { id } })).status === 403);
  check('a record nobody knows has none', (await keep(author, { title: 'x' }, { with: { id: 99999999 } })).status === 404);
  check('nothing of that was kept', await count() === before);
  await keep(author, { title: 'Before' });
  await call('types.save', { id: typeId, values: { params: { drafts: '0' } } });
  const off = await open(author);
  check('without drafts nothing is kept or shown', off.draft === undefined && off.form.values.title === '' && (await keep(author, { title: 'After' })).status === 403);
  await call('types.save', { id: typeId, values: { params: { drafts: '1' } } });
  check('control: with them it is there again', (await open(author)).form.values.title === 'Before');
  await drop(author);

  // ---- Uploads
  const send = async (title) => {
    const one = await upload(author, { ids, field: photo, name: `${title}.png`, bytes: PNG });
    await keep(author, { title, 'fields.photo': [{ file: one.id }] });
    return one.id;
  };
  const alive = async (file) => Number(await sql(site, `select count(*) from jc7_joomcck_files where id=${file}`)) === 1;
  const age = (file) => sql(site, `update jc7_joomcck_files set created=date_sub(utc_timestamp(), interval 3 day) where id=${file}`);
  const somebodySaves = (title) => submit(ids, admin, { title, 'fields.city': 'Fes' });
  const [one, loose] = [await send('With a photo'), (await upload(author, { ids, field: photo, name: 'loose.png', bytes: PNG })).id];
  await Promise.all([age(one), age(loose)]);
  await somebodySaves('Tidy');
  check('a picture in a draft stays longer than one nobody saved', await alive(one) && !await alive(loose));
  const seen = await open(author);
  check('and is shown in the form', seen.form.inputs['fields.photo'].props.files[one]?.name === 'With a photo.png', JSON.stringify(seen.form.inputs['fields.photo'].props.files));
  await keep(other, { title: 'Stolen', 'fields.photo': [{ file: one }] });
  check('nobody can hold on to a file of somebody else', (await open(other)).form.inputs['fields.photo'].props.files[one] === undefined && Number(await sql(site, `select d.user_id=f.created_by from jc7_joomcck_files f join jc7_joomcck_drafts d on d.id=f.draft_id where f.id=${one}`)) === 1);
  await drop(other);
  const done = await submit(ids, author, { 'fields.city': 'Fes' });
  check('it is in the record that is saved', done.text.includes('With a photo') && await sql(site, `select concat(state, ' ', draft_id, ' ', record_id>0) from jc7_joomcck_files where id=${one}`) === '2 0 1', await sql(site, `select concat(state, ' ', draft_id, ' ', record_id) from jc7_joomcck_files where id=${one}`));
  const two = await send('Not wanted');
  await age(two);
  await drop(author);
  await somebodySaves('Tidy again');
  check('without the draft it goes', !await alive(two));

  // ---- How long, how many, how much
  await keep(author, { title: 'Old' });
  await sql(site, `update jc7_joomcck_drafts set modified=date_sub(utc_timestamp(), interval 31 day) where app_id=${appId}`);
  check('after a month nobody gets it back', (await open(author)).form.values.title === '');
  await keep(other, { title: 'Somebody else' });
  check('and it is deleted', await count() === 1);
  await sql(site, `insert into jc7_joomcck_drafts (user_id, record_id, app_id, type_id, form, answers, modified) with recursive n as (select 1 i union all select i+1 from n where i<60) select (select id from jc7_users where username='author2'), 0, ${appId}, ${typeId}, concat('many', i), '{}', date_sub(utc_timestamp(), interval i hour) from n`);
  await keep(other, { title: 'One more' });
  check('one person has fifty at most, the newest ones', await count(`user_id=(select id from jc7_users where username='author2')`) === 50 && (await open(other)).form.values.title === 'One more');
  await sql(site, `delete from jc7_joomcck_drafts where app_id=${appId}`);
  const long = await keep(author, { title: 'Long', 'fields.about': 'x'.repeat(2_100_000) });
  check('a draft that is far too long is refused', long.status === 413 && await count() === 0, long.raw);

  const settings = asked((await call('types.get', { id: typeId })).data.form);
  check('drafts are a setting of the content type', settings['params.drafts']?.value === '1', JSON.stringify(settings['params.drafts']));
}

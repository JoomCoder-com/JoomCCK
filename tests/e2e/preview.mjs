// The preview of a form: the page the record will have, for nobody else, and nothing is saved.
import { png } from '../lib/files.mjs';
import { asked } from '../lib/settings.mjs';
import { sql } from '../lib/cli.mjs';

const GOOD = {
  title: 'House & garden', 'fields.city': 'Rabat', 'fields.about': 'First line\nSecond line', 'fields.price': '1250.5', 'fields.garden': '1',
  'fields.kind': ['house', 'room'], 'fields.contact': 'info@example.org', 'fields.website': 'https://example.org/a?b=1&c=2',
  'fields.story': '<p>Once <strong>upon</strong></p><script>alert(1)</script>',
};
/** The part of a page that is about the record, without what changes from one request to the next. */
const recordOf = (text) => text.match(/<article class="com-joomcck[\s\S]*?<\/article>/)?.[0] ?? '';
const fieldsOf = (text) => recordOf(text).match(/<dl class="jcck-fields">[\s\S]*?<\/dl>/)?.[0] ?? '';

export default async function (w) {
  const { site, check, clean, call, submit, guest, upload, formIn, stamp } = w;
  const ids = await w.homes('Previews');
  const { appId, typeId, formUrl } = ids;
  const photo = (await w.field(typeId, 'image', 'Photo')).data.id;
  await w.field(typeId, 'html', 'Story');
  // Only Super Users see it.
  await w.field(typeId, 'text', 'For the office', { access_view: '6' });
  const [author, other, admin] = await Promise.all(['author1', 'author2', 'admin'].map((name) => w.person(name)));

  async function preview(who, answers, { url = formUrl, token, with: more = {} } = {}) {
    const page = formIn(await who.go(url));
    const data = structuredClone(page?.form.values ?? {});
    for (const [path, value] of Object.entries(answers)) {
      const [first, name] = path.split(/\.(.*)/s);
      if (name === undefined) data[first] = value; else (data[first] ??= {})[name] = value;
    }
    const sent = await who.go('index.php?option=com_joomcck&task=record.preview&tmpl=component', {
      method: 'POST', headers: { 'X-CSRF-Token': token ?? page?.send.token ?? await who.readToken('') },
      body: new URLSearchParams({ app_id: appId, type_id: typeId, ...page?.send.with, ...more, data: JSON.stringify(data) }),
    });
    let answer = {};
    try { answer = JSON.parse(sent.text); } catch { /* a page */ }
    return { ...sent, ...answer };
  }
  const count = async () => Number(await sql(site, `select count(*) from jc7_joomcck_records where app_id=${appId}`));

  // ---- A new record
  const form = formIn(await author.go(formUrl));
  check('a form has a preview', form.preview?.includes('record.preview'), form.preview);
  const seen = await preview(author, { ...GOOD, 'fields.secret': 'gold', tags: [`fresh ${stamp}`] });
  clean('a preview', seen);
  check('it is a page of its own, without menus', seen.status === 200 && recordOf(seen.text) !== '' && !seen.text.includes('<header class="header') && !/<nav\b/.test(seen.text), seen.text);
  check('nobody keeps a copy of it', /no-store/.test(seen.headers?.get?.('cache-control') ?? seen.headers?.['cache-control'] ?? ''), JSON.stringify(seen.headers ?? null));
  check('nothing is saved', await count() === 0 && await sql(site, `select count(*) from jc7_joomcck_tags where title='fresh ${stamp}'`) === '0');
  check('nobody can add to it what the form does not ask', !seen.text.includes('gold'));
  check('texts are cleaned as when they are saved', seen.text.includes('<strong>upon</strong>') && !recordOf(seen.text).includes('<script'));
  check('it says nothing is left out', !seen.text.includes('Left out'));
  const saved = await submit(ids, author, GOOD);
  const id = Number(saved.url.match(/(\d+)-house-garden/)?.[1] ?? 0);
  check('control: the record has a number', id > 0, saved.url);
  // As others see it: the author can change the answers there.
  const shown = await guest.go(`index.php?option=com_joomcck&view=record&id=${id}`);
  check('the fields look as they do after saving', fieldsOf(seen.text) !== '' && fieldsOf(seen.text) === fieldsOf(shown.text), `${fieldsOf(seen.text)} | ${fieldsOf(shown.text)}`);
  check('the title too', seen.text.includes('<h1 class="jcck-title">House &amp; garden</h1>') && saved.text.includes('<h1 class="jcck-title">House &amp; garden</h1>'));

  // ---- Mistakes
  const wrong = await preview(author, { ...GOOD, title: '', 'fields.city': '', 'fields.website': 'javascript:alert(1)', 'fields.price': 'cheap', 'fields.kind': ['castle'] });
  clean('a preview with mistakes', wrong);
  const note = wrong.text.match(/Left out, because something is not right there: ([^<]*)/)?.[1] ?? '';
  check('mistakes do not stop it, and it says what is left out', wrong.status === 200 && ['City', 'Website', 'Price', 'Kind'].every((name) => note.includes(name)), note);
  check('what is wrong is not in it', !recordOf(wrong.text).includes('javascript:') && !recordOf(wrong.text).includes('cheap') && !recordOf(wrong.text).includes('castle') && recordOf(wrong.text).includes('Second line'));
  const script = await preview(author, { ...GOOD, title: 'A "quote" <img src=x onerror=alert(1)>', 'fields.city': '<b onclick=x>Fes</b>' });
  check('no code comes back from it', !/onerror|onclick/.test(recordOf(script.text)), recordOf(script.text));

  // ---- A record that is there already
  const editUrl = `${formUrl}&id=${id}`;
  const recordUrl = `index.php?option=com_joomcck&view=record&id=${id}`;
  const version = () => sql(site, `select version from jc7_joomcck_records where id=${id}`);
  const before = await version();
  const changed = await preview(author, { title: 'Changed house', 'fields.city': 'Fes' }, { url: editUrl });
  check('a change is shown', recordOf(changed.text).includes('Changed house') && recordOf(changed.text).includes('Fes') && recordOf(changed.text).includes('Second line'));
  check('and the record stays as it is', (await guest.go(recordUrl)).text.includes('House &amp; garden') && await version() === before);
  const real = await admin.go(recordUrl);
  check('control: its real page has the buttons', real.text.includes('record.trash') && /class="jcck-button" href/.test(real.text));
  const bossy = await preview(admin, {}, { url: editUrl });
  check('nothing can be done with a preview', recordOf(bossy.text) !== '' && !/<form|class="jcck-button"/.test(recordOf(bossy.text)), recordOf(bossy.text));
  check('search engines get no address from it', !changed.text.includes('rel="canonical"') && real.text.includes('rel="canonical"'));
  await submit(ids, admin, { 'fields.for_the_office': 'Not for authors' }, editUrl, { id });
  const [forAuthor, forAdmin] = await Promise.all([author, admin].map((who) => preview(who, { 'fields.about': 'x' }, { url: editUrl })));
  check('people do not read in it what they may not see', recordOf(forAuthor.text) !== '' && !forAuthor.text.includes('Not for authors') && !forAuthor.text.includes('For the office'));
  check('control: others do', recordOf(forAdmin.text).includes('Not for authors'));

  // ---- Who may not
  check('others have no preview of my record', (await preview(other, { title: 'x' }, { with: { id } })).status === 403);
  check('guests have none where they can not add records', [403, 404].includes((await preview(guest, GOOD)).status));
  check('a record nobody knows has none', (await preview(author, {}, { with: { id: 99999999 } })).status === 404);
  const forged = await preview(author, GOOD, { token: 'a'.repeat(32) });
  check('it needs the token of the session', forged.status === 403 && forged.token?.length === 32 && !forged.text.includes('House'), forged.text);
  const opened = await author.go('index.php?option=com_joomcck&task=record.preview&tmpl=component&app_id=' + appId + '&type_id=' + typeId + '&data=%7B%22title%22%3A%22In%20a%20link%22%7D');
  check('a link can not open one', opened.status === 403 && !opened.text.includes('In a link'), opened.text);

  // ---- Approval
  await call('types.save', { id: typeId, values: { params: { autopublish: '0' } } });
  check('it says when a record will wait for approval', recordOf((await preview(author, GOOD)).text).includes('jcck-badge-warning') && !recordOf((await preview(admin, GOOD)).text).includes('jcck-badge-warning'));
  await call('types.save', { id: typeId, values: { params: { autopublish: '1' } } });

  // ---- Files
  const one = await upload(author, { ids, field: photo, name: 'Sea.png', bytes: png(400, 300) });
  const withPhoto = await preview(author, { ...GOOD, 'fields.photo': [{ file: one.id }] });
  clean('a preview with a picture', withPhoto);
  const src = recordOf(withPhoto.text).match(/<img[^>]*src="([^"]+)"/)?.[1].replaceAll('&amp;', '&') ?? '';
  check('a picture that was just sent is in it', src.includes(`id=${one.id}`), src);
  const [mine, theirs] = await Promise.all([author, other].map((who) => who.go(new URL(src, `http://localhost/${site}/`).href)));
  check('only the person who sent it gets the picture', mine.status === 200 && theirs.status === 404, `${mine.status} ${theirs.status}`);
  check('the file still waits for a record', await sql(site, `select concat(state, ' ', record_id) from jc7_joomcck_files where id=${one.id}`) === '1 0', await sql(site, `select concat(state, ' ', record_id) from jc7_joomcck_files where id=${one.id}`));
  check('nobody sees the file of somebody else in a preview', !recordOf((await preview(other, { ...GOOD, 'fields.photo': [{ file: one.id }] })).text).includes('<img'));

  // ---- The setting
  await call('types.save', { id: typeId, values: { params: { preview: '0' } } });
  check('a content type can do without', formIn(await author.go(formUrl)).preview === undefined && (await preview(author, GOOD)).status === 403);
  await call('types.save', { id: typeId, values: { params: { preview: '1' } } });
  check('control: with it, it is there again', (await preview(author, GOOD)).status === 200);
  const settings = asked((await call('types.get', { id: typeId })).data.form);
  check('it is a setting of the content type', settings['params.preview']?.value === '1', JSON.stringify(settings['params.preview']));
  check('after all that there is one record', await count() === 1);
}

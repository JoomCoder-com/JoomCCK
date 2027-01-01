// What is around the questions of a form: its heading, a text for guests, and the buttons with what they do.
import { sql } from '../lib/cli.mjs';
import { png } from '../lib/files.mjs';
import { asked, changed } from '../lib/settings.mjs';

export default async function (w) {
  const { site, base, check, clean, call, submit, guest, formIn, upload, rows, stamp, draw } = w;
  const [admin, author, member] = await Promise.all(['admin', 'author1', 'member1'].map((name) => w.person(name)));
  const ids = await w.homes('Frame');
  const { appId, typeId, formUrl } = ids;
  const get = async (alias = 'main') => (await call('forms.get', { typeId, alias })).data;
  const set = async (params, alias = 'main', more = {}) => {
    const { settings } = await get(alias);
    return call('forms.save', { typeId, alias, values: changed(settings, { ...more, ...Object.fromEntries(Object.entries(params).map(([name, value]) => [`params.${name}`, value])) }) });
  };
  const at = (page) => decodeURIComponent(page.url.replace(base, ''));
  const said = (page) => JSON.parse(page.text.match(/"joomla\.messages":(\[.*?\}\])/)?.[1] ?? '[]').flatMap((one) => Object.values(one).flat()).join(' | ');
  const heading = (page) => page.text.match(/<h1 class="jcck-title">([^<]*)<\/h1>/)?.[1] ?? '';
  const buttonsOf = (page) => (formIn(page)?.buttons ?? []).map(({ is, text }) => is + (text && `:${text}`)).join();
  const idOf = async (title) => Number(await sql(site, `select ifnull(max(id),0) from jc7_joomcck_records where app_id=${appId} and title='${title}'`));
  const count = async () => Number(await sql(site, `select count(*) from jc7_joomcck_records where app_id=${appId}`));
  const editUrl = (id, more = '') => `${formUrl}&id=${id}${more}`;
  const edit = (who, id, values, then, more = '') => submit(ids, who, values, editUrl(id, more), { id: String(id), ...(then ? { then } : {}) });

  // ---- Heading and text for guests
  const first = await admin.go(formUrl);
  check('by itself a form says what it adds, and has three buttons below it', heading(first).includes(`Home ${stamp}`), heading(first));
  check('the three usual buttons', buttonsOf(first) === 'save,preview,cancel' && formIn(first).place === 'below', `${buttonsOf(first)} ${formIn(first)?.place}`);
  const questions = asked((await get()).settings);
  check('the main form has these settings', ['heading', 'heading_text', 'guests_text', 'buttons', 'buttons_place'].every((name) => `params.${name}` in questions), Object.keys(questions).join());
  check('an own heading needs a text', 'params.heading_text' in ((await set({ heading: 'own' })).errors ?? {}));
  const own = await set({ heading: 'own', heading_text: 'Sell & rent a <i>home</i>', guests_text: '<p>You can <b>not</b> change it later.</p><script>alert(1)</script><p onclick="x()">Really</p>' });
  check('heading and text are saved', own.status === 200, own.raw);
  const page = await admin.go(formUrl);
  clean('form with an own heading', page);
  check('the page has the own heading, as text', heading(page) === 'Sell &amp; rent a home' && page.text.includes('<title>Sell &amp; rent a home'), `${heading(page)} ${page.text.match(/<title>[^<]*/)?.[0]}`);
  check('people who are signed in do not read the text for guests', !page.text.includes('jcck-form-note'));
  await call('types.save', { id: typeId, values: { title: `Home ${stamp}`, state: '1', params: { submit_access: '1', autopublish: '1', review_edits: '0', default_access: '1' } } });
  const shown = await draw('forms', { typeId, alias: 'main', layout: (await get()).layout, appId });
  check('the preview of the builder has both', shown.data?.title === 'Sell & rent a home' && shown.data.note.includes('<b>not</b>'), shown.raw);
  check('without scripts', !/script|onclick/i.test(shown.data?.note ?? 'script'), shown.data?.note);
  const tried = await draw('forms', { typeId, alias: 'main', layout: (await get()).layout, appId, values: changed((await get()).settings, { 'params.heading': 'none', 'params.guests_text': '<p>New<img src=x onerror=alert(1)></p>', 'params.buttons': [{ does: 'another', text: 'Next & <b>one</b>' }], 'params.buttons_place': 'both' }) });
  check('also with settings that are not saved yet', tried.data?.title === '' && tried.data.note.includes('New') && !tried.data.note.includes('onerror') && tried.data.buttons.length === 1 && tried.data.buttons[0].text === 'Next & one' && tried.data.place === 'both', tried.raw);
  check('and those stay unsaved', heading(await admin.go(formUrl)) === 'Sell &amp; rent a home');
  await set({ heading: 'none', guests_text: '' });
  const none = await admin.go(formUrl);
  check('a form can have no heading', !none.text.includes('<h1 class="jcck-title"') && none.text.includes(`Home ${stamp}`), heading(none));
  await set({ heading: '' });

  // ---- Which buttons
  check('a list of buttons needs one that saves', (await set({ buttons: [{ does: 'cancel', text: '' }, { does: 'copy', text: '' }] })).status === 422);
  check('a button nobody knows is refused', (await set({ buttons: [{ does: 'save', text: '' }, { does: 'delete', text: '' }] })).status === 422);
  const all = await set({ buttons: [{ does: 'stay', text: '' }, { does: 'another', text: 'One more' }, { does: 'copy', text: '' }, { does: 'save', text: 'COM_JOOMCCK_SAVED' }, { does: 'cancel', text: 'Back' }], buttons_place: 'both' });
  check('buttons are saved', all.status === 200, all.raw);
  const fresh = await admin.go(formUrl);
  clean('form with own buttons', fresh);
  check('a new record has no "save as copy"', buttonsOf(fresh) === 'stay,another:One more,save:Saved.,cancel:Back' && formIn(fresh).place === 'both', buttonsOf(fresh));

  // ---- What they do
  const title = `Blue house ${stamp}`;
  const stayed = await submit(ids, member, { title, 'fields.city': 'Fes' }, formUrl, { then: 'stay' });
  const blue = await idOf(title);
  check('save and continue: the form of the record', formIn(stayed)?.form.values.title === title && /edit|form|id=/.test(at(stayed)) && said(stayed) === 'Saved.', `${at(stayed)} ${said(stayed)} ${stayed.text.slice(0, 120)}`);
  check('there it can be copied', buttonsOf(stayed).split(',').includes('copy'), buttonsOf(stayed));
  const again = await submit(ids, member, { title: `Red house ${stamp}`, 'fields.city': 'Fes' }, formUrl, { then: 'another' });
  check('save and add another: the empty form', formIn(again)?.form.values.title === '' && said(again) === 'Saved.', `${at(again)} ${said(again)}`);
  const usual = await submit(ids, member, { title: `Green house ${stamp}`, 'fields.city': 'Fes' }, formUrl, { then: 'delete' });
  check('control: what nobody knows is a usual save', usual.text.includes('jcck-record') && said(usual) === 'Saved.', at(usual));
  await set({ after: 'list' });
  const list = await submit(ids, member, { title: `Grey house ${stamp}`, 'fields.city': 'Fes' });
  const over = await submit(ids, member, { title: `Pink house ${stamp}`, 'fields.city': 'Fes' }, formUrl, { then: 'stay' });
  check('a button decides before the setting "People go to"', at(list).includes('/records/') || at(list).includes('view=records') ? formIn(over)?.form.values.title === `Pink house ${stamp}` : false, `${at(list)} ${at(over)}`);
  await set({ after: '' });
  const visitor = w.visitor();
  const byGuest = await visitor.go(formUrl);
  if (formIn(byGuest)) check('guests are not offered to go on with it', buttonsOf(byGuest) === 'another:One more,save:Saved.,cancel:Back', buttonsOf(byGuest));
  else check('guests may not add here', byGuest.url.includes('login'), byGuest.url);

  // ---- Save as copy
  const before = await count();
  const copied = await edit(member, blue, { 'fields.city': 'Tetouan' }, 'copy');
  const twin = await idOf(`Blue house ${stamp} (2)`);
  check('a copy is a new record with these answers', twin > blue && await count() === before + 1 && formIn(copied)?.form.values.fields.city === 'Tetouan', `${twin} ${at(copied)} ${copied.text.slice(0, 200)}`);
  check('people read that and change the copy now', said(copied).startsWith('Saved as a copy.') && at(copied).includes(String(twin)), `${said(copied)} ${at(copied)}`);
  check('the first record stays as it was', formIn(await member.go(editUrl(blue)))?.form.values.fields.city === 'Fes');
  const addresses = (await sql(site, `select group_concat(alias order by id) from jc7_joomcck_records where id in (${blue},${twin})`)).split(',');
  check('both have an own address', addresses.length === 2 && addresses[0] !== addresses[1], addresses.join());
  await edit(member, blue, { title: `Other ${stamp}` }, 'copy');
  check('another title stays as it was typed', await idOf(`Other ${stamp}`) > twin);
  const wrong = await edit(member, blue, { title: '' }, 'copy');
  check('mistakes are found like in every new record', Object.keys(wrong.errors ?? {}).join() === 'title', wrong.text);
  const now = await count();
  const strange = await edit(author, blue, {}, 'copy');
  check('nobody copies a record they may not change', strange.status === 403 && await count() === now, `${strange.status} ${strange.text.slice(0, 120)}`);

  // ---- Its files
  const picture = (await w.field(typeId, 'image', 'Cover')).data.id;
  const put = (bytes) => upload(member, { ids, field: picture, name: 'house.png', bytes, record: blue });
  const one = await put(png(60, 40));
  await edit(member, blue, rows('cover', [{ file: one.id }]));
  const files = async (record) => (await sql(site, `select concat_ws('|',id,state,path) from jc7_joomcck_files where record_id=${record} and state=2`)).split(/\r?\n/).filter(Boolean).map((row) => row.split('|'));
  const [[mine, , path]] = await files(blue);
  await edit(member, blue, { title: `With picture ${stamp}` }, 'copy');
  const pictured = await idOf(`With picture ${stamp}`);
  const [theirs] = await files(pictured);
  check('a copy has files of its own', theirs && theirs[0] !== mine && theirs[2] !== path, JSON.stringify([mine, path, theirs]));
  check('and the first record keeps its files', (await files(blue)).map(([id]) => id).join() === mine);
  const images = async (who, id) => [...(await who.go(`index.php?option=com_joomcck&view=record&id=${id}`)).text.matchAll(/<img[^>]+src="([^"]+)"/g)].map(([, src]) => src.replaceAll('&amp;', '&')).filter((src) => /picture|file/.test(src));
  const [src] = await images(guest, pictured);
  const sent = src ? await guest.go(new URL(src, base).href) : {};
  check('everybody sees the picture of the copy', sent.status === 200 && /image/.test(sent.headers.get('content-type')), `${src} ${sent.status}`);
  await edit(member, pictured, rows('cover', []));
  const [old] = await images(guest, blue);
  const still = old ? await guest.go(new URL(old, base).href) : {};
  check('without the picture in the copy, the first one is still there', still.status === 200 && (await files(pictured)).length === 0, `${old} ${still.status}`);
  const waiting = async () => Number(await sql(site, `select count(*) from jc7_joomcck_files where field_id=${picture} and state in (0,1)`));
  const waited = await waiting();
  const refused = await edit(member, blue, { title: '' }, 'copy');
  check('a copy that is refused leaves no files behind', refused.errors && await waiting() === waited, `${waited} ${await waiting()}`);

  // ---- Somebody else's file can't come along
  const other = await idOf(`Red house ${stamp}`);
  await edit(member, other, { ...rows('cover', [{ file: Number(mine) }]), title: `Thief ${stamp}` }, 'copy');
  const thief = await idOf(`Thief ${stamp}`);
  check('a file of another record does not come along', thief === 0 || (await files(thief)).length === 0, String(thief));

  // ---- Another form for changing records: a copy is made with the one for new records
  const quick = (await call('forms.add', { typeId, title: 'Change', from: 'main' })).data.alias;
  const small = await set({ by_link: '1', uses: 'edit', buttons: [{ does: 'copy', text: '' }, { does: 'another', text: '' }, { does: 'stay', text: '' }] }, quick, { title: 'Change', state: '1' });
  check('a form only for changes', small.status === 200, small.raw);
  const byLink = await edit(member, blue, { title: `By link ${stamp}` }, 'copy', `&form=${quick}`);
  check('copying works there too', await idOf(`By link ${stamp}`) > 0 && formIn(byLink)?.form.values.title === `By link ${stamp}`, `${at(byLink)} ${byLink.text.slice(0, 200)}`);
  check('and goes on in that form', formIn(byLink)?.send.with.form === quick, at(byLink));
  const next = await edit(member, blue, {}, 'another', `&form=${quick}`);
  check('adding another one opens the form for new records', formIn(next)?.form.values.title === '' && !formIn(next).send.with.form, `${at(next)} ${next.status}`);

  // ---- Who may not add
  await call('types.save', { id: typeId, values: { title: `Home ${stamp}`, state: '1', params: { submit_access: '6', autopublish: '1', review_edits: '0', default_access: '1' } } });
  const last = await member.go(editUrl(blue));
  check('who may not add records gets no buttons for that', formIn(last) ? buttonsOf(last) === 'stay,save:Saved.,cancel:Back' : false, `${buttonsOf(last)} ${last.status}`);
  const total = await count();
  const denied = await edit(member, blue, { title: `Denied ${stamp}` }, 'copy');
  check('and can not make a copy', denied.status === 403 && await count() === total, `${denied.status} ${denied.text.slice(0, 120)}`);
  await set({ buttons: [{ does: 'another', text: '' }] });
  check('a form can always be saved', buttonsOf(await member.go(editUrl(blue))) === 'save', buttonsOf(await member.go(editUrl(blue))));
}

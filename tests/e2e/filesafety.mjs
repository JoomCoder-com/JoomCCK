// Attacks on uploads and downloads. Each has a control that shows the same thing works when it is allowed.
import { existsSync, readFileSync } from 'node:fs';
import { decode } from '../lib/browser.mjs';
import { folderOf, sql } from '../lib/cli.mjs';
import { film, pdf, photo, png, sound } from '../lib/files.mjs';

export default async function (w) {
  const { site, check, guest, call, submit, stamp, upload, rows, visitor } = w;
  const [author, other, member, admin] = await Promise.all(['author1', 'author2', 'member1', 'admin'].map((name) => w.person(name)));
  const root = folderOf(site);
  const setUp = async (title, extra = {}, typeParams = {}) => {
    const made = await w.makeApp(`${title} ${stamp}`, {}, extra);
    const ids = { appId: made.data.id, typeId: made.data.types[0] };
    await call('types.save', { id: ids.typeId, values: { title: `${title} ${stamp}`, state: '1', params: { submit_access: '2', autopublish: '1', review_edits: '0', default_access: '1', ...typeParams } } });
    return ids;
  };
  const [ids, second] = [await setUp('Safe'), await setUp('Second')];
  const make = async (where, type, label, params = {}, extra = {}) => (await w.field(where.typeId, type, label, extra, params)).data.id;
  const field = {
    pic: await make(ids, 'image', 'Pic', { max_size: '0.2', download_access: '0' }),
    docs: await make(ids, 'file', 'Docs', { formats: 'pdf, txt, zip', max: '2', download_access: '2', zip: '1' }),
    song: await make(ids, 'audio', 'Song', { download_access: '0' }),
    film: await make(ids, 'video', 'Film', { upload_access: '6', link_access: '6', sites: ['youtube'] }),
    clip: await make(ids, 'video', 'Clip', { sites: ['youtube'], hosts: 'player.example.org' }),
    kept: await make(ids, 'file', 'Kept', { author_removes: '0' }),
    hidden: await make(ids, 'file', 'Hidden', { download_access: '1' }, { access_view: '6', access_edit: '6' }),
    away: await make(second, 'file', 'Away'),
  };
  const send = (who, name, file, bytes, more = {}) => upload(who, { ids: more.ids ?? ids, field: field[name], name: file, bytes, ...more });
  const open = (who, id, more = '') => who.go(`index.php?option=com_joomcck&task=file.open&id=${id}&format=raw${more}`);
  const picture = (who, id, size) => who.go(`index.php?option=com_joomcck&task=file.picture&id=${id}&size=${size}&format=raw`);
  const titled = (title, more) => ({ 'jform[title]': `${title} ${stamp}`, ...more });
  const refused = (page) => page.text.includes('jform[title]');

  // ---- Who can send
  const good = await send(author, 'docs', 'plan.pdf', pdf());
  check('control: an author sends a file', good.data?.done, good.raw);
  const strangers = await Promise.all([send(guest, 'docs', 'plan.pdf', pdf()), send(author, 'docs', 'plan.pdf', pdf(), { token: '0'.repeat(32) }), send(author, 'hidden', 'plan.pdf', pdf()), send(author, 'film', 'a.mp4', film()), send(author, 'away', 'plan.pdf', pdf()), send(author, 'docs', 'plan.pdf', pdf(), { more: { field_id: 999999 } })]);
  check('no file from a guest, without a token, or for a field one can not fill in', strangers.every((answer) => !answer.data && [403, 422].includes(answer.status)), strangers.map((answer) => `${answer.status} ${answer.raw.slice(0, 60)}`).join(' | '));
  const boss = await Promise.all([send(admin, 'hidden', 'plan.pdf', pdf()), send(admin, 'film', 'a.mp4', film())]);
  check('control: the same two fields take files from someone with access', boss.every((answer) => answer.data?.done), boss.map((answer) => answer.raw).join(' | '));

  // ---- What can be sent
  const php = Buffer.from('<?php echo 1; ?>');
  const files = {
    'shell.php': php, 'shell.pdf.php': pdf(), 'plan.pdf': Buffer.from('<html><script>alert(1)</script></html>'), 'x.pdf': php, 'page.html': Buffer.from('<p>x</p>'),
    'text.txt': Buffer.from('<!DOCTYPE html><html><body><script>alert(1)</script></body></html>'), 'empty.pdf': Buffer.alloc(0), '.pdf': php, 'plan': pdf(),
  };
  const bad = await Promise.all(Object.entries(files).map(async ([name, bytes]) => [name, await send(author, 'docs', name, bytes)]));
  check('programs, web pages and wrong contents are refused', bad.every(([, answer]) => answer.status === 422 && !answer.data?.done), bad.filter(([, answer]) => answer.status !== 422).map(([name, answer]) => `${name}: ${answer.status} ${answer.raw}`).join(' | '));
  const pictures = await Promise.all([send(author, 'pic', 'a.jpg', php), send(author, 'pic', 'a.png', photo(false)), send(author, 'pic', 'a.svg', Buffer.from('<svg xmlns="http://www.w3.org/2000/svg"/>')), send(author, 'pic', 'large.png', png(300, 300, true)), send(author, 'pic', 'a.pdf', pdf()), send(author, 'song', 'a.mp3', Buffer.from('<html>no sound</html>'))]);
  check('only real pictures and sounds, up to the size of the field', pictures.every((answer) => answer.status === 422), pictures.map((answer) => `${answer.status} ${answer.raw.slice(0, 80)}`).join(' | '));
  const pic = await send(author, 'pic', '..\\..\\evil/../a <b>.jpg', photo());
  check('control: a real picture, and nothing of a path stays in its name', pic.data?.name === 'a.jpg', pic.raw);

  // ---- Sending in parts
  const bytes = pdf('x'.repeat(3000));
  const raw = (who, offset, data, more) => upload(who, { ids, field: field.docs, name: 'parts.pdf', bytes: data, part: 1e6, more: { size: bytes.length, offset, ...more } });
  const begun = await who1();
  async function who1() {
    // The helper goes on until a file is complete, so the first part alone is sent by hand.
    const body = new FormData();
    for (const [key, value] of Object.entries({ app_id: ids.appId, type_id: ids.typeId, field_id: field.docs, id: 0, file_id: 0, name: 'parts.pdf', size: bytes.length, offset: 0 })) body.append(key, String(value));
    body.append('part', new Blob([bytes.subarray(0, 1000)]), 'part');
    return JSON.parse((await author.go('index.php?option=com_joomcck&task=file.upload&format=json', { method: 'POST', headers: { 'X-CSRF-Token': await author.readToken('') }, body })).text).data;
  }
  check('a part is not a file yet', begun?.done === false && begun.received === 1000 && (await open(author, begun.id)).status === 404, JSON.stringify(begun));
  const thief = await raw(other, 1000, bytes.subarray(1000), { file_id: begun.id });
  check('nobody adds to the file of someone else', thief.status === 422, thief.raw);
  const early = await submit(ids, author, titled('Early', rows('docs', [{ file: begun.id }])));
  check('an unfinished file can not be saved', refused(early), early.url);
  const tooMuch = await raw(author, 1000, Buffer.concat([bytes.subarray(1000), Buffer.from('more')]), { file_id: begun.id });
  check('more than announced is refused, and the file goes', tooMuch.status === 422 && (await sql(site, `select count(*) from jc7_joomcck_files where id=${begun.id}`)) === '0', tooMuch.raw);

  // ---- Whose file it is
  check('control: the uploader opens the file before saving', (await open(author, good.id)).status === 200);
  const early2 = await Promise.all([open(guest, good.id), open(other, good.id), open(admin, good.id), picture(other, pic.id, 'form')]);
  check('nobody else sees a file that is not saved', early2.every((page) => page.status === 404), early2.map((page) => page.status).join());
  const stolen = await submit(ids, other, titled('Stolen', rows('docs', [{ file: good.id }])));
  check('nobody saves the file of someone else', refused(stolen) && stolen.text.includes('is not there any more'), stolen.url);
  const wrongField = await submit(ids, author, titled('Wrong', rows('kept', [{ file: good.id }])));
  check('a file stays in the field it was sent to', refused(wrongField), wrongField.url);
  const kept = await send(author, 'kept', 'keep.txt', Buffer.from('Keep me'));
  const sound1 = await send(author, 'song', 'a.mp3', sound('One', 'Two'));
  const all = { ...rows('docs', [{ file: good.id, name: 'evil.html', size: 1, title: 'x', width: 9 }]), ...rows('pic', [{ file: pic.id }]), ...rows('song', [{ file: sound1.id }]), ...rows('kept', [{ file: kept.id }]) };
  const saved = await submit(ids, author, titled('Own', all));
  check('control: the uploader saves it, and the name in the form is ignored', saved.text.includes('Saved.') && saved.text.includes('plan.pdf') && !saved.text.includes('evil.html'), saved.text.match(/alert[\s\S]{0,300}/)?.[0]);
  const twice = await submit(ids, author, titled('Twice', rows('docs', [{ file: good.id }])));
  check('a file belongs to one record only', refused(twice), twice.url);
  const third = [await send(author, 'docs', '1.txt', Buffer.from('1')), await send(author, 'docs', '2.txt', Buffer.from('2')), await send(author, 'docs', '3.txt', Buffer.from('3'))];
  const many = await submit(ids, author, titled('Many', rows('docs', third.map((file) => ({ file: file.id })))));
  check('more files than allowed are refused', many.text.includes('Add 2 files or fewer.'), many.url);

  // ---- Who can open and download
  const id = (await call('records.list', { appId: ids.appId, search: 'Own' })).data.items[0].id;
  const recordUrl = `index.php?option=com_joomcck&view=record&id=${id}&app_id=${ids.appId}`;
  const page = (await guest.go(recordUrl)).text;
  check('control: a member of the level downloads', (await open(member, good.id, '&download=1')).status === 200 && (await member.go(recordUrl)).text.includes(`id=${good.id}`));
  check('others get no file and no link to it', (await open(guest, good.id)).status === 403 && (await open(guest, good.id, '&download=1')).status === 403 && page.includes('plan.pdf') && !new RegExp(`id=${good.id}\\b`).test(page), (await open(guest, good.id)).status);
  check('sound plays, but is not for downloading', (await open(guest, sound1.id)).status === 200 && (await open(guest, sound1.id, '&download=1')).status === 403);
  check('a picture shows in its sizes only', (await picture(guest, pic.id, 'record')).status === 200 && (await picture(guest, pic.id, 'huge')).status === 404 && (await open(guest, pic.id)).status === 403);
  const zip = (who) => who.go(`index.php?option=com_joomcck&task=file.zip&record=${id}&field=${field.docs}&format=raw`);
  check('the same for the ZIP file', (await zip(guest)).status === 403 && (await zip(member)).status === 200);
  const secret = await submit(ids, admin, titled('Secret', { ...rows('hidden', [{ file: boss[0].id }]), 'jform[state]': '1', 'jform[access]': '1' }));
  check('control: a hidden field works for someone with access', secret.text.includes(`id=${boss[0].id}`) && (await open(admin, boss[0].id)).status === 200, secret.url);
  check('a file of a hidden field does not exist for others', (await open(guest, boss[0].id)).status === 404 && (await open(author, boss[0].id)).status === 404);
  const direct = await sql(site, `select path from jc7_joomcck_files where id=${good.id}`);
  check('the web server does not send an upload itself', existsSync(`${root}/media/com_joomcck/files/${direct}`) && readFileSync(`${root}/media/com_joomcck/files/${direct}`).equals(pdf()) && (await guest.go(`media/com_joomcck/files/${direct}`)).status === 403, direct);

  // ---- A picture that was public
  // Another part of the test that saves settings at this moment removes all public copies: look again then.
  const published = async () => {
    for (let i = 0; i < 4; i++) {
      await picture(guest, pic.id, 'record');
      const url = decode((await guest.go(recordUrl)).text.match(/src="([^"]*com_joomcck\/pictures\/[^"]*)"/)?.[1] ?? '');
      if (url !== '') return url;
    }
    return '';
  };
  const is = async (url) => (await guest.go(new URL(url, w.base).href)).status;
  let url = await published();
  check('control: a public picture has a public copy', url !== '' && await is(url) === 200, url);
  await call('records.state', { id, state: 0 });
  check('it goes when the record is closed', await is(url) === 404 && (await picture(guest, pic.id, 'record')).status === 404 && (await open(member, good.id)).status === 404, await is(url));
  await call('records.state', { id, state: 1 });
  url = await published();
  const pictureField = await call('fields.get', { id: field.pic });
  const values = Object.fromEntries(pictureField.data.form.flatMap((set) => set.fields).filter((item) => !item.path.includes('.')).map((item) => [item.path, item.value]));
  await call('fields.save', { id: field.pic, values: { ...values, access_view: '2', params: { download_access: '0', max_size: '0.2' } } });
  check('it goes when the field is closed', url !== '' && await is(url) === 404 && (await picture(guest, pic.id, 'record')).status === 404, `${url} ${await is(url)}`);
  const inside = await picture(member, pic.id, 'record');
  check('a member still sees it, without a public copy', inside.status === 200 && !inside.url.includes('/pictures/') && inside.headers.get('cache-control')?.includes('private'), `${inside.status} ${inside.url}`);

  // ---- Removing and links
  const editUrl = `index.php?option=com_joomcck&view=form&app_id=${ids.appId}&type_id=${ids.typeId}&id=${id}`;
  const less = { ...rows('docs', [{ file: good.id }]), ...rows('pic', [{ file: pic.id }]) };
  const drop = await submit(ids, author, titled('Own', less), editUrl, { id: String(id) });
  check('an author does not remove a file that has to stay', refused(drop) && drop.text.includes('remove files from this record') && (await open(author, kept.id)).status === 200, drop.url);
  const dropped = await submit(ids, admin, titled('Own', { ...less, 'jform[state]': '1', 'jform[access]': '1' }), editUrl, { id: String(id) });
  check('control: the people who look after the App do', dropped.text.includes('Saved.') && (await open(admin, kept.id)).status === 404, dropped.url);
  const linkTo = (name, link) => submit(ids, author, titled('Link', rows(name, [{ url: link }])));
  for (const link of ['javascript:alert(1)', 'https://evil.example/watch?v=dQw4w9WgXcQ', 'https://www.youtube.com.evil.example/embed/dQw4w9WgXcQ', 'https://player.example.org@evil.example/', '<iframe src="https://evil.example/"></iframe>', 'data:text/html,<script>alert(1)</script>']) {
    const answer = await linkTo('clip', link);
    check(`no player for ${link.slice(0, 40)}`, refused(answer), answer.url);
  }
  const fine = await linkTo('clip', 'https://player.example.org/embed/9');
  check('control: an allowed website', fine.text.includes('https://player.example.org/embed/9') && fine.text.includes('Saved.'), fine.url);
  check('no link from someone who may not add one', refused(await linkTo('film', 'https://youtu.be/dQw4w9WgXcQ')) || !(await guest.go(`index.php?option=com_joomcck&view=records&app_id=${ids.appId}`)).text.includes('jcck-field-film'));
}

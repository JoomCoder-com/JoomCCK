// Files with comments: who may send which ones, who can open them, and when they leave the disk.
import { existsSync } from 'node:fs';
import { folderOf, sql } from '../lib/cli.mjs';
import { talk } from '../lib/comments.mjs';
import { pdf, photo, png } from '../lib/files.mjs';

export default async function (w) {
  const { site, check, clean, guest, formIn, stamp, upload, visitor, submit, field: addField } = w;
  const [author, writer, member, admin] = await Promise.all(['author1', 'author2', 'member1', 'admin'].map((name) => w.person(name)));
  const { ids, settings, add, page, texts, write, act, later } = await talk(w, `Files ${stamp}`);
  const FILES = { comments_files_access: '2', comments_private_write_access: '2' };

  /** Uploads for a comment, like the form does. */
  const send = (who, record, name, bytes, more = {}) => upload(who, { ids, field: 0, name, bytes, record, more: { for: 'comment', ...more } });
  const files = (...uploads) => ({ files: uploads.map((one) => ({ file: one.id ?? one })) });
  const open = (who, id, more = '') => who.go(`index.php?option=com_joomcck&task=file.open&format=raw&id=${id}${more}`);
  const row = async (id) => { const [path, comment, state, hits] = (await sql(site, `SELECT CONCAT_WS('|', path, comment_id, state, hits) FROM jc7_joomcck_files WHERE id=${id}`)).split('|'); return { path, comment: Number(comment), state, hits: Number(hits) }; };
  const kindOf = (answer) => answer.headers.get('content-type');
  const isOnDisk = (path) => existsSync(`${folderOf(site)}/media/com_joomcck/files/${path}`);

  await later("LIKE 'Files %'");
  await settings();
  const one = await add(author, `Files one ${stamp}`);

  // ---- Off until somebody switches them on
  const without = formIn(await page(writer, one));
  check('no files until somebody allows them', without.form.inputs.text && !without.form.inputs.files && (await send(writer, one, 'plan.pdf', pdf())).status === 403);
  const saved = await settings(FILES);
  check('the settings of files are saved', saved.status === 200, saved.raw);
  const form = formIn(await page(writer, one));
  const asks = form.form.inputs.files?.props ?? {};
  check('then the form asks for them', asks.canSend === true && asks.most === 2 && asks.endings.join() === 'pdf,png,txt' && asks.send.for === 'comment' && asks.send.id === one, JSON.stringify(asks));
  const bad = await w.call('types.save', { id: ids.typeId, values: { params: { comments_files_formats: 'pdf, php, svg' } } });
  check('programs and web pages can not be allowed', bad.status === 422 && bad.raw.includes('php, svg'), bad.raw.slice(0, 200));

  // ---- A comment with files
  const plan = await send(writer, one, 'The plan.pdf', pdf('Plan'));
  const view = await send(writer, one, 'View.png', png(8, 6));
  check('files are uploaded', plan.data?.done && view.data?.done, plan.raw + view.raw);
  const first = await write(writer, one, 'Here is the plan', { more: files(plan, view) });
  const seen = await page(guest, one);
  const list = seen.text.match(/<ul class="jcck-file-list jcck-comment-files"[\s\S]*?<\/ul>/)?.[0] ?? '';
  check('a comment has its files', first.status === 200 && list.includes('>The plan.pdf</a>') && list.includes('>View.png</a>') && /\d+ (B|Bytes|kB)/i.test(list) && list.includes('No downloads yet'), first.raw.slice(0, 200) + list);
  clean('a page with files in comments', seen);
  const got = await open(guest, plan.id);
  check('whoever reads the comment can open them', got.status === 200 && kindOf(got) === 'application/pdf' && got.text.startsWith('%PDF') && (await row(plan.id)).hits === 1, `${got.status} ${kindOf(got)}`);
  check('the download is counted on the page', (await page(guest, one)).text.includes('1 download<'));
  await settings({ ...FILES, comments_files_show: [] });
  check('size and number can be left out', !/jcck-comment-files[\s\S]*?(download|<small)[\s\S]*?<\/ul>/.test((await page(guest, one)).text));
  await settings(FILES);

  // ---- What is refused
  const refused = {
    ending: await send(writer, one, 'photo.jpg', photo()),
    program: await send(writer, one, 'run.php', Buffer.from('<?php echo 1;')),
    large: await send(writer, one, 'large.txt', Buffer.alloc(30000, 'a')),
    content: await send(writer, one, 'page.pdf', Buffer.from('<html><script>alert(1)</script></html>')),
    empty: await send(writer, one, 'empty.txt', Buffer.alloc(0)),
  };
  check('other kinds, large files and false ones are refused', Object.values(refused).every((answer) => answer.status === 422 && !answer.data), JSON.stringify(Object.entries(refused).map(([name, { status }]) => [name, status])));
  check('so are uploads by people who may not write, or for a record they do not see', (await send(guest, one, 'plan.pdf', pdf())).status === 403 && (await send(writer, 99999999, 'plan.pdf', pdf())).status === 404);

  const three = [];
  for (const name of ['a.txt', 'b.txt', 'c.txt']) three.push(await send(writer, one, name, Buffer.from(`Text ${name}`)));
  const many = await write(writer, one, 'Too many', { more: files(...three) });
  check('no more files than allowed', many.status === 422 && many.wrong.includes('Add 2 files or fewer'), many.wrong);
  const foreign = await send(member, one, 'member.txt', Buffer.from('Only mine'));
  const taken = await write(writer, one, 'Not my file', { more: files(foreign) });
  check('nobody uses the upload of somebody else', taken.status === 422 && taken.wrong.includes('not there any more') && (await open(writer, foreign.id)).status === 404, taken.wrong);
  const again = await write(writer, one, 'A file of another comment', { more: files(plan) });
  check('a file belongs to one comment', again.status === 422 && (await row(plan.id)).comment === first.id, again.wrong);

  // Another App allows more. What was uploaded there does not get in here.
  const other = await talk(w, `Files other ${stamp}`);
  await other.settings({ ...FILES, comments_files_formats: 'jpg, pdf', comments_files_size: '5' });
  const two = await other.add(author, `Files two ${stamp}`);
  const jpg = await upload(writer, { ids: other.ids, field: 0, name: 'photo.jpg', bytes: photo(), record: two, more: { for: 'comment' } });
  const moved = await write(writer, one, 'From elsewhere', { more: files(jpg) });
  check('the rules of this content type count, wherever it was uploaded', jpg.data?.done && moved.status === 422, moved.raw.slice(0, 200));

  // Files of fields and of comments don't mix.
  const picture = await addField(ids.typeId, 'image', 'Photo');
  const fieldId = Number(await sql(site, `SELECT id FROM jc7_joomcck_fields WHERE type_id=${ids.typeId} AND name='photo'`));
  const shot = await upload(author, { ids, field: fieldId, name: 'Sea.png', bytes: png(40, 30) });
  const mixed = await write(author, one, 'A picture of a field', { more: files(shot) });
  const mine = await send(author, one, 'Mine.png', png(9, 9));
  const wrong = await submit(ids, author, { title: `Files three ${stamp}`, 'fields.photo': [{ file: mine.id }] });
  check('an upload for a field is none for a comment, and the other way round', picture.status !== 422 && shot.data?.done && mixed.status === 422 && wrong.text.includes('not there any more'), `${mixed.raw.slice(0, 120)} ${wrong.status}`);

  // ---- Only people who can read the comment
  const secret = await send(writer, one, 'Secret.png', png(12, 12));
  const hush = await write(writer, one, 'Only for the author', { more: { private: '1', ...files(secret) } });
  const tries = await Promise.all([guest, member, writer, author, admin].map(async (who) => (await open(who, secret.id)).status));
  check('a file of a private comment is private', hush.status === 200 && tries.join() === '404,404,200,200,200', tries.join());
  const ways = await Promise.all([`file.picture&id=${secret.id}&field=${fieldId}&size=form`, `file.picture&id=${secret.id}&size=form`, `file.open&id=${secret.id}&field=${fieldId}`, `file.open&id=${secret.id}&download=1`, `file.zip&record=${one}&field=0`]
    .map(async (task) => (await guest.go(`index.php?option=com_joomcck&format=raw&task=${task}`)).status));
  check('no other address leads to it', ways.every((status) => status === 404 || status === 403), ways.join());
  await act(admin, one, 'state', { comment: first.id, publish: 0 });
  const hidden = [(await open(guest, plan.id)).status, (await open(writer, plan.id)).status];
  await act(admin, one, 'state', { comment: first.id, publish: 1 });
  check('a comment that is taken down takes its files with it', hidden.join() === '404,200' && (await open(guest, plan.id)).status === 200, hidden.join());
  await sql(site, `UPDATE jc7_joomcck_records SET state=0 WHERE id=${one}`);
  const closed = (await open(guest, plan.id)).status;
  await sql(site, `UPDATE jc7_joomcck_records SET state=1 WHERE id=${one}`);
  check('so does a record', closed === 404, String(closed));

  // ---- Changing
  const before = await row(plan.id);
  const edit = formIn(await page(writer, one, `&edit=${first.id}`));
  check('the form knows the files that are there', edit.form.values.files.length === 2 && edit.form.inputs.files.props.files[plan.id]?.name === 'The plan.pdf', JSON.stringify(edit.form.values.files));
  const kept = await write(writer, one, 'Here is the plan, again', { edit: first.id });
  check('files stay when only the text changes', kept.status === 200 && (await row(plan.id)).state === '2' && (await row(view.id)).state === '2');
  const bare = await write(writer, one, 'Without a word about files', { edit: first.id, more: { files: undefined } });
  check('also when a form without a script does not name them', bare.status === 200 && (await row(view.id)).state === '2', bare.raw.slice(0, 200));
  const fewer = await write(writer, one, 'Only the view', { edit: first.id, more: files(view) });
  check('a file that is taken out leaves the disk', isOnDisk(before.path) === false && fewer.status === 200 && (await open(guest, plan.id)).status === 404 && await sql(site, `SELECT COUNT(*) FROM jc7_joomcck_files WHERE id=${plan.id}`) === '0' && (await open(guest, view.id)).status === 200, before.path);

  await settings({ ...FILES, comments_files_access: '0' });
  const late = formIn(await page(writer, one, `&edit=${first.id}`));
  const stays = await write(writer, one, 'The view stays', { edit: first.id });
  const extra = await write(writer, one, 'One more', { edit: first.id, more: files(view, three[0]) });
  check('files stay when nobody may add any more', late.form.inputs.files?.props.canSend === false && stays.status === 200 && extra.status === 422 && (await open(guest, view.id)).status === 200, `${stays.status} ${extra.status}`);
  await settings(FILES);

  // ---- Deleting
  const path = (await row(view.id)).path;
  await write(admin, one, 'An answer', { answer: first.id });
  const removed = await act(writer, one, 'remove', { comment: first.id });
  check('the files of a deleted comment are gone, also when its place stays', removed.status === 200 && !isOnDisk(path) && (await open(admin, view.id)).status === 404 && texts(await page(guest, one)) === '-|An answer', texts(await page(guest, one)));
  const last = (await row(secret.id)).path;
  await act(admin, one, 'remove', { comment: hush.id });
  check('a comment that is gone for good leaves nothing', !isOnDisk(last) && await sql(site, `SELECT COUNT(*) FROM jc7_joomcck_files WHERE comment_id IN (${first.id}, ${hush.id})`) === '0');

  // ---- Guests
  await settings({ ...FILES, comments_write_access: '1', comments_files_access: '1' });
  const [zoe, max] = [visitor(), visitor()];
  await Promise.all([page(zoe, one), page(max, one)]);
  const note = await send(zoe, one, 'Note.txt', Buffer.from('From Zoe'));
  const who = { name: 'Zoe', email: 'zoe@example.com' };
  const stolen = await write(max, one, 'I take that one', { more: { ...who, ...files(note) } });
  const sent = await write(zoe, one, 'With a note', { more: { ...who, ...files(note) } });
  check('guests can send files when they may, each their own', note.data?.done && stolen.status === 422 && sent.status === 200 && (await open(guest, note.id)).text === 'From Zoe', `${note.raw} ${stolen.status} ${sent.raw.slice(0, 200)}`);
  check('a text file is no page of this website', kindOf(await open(guest, note.id)) === 'text/plain; charset=utf-8');
}

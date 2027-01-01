// Messages: who is told what, who is not, the page "My messages", and what people can choose.
import { Browser } from '../lib/browser.mjs';
import { sql } from '../lib/cli.mjs';
import { talk } from '../lib/comments.mjs';

export default async function (w) {
  const { site, base, check, clean, guest, call, formIn, stamp } = w;
  const [author, other, member, manager, admin] = await Promise.all(['author1', 'author2', 'member1', 'manager1', 'admin'].map((name) => w.person(name)));
  const name = `Told ${stamp}`;
  const { ids, settings, add, page, write, act, later } = await talk(w, name);
  const calm = () => later("LIKE 'Told %'");
  const setApp = (params = {}) => call('apps.save', { id: ids.appId, values: { title: name, access: '1', state: '1', types: [String(ids.typeId)], params } });
  const follow = async (who, kind, id, on = 1) => who.go('index.php?option=com_joomcck&task=follow.set&format=json', { method: 'POST', headers: { 'X-CSRF-Token': await who.readToken('') }, body: new URLSearchParams({ kind, id: String(id), on: String(on) }) });
  /** What people were told in this App since the last time, by person: "member1:record.new" */
  let last = 0;
  const news = async () => {
    const rows = (await sql(site, `SELECT m.id, u.username, m.event FROM jc7_joomcck_messages m INNER JOIN jc7_users u ON u.id=m.user_id WHERE m.app_id=${ids.appId} AND m.id>${last} ORDER BY m.id`)).split('\n').filter(Boolean).map((row) => row.trim().split('\t'));
    last = Math.max(last, ...rows.map(([id]) => Number(id)));
    return rows.map(([, person, event]) => `${person}:${event}`).sort().join(' ');
  };
  const messages = (who, query = '') => who.go(`index.php?option=com_joomcck&view=messages${query}`);
  /** The messages on a page that are about this App, as people read them. */
  const read = ({ text }) => [...text.matchAll(/<li class="jcck-message( jcck-message-new)?">([\s\S]*?)<\/li>/g)].filter(([all]) => all.includes(stamp))
    .map(([, isNew, piece]) => ({ isNew: Boolean(isNew), piece, id: Number(piece.match(/name="id" value="(\d+)"/)[1]), text: piece.match(/<p>([\s\S]*?)<\/p>/)[1].replace(/<span[\s\S]*?<\/span>|<[^>]*>/g, '').replace(/\s+/g, ' ').trim() }));
  const post = async (who, task, fields, at = '') => who.post('index.php?option=com_joomcck', { task: `message.${task}`, ...fields, [Browser.token((await messages(who, at)).text)]: '1' });

  // ---- A new record
  await settings();
  await setApp();
  await sql(site, `UPDATE jc7_assets SET rules='{"core.edit.state":{"6":1},"joomcck.comments":{"6":1}}' WHERE name='com_joomcck.app.${ids.appId}'`);
  await calm();
  await follow(member, 'app', ids.appId);
  await follow(author, 'app', ids.appId);
  const one = await add(author, `Told ${stamp} One & more`);
  check('who follows the App hears of a new record, and not who wrote it', await news() === 'member1:record.new');
  await follow(other, 'record', one);
  const first = read(await messages(member))[0];
  check('the message is a link to it', first?.isNew && first.text === `New in ${name}: Told ${stamp} One &amp; more` && /<a href="[^"]*record[^"]*">Told /.test(first.piece), first?.piece);
  clean('the page with messages', await messages(member));
  const told = (await member.go(`index.php?option=com_joomcck&view=records&app_id=${ids.appId}`)).text;
  check('the pages of the App say that there are new ones', /jcck-messages-link" href="[^"]*messages[^"]*">\d+ new message/.test(told) && !(await guest.go(`index.php?option=com_joomcck&view=records&app_id=${ids.appId}`)).text.includes('jcck-messages-link'));
  await page(member, one);
  check('who opens the record has read it', read(await messages(member))[0].isNew === false);

  // ---- Comments
  const comment = await write(manager, one, 'Nice place, and <b>cheap</b>');
  check('a comment: for the author and who follows the record', await news() === 'author1:comment.new author2:comment.new');
  const quoted = read(await messages(author))[0];
  check('with its first words', quoted.text === `manager1 commented on Told ${stamp} One &amp; more` && quoted.piece.includes('<blockquote class="jcck-message-quote">Nice place, and &lt;b&gt;cheap&lt;/b&gt;</blockquote>') && quoted.piece.includes(`#comment-${comment.id}"`), quoted.piece);
  const answer = await write(author, one, 'Thank you', { answer: comment.id });
  check('an answer: for who is answered, and once', await news() === 'author2:comment.new manager1:comment.answered', answer.raw);
  await act(other, one, 'vote', { comment: comment.id, value: 1 });
  await settings({ comments_vote_access: '2', comments_private_write_access: '2', comments_private_access: '6' });
  await act(other, one, 'vote', { comment: comment.id, value: 1 });
  const votes = await news();
  await act(member, one, 'vote', { comment: comment.id, value: -1 });
  check('votes are one message until it is read', votes === 'manager1:comment.rated' && await news() === '', votes);
  await write(other, one, 'Only for the author', { more: { private: '1' } });
  check('a private comment is only told to who can read it', await news() === 'author1:comment.new');
  await calm();

  // ---- What waits
  await settings({ comments_approve: 'all', autopublish: '0' });
  const waits = await write(other, one, 'May I?');
  const team = await news();
  check('what waits is told to who can approve it', team.includes('admin:comment.waits') && team.includes('manager1:comment.waits') && !/author|member/.test(team), team);
  await act(manager, one, 'state', { comment: waits.id, publish: 1 });
  check('approved: for who wrote it, and now it is new for the others', await news() === 'author1:comment.new author2:comment.approved');
  await act(manager, one, 'state', { comment: waits.id, publish: 0 });
  const down = await news();
  await act(manager, one, 'state', { comment: waits.id, publish: 1 });
  check('a second time it is not new any more', down === 'author2:comment.unpublished' && await news() === 'author2:comment.approved', down);
  await act(manager, one, 'remove', { comment: waits.id });
  check('a deleted comment', await news() === 'author2:comment.deleted' && read(await messages(other))[0].text.startsWith('Your comment on Told') && read(await messages(other))[0].text.endsWith('was deleted'), read(await messages(other))[0].text);

  const two = await add(author, `Told ${stamp} Two`);
  const asked = await news();
  check('a record that waits', asked.includes('admin:record.waits') && asked.includes('manager1:record.waits') && !/author|member/.test(asked), asked);
  const state = (id, to) => call('records.state', { id, state: to });
  const published = await state(two, 1);
  check('published: for its author, and now it is new', await news() === 'author1:record.approved member1:record.new', published.raw);
  await state(two, 0);
  const off = await news();
  await state(two, 1);
  await state(two, 2);
  check('its author hears what becomes of it', off === 'author1:record.unpublished' && await news() === 'author1:record.approved author1:record.archived', off);

  // ---- What people can't see
  const gone = read(await messages(member)).length;
  await state(one, 0);
  const hidden = await messages(member);
  check('what is taken down is not told any more', read(hidden).length === gone - 1 && hidden.text.includes("something you can&#039;t see any more"), `${gone} ${read(hidden).length}`);
  check('its author still reads about it', read(await messages(author)).some(({ text, piece }) => text.includes('One') && text.includes('not published any more') && piece.includes('href=')), read(await messages(author)).map(({ text }) => text).join(' | '));
  await state(one, 1);
  await news();
  await settings({ comments_approve: 'none' });
  await sql(site, `UPDATE jc7_joomcck_records SET access=6 WHERE id=${one}`);
  await write(admin, one, 'For few');
  check('nobody is told about what they can not see', await news() === '');
  await sql(site, `UPDATE jc7_joomcck_records SET access=1 WHERE id=${one}`);
  await calm();

  // ---- The page
  const nobody = await messages(guest);
  check('a guest has to log in', nobody.url.includes('login') || nobody.text.includes('name="password"'), nobody.url);
  const mine = read(await messages(author));
  const foreign = mine[0].id;
  await post(member, 'remove', { id: String(foreign) });
  await post(member, 'read', { id: String(foreign) });
  check('nobody reaches the messages of others', await sql(site, `SELECT COUNT(*) FROM jc7_joomcck_messages WHERE id=${foreign} AND read_at IS NULL`) === '1');
  const removed = await post(author, 'remove', { id: String(foreign) });
  check('a message is deleted', removed.text.includes('Deleted.') && read(removed).length === mine.length - 1 && await sql(site, `SELECT COUNT(*) FROM jc7_joomcck_messages WHERE id=${foreign}`) === '0');
  const tokenless = await author.post('index.php?option=com_joomcck', { task: 'message.remove', id: String(mine[1].id) });
  check('not without the token', tokenless.status === 403 || await sql(site, `SELECT COUNT(*) FROM jc7_joomcck_messages WHERE id=${mine[1].id}`) === '1', tokenless.status);
  const list = await messages(member, '&show=following');
  check('what they follow is listed', list.text.includes(`>${name}</a>`) && list.text.includes('All new records'), list.status);
  const row = Number(await sql(site, `SELECT id FROM jc7_joomcck_follows WHERE app_id=${ids.appId} AND user_id=(SELECT id FROM jc7_users WHERE username='member1')`));
  await post(other, 'forget', { id: String(row) });
  const kept = await sql(site, `SELECT COUNT(*) FROM jc7_joomcck_follows WHERE id=${row}`);
  const forgotten = await post(member, 'forget', { id: String(row) });
  check('and can be taken off there, only by them', kept === '1' && forgotten.text.includes('Removed from your list') && !forgotten.text.includes(`>${name}</a>`) && await sql(site, `SELECT COUNT(*) FROM jc7_joomcck_follows WHERE id=${row}`) === '0', kept);

  // ---- What people choose
  const choose = async (who, change) => {
    const open = await messages(who, '&show=settings');
    const form = formIn(open);
    const sent = await who.go(new URL(form.send.url, base).href, { method: 'POST', headers: { 'X-CSRF-Token': form.send.token }, body: new URLSearchParams({ data: JSON.stringify({ ...form.form.values, ...change(form.form) }) }) });
    return { form: form.form, status: sent.status, raw: sent.text };
  };
  const key = `app_${ids.appId}`;
  const chosen = await choose(author, (form) => ({ [key]: form.values[key].filter((event) => event !== 'comment.new') }));
  check('people see what they can hear', chosen.status === 200 && chosen.form.values[key].includes('record.rated') && !chosen.form.values[key].includes('record.tagged') && !chosen.form.inputs[key].options.some(({ value }) => value.endsWith('.waits')), chosen.raw);
  const offered = (await choose(manager, () => ({}))).form.inputs[key].options.map(({ value }) => value);
  check('what waits is only offered to who can approve it', offered.includes('record.waits') && offered.includes('comment.waits'), offered.join());
  const away = formIn(await messages(await w.person('german1'), '&show=settings')).form;
  check('nobody is asked about an App they have nothing to do with', !(key in away.inputs) && 'schedule' in away.inputs, Object.keys(away.inputs).length);
  await choose(author, () => ({ [key]: undefined }));
  check('what was not asked stays as it was', !(await choose(author, () => ({}))).form.values[key].includes('comment.new'));
  await settings({ comments_by: 'none' });
  const without = (await choose(author, () => ({}))).form.inputs[key].options.map(({ value }) => value);
  check('without comments there is no question about them', without.includes('record.new') && !without.some((value) => value.startsWith('comment.')), without.join());
  await settings();
  await write(manager, one, 'Anybody here?');
  check('what they left out does not come', await news() === 'author2:comment.new');
  const wrong = await choose(author, () => ({ schedule: 'hourly' }));
  check('only what is offered can be chosen', wrong.status === 422, wrong.raw);
  await setApp({ messages: { choice: '0' } });
  await write(manager, one, 'And now?');
  const closed = await choose(author, () => ({}));
  check('unless the App decides for them', await news() === 'author1:comment.new author2:comment.new' && !(key in closed.form.inputs), Object.keys(closed.form.inputs).join());
  await calm();

  // ---- What the App says
  const saved = await setApp({ messages: { comment_new: { to: 'author', text: 'Look, {user} wrote about "{title}" in {app}', mail: '0' }, comment_answered: { to: 'nobody' }, record_rated: { to: 'strangers' } } });
  check('only people who can hear it are offered', saved.status === 422, saved.raw.slice(0, 300));
  await setApp({ messages: { comment_new: { to: 'author', text: 'Look, {user} wrote about "{title}" in {app}', mail: '0' }, comment_answered: { to: 'nobody' } } });
  const own = await write(manager, one, 'In your words');
  await write(author, one, 'No answer', { answer: own.id });
  const words = read(await messages(author)).find(({ text }) => text.startsWith('Look'));
  check('its own rules and words', await news() === 'author1:comment.new' && words?.text === `Look, manager1 wrote about &quot;Told ${stamp} One &amp; more&quot; in ${name}` && words.piece.includes('">Told'), words?.piece);
  await settings({ comments_show: ['date'] });
  check('without names in the comments there is none in the message', read(await messages(author)).find(({ text }) => text.startsWith('Look'))?.text.startsWith('Look, Somebody wrote'));

  // ---- All of them
  await settings();
  const all = await post(other, 'read', {});
  check('all are marked as read', all.text.includes('no new messages any more') && read(all).every(({ isNew }) => !isNew) && read(await messages(other, '&show=new')).length === 0);
  await post(other, 'remove', {});
  check('and all of them deleted', read(await messages(other)).length === 0);
}

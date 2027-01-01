// The people who look after the comments of all their Apps: what they see, publish, take down and delete.
import { sql } from '../lib/cli.mjs';
import { talk } from '../lib/comments.mjs';

export default async function (w) {
  const { site, check, guest, call, stamp, visitor } = w;
  const [author1, admin] = await Promise.all(['author1', 'admin'].map((name) => w.person(name)));
  const app = `Manage ${stamp}`;
  const { ids, settings, add, page, count, texts, write } = await talk(w, app);
  await settings({ comments_private_write_access: '2' });
  const one = await add(author1, 'Managed');
  // Written by people who never wait, so this has nothing to do with the other tests that run now.
  const written = [];
  for (const [text, more] of [['The first <b>one</b>', {}], ['From a guest', {}], ['Just for you', { private: '1' }], ['x'.repeat(700), {}]]) written.push((await write(admin, one, text, { more })).id);
  const [first, theirs, secret, long] = written;
  const answer = (await write(admin, one, 'The answer', { answer: first })).id;
  await sql(site, `UPDATE jc7_joomcck_comments SET state=0, user_id=0, name='Zoe 100%', email='zoe@example.com', address='${'a'.repeat(64)}' WHERE id=${theirs}`);
  await sql(site, `UPDATE jc7_joomcck_records SET comments=3 WHERE id=${one}`); // without the private one
  await sql(site, `UPDATE jc7_joomcck_comments SET user_id=99999999 WHERE id=${long}`);

  // ---- The list
  const list = async (input = {}) => { const got = await call('comments.list', { search: 'Managed', ...input }); return { ...got, mine: (got.data?.items ?? []).filter((row) => row.app === app) }; };
  const all = await list();
  const row = (id) => all.mine.find((item) => item.id === id);
  check('they see all of them, the newest first', all.mine.map((item) => item.id).join() === [answer, long, secret, theirs, first].join() && row(first).text === 'The first <b>one</b>' && row(first).person === 'Admin', all.raw.slice(0, 500));
  check('with what waits, what is private and who wrote it', row(theirs).isPublished === false && row(theirs).person === 'Zoe 100%' && row(theirs).email === 'zoe@example.com' && row(secret).isPrivate && !row(first).isPrivate && row(first).isPublished && all.data.hidden >= 1, JSON.stringify(row(theirs)));
  check('an account that is gone has a name too, and long texts end early', row(long).person !== '' && row(long).person !== 'Admin' && row(long).text.length === 500 && row(long).text.endsWith('…'), JSON.stringify(row(long)));
  check('but not from where somebody wrote', !/address|aaaaaaaa/.test(all.raw));
  const found = async (input) => (await list(input)).mine.map((item) => item.id).join();
  check('they look for words, people and what waits', await found({ search: '100%' }) === String(theirs) && await found({ search: 'zoe@' }) === String(theirs) && await found({ search: 'e answ' }) === String(answer) && await found({ search: '1_0%' }) === '' && await found({ state: 'hidden' }) === String(theirs) && await found({ state: 'published' }) === [answer, long, secret, first].join());

  // ---- Who else
  const [builder, lane] = [await visitor().loginAdmin('builder1'), { lane: 'administrator/' }];
  const input = { ids: [first, theirs] };
  const refused = await Promise.all([author1, guest].flatMap((who) => [who.api('comments.list', {}), who.api('comments.state', { ...input, publish: true }), who.api('comments.delete', input)]));
  check('nobody else', refused.every(({ status }) => [401, 403].includes(status)), refused.map(({ status }) => status).join());
  const rules = (value) => sql(site, `UPDATE jc7_assets SET rules='{"joomcck.comments":{"7":${value}}}' WHERE name='com_joomcck.app.${ids.appId}'`);
  await rules(0);
  const elsewhere = await builder.api('comments.list', { search: 'Managed' }, lane);
  await builder.api('comments.state', { ...input, publish: true }, lane);
  await builder.api('comments.delete', input, lane);
  check('who looks after another App does not get to these', elsewhere.status === 200 && !elsewhere.raw.includes(app) && await sql(site, `SELECT GROUP_CONCAT(state ORDER BY id) FROM jc7_joomcck_comments WHERE id IN (${first}, ${theirs})`) === '1,0', elsewhere.raw.slice(0, 300));
  await rules(1);

  // ---- What they do
  const shown = await builder.api('comments.state', { ids: [theirs], publish: true }, lane);
  check('a comment that waited is published and counts', shown.status === 200 && await count(one) === '4' && texts(await page(guest, one)).includes('From a guest'), `${shown.raw} ${await count(one)}`);
  await call('comments.state', { ids: [theirs, answer], publish: false });
  check('several are taken down at once', await count(one) === '2' && !texts(await page(guest, one)).includes('From a guest') && !texts(await page(guest, one)).includes('The answer'), await count(one));
  await call('comments.state', { ids: [answer], publish: true });
  await call('comments.delete', { ids: [first, theirs, 99999999] });
  const rest = texts(await page(guest, one));
  check('what is deleted is gone, the place of one with answers stays', rest.startsWith('-|The answer') && !rest.includes('From a guest') && !(await list()).mine.some((item) => [first, theirs].includes(item.id)), rest.slice(0, 200));
  const odd = await Promise.all([{}, { ids: 'x' }, { ids: [[1], null, 'x'] }, { ids: [] }].flatMap((input) => [call('comments.delete', input), call('comments.state', { ...input, publish: 'yes' })]));
  check('strange requests change nothing', odd.every(({ status }) => status === 200) && (await list({ search: [], start: 'x', state: [] })).status === 200 && texts(await page(guest, one)) === rest, odd.map(({ status }) => status).join());
}

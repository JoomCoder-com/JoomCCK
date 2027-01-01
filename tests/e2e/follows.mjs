// Following an App, a category, a record or an author: the buttons, what is left out, and what is refused.
import { Browser } from '../lib/browser.mjs';
import { categoryApp } from '../lib/categories.mjs';
import { sql } from '../lib/cli.mjs';

export default async function (w) {
  const { site, check, clean, guest, call, submit, stamp } = w;
  const { ids, cat, setApp, listUrl, pageOf } = await categoryApp(w, 'Streets');
  const [author, member, admin] = await Promise.all(['author1', 'member1', 'admin'].map((name) => w.person(name)));
  const me = await sql(site, "SELECT id FROM jc7_users WHERE username='member1'");
  const stored = async () => (await sql(site, `SELECT CONCAT(kind, ':', target_id, ':', muted) FROM jc7_joomcck_follows WHERE user_id=${me} AND app_id=${ids.appId} ORDER BY id`)).split(/\s+/).filter(Boolean).join();
  const idOf = (page) => Number(page.url.match(/record\/(\d+)|[?&]id=(\d+)|\/(\d+)-/)?.slice(1).find(Boolean) ?? 0);

  const record = await submit(ids, author, { title: `One ${stamp}`, categories: [String(cat.flats)] });
  const id = idOf(record);
  const recordUrl = `index.php?option=com_joomcck&view=record&id=${id}`;
  const place = { app: [listUrl, ids.appId], category: [pageOf(cat.flats), cat.flats], above: [pageOf(cat.houses), cat.houses], record: [recordUrl, id], author: [recordUrl, id] };

  /** What the button of a page says: "Follow", "Unfollow", or '' without one. */
  const button = (page, kind) => [...page.text.matchAll(/<form class="jcck-follow"[\s\S]*?<\/form>/g)].map(([form]) => form).find((form) => form.includes(`name="kind" value="${kind}"`))?.match(/<button[^>]*>([^<]*)</)?.[1] ?? '';
  const says = async (who, at) => button(await who.go(place[at][0]), at === 'above' ? 'category' : at);
  const send = async (who, fields, token) => {
    const sent = await who.go('index.php?option=com_joomcck&task=follow.set&format=json', { method: 'POST', headers: { 'X-CSRF-Token': token ?? await who.readToken('') }, body: new URLSearchParams(fields) });
    try { return { status: sent.status, raw: sent.text, ...JSON.parse(sent.text) }; } catch { return { status: sent.status, raw: sent.text }; }
  };
  const follow = (who, at, on) => send(who, { kind: at === 'above' ? 'category' : at, id: String(place[at][1]), on: String(Number(on)) });

  // ---- What is offered
  const first = await Promise.all(['app', 'category', 'record', 'author'].map((at) => says(member, at)));
  check('an App, a category and a record can be followed from the start, and authors not', first.join() === 'Follow,Follow,Follow,', first.join());
  check('a guest sees no button', (await Promise.all(['app', 'category', 'record'].map((at) => says(guest, at)))).join('') === '');
  check('authors hear of their own records already', await says(author, 'record') === 'Unfollow', await says(author, 'record'));
  const form = (await call('apps.get', { id: ids.appId })).raw;
  check('the settings of an App ask for it', form.includes('What people can follow') && form.includes('Who can follow'));

  // ---- Following and not any more
  const on = await follow(member, 'app', true);
  check('the App is followed', on.status === 200 && on.data.isOn === true && on.data.text.includes('new records') && await stored() === `app:${ids.appId}:0` && await says(member, 'app') === 'Unfollow', `${on.raw} ${await stored()}`);
  check('and with it all its categories', await says(member, 'category') === 'Unfollow');
  await Promise.all([follow(member, 'app', true), follow(member, 'app', true)]);
  check('twice is once', await stored() === `app:${ids.appId}:0`, await stored());
  await follow(member, 'above', false);
  check('a category can be left out, with what is in it', await stored() === `app:${ids.appId}:0,category:${cat.houses}:1` && await says(member, 'category') === 'Follow', `${await stored()} ${await says(member, 'category')}`);
  await follow(member, 'category', true);
  check('and a part of it not', await says(member, 'category') === 'Unfollow' && await says(member, 'above') === 'Follow', await stored());
  await follow(member, 'above', true);
  await follow(member, 'category', true);
  await follow(member, 'app', false);
  check('nothing stays that says nothing', await stored() === '' && await says(member, 'category') === 'Follow', await stored());
  await follow(member, 'record', true);
  check('a record is followed', await stored() === `record:${id}:0` && await says(member, 'record') === 'Unfollow', await stored());
  const own = await follow(author, 'record', false);
  check('authors can stop hearing of their own record', own.status === 200 && await says(author, 'record') === 'Follow' && await says(member, 'record') === 'Unfollow', own.raw);

  // ---- Without a script
  const plain = await member.go(recordUrl);
  const posted = await member.post('index.php?option=com_joomcck', { task: 'follow.set', kind: 'record', id: String(id), on: '0', [Browser.token(plain.text)]: '1' });
  check('it works without a script too', posted.text.includes('not told about it any more') && posted.text.includes(`<h1 class="jcck-title">One ${stamp}`) && await stored() === '', posted.url);
  clean('a page with the button', plain);

  // ---- Authors
  const saved = await setApp({ follow: ['author', 'record'], follow_access: '2' });
  const offered = await Promise.all(['app', 'category', 'author'].map((at) => says(member, at)));
  check('only what the App says is offered', saved.status === 200 && offered.join() === ',,Follow author1' && await says(author, 'author') === '', `${saved.status} ${offered.join()}`);
  await follow(member, 'author', true);
  const writer = await sql(site, "SELECT id FROM jc7_users WHERE username='author1'");
  check('an author is followed', await stored() === `author:${writer}:0` && await says(member, 'author') === 'Unfollow author1', await stored());
  const refused = [await follow(member, 'app', true), await follow(author, 'author', true)];
  check('what is not offered is refused, and nobody follows themselves', refused.every(({ status }) => status === 403), refused.map(({ status }) => status).join());

  // ---- What is refused
  const strange = [await send(member, { kind: 'website', id: '1', on: '1' }), await send(member, { kind: 'record', id: '99999999', on: '1' }), await send(member, { kind: 'author', id: '99999999', on: '1' }), await send(member, { kind: 'category', id: '99999999', on: '1' })];
  check('what does not exist is not found', strange.every(({ status }) => status === 404), strange.map(({ status }) => status).join());
  const guestly = await follow(guest, 'record', true);
  const tokenless = await send(member, { kind: 'record', id: String(id), on: '1' }, '');
  check('not by a guest, and not without the token', guestly.status === 403 && tokenless.status === 403 && await stored() === `author:${writer}:0`, `${guestly.raw} ${tokenless.status}`);
  const secret = idOf(await submit(ids, admin, { title: `Secret ${stamp}`, categories: [String(cat.flats)], state: '1', access: '6' }));
  await sql(site, `UPDATE jc7_joomcck_records SET created_by=${writer} WHERE id=${secret}`);
  const hidden = [await send(member, { kind: 'record', id: String(secret), on: '1' }), await send(member, { kind: 'author', id: String(secret), on: '1' })];
  check('nobody follows what they can not see', hidden.every(({ status }) => status === 404), hidden.map(({ status }) => status).join());
  await setApp({ follow: ['app', 'category', 'record'], follow_access: '6' });
  check('only who may follow', await says(member, 'app') === '' && (await follow(member, 'app', true)).status === 403 && await says(admin, 'app') === 'Follow');
  await setApp({ follow: ['app', 'category', 'record'], follow_access: '2' });
  await sql(site, `UPDATE jc7_joomcck_categories SET access=6 WHERE id=${cat.flats}`);
  await call('categories.list', { appId: ids.appId });
  check('not a category that is closed for them', (await follow(member, 'category', true)).status === 404);
}

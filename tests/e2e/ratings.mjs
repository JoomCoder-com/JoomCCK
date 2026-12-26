// Stars for records: who may give them, how the result is worked out, and who looks after them.
import { Browser } from '../lib/browser.mjs';
import { sql } from '../lib/cli.mjs';

const link = (query) => `index.php?option=com_joomcck&${query}`;

export default async function (w) {
  const { site, check, clean, guest, call, makeApp, submit, stamp, visitor } = w;
  const [author1, author2, member, manager, admin] = await Promise.all(['author1', 'author2', 'member1', 'manager1', 'admin'].map((name) => w.person(name)));
  const made = await makeApp(`Rated ${stamp}`);
  const ids = { appId: made.data.id, typeId: made.data.types[0] };
  const settings = (more = {}) => call('types.save', { id: ids.typeId, values: { title: `Rated ${stamp}`, state: '1', params: { submit_access: '1', autopublish: '1', review_edits: '0', default_access: '1', edit_own: '1', rating_access: '2', rating_mode: 'plain', ...more } } });
  const saved = await settings();
  check('the settings of ratings are saved', saved.status === 200, saved.raw);
  const idOf = (page) => Number(page.url.match(/record\/(\d+)|[?&]id=(\d+)/)?.slice(1).find(Boolean) ?? 0);
  const add = async (who, title, more = {}) => idOf(await submit(ids, who, { 'jform[title]': title, ...more }));
  const [one, two] = [await add(author1, 'One'), await add(author1, 'Two')];
  const page = (who, id) => who.go(link(`view=record&id=${id}`));
  const result = (html) => `${html.match(/<div class="jcck-rating">[\s\S]*?<strong>([\d.]+)</)?.[1] ?? '-'} ${html.match(/<small>([^<]*rating[^<]*)</)?.[1] ?? ''}`;
  const rate = async (who, id, stars, { token = true, remove = false, only = {} } = {}) => {
    const at = await page(who, id);
    const body = new URLSearchParams({ task: 'record.rate', id: String(id), ...only });
    if (token) body.append(Browser.token(at.text) ?? Browser.token((await who.go('index.php?option=com_users&view=login')).text), '1');
    [stars].flat().forEach((value, i) => body.append(`stars[${i}]`, String(value)));
    if (remove) body.append('remove', '1');
    return who.go('index.php?option=com_joomcck', { method: 'POST', body });
  };
  const offered = async (who, id) => (await page(who, id)).text.includes('data-jcck-stars');

  // ---- One rating
  check('nobody rated yet, and members can', await offered(member, one) && result((await page(guest, one)).text) === '- No ratings yet', result((await page(guest, one)).text));
  const first = await rate(member, one, 5);
  check('a rating counts', result(first.text) === '5.0 1 rating' && first.text.includes('Thank you') && first.text.includes('Change my rating'), result(first.text));
  clean('rated record', first);
  await rate(author2, one, 2);
  check('the result is the average', result((await page(guest, one)).text) === '3.5 2 ratings', result((await page(guest, one)).text));
  await rate(member, one, 3);
  check('the same person counts once and can change it', result((await page(guest, one)).text) === '2.5 2 ratings', result((await page(guest, one)).text));
  const back = await rate(member, one, 1, { remove: true });
  check('and take it back', result(back.text) === '2.0 1 rating' && back.text.includes('Your rating is removed'), result(back.text));

  // ---- What is refused
  const wrong = [];
  for (const value of [0, 6, -1, 2.3, '1e999', 'NaN', 'five']) wrong.push(await rate(member, one, value));
  check('only one to five stars', wrong.every((answer) => answer.text.includes('Choose one to five stars')) && result((await page(guest, one)).text) === '2.0 1 rating', wrong.map((answer) => answer.text.includes('Choose one')).join());
  check('control: half a star is fine', result((await rate(member, one, 4.5)).text) === '3.3 2 ratings');
  const own = await rate(author1, one, 5);
  check('not by the author of the record', own.status === 403 && !(await offered(author1, one)));
  const byGuest = await rate(guest, one, 5);
  check('nor by people without the level', byGuest.status === 403 && !(await offered(guest, one)));
  await rate(manager, one, 5, { token: false });
  check('nor without the token', result((await page(guest, one)).text) === '3.3 2 ratings');
  const closed = await add(admin, 'Closed', { 'jform[state]': '1', 'jform[access]': '6' });
  const shut = await add(admin, 'Off', { 'jform[state]': '0', 'jform[access]': '1' });
  // Not their own any more.
  await sql(site, `UPDATE jc7_joomcck_records SET created_by=0 WHERE id=${closed}`);
  check('nor for a record one can not see, or one that is not published', (await rate(member, closed, 5)).status === 404 && (await rate(admin, shut, 5)).status === 403 && (await rate(admin, closed, 5)).status === 200, `${closed} ${shut}`);

  // ---- Two at the same moment
  const crowd = await Promise.all([member, author2, manager, admin].map((who, i) => rate(who, two, i + 2)));
  check('four at once all count', crowd.every((answer) => answer.status === 200) && result((await page(guest, two)).text) === '3.5 4 ratings', result((await page(guest, two)).text));

  // ---- Lists
  const list = async (query = '') => (await guest.go(link(`view=records&app_id=${ids.appId}${query}`))).text;
  const order = (html) => [...html.matchAll(/jcck-card-title">\s*<a[^>]*>([^<]*)</g)].map((match) => match[1]);
  await rate(member, two, 5);
  const best = await list('&sort=rating');
  check('lists show it and sort by it', order(best).join() === 'Two,One' && order(await list('&sort=oldest')).join() === 'One,Two' && /<option value="rating" selected>/.test(best) && (best.match(/<meter/g) ?? []).length === 2, order(best).join());

  // ---- Lines
  await settings({ rating_lines: 'Price\nService & <b>more\n\nPrice' });
  const lined = await page(member, one);
  check('each line has its stars, and is text', (lined.text.match(/data-jcck-stars/g) ?? []).length === 2 && lined.text.includes('Service &amp; more') && result(lined.text) === '- No ratings yet', result(lined.text));
  await rate(member, one, [5, 4]);
  const partly = await rate(author2, one, [2, 0]);
  check('the record gets the average of its lines', result(partly.text) === '3.8 2 ratings' && [...partly.text.matchAll(/<dd><meter[^>]*value="([^"]*)"/g)].map((match) => match[1]).join() === '3.5,4', result(partly.text));
  clean('rated by lines', partly);
  await settings({ rating_lines: 'Service & more\nCost' });
  const renamed = await page(guest, one);
  check('lines can change places', /Service &amp; more<\/dt>\s*<dd><meter[^>]*value="4"/.test(renamed.text) && result(renamed.text) === '4.0 1 rating', result(renamed.text));
  await settings({ rating_lines: 'Help\nCost' });
  check('a new name keeps the ratings', /Help<\/dt>\s*<dd><meter[^>]*value="4"/.test((await page(guest, one)).text));
  await settings({ rating_lines: 'Price\nHelp' });
  check('a line that comes back has them again', result((await page(guest, one)).text) === '3.8 2 ratings', result((await page(guest, one)).text));
  await settings();
  check('one rating is one rating again', result((await page(guest, one)).text) === '3.3 2 ratings', result((await page(guest, one)).text));

  // ---- Other ways to work it out
  await settings({ rating_mode: 'bayesian' });
  const stored = async () => (await sql(site, `SELECT GROUP_CONCAT(rating ORDER BY id) FROM jc7_joomcck_records WHERE id IN (${one},${two})`)).split(',').map(Number);
  const all = (await sql(site, `SELECT GROUP_CONCAT(CONCAT(v.record_id, ':', v.value)) FROM jc7_joomcck_votes v INNER JOIN jc7_joomcck_records r ON r.id=v.record_id WHERE v.line='' AND r.app_id=${ids.appId}`)).split(',').map((text) => text.split(':').map(Number));
  const mean = (values) => values.reduce((sum, value) => sum + value, 0) / values.length;
  const usual = [all.length / new Set(all.map(([id]) => id)).size, mean(all.map(([, value]) => value))];
  const wanted = [one, two].map((id) => { const mine = all.filter(([record]) => record === id).map(([, value]) => value); return (usual[0] * usual[1] + mine.length * mean(mine)) / (usual[0] + mine.length); });
  check('Bayesian: a few ratings count little', (await stored()).every((value, i) => Math.abs(value - wanted[i]) < 0.02), `${await stored()} ${wanted}`);
  await settings({ rating_mode: 'smart', rating_minimum: '3', rating_days: '30' });
  const smart = [result((await page(guest, one)).text), result((await page(guest, two)).text)];
  check('smart: nothing before there are enough', smart[0] === '- 2 ratings' && smart[1] === '4.3 4 ratings' && (await page(guest, one)).text.includes('Not enough ratings'), smart.join());
  await sql(site, `UPDATE jc7_joomcck_votes SET created='2020-01-01 00:00:00' WHERE record_id=${two} AND value=100`);
  await rate(author2, two, 3);
  check('and only recent ones', result((await page(guest, two)).text) === '- 4 ratings', result((await page(guest, two)).text));

  // ---- Guests, once per address
  await settings({ rating_access: '1' });
  const [guest2, guest3] = [visitor(), visitor()];
  const three = await add(author1, 'Three');
  const free = await rate(guest2, three, 4);
  const again = await rate(guest3, three, 1);
  check('guests rate once per address', result(free.text) === '4.0 1 rating' && !free.text.includes('data-jcck-stars') && again.text.includes('has rated this already') && result(again.text) === '4.0 1 rating', `${result(free.text)} ${result(again.text)}`);
  const kept = await sql(site, `SELECT CONCAT(user_id, address) FROM jc7_joomcck_votes WHERE record_id=${three}`);
  check('the address itself is not stored', /^0[0-9a-f]{64}$/.test(kept), kept);
  check('and they can not take back what others said', (await rate(guest3, three, 1, { remove: true })).status === 403);
  await sql(site, `INSERT INTO jc7_joomcck_votes (record_id,line,value,user_id,address,created) SELECT 4000000000 + s.n, '', 20, m.id, '', UTC_TIMESTAMP() FROM (SELECT id FROM jc7_users WHERE username='member1') m, (SELECT @n:=@n+1 n FROM jc7_extensions, (SELECT @n:=0) z LIMIT 30) s`);
  const fast = await rate(member, three, 5);
  await sql(site, 'DELETE FROM jc7_joomcck_votes WHERE record_id > 3999999999');
  check('nobody rates everything in a minute', fast.text.includes('many records in a short time') && result(fast.text) === '4.0 1 rating', result(fast.text));

  // ---- Only the author: for reviews
  await settings({ rating_access: '-1' });
  check('only the author of the record', await offered(author1, three) && !(await offered(member, three)) && (await rate(member, three, 5)).status === 403 && result((await rate(author1, three, 5)).text) === '4.5 2 ratings');
  await settings({ rating_access: '0' });
  const off = await page(admin, three);
  check('nobody means no ratings at all', !off.text.includes('jcck-rating') && (await rate(admin, three, 5)).status === 403 && !(await list()).includes('value="rating"'));
  await settings();

  // ---- The people who look after them
  const [builder, lane] = [await visitor().loginAdmin('builder1'), { lane: 'administrator/' }];
  const all1 = await call('ratings.list', { search: 'Three' });
  const mine = all1.data.items.filter((row) => row.app === `Rated ${stamp}`);
  check('they see who gave what', mine.length === 2 && mine.some((row) => row.person === 'Guest' && row.stars === 4) && mine.some((row) => row.person === 'author1' && row.stars === 5) && !/address/.test(all1.raw), all1.raw.slice(0, 300));
  const refused = await Promise.all([author1.api('ratings.list', {}), author1.api('ratings.delete', { ids: [mine[0].id] }), guest.api('ratings.list', {})]);
  check('others do not', refused.every((answer) => [401, 403].includes(answer.status)), refused.map((answer) => answer.status).join());
  const rules = (value) => sql(site, `UPDATE jc7_assets SET rules='{"joomcck.comments":{"7":${value}}}' WHERE name='com_joomcck.app.${ids.appId}'`);
  await rules(0);
  const theirs = await builder.api('ratings.list', { search: 'Three' }, lane);
  await builder.api('ratings.delete', { ids: mine.map((row) => row.id) }, lane);
  check('a moderator of another App can not touch them', !(theirs.raw ?? '').includes(`Rated ${stamp}`) && result((await page(guest, three)).text) === '4.5 2 ratings', theirs.raw?.slice(0, 200));
  await rules(1);
  const gone = await builder.api('ratings.delete', { ids: [mine.find((row) => row.person === 'Guest').id] }, lane);
  check('a deleted rating does not count any more', gone.status === 200 && result((await page(guest, three)).text) === '5.0 1 rating', `${gone.raw} ${result((await page(guest, three)).text)}`);
}

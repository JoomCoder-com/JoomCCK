// Comments outside their page: in a feed reader, and found by the search box of an App.
import { sql } from '../lib/cli.mjs';
import { talk } from '../lib/comments.mjs';

/** What makes a file no XML: a sign that should be written as a name. What stands in CDATA is free. */
const broken = (xml) => xml.replace(/<!\[CDATA\[[\s\S]*?\]\]>/g, '').match(/.{0,40}&(?!amp;|lt;|gt;|quot;|apos;|#\d+;).{0,20}/)?.[0] ?? '';
const TITLE = 'Talk about "this" & that';

export default async function (w) {
  const { site, check, guest, call, stamp, visitor } = w;
  const [author1, member, admin] = await Promise.all(['author1', 'member1', 'admin'].map((name) => w.person(name)));
  const app = `Search ${stamp}`;
  const { ids, settings, add, page, write, link } = await talk(w, app);
  const ON = { comments_private_write_access: '2', comments_level_access: '2', comments_feed: '1', comments_title: TITLE };
  await settings(ON);
  const [one, two] = [await add(author1, 'First & foremost'), await add(author1, 'Second')];
  // All written by somebody who never waits, so this has nothing to do with the other tests that run now.
  const open = await write(admin, one, 'Tom & "Jerry" live <here>: https://example.com/?a=1&b=2');
  await write(admin, one, 'An answer about pineapples', { answer: open.id });
  const whisper = await write(admin, one, 'A secret about lighthouses', { more: { private: '1' } });
  const few = await write(admin, one, 'Only for the special ones, about submarines', { more: { access: '6' } });
  const waits = await write(admin, one, 'Still waiting, about telescopes');
  await sql(site, `UPDATE jc7_joomcck_comments SET state=0 WHERE id=${waits.id}`);
  await write(admin, two, 'Nothing special');
  check('the comments for this test are there', [open, whisper, few, waits].every(({ status, id }) => status === 200 && id > 0) && await sql(site, `SELECT CONCAT(access, ':', private) FROM jc7_joomcck_comments WHERE id=${few.id}`) === '6:0');

  // ---- The feed
  const html = await page(guest, one);
  const address = html.text.match(/<link href="([^"]*)" rel="alternate" type="application\/rss\+xml" title="([^"]*)"/);
  const url = address?.[1].replaceAll('&amp;', '&') ?? '';
  check('the page names its feed', address?.[2] === 'Talk about &quot;this&quot; &amp; that' && html.text.includes('Follow the comments in a feed reader'), address?.[0]);
  const rss = await guest.go(new URL(url, `${w.base}/`).href);
  check('it is a feed, and a correct file', rss.status === 200 && /rss\+xml/.test(rss.headers.get('content-type')) && rss.text.includes('<rss version="2.0"') && broken(rss.text) === '' && /<title>First &amp; foremost - Talk about/.test(rss.text), `${rss.status} ${broken(rss.text)} ${rss.text.slice(0, 600)}`);
  const items = rss.text.match(/<item>[\s\S]*?<\/item>/g) ?? [];
  check('with what everybody can read, the newest first', items.length === 2 && items[0].includes('pineapples') && items[1].includes('<p>Tom &amp; &quot;Jerry&quot; live &lt;here&gt;') && items[1].includes('<title>Admin</title>') && !/lighthouses|submarines|telescopes/.test(rss.text), items.join().slice(0, 900));
  const first = items[1]?.match(/<link>([^<]*)<\/link>/)?.[1].replaceAll('&amp;', '&') ?? '';
  const back = await guest.go(first);
  check('its links lead to the comment', first.startsWith('http') && back.status === 200 && back.text.includes(`id="comment-${open.id}"`) && first.endsWith(`#comment-${open.id}`), first);
  check('nor an address of somebody', !/@example|<author>|managingEditor/.test(rss.text), rss.text.match(/.{40}(@example|<author>).{40}/)?.[0]);
  const mine = await admin.go(new URL(url, `${w.base}/`).href);
  check('more for who can read more, but never what is private', mine.text.includes('submarines') && !/lighthouses|telescopes/.test(mine.text));
  const atom = await guest.go(link(`view=record&id=${one}&format=feed&type=atom`));
  check('as Atom too', atom.status === 200 && atom.text.includes('<feed xmlns="http://www.w3.org/2005/Atom"') && atom.text.includes('<name>Admin</name>') && broken(atom.text) === '', broken(atom.text));
  await sql(site, `UPDATE jc7_joomcck_comments SET text='<p>End ]]&gt; and ]]> again</p>' WHERE id=${open.id}`);
  const tricky = (await guest.go(link(`view=record&id=${one}&format=feed&type=rss`))).text;
  check('no text ends its part of the file', (tricky.match(/\]\]>/g) ?? []).length === (tricky.match(/<!\[CDATA\[/g) ?? []).length, tricky);
  await settings({ ...ON, comments_show: ['date'] });
  check('without names when the page shows none', !(await guest.go(link(`view=record&id=${one}&format=feed&type=rss`))).text.includes('Admin'));
  const closed = {};
  const feedOf = async (who = guest, id = one) => (await who.go(link(`view=record&id=${id}&format=feed&type=rss`))).status;
  await settings({ ...ON, comments_feed: '0' });
  closed.off = `${await feedOf()} ${(await page(guest, one)).text.includes('rss+xml')}`;
  await settings({ ...ON, comments_access: '2' });
  closed.level = `${await feedOf()} ${await feedOf(member)}`;
  await settings(ON);
  const look = (params) => call('apps.save', { id: ids.appId, values: { params } });
  await look({ show_comments: 'list' });
  closed.hidden = String(await feedOf());
  await look({ show_comments: 'both' });
  const secret = await add(admin, 'Secret', { state: '1', access: '6' });
  closed.record = `${await feedOf(guest, secret)} ${await feedOf(admin, secret)}`;
  check('no feed where there is none to read', closed.off === '404 false' && closed.level === '404 200' && closed.hidden === '404' && closed.record === '404 200' && await feedOf() === 200, JSON.stringify(closed));

  // ---- The search box
  await sql(site, `UPDATE jc7_joomcck_comments SET text='<p>Tom &amp; &quot;Jerry&quot; don&#039;t <strong>live</strong> in &lt;town&gt; &amp;lt;</p>' WHERE id=${open.id}`);
  const found = async (words, who = guest) => { const { text } = await who.go(link(`view=records&app_id=${ids.appId}&q=${encodeURIComponent(words)}`)); return ['First &amp; foremost', 'Second'].filter((title) => text.includes(`>${title}<`)).join(); };
  check('the search leaves comments alone at first', await found('pineapples') === '' && await found('foremost') === 'First &amp; foremost');
  const on = await look({ search_comments: '1' });
  check('and looks into them when the App says so', on.status === 200 && await found('pineapples') === 'First &amp; foremost' && await found('Nothing spec') === 'Second' && await found('foremost') === 'First &amp; foremost', on.raw);
  const words = ['Tom & "Jerry" don\'t live in'];
  const names = ['strong', 'amp;', 'quot', '%', '/p'];
  const hits = await Promise.all([...words, ...names].map((text) => found(text)));
  check('for what people read there, not for how it is stored', hits[0].startsWith('First') && hits.slice(1).every((hit) => hit === ''), hits.join(' | '));
  const hidden = await Promise.all(['lighthouses', 'submarines', 'telescopes'].flatMap((text) => [found(text), found(text, member)]));
  check('never for what somebody can not read', hidden.every((hit) => hit === ''), hidden.join(' | '));
  check('not even for private ones of others, where they would show up', await found('submarines', admin) !== '' && await found('lighthouses', admin) === '' && await found('telescopes', admin) === '');
  await settings({ ...ON, comments_access: '2' });
  check('nor for a guest when comments are for members', await found('pineapples') === '' && await found('pineapples', member) !== '');
  await settings({ ...ON, comments_by: 'none' });
  check('nor when there are no comments any more', await found('pineapples', admin) === '');
  await settings(ON);
  await look({ show_comments: 'list' });
  check('nor when the App does not show them', await found('pineapples') === '');
  await look({ show_comments: 'both' });
  const long = await sql(site, `UPDATE jc7_joomcck_comments SET text=CONCAT(REPEAT('<p>word <b>after</b> word</p>', 700), '<p>needle</p>') WHERE id=${few.id}; UPDATE jc7_joomcck_comments SET access=1 WHERE id=${few.id}; SELECT LENGTH(text) FROM jc7_joomcck_comments WHERE id=${few.id}`);
  check('also in a long one', Number(long) > 15000 && await found('needle') !== '', long);
}

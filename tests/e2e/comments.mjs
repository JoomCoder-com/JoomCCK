// Comments on records: who may read and write them, what waits, answers, private ones, votes, and the same without a script.
import { Browser } from '../lib/browser.mjs';
import { sql } from '../lib/cli.mjs';

const link = (query) => `index.php?option=com_joomcck&${query}`;
/** What the tests start from: settings that are not sent stay as they are. */
const DEFAULTS = {
  comments_by: 'comments', comments_access: '1', comments_write_access: '2', comments_approve: 'none', comments_edit_own: '1', comments_delete_own: '1', comments_author_moderates: '0',
  comments_author_closes: '1', comments_level_access: '0', comments_private_write_access: '0', comments_private_access: '0', comments_private_author: '1', comments_vote_access: '0',
  comments_votes_access: '1', comments_unpublish_at: '0', comments_show: ['title', 'name', 'date', 'avatar'], comments_sort: 'oldest', comments_limit: '20', comments_limit_choice: '0',
  comments_depth: '5', comments_fold: '0', comments_editor: '0',
};
const SEND = 'index.php?option=com_joomcck&format=json&task=comment.';

export default async function (w) {
  const { site, base, check, clean, guest, call, makeApp, submit, formIn, stamp, visitor } = w;
  const [author1, author2, member, manager, admin] = await Promise.all(['author1', 'author2', 'member1', 'manager1', 'admin'].map((name) => w.person(name)));
  const made = await makeApp(`Talk ${stamp}`);
  const ids = { appId: made.data.id, typeId: made.data.types[0] };
  const settings = (more = {}) => call('types.save', { id: ids.typeId, values: { title: `Talk ${stamp}`, state: '1', params: { submit_access: '1', autopublish: '1', review_edits: '0', default_access: '1', edit_own: '1', ...DEFAULTS, ...more } } });
  const idOf = (page) => Number(page.url.match(/record\/(\d+)|[?&]id=(\d+)/)?.slice(1).find(Boolean) ?? 0);
  const add = async (who, title, more = {}) => idOf(await submit(ids, who, { title, ...more }));
  const page = (who, id, query = '') => who.go(link(`view=record&id=${id}${query}`));
  const count = (id) => sql(site, `SELECT comments FROM jc7_joomcck_records WHERE id=${id}`);

  /** What a page shows of the comments: [{ id, name, text, depth, tools }] in the order of the page. */
  const read = ({ text: whole }) => {
    const text = whole.slice(whole.indexOf('data-jcck-part="list"'));
    const found = [];
    let depth = -1;
    for (const [piece, id] of text.matchAll(/<ol class="jcck-comment-list">|<\/ol>|<li class="jcck-comment[^"]*" id="comment-(\d+)">[\s\S]*?(?=<ol class="jcck-comment-list">|<\/ol>|<li class="jcck-comment)/g)) {
      if (piece.startsWith('<ol')) depth++;
      else if (piece === '</ol>') depth--;
      else found.push({
        id: Number(id), depth, piece,
        name: piece.match(/jcck-comment-name">([^<]*)/)?.[1] ?? '',
        text: piece.match(/<div class="jcck-comment-text">([\s\S]*?)<\/div>/)?.[1] ?? '-',
        tools: ['Answer', 'Edit', 'Unpublish', 'Publish', 'Delete'].filter((tool) => new RegExp(`>${tool}<`).test(piece)).join(),
      });
    }
    return found;
  };
  const texts = (at) => read(at).map(({ text }) => text.replace(/<[^>]*>/g, '')).join('|');

  /** Writes like the script of the page. "answer" and "edit" open the page with that form. */
  async function write(who, id, text, { answer = 0, edit = 0, more = {}, extra = {} } = {}) {
    const open = await page(who, id, answer ? `&answer=${answer}` : edit ? `&edit=${edit}` : '');
    const form = formIn(open);
    const body = new URLSearchParams({ id: String(id), ...(answer ? { answer } : {}), ...(edit ? { edit } : {}), ...form?.send.with, ...extra, data: JSON.stringify({ ...form?.form.values, text, ...more }) });
    return send(who, 'save', body, form?.send.token ?? await tokenOf(who, open), form);
  }
  async function send(who, task, body, token, form = null) {
    const sent = await who.go(SEND + task, { method: 'POST', headers: { 'X-CSRF-Token': token ?? '' }, body: new URLSearchParams(body) });
    let answer = {};
    try { answer = JSON.parse(sent.text); } catch { /* an error page */ }
    const next = answer.data ? await who.go(new URL(answer.data.url, base).href) : null;
    return { status: sent.status, raw: sent.text, form, ...answer, wrong: Object.values(answer.errors ?? {}).flat().join(' '), id: Number(answer.data?.url.match(/comment=(\d+)/)?.[1] ?? 0), next };
  }
  const tokenOf = async (who, at) => Browser.token(at.text) ?? Browser.token((await who.go('index.php?option=com_users&view=login')).text);
  const act = async (who, id, task, fields) => send(who, task, { id, ...fields }, await tokenOf(who, await page(who, id)));
  /** As if all comments of this test were an hour older, also those of its last run: nobody writes ten in ten minutes, except the people in a test. */
  const later = () => sql(site, `UPDATE jc7_joomcck_comments c INNER JOIN jc7_joomcck_records r ON r.id=c.record_id SET c.created=c.created - INTERVAL 1 HOUR WHERE r.title IN ('One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Secret')`);

  // ---- Off until somebody switches them on
  await later();
  await settings({ comments_by: 'none' });
  const one = await add(author1, 'One');
  const before = await page(admin, one);
  check('no comments until somebody switches them on', !before.text.includes('jcck-comments') && (await write(admin, one, 'Hello')).status === 403 && await count(one) === '0');
  const saved = await settings();
  check('the settings of comments are saved', saved.status === 200, saved.raw);

  // ---- Writing and reading
  const empty = await page(guest, one);
  check('a guest is told to log in', empty.text.includes('Log in to write a comment') && !empty.text.includes('data-jcck-comment ') && empty.text.includes('No comments yet') && formIn(empty) === null);
  const first = await write(member, one, 'Hello <b>all</b> & "more"\nnext line\n\nSee https://example.com/a?b=1&c=2). <script>alert(1)</script>');
  check('a comment is published', first.status === 200 && first.data.text.includes('Your comment is published') && first.next.text.includes('Your comment is published'), first.raw.slice(0, 300));
  clean('a page with comments', first.next);
  const seen = read(await page(guest, one))[0];
  check('everybody reads it as it was typed', seen?.name === 'member1' && seen.text.includes('<p>Hello &lt;b&gt;all&lt;/b&gt; &amp; &quot;more&quot;<br') && !seen.text.includes('<script>') && seen.text.includes('&lt;script&gt;'), seen?.text);
  check('an address in it is a link without credit', seen.text.includes('<a rel="nofollow ugc" href="https://example.com/a?b=1&amp;c=2">') && seen.text.includes('</a>).'), seen.text);
  check('the record knows how many there are', await count(one) === '1' && (await page(guest, one)).text.includes('<small>1 comment</small>'));

  // ---- What is refused
  const guestly = await write(guest, one, 'Me too');
  const tokenless = await send(member, 'save', { id: one, data: JSON.stringify({ text: 'No token' }) }, '');
  check('not by a guest, and not without the token', guestly.status === 403 && tokenless.status === 403 && /^[a-f0-9]{32}$/.test(tokenless.token) && await count(one) === '1', `${guestly.raw} ${tokenless.raw}`);
  const wrong = [await write(member, one, '  \n '), await write(member, one, 'x'.repeat(20001)), await write(member, one, 'Hello <b>all</b> & "more"\nnext line\n\nSee https://example.com/a?b=1&c=2). <script>alert(1)</script>')];
  check('empty, too long and twice', wrong.every(({ status }) => status === 422) && wrong[0].errors.text && wrong[1].errors.text && wrong[2].wrong.includes('there already') && await count(one) === '1', wrong.map((answer) => answer.wrong).join(' | '));
  const second = await add(author2, 'Two');
  const other = await write(member, second, 'On the second record');
  const mixed = [await act(admin, one, 'remove', { comment: other.id }), await write(admin, one, 'Mixed', { extra: { answer: other.id } }), await write(admin, one, 'Mixed', { extra: { edit: other.id } }), await act(admin, one, 'state', { comment: 99999999, publish: 0 })];
  check('a comment belongs to its record', mixed.every(({ status }) => status === 404) && texts(await page(guest, second)) === 'On the second record', mixed.map(({ status }) => status).join());
  const secret = await add(admin, 'Secret', { state: '1', access: '6' });
  await sql(site, `UPDATE jc7_joomcck_records SET created_by=0 WHERE id=${secret}`);
  const secretly = await write(admin, secret, 'For few');
  const outside = [await write(member, secret, 'Let me in'), await act(member, secret, 'vote', { comment: secretly.id, value: 1 }), await act(member, secret, 'remove', { comment: secretly.id }), await act(member, secret, 'close', { close: 1 })];
  check('nothing at a record one can not see', secretly.status === 200 && outside.every(({ status }) => status === 404), outside.map(({ status }) => status).join());
  await sql(site, `UPDATE jc7_joomcck_records SET state=0 WHERE id=${second}`);
  check('nothing new at a record that is not published', (await write(admin, second, 'Late')).status === 403);
  await sql(site, `UPDATE jc7_joomcck_records SET state=1 WHERE id=${second}`);

  // ---- Answers
  await settings({ comments_depth: '2' });
  const answer = await write(author1, one, 'Thank you', { answer: first.id });
  const deeper = await write(member, one, 'You are welcome', { answer: answer.id });
  const tree = read(await page(guest, one));
  check('answers stand below what they answer', tree.map(({ depth }) => depth).join() === '0,1,2' && tree[1].piece.includes('>Author<') && !tree[0].piece.includes('>Author<'), tree.map(({ depth, text }) => `${depth} ${text}`).join());
  const deepest = await write(author1, one, 'Too deep', { extra: { answer: deeper.id } });
  check('only as deep as the type says', deepest.status === 403 && read(await page(member, one))[2].tools === 'Edit,Delete' && read(await page(member, one))[1].tools === 'Answer', read(await page(member, one)).map(({ tools }) => tools).join(' '));

  // ---- Changing and deleting
  const edited = await write(member, one, 'Hello again', { edit: first.id });
  const after = read(await page(guest, one))[0];
  check('people change their own', edited.form.form.values.text.startsWith('Hello <b>all</b> & "more"\nnext line\n\nSee') && after.text === '<p>Hello again</p>' && after.piece.includes('<small>changed</small>'), JSON.stringify(edited.form.form.values));
  const foreign = [await write(author1, one, 'Mine now', { edit: first.id }), await act(author1, one, 'remove', { comment: first.id }), await act(member, one, 'state', { comment: answer.id, publish: 0 }), await write(author2, one, 'Mine now', { edit: first.id })];
  check('but not those of others, also not as the author of the record', foreign.every(({ status }) => status === 403) && texts(await page(guest, one)) === 'Hello again|Thank you|You are welcome', foreign.map(({ status }) => status).join());
  await settings({ comments_edit_own: '0', comments_delete_own: '0' });
  const locked = [await write(member, one, 'Once more', { edit: first.id }), await act(member, one, 'remove', { comment: first.id })];
  check('nor their own when the type says so', locked.every(({ status }) => status === 403) && read(await page(member, one))[0].tools === 'Answer', locked.map(({ status }) => status).join());
  await settings();
  const removed = await act(member, one, 'remove', { comment: first.id });
  const left = read(await page(guest, one));
  check('the place of a deleted comment stays for its answers', removed.status === 200 && left.length === 3 && left[0].piece.includes('was deleted') && !left[0].piece.includes('member1') && await count(one) === '2' && await sql(site, `SELECT CONCAT(user_id, name, email, address, text) FROM jc7_joomcck_comments WHERE id=${first.id}`) === '0', left[0]?.piece);
  check('nobody answers or changes what is gone', (await write(admin, one, 'Again', { extra: { answer: first.id } })).status === 404 && (await write(admin, one, 'Again', { extra: { edit: first.id } })).status === 404);
  await act(member, one, 'remove', { comment: deeper.id });
  await act(author1, one, 'remove', { comment: answer.id });
  check('and goes with the last answer', await sql(site, `SELECT COUNT(*) FROM jc7_joomcck_comments WHERE record_id=${one}`) === '0' && await count(one) === '0');

  // ---- Waiting for approval
  await settings({ comments_approve: 'all' });
  const waits = await write(member, one, 'May I?');
  const views = [texts(await page(guest, one)), texts(await page(author2, one)), texts(await page(author1, one)), texts(await page(member, one)), texts(await page(admin, one))];
  check('one that waits is for its writer and the moderators', waits.data.text.includes('approved') && views.join() === ',,,May I?,May I?' && await count(one) === '0' && read(waits.next)[0].piece.includes('Not published'), views.join());
  check('a moderator does not wait', (await write(admin, one, 'By the team')).data.text.includes('is published') && await count(one) === '1');
  await act(admin, one, 'state', { comment: waits.id, publish: 1 });
  check('published by a moderator', texts(await page(guest, one)) === 'May I?|By the team' && await count(one) === '2');
  const again = await write(member, one, 'Something else', { edit: waits.id });
  check('a change waits again', again.data.text.includes('approved') && texts(await page(guest, one)) === 'By the team' && texts(await page(member, one)) === 'Something else|By the team', again.raw);
  check('the author of the record only with the setting', (await act(author1, one, 'state', { comment: waits.id, publish: 1 })).status === 404);
  await settings({ comments_approve: 'all', comments_author_moderates: '1' });
  const helped = await act(author1, one, 'state', { comment: waits.id, publish: 1 });
  const words = await write(author1, one, 'My words in your mouth', { edit: waits.id });
  check('who then publishes and deletes, but does not change words', helped.status === 200 && words.status === 403 && read(await page(author1, one))[0].tools === 'Answer,Unpublish,Delete' && (await act(author2, one, 'state', { comment: waits.id, publish: 0 })).status === 403, `${words.status} ${read(await page(author1, one))[0].tools}`);

  // ---- Closing
  const closed = await act(author1, one, 'close', { close: 1 });
  check('the author closes the comments', closed.status === 200 && (await page(guest, one)).text.includes('The comments are closed.') && (await write(member, one, 'Too late')).status === 403 && (await write(admin, one, 'Too late')).status === 403 && formIn(await page(member, one)) === null);
  await settings({ comments_author_closes: '0' });
  check('only with the setting, and not as anybody', (await act(author1, one, 'close', { close: 0 })).status === 403 && (await act(member, one, 'close', { close: 0 })).status === 403 && (await act(admin, one, 'close', { close: 0 })).status === 200 && (await write(member, one, 'Open again')).status === 200);

  // ---- Readers
  await settings({ comments_level_access: '2' });
  const three = await add(author1, 'Three');
  const choice = formIn(await page(member, three)).form.inputs.access?.options.map(({ value }) => value) ?? [];
  const forced = await write(member, three, 'For the top', { more: { access: '6' } });
  check('people choose from their own view levels', choice.includes('2') && !choice.includes('6') && !choice.includes('3') && forced.status === 422, `${choice} ${forced.raw}`);
  const few = await write(admin, three, 'For the team', { more: { access: '6' } });
  const inside = await write(admin, three, 'Also for the team', { answer: few.id, more: { access: '1' } });
  check('others do not find it, nor the answers to it', few.status === 200 && inside.status === 200 && texts(await page(member, three)) === '' && texts(await page(admin, three)) === 'For the team|Also for the team' && (await write(member, three, 'Me too', { extra: { answer: few.id } })).status === 404, texts(await page(member, three)));
  await settings();

  // ---- Private
  await settings({ comments_private_write_access: '2' });
  const four = await add(author1, 'Four');
  const asks = await write(member, four, 'A question for the author', { more: { private: '1' } });
  const answers = await write(author1, four, 'An answer for the member', { answer: asks.id });
  const open = await write(author2, four, 'For everybody');
  const who = { guest, author2, member, author1, admin };
  const found = Object.fromEntries(await Promise.all(Object.entries(who).map(async ([name, one]) => [name, texts(await page(one, four))])));
  const all = 'A question for the author|An answer for the member|For everybody';
  check('a private conversation is between two', found.guest === 'For everybody' && found.author2 === 'For everybody' && found.member === all && found.author1 === all && found.admin === all, JSON.stringify(found));
  check('the number of comments does not tell', await count(four) === '1' && (await page(guest, four)).text.includes('<small>1 comment</small>') && (await page(member, four)).text.includes('<small>3 comments</small>'));
  check('nobody else gets to it', (await write(author2, four, 'Hm?', { extra: { answer: asks.id } })).status === 404 && (await act(author2, four, 'vote', { comment: answers.id, value: 1 })).status === 404);
  const closer = await write(author1, four, 'Between us', { answer: open.id, more: { private: '1' } });
  check('an answer can be private where the comment is not', texts(await page(author2, four)) === `For everybody|Between us` && texts(await page(guest, four)) === 'For everybody' && closer.status === 200, texts(await page(author2, four)));
  await settings({ comments_private_write_access: '2', comments_private_author: '0' });
  check('the author of the record only with the setting', texts(await page(author1, four)) === '-|An answer for the member|For everybody|Between us', texts(await page(author1, four)));
  await settings();
  check('nobody writes private ones without the setting', !formIn(await page(member, four)).form.inputs.private);

  // ---- Votes
  await later();
  await settings({ comments_vote_access: '2', comments_unpublish_at: '2' });
  const five = await add(author1, 'Five');
  const good = await write(member, five, 'What do you think?');
  const votes = (at) => [...at.text.matchAll(/<span>I (?:like|don(?:'|&#039;)t like) it<\/span> (\d+)/g)].map((match) => match[1]).join();
  await act(author1, five, 'vote', { comment: good.id, value: 1 });
  check('a vote counts', votes(await page(guest, five)) === '1,0', votes(await page(guest, five)));
  await act(author1, five, 'vote', { comment: good.id, value: -1 });
  const turned = votes(await page(guest, five));
  await act(author1, five, 'vote', { comment: good.id, value: -1 });
  check('can be changed, and taken back', turned === '0,1' && votes(await page(guest, five)) === '0,0', turned);
  const bad = [await act(member, five, 'vote', { comment: good.id, value: 1 }), await act(guest, five, 'vote', { comment: good.id, value: 1 }), await act(author1, five, 'vote', { comment: good.id, value: 5 })];
  check('not for their own, not without the level, and only one thumb', bad.map(({ status }) => status).join() === '403,403,500' && votes(await page(guest, five)) === '0,0', bad.map(({ status }) => status).join());
  await Promise.all([author1, author2].map((one) => act(one, five, 'vote', { comment: good.id, value: -1 })));
  check('a comment many dislike is taken down', texts(await page(guest, five)) === '' && texts(await page(admin, five)) === 'What do you think?' && await count(five) === '0');

  // ---- Guests, and the form without a script
  await settings({ comments_write_access: '1', comments_approve: 'guests' });
  const six = await add(author1, 'Six');
  /** What a browser without a script sends: everything in <noscript>, to the address of the form. */
  async function plain(one, id, typed, { query = '', token = true } = {}) {
    const open = await page(one, id, query);
    const form = open.text.match(/<form class="jcck-form jcck-comment-form"[^>]*action="([^"]*)"[\s\S]*?<noscript>([\s\S]*?)<\/noscript>/);
    const body = new URLSearchParams([...(form?.[2] ?? '').matchAll(/<input type="hidden" name="([^"]*)" value="([^"]*)">/g)].map(([, name, value]) => [name, value]).filter(([name]) => token || !/^[a-f0-9]{32}$/.test(name)));
    for (const [name, value] of Object.entries(typed)) body.set(`comment[${name}]`, value);
    return { asked: form?.[2] ?? '', ...(await one.go(new URL((form?.[1] ?? '').replaceAll('&amp;', '&'), base).href, { method: 'POST', body })) };
  }
  const person = visitor();
  const half = await plain(person, six, { name: 'Zoe <i>', email: 'not an address', text: 'Kept text & more' });
  check('what was typed is still there after a mistake', half.text.includes('value="Zoe &lt;i&gt;"') === false && half.text.includes('Kept text &amp; more</textarea>') && half.text.includes('value="not an address"') && await count(six) === '0', half.text.match(/<noscript>[\s\S]*?<\/noscript>/g)?.at(-1));
  const stale = await plain(person, six, { name: 'Zoe', email: 'zoe@example.com', text: 'Kept as well' }, { token: false });
  check('also when the page was open for too long', stale.text.includes('Kept as well</textarea>') && stale.text.includes('Send it once more') && await sql(site, `SELECT COUNT(*) FROM jc7_joomcck_comments WHERE record_id=${six}`) === '0');
  const sent = await plain(person, six, { name: 'Zoe', email: 'zoe@example.com', text: 'From a guest' });
  check('a guest writes without a script, and waits', sent.status === 200 && sent.text.includes('approved') && texts(await page(person, six)) === '' && await count(six) === '0', sent.text.match(/alert[^<]*<[^<]*/)?.[0]);
  clean('a comment without a script', sent);
  check('the next time their name is there', (await page(person, six)).text.includes('value="zoe@example.com"') && !(await page(visitor(), six)).text.includes('zoe@example.com'));
  const waiting = read(await page(admin, six))[0];
  check('only moderators see the address', waiting.piece.includes('zoe@example.com') && waiting.name === 'Zoe', waiting.piece);
  await act(admin, six, 'state', { comment: waiting.id, publish: 1 });
  const shown = await page(member, six);
  check('published, it shows the name and not the address', read(shown)[0].name === 'Zoe' && !shown.text.includes('zoe@example.com'));
  const nameless = await write(visitor(), six, 'Who am I?', { more: { name: '', email: '' } });
  check('a guest has to say who', nameless.status === 422 && nameless.errors.name && nameless.errors.email, nameless.raw);
  check('guests change nothing later', read(await page(person, six))[0].tools === 'Answer' && (await act(person, six, 'remove', { comment: waiting.id })).status === 403);
  const answered = await plain(member, six, { text: 'Hello Zoe' }, { query: `&answer=${waiting.id}` });
  const changed = await plain(member, six, { text: 'Hello again, Zoe' }, { query: `&edit=${read(answered).at(-1).id}` });
  check('answers and changes work without a script too', read(changed).map(({ depth, text }) => `${depth} ${text}`).join() === '0 <p>From a guest</p>,1 <p>Hello again, Zoe</p>', texts(changed));

  // ---- With the editor
  await later();
  await settings({ comments_editor: '1' });
  const seven = await add(author1, 'Seven');
  const rich = await write(member, seven, '<p onclick="x()">Fine <strong>words</strong> <a href="javascript:alert(1)">one</a> <a href="https://example.com" style="color:red">two</a></p><iframe src="https://example.com"></iframe><img src=x onerror=alert(1)><script>alert(2)</script><ul><li>List</li></ul>');
  const html = read(await page(guest, seven))[0]?.text ?? '';
  check('from the editor only harmless tags stay', rich.status === 200 && html.includes('<strong>words</strong>') && html.includes('<li>List</li>') && html.includes('href="https://example.com"') && !/onclick|javascript|iframe|<img|script|style/.test(html), html);
  await plain(member, seven, { text: 'Plain words\n\nin two parts' });
  check('and without a script its plain text has paragraphs', texts(await page(guest, seven)).endsWith('Plain wordsin two parts') && read(await page(guest, seven))[1].text === '<p>Plain words</p><p>in two parts</p>', read(await page(guest, seven))[1]?.text);

  // ---- Pages
  await settings({ comments_limit: '2', comments_limit_choice: '1' });
  const eight = await add(author1, 'Eight');
  const row = [];
  for (let i = 1; i <= 5; i++) row.push(await write(admin, eight, `Number ${i}`));
  const [page1, page3] = [await page(guest, eight), await page(guest, eight, '&comments_page=3')];
  check('the comments have pages', texts(page1) === 'Number 1|Number 2' && texts(page3) === 'Number 5' && texts(await page(guest, eight, '&comments_page=99')) === 'Number 5' && texts(await page(guest, eight, `&comment=${row[2].id}`)) === 'Number 3|Number 4', `${texts(page1)} / ${texts(page3)}`);
  check('people choose how many', texts(await page(guest, eight, '&comments_limit=10')).split('|').length === 5 && texts(await page(guest, eight, '&comments_limit=3')) === 'Number 1|Number 2' && page1.text.includes('comments_page=2'));
  await settings({ comments_sort: 'newest', comments_limit: '20', comments_show: ['name'] });
  const turnedAround = await page(member, eight);
  check('the newest first, with less around them', texts(turnedAround).startsWith('Number 5|Number 4') && turnedAround.text.indexOf('jcck-comment-form') < turnedAround.text.indexOf('jcck-comment-list') && !turnedAround.text.includes('jcck-avatar') && !turnedAround.text.includes('jcck-comment-date') && !turnedAround.text.includes('jcck-comments-title'));

  // ---- Too many, and many at once
  await settings();
  await later();
  const nine = await add(author1, 'Nine');
  const crowd = await Promise.all([member, author1, author2, manager, admin].map((one, i) => write(one, nine, `At once ${i}`)));
  check('five at once all count', crowd.every(({ status }) => status === 200) && await count(nine) === '5', `${crowd.map(({ status }) => status)} ${await count(nine)}`);
  let refused = null;
  for (let i = 0; i < 10 && !refused; i++) { const next = await write(author2, nine, `Fast ${i}`); if (next.status !== 200) refused = next; }
  check('nobody writes more than ten in a moment', await sql(site, `SELECT COUNT(*) FROM jc7_joomcck_comments WHERE record_id=${nine}`) === '14' && refused?.status === 422 && refused.wrong.includes('Wait a little'), refused?.raw);

  // ---- Lists
  const list = async (query = '') => (await guest.go(link(`view=records&app_id=${ids.appId}${query}`))).text;
  const most = await list('&sort=comments');
  check('lists show the number and sort by it', /jcck-card-title">\s*<a[^>]*>Nine</.test(most) && most.indexOf('>Nine<') < most.indexOf('>Eight<') && most.indexOf('>Eight<') < most.indexOf('>Secret<') || (most.indexOf('>Nine<') < most.indexOf('>Eight<') && /jcck-comment-count"[^>]*>5 comments</.test(most)), most.match(/jcck-comment-count"[^>]*>[^<]*/g)?.join());
  const show = (where) => call('apps.save', { id: ids.appId, values: { title: `Talk ${stamp}`, access: '1', state: '1', types: [String(ids.typeId)], params: { list_layout: 'table', show_comments: where } } });
  await show('list');
  check('in a table too, and only where the App shows them', (await list()).includes('<th scope="col">Comments</th>') && !(await page(guest, nine)).text.includes('jcck-comments'));
  await show('none');
  const nowhere = await list();
  check('or nowhere', !nowhere.includes('jcck-comment-count') && !nowhere.includes('value="comments"') && !(await page(guest, nine)).text.includes('jcck-comments'));
  await show('both');

  // ---- Another service
  await settings({ comments_by: 'outside' });
  const theirs = await page(member, nine);
  check('another service gets its place', theirs.status === 200 && !theirs.text.includes('jcck-comments') && (await write(member, nine, 'Here')).status === 403 && !(await list()).includes('jcck-comment-count'));
}

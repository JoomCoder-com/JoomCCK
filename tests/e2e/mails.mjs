// Mails about messages, and what the scheduled task does: who gets one, in which language, how often, and how it stops.
import { joomla, sql } from '../lib/cli.mjs';
import { talk } from '../lib/comments.mjs';
import { withMail } from '../lib/mail.mjs';

const Q = (text) => `'${text}'`;

export default async function (w) {
  const { site, base, check, clean, guest, call, formIn, stamp } = w;
  const [author, german, member, manager] = await Promise.all(['author1', 'german1', 'member1', 'manager1'].map((name) => w.person(name)));
  const name = `Mailed ${stamp}`;
  const { ids, settings, add, write, later } = await talk(w, name);
  const setApp = (messages = {}) => call('apps.save', { id: ids.appId, values: { title: name, access: '1', state: '1', types: [String(ids.typeId)], params: {
    follow: ['app', 'record'], messages: { record_new: { text: 'Look, {title} in {app}' }, ...messages },
    languages: { 'de-DE': { title: `Gemailt ${stamp}`, params: { messages: { record_new: { text: 'Neu in {app}: {title}' } } } } },
  } } });
  const follow = async (who, kind, id, on = 1) => who.go('index.php?option=com_joomcck&task=follow.set&format=json', { method: 'POST', headers: { 'X-CSRF-Token': await who.readToken('') }, body: new URLSearchParams({ kind, id: String(id), on: String(on) }) });
  const idOf = (person) => sql(site, `SELECT id FROM jc7_users WHERE username='${person}'`);
  const [germanId, memberId, authorId] = await Promise.all(['german1', 'member1', 'author1'].map(idOf));
  const task = await sql(site, "SELECT MAX(id) FROM jc7_scheduler_tasks WHERE type='joomcck.tell'");
  const choice = (id) => sql(site, `SELECT CONCAT_WS(' ', schedule, failures, retry_at > UTC_TIMESTAMP()) FROM jc7_joomcck_message_choices WHERE user_id=${id}`);
  const waiting = (id) => sql(site, `SELECT COUNT(*) FROM jc7_joomcck_messages WHERE mail=1 AND app_id=${ids.appId} AND user_id=${id}`);
  const post = (url, fields) => guest.go(url, { method: 'POST', body: new URLSearchParams(fields) });
  const choose = async (who, change) => {
    const form = formIn(await who.go('index.php?option=com_joomcck&view=messages&show=settings'));
    return who.go(new URL(form.send.url, base).href, { method: 'POST', headers: { 'X-CSRF-Token': form.send.token }, body: new URLSearchParams({ data: JSON.stringify({ ...form.form.values, ...change }) }) });
  };

  await settings();
  await setApp();
  check('the package made the task and the template of the mails', task !== 'NULL' && await sql(site, "SELECT COUNT(*) FROM jc7_mail_templates WHERE template_id='com_joomcck.messages'") === '1', task);

  await withMail(site, async (mails) => {
    /** Runs the task, as often as it wants to go on, and returns the mails to some people. Other parts of the test have messages too: they are left out. */
    const run = async (...args) => {
      await sql(site, `UPDATE jc7_joomcck_messages SET mail=0 WHERE mail=1 AND app_id<>${ids.appId}`);
      const from = mails.length;
      for (let times = 0; times < 5; times++) {
        await joomla(site, ['scheduler:run', `--id=${task}`, ...(args.length ? args : [`--live-site=${base}`])]);
        if (await sql(site, `SELECT last_exit_code FROM jc7_scheduler_tasks WHERE id=${task}`) !== '123') break;
      }
      return Object.fromEntries(mails.slice(from).map((mail) => [String(mail.to).split('@')[0], mail]));
    };
    await sql(site, `UPDATE jc7_joomcck_message_choices SET schedule='now', failures=0, retry_at=NULL, language='', muted='' WHERE user_id IN (${germanId}, ${memberId}, ${authorId})`);
    await follow(german, 'app', ids.appId);
    await follow(member, 'app', ids.appId);

    // ---- One thing is new
    await later("LIKE '%'");
    const title = `"One" & more ${stamp}`;
    const one = await add(author, title);
    const unknown = await run('--no-interaction');
    check('without the address of the website nothing is sent, and nothing is lost', Object.keys(unknown).length === 0 && await waiting(memberId) === '1', JSON.stringify(unknown));
    const first = await run();
    const mail = first.member1 ?? { subject: '', text: '', head: '' };
    const siteName = (mail.text.match(/new for you on (.*?):/) ?? [])[1];
    check('who follows the App gets a mail, and not who wrote the record', Boolean(first.member1 && first.german1) && !first.author1, Object.keys(first).join());
    check('it says what is new', mail.subject === `Look, ${title} in ${name} - ${siteName}` && mail.text.includes(`Hello member1,\n\nthis is new for you on ${siteName}:\n\nLook, ${title} in ${name}\n`), `${mail.subject}\n${mail.text}`);
    check('nothing of the template is left in it', !/[{}]|COM_JOOMCCK|&amp;|<[a-z]/.test(mail.subject + mail.text), mail.text);
    const link = mail.text.match(/http\S+/)?.[0] ?? '';
    const opened = await guest.go(link || base);
    check('its link leads to the record', link.startsWith(`${base}/index.php`) && opened.status === 200 && opened.text.includes(`more ${stamp}`) && link.includes(`/${one}-`), `${link} ${opened.status} ${opened.url} ${opened.text.match(/<h1[\s\S]*?<\/h1>/)?.[0]}`);
    check('in the language of the account', first.german1?.subject.startsWith(`Neu in Gemailt ${stamp}: ${title} - `), first.german1?.subject);
    check('a mail program knows that a machine wrote it, and how to stop it', /^List-Unsubscribe: <http\S+message\.stop\S+>/mi.test(mail.head.replace(/\r\n[ \t]+/g, ' ')) && /^List-Unsubscribe-Post: List-Unsubscribe=One-Click/mi.test(mail.head) && /^Auto-Submitted: auto-generated/mi.test(mail.head), mail.head);
    check('a mail comes once', Object.keys(await run()).length === 0);

    // ---- Comments
    await write(manager, one, 'Nice <b>place</b>, and "cheap"');
    const talked = await run();
    check('a comment comes with its first words', talked.author1?.subject.startsWith(`manager1 commented on ${title}`) && talked.author1.text.includes('"Nice <b>place</b>, and "cheap""') && !talked.member1 && talked.author1.text.includes('#comment-'), JSON.stringify(talked));
    await write(manager, one, 'Read on the website');
    await author.go(`index.php?option=com_joomcck&view=record&id=${one}`);
    check('what was read needs no mail', !(await run()).author1 && await waiting(authorId) === '0');
    await setApp({ comment_new: { mail: '0' } });
    await write(manager, one, 'Only on the website');
    check('the App says what comes as a mail', !(await run()).author1 && await sql(site, `SELECT COUNT(*) FROM jc7_joomcck_messages WHERE user_id=${authorId} AND app_id=${ids.appId} AND read_at IS NULL`) === '1');
    await setApp({ comment_new: { mail: '1' } });

    // ---- How often
    await choose(member, { schedule: 'day' });
    await add(author, `Two ${stamp}`);
    await add(author, `Three ${stamp}`);
    const early = await run();
    check('once a day is not now', !early.member1 && Boolean(early.german1) && await waiting(memberId) === '2', Object.keys(early).join());
    check('what is new comes in one mail', /^2 new messages - /.test(early.german1?.subject ?? '') || early.german1?.text.includes(`Two ${stamp}`) && early.german1.text.includes(`Three ${stamp}`), early.german1?.subject);
    await sql(site, `UPDATE jc7_joomcck_message_choices SET mailed=mailed - INTERVAL 1 DAY WHERE user_id=${memberId}`);
    const daily = (await run()).member1;
    check('but the next day, with all of it', daily?.subject.startsWith('2 new messages - ') && daily.text.indexOf(`Two ${stamp}`) > 0 && daily.text.indexOf(`Two ${stamp}`) < daily.text.indexOf(`Three ${stamp}`), daily?.text);
    await add(author, `Four ${stamp}`);
    await choose(member, { schedule: 'never' });
    const never = [await waiting(memberId), (await run()).member1];
    await add(author, `Five ${stamp}`);
    check('never is never', never[0] === '0' && !never[1] && await waiting(memberId) === '0' && !(await run()).member1, never.join());
    await choose(member, { schedule: 'now', language: 'de-DE' });
    await add(author, `Six ${stamp}`);
    check('people choose the language of their mails', (await run()).member1?.subject.startsWith(`Neu in Gemailt ${stamp}: Six`));
    await choose(member, { language: '' });

    // ---- Very many
    await sql(site, `INSERT INTO jc7_joomcck_messages (user_id, app_id, record_id, event, by_id, title, more, mail, created) SELECT ${memberId}, ${ids.appId}, ${one}, 'record.changed', 0, 'x', '', 1, UTC_TIMESTAMP() FROM jc7_extensions LIMIT 60`);
    const many = (await run()).member1;
    check('a mail has an end', many?.subject.startsWith('60 new messages') && many.text.includes('And 10 more on the website') && many.text.match(/was changed/g).length === 50, many?.text.slice(-400));

    // ---- What nobody may see any more
    const gone = await add(author, `Gone ${stamp}`);
    await sql(site, `UPDATE jc7_joomcck_records SET access=6 WHERE id=${gone}`);
    check('what a person can not see any more is not in a mail', !(await run()).member1 && await waiting(memberId) === '0');

    // ---- As HTML
    const style = (value) => sql(site, `UPDATE jc7_extensions SET params=JSON_SET(IF(params='' OR params='{}', '{}', params), '$.mail_style', '${value}') WHERE element='com_mails'`);
    await style('html');
    await add(author, `<b>Seven</b> & "eight" ${stamp}`);
    const html = (await run()).member1;
    const bold = await write(manager, one, 'So <b>bold</b>, {NAME} {STOPURL}');
    const quoted = (await run()).author1;
    await style('plaintext');
    check('so does a comment', quoted?.text.includes('<blockquote>So &lt;b&gt;bold&lt;/b&gt;, {NAME} {STOPURL}</blockquote>'), quoted?.text.slice(quoted.text.indexOf('Hello') - 50) ?? bold.raw);
    check('as HTML it has links, and what people wrote stays text', /<a href='http[^']*record[^']*'>Look, Seven &amp; &quot;eight&quot;/.test(html?.text ?? '') && /<a href='http[^']*message\.stop[^']*'>No more mails<\/a>/.test(html?.text ?? '') && !/[{}]/.test(html.text.replace(/<style[\s\S]*?<\/style>/g, '')), html?.text.slice(html.text.indexOf('Hello') - 200));

    // ---- What does not get out
    await add(author, `Nine ${stamp}`);
    await sql(site, `UPDATE jc7_users SET email='nowhere' WHERE id=${germanId}`);
    const wrong = await run();
    const after = [await choice(germanId), await waiting(germanId)];
    const again = [Object.keys(await run()).length, await choice(germanId)];
    await sql(site, `UPDATE jc7_users SET email='german1@example.com' WHERE id=${germanId}`);
    check('one wrong address does not stop the others', Boolean(wrong.member1) && !wrong.german1 && after.join() === 'now 1 1,1', after.join());
    check('it is tried again later, and not at once', again.join() === '0,now 1 1', again.join());
    await sql(site, `UPDATE jc7_joomcck_message_choices SET retry_at=UTC_TIMESTAMP() - INTERVAL 1 MINUTE WHERE user_id=${germanId}`);
    check('then it comes', (await run()).german1?.subject.includes('Nine') && await choice(germanId) === 'now 0', await choice(germanId));
    await add(author, `Ten ${stamp}`);
    await sql(site, `UPDATE jc7_users SET email='nowhere' WHERE id=${germanId}`);
    await sql(site, `UPDATE jc7_joomcck_message_choices SET failures=11 WHERE user_id=${germanId}`);
    await run();
    await sql(site, `UPDATE jc7_users SET email='german1@example.com' WHERE id=${germanId}`);
    check('after many tries nobody tries any more', await waiting(germanId) === '0' && (await choice(germanId)).startsWith('now 0'), await choice(germanId));
    await sql(site, `UPDATE jc7_joomcck_message_choices SET retry_at=NULL WHERE user_id=${germanId}`);

    // ---- What comes with time
    const due = (id, set) => sql(site, `UPDATE jc7_joomcck_records SET ${set}, next_date=UTC_TIMESTAMP() - INTERVAL 1 MINUTE WHERE id=${id}`);
    const past = 'UTC_TIMESTAMP() - INTERVAL 1 MINUTE';
    const planned = await add(author, `Planned ${stamp}`);
    await sql(site, `DELETE FROM jc7_joomcck_messages WHERE record_id=${planned}`);
    await due(planned, `announced=0, publish_up=${past}`);
    const open = await run();
    check('a planned record is new when its day comes', open.member1?.subject.startsWith(`Look, Planned ${stamp}`) && await sql(site, `SELECT CONCAT(announced, next_date IS NULL) FROM jc7_joomcck_records WHERE id=${planned}`) === '11', JSON.stringify(open));
    await due(planned, `featured=1, featured_down=${past}`);
    const plain = await run();
    check('not featured any more', plain.author1?.subject.startsWith(`Planned ${stamp} is not featured any more`) && await sql(site, `SELECT CONCAT(featured, featured_down IS NULL) FROM jc7_joomcck_records WHERE id=${planned}`) === '01', JSON.stringify(plain));
    await due(planned, `publish_down=${past}`);
    const over = await run();
    check('its time is over', over.author1?.subject.startsWith(`The time of Planned ${stamp}`) && !over.member1, JSON.stringify(over));
    check('and that is told once', Object.keys(await run()).length === 0);

    // ---- No more mails
    const stop = mail.text.match(/No more mails: (\S+)/)?.[1] ?? '';
    const asked = await guest.go(stop);
    clean('the page of the link "No more mails"', asked);
    check('the link only asks, without logging in', asked.status === 200 && asked.text.includes('Send me no more mails') && (await choice(memberId)).startsWith('now'), asked.url);
    const others = stop.replace(`person=${memberId}`, `person=${germanId}`);
    const refused = [await guest.go(others), await post(others, { 'List-Unsubscribe': 'One-Click' }), await guest.go(stop.slice(0, -1)), await guest.go(asked.url.replace(/key=\w+/, 'key=1'))].map(({ status }) => status).join();
    check('it is only for the person who got the mail', refused === '403,403,403,403' && !(await choice(germanId)).startsWith('never'), refused);
    const done = await post(stop, {});
    check('the button does it', done.text.includes('You get no more mails') && (await choice(memberId)).startsWith('never'), done.url);
    await choose(member, { schedule: 'now' });
    await add(author, `Eleven ${stamp}`);
    const button = await post(stop, { 'List-Unsubscribe': 'One-Click' });
    check('so does the button of a mail program, without a page', button.status === 200 && button.text === 'You get no more mails about your messages.' && (await choice(memberId)).startsWith('never') && !(await run()).member1, button.text.slice(0, 200));
    await choose(member, { schedule: 'now' });

    // ---- Once a day
    await sql(site, `INSERT INTO jc7_joomcck_messages (user_id, app_id, record_id, event, title, more, mail, created, read_at) VALUES (${memberId}, ${ids.appId}, ${one}, 'record.new', 'old', '', 0, UTC_TIMESTAMP() - INTERVAL 100 DAY, UTC_TIMESTAMP() - INTERVAL 91 DAY),
      (${memberId}, ${ids.appId}, ${one}, 'record.new', 'kept', '', 0, UTC_TIMESTAMP() - INTERVAL 100 DAY, UTC_TIMESTAMP() - INTERVAL 80 DAY), (99999999, ${ids.appId}, ${one}, 'record.new', 'nobody', '', 1, UTC_TIMESTAMP(), NULL)`);
    await sql(site, `INSERT INTO jc7_joomcck_follows (user_id, app_id, kind, target_id, muted, created) VALUES (99999999, ${ids.appId}, 'app', ${ids.appId}, 0, UTC_TIMESTAMP())`);
    const left = () => sql(site, `SELECT CONCAT((SELECT GROUP_CONCAT(title ORDER BY title) FROM jc7_joomcck_messages WHERE app_id=${ids.appId} AND title IN (${['old', 'kept', 'nobody'].map(Q)})), (SELECT COUNT(*) FROM jc7_joomcck_follows WHERE user_id=99999999))`);
    await run();
    const today = await left();
    await sql(site, `UPDATE jc7_scheduler_tasks SET last_execution=last_execution - INTERVAL 1 DAY WHERE id=${task}`);
    await run();
    check('the first run of a day takes away what is old, and people who are gone', today === 'kept,nobody,old1' && await left() === 'kept0', `${today} ${await left()}`);
  });

  // ---- Started by somebody who visits the website
  await withMail(site, async (mails) => {
    await add(author, `Visited ${stamp}`);
    await sql(site, `UPDATE jc7_joomcck_messages SET mail=0 WHERE mail=1 AND app_id<>${ids.appId}`);
    await sql(site, `UPDATE jc7_scheduler_tasks SET next_execution=IF(id=${task}, '2020-01-01', UTC_TIMESTAMP() + INTERVAL 1 DAY)`);
    const visit = await guest.go('index.php?option=com_ajax&format=json&plugin=RunSchedulerLazy&group=system');
    const both = ['german1', 'member1'].map((person) => mails.find(({ to }) => String(to).startsWith(person)));
    check('a visitor of the website starts the task too, and everybody reads their own language', both[0]?.subject.startsWith(`Neu in Gemailt ${stamp}: Visited`) && both[1]?.subject.startsWith(`Look, Visited ${stamp}`) && both[1].text.includes(`${base}/index.php`), `${visit.status} ${visit.text.slice(0, 200)} ${both[1]?.text}`);
  });

  // ---- Without the task
  const note = 'Nobody gets a mail at the moment';
  const has = async () => JSON.stringify((await call('apps.get', { id: ids.appId })).data.form).includes(note);
  const on = await has();
  await sql(site, `UPDATE jc7_scheduler_tasks SET state=0 WHERE id=${task}`);
  const off = await has();
  await sql(site, `UPDATE jc7_scheduler_tasks SET state=1 WHERE id=${task}`);
  check('the settings say when nobody sends the mails', !on && off, `${on} ${off}`);
}

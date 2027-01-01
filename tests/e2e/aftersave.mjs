// After saving: what people read, where they go, and who gets a mail. Every form has its own.
import { changes } from '../lib/changes.mjs';
import { asked, changed } from '../lib/settings.mjs';
import { withMail, withoutMail } from '../lib/mail.mjs';

export default async function (w) {
  const { site, base, check, clean, call, submit, guest, stamp } = w;
  const ids = await w.homes('After');
  const { appId, typeId } = ids;
  await w.field(typeId, 'html', 'Story');
  const member = await w.person('member1');
  const admin = await w.person('admin');
  const get = async (alias = 'main') => (await call('forms.get', { typeId, alias })).data;
  const set = async (params, alias = 'main') => {
    const { settings } = await get(alias);
    return call('forms.save', { typeId, alias, values: changed(settings, Object.fromEntries(Object.entries(params).map(([name, value]) => [`params.${name}`, value]))) });
  };
  /** The messages of Joomla, as HTML. */
  const said = (page) => JSON.parse(page.text.match(/"joomla\.messages":(\[.*?\}\])/)?.[1] ?? '[]').flatMap((one) => Object.values(one).flat()).join(' | ');
  const add = (who, values = {}, url = undefined) => submit(ids, who, { title: 'Fish & chips', 'fields.city': 'Fes', ...values }, url);
  const at = (page) => decodeURIComponent(page.url.replace(base, ''));

  // ---- What can be set
  const questions = asked((await get()).settings);
  check('the main form has these settings too, and no others', 'params.after' in questions && 'params.mail_to' in questions && !('title' in questions) && !('params.by_link' in questions), Object.keys(questions).join());
  check('its help names the answers', questions['params.after_text'].help.includes('{fields.city}') && questions['params.after_text'].help.includes('{title}'), questions['params.after_text'].help);
  check('an address is needed for "another address"', 'params.after_url' in ((await set({ after: 'url' })).errors ?? {}));
  for (const bad of ['javascript:alert(1)', '//example.com', 'data:text/html,x']) check(`and has to be one: ${bad}`, (await set({ after: 'url', after_url: bad })).status === 422);
  const wrong = await set({ mail_when: 'new', mail_to: [{ address: 'nobody' }] });
  check('a mail needs a real address', wrong.status === 422 && Object.keys(wrong.errors ?? {}).some((path) => path.startsWith('params.mail_to')), wrong.raw);

  // ---- The usual way, and an own message
  const usual = await add(member);
  check('without settings, people see their record', said(usual) === 'Saved.' && usual.text.includes('jcck-record'), `${said(usual)} ${at(usual)}`);
  await set({ after_text: 'Thanks, {user}!\n{title} in {fields.city}: {fields.kind}. {fields.secret}{fields.nothing}{fields.story} <b>Bye</b>' });
  const own = await add(member, { 'fields.kind': ['flat', 'house'], 'fields.story': '<p>One</p><p>Two</p>' });
  check('an own message has the answers in it, as text', /^Thanks, [^{]+!<br ?\/?>\s*Fish &amp; chips in Fes: Flat, House &amp; garden\. One Two Bye$/.test(said(own)), said(own));
  clean('own message', own);
  await set({ after_text: 'Hello {title}: {fields.secret}' });
  const { data: secret } = await call('fields.save', { id: ids.fieldIds[8], type: 'text', typeId, values: { label: 'Secret', state: '1', access_view: '6', access_edit: '6' } });
  check('control: there is a field for Super Users only', Boolean(secret));
  check('who saved it reads what they may see', said(await add(admin, { 'fields.secret': 'gold' })) === 'Hello Fish &amp; chips: gold');

  // ---- Where people go
  const ways = {
    list: (page) => at(page).includes(`/records/${appId}`) && page.text.includes('Fish &amp; chips'),
    again: (page) => /view=form|\/form/.test(at(page)) && w.formIn(page)?.form.values.title === '',
  };
  for (const [after, fits] of Object.entries(ways)) {
    await set({ after, after_text: '' });
    const page = await add(member);
    check(`people go to: ${after}`, fits(page) && said(page) === 'Saved.', `${at(page)} ${said(page)}`);
  }
  await set({ after: 'url', after_url: 'index.php?option=com_users&view=login&from=jcck' });
  check('people go to: another page of the site', (await add(member)).url.includes('from=jcck'));
  await set({ after: 'back' });
  const address = `index.php?option=com_joomcck&view=form&app_id=${appId}&type_id=${typeId}`;
  const opened = await member.go(address, { headers: { Referer: `${base}/index.php?option=com_users&view=profile` } });
  const sent = w.formIn(opened).send.with;
  check('the form remembers where they came from', atob(sent.return ?? '') === `${base}/index.php?option=com_users&view=profile`, JSON.stringify(sent));
  check('and takes them back', /option=com_users&view=profile|users\/profile/.test((await submit(ids, member, { title: 'Back', 'fields.city': 'Fes' }, address, { return: sent.return })).url));
  const strange = await member.go(address, { headers: { Referer: 'https://example.com/x' } });
  check('another website is no place to go back to', !('return' in w.formIn(strange).send.with), JSON.stringify(w.formIn(strange).send.with));
  const away = await submit(ids, member, { title: 'Away', 'fields.city': 'Fes' }, address, { return: btoa('https://example.com/x') });
  check('nor when somebody sends one', away.url.startsWith(base) && away.text.includes('jcck-record'), away.url);

  // ---- Another form has its own
  const other = (await call('forms.add', { typeId, title: `Quick ${stamp}`, from: 'main' })).data?.alias;
  await set({ after: 'again', after_text: 'Quick one' }, other);
  const quick = await add(member, {}, `${address}&form=${other}`);
  check('another form says something else, and opens itself again', said(quick) === 'Quick one' && at(quick).includes(`form=${other}`), `${said(quick)} ${at(quick)}`);
  check('and the main one still does what it did', !said(await add(member)).includes('Quick'));

  // ---- Waiting for approval
  await call('types.save', { id: typeId, values: { params: { autopublish: '0' } } });
  await set({ after: '', after_text: 'We read it soon' });
  const waits = await add(member);
  check('people read when a record waits for approval', said(waits) === 'We read it soon | It will show on the site after approval.', said(waits));

  // ---- Mails
  await withMail(site, async (mails) => {
    const take = () => mails.splice(0);
    await add(member);
    check('nobody gets a mail unless it is set', mails.length === 0, JSON.stringify(mails));
    await set({ mail_when: 'new', mail_to: [{ address: 'one@example.com' }, { address: 'two@example.com' }], after_text: '' });
    const page = await add(member);
    const first = take();
    check('everybody on the list gets a mail of their own', first.length === 2 && first.map(({ to }) => to.join()).join(' ') === 'one@example.com two@example.com' && !first[0].head.includes('two@'), JSON.stringify(first));
    check('with a text when none is set', first[0]?.subject === `New in After ${stamp}: Fish & chips` && /^Fish & chips\nSaved by: .+\n\nhttp:\/\/localhost\/\S+fish-chips\S*$/.test(first[0]?.text ?? ''), JSON.stringify(first[0]));
    check('the person sees none of it', said(page) === 'Saved. It will show on the site after approval.', said(page));
    const link = first[0]?.text.split('\n').pop() ?? '';
    check('its link opens the record for who may see it', (await admin.go(link)).text.includes('jcck-record') && (await guest.go(link)).status === 404, link);

    await call('types.save', { id: typeId, values: { params: { autopublish: '1' } } });
    await set({ mail_when: 'both', mail_to: [{ address: 'one@example.com' }], mail_author: '1', mail_subject: 'Été: {title}', mail_text: '{fields.city} / {fields.secret} / {fields.price} / {fields.website} / {fields.garden}' });
    const made = await add(admin, { 'fields.secret': 'gold', 'fields.price': '12.5', 'fields.website': 'https://example.com/a', 'fields.garden': '1' });
    const [owner, author] = take();
    check('own texts have the answers', owner?.subject === 'Été: Fish & chips' && owner.text === 'Fes / gold / € 12.50 / https://example.com/a / Yes', JSON.stringify(owner));
    check('the person who saved it gets one too', author?.to.length === 1 && author.to[0] !== 'one@example.com' && author.text === owner?.text, JSON.stringify(author));
    const id = made.url.match(/(\d+)-fish/)?.[1];
    await call('records.state', { id: Number(id), state: 1 });
    await call('types.save', { id: typeId, values: { params: { edit_own: '1' } } });
    await submit(ids, admin, { title: 'Changed' }, `${address}&id=${id}`, { id });
    check('a change can be told as well', take().map(({ subject }) => subject).join() === 'Été: Changed,Été: Changed');
    const mine = (await add(member)).url.match(/(\d+)-fish/)?.[1];
    await submit(ids, admin, { 'fields.secret': 'silver' }, `${address}&id=${mine}`, { id: mine });
    take();
    await submit(ids, member, { title: 'Mine' }, `${address}&id=${mine}`, { id: mine });
    const [all, less] = take();
    check('nobody gets an answer they may not see', all?.text.startsWith('Fes / silver / ') && less?.text.startsWith('Fes /  / '), JSON.stringify([all?.text, less?.text]));
    await set({ mail_when: 'edit' });
    await add(member);
    check('only changes', take().length === 0);
    const { change } = changes(w, ids);
    await change(member, mine, 'fields.city', 'Fes');
    check('changing one answer to what it was is no change', take().length === 0);
    await change(member, mine, 'fields.city', 'Taza');
    const one = take();
    check('changing one answer is', one.length === 2 && one[0].text.startsWith('Taza / '), JSON.stringify(one));
    await set({ mail_when: 'new', mail_to: [] });
    await add(await w.person('member2').catch(() => member));
    check('an author alone is fine', take().length === 1);
  });
  await set({ mail_when: 'new', mail_to: [{ address: 'one@example.com' }] });
  const lost = await withoutMail(site, () => add(member));
  check('a mail that can not be sent stops nobody', lost.text.includes('jcck-record') && !/mail/i.test(said(lost)), said(lost));

  // ---- When things get another name, and as a file
  await set({ after_text: 'In {fields.city}', mail_subject: '{fields.city}', mail_text: '{fields.city} and {title}' });
  await call('fields.save', { id: ids.fieldIds[0], type: 'text', typeId, values: { name: 'town' } });
  const renamed = asked((await get()).settings);
  check('a field with another name keeps its place in the texts', renamed['params.after_text'].value === 'In {fields.town}' && renamed['params.mail_subject'].value === '{fields.town}' && renamed['params.mail_text'].value === '{fields.town} and {title}' && renamed['params.mail_when'].value === 'new', JSON.stringify(renamed['params.after_text']));
  const file = (await call('apps.export', { id: appId })).data;
  check('the file of an App has the texts, and nobody\'s address', JSON.stringify(file).includes('In {fields.town}') && !JSON.stringify(file).includes('@example.com'), JSON.stringify(file).match(/.{40}@example\.com/)?.[0]);
}

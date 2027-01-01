// Attacks. Each has a control that shows the same thing works when it is allowed.
import { decode } from '../lib/browser.mjs';
import { NOTICE } from '../lib/world.mjs';

export default async function (w) {
  const { site, check, guest, call, makeApp, stamp, submit, press, formIn, home, has, visitor } = w;
  const [author, other, member, admin, manager] = await Promise.all([
    w.person('author1'), w.person('author2'), w.person('member1'), w.person('admin'), visitor().loginAdmin('manager1'),
  ]);
  const [app, second] = [await w.homes(), await makeApp(`Second ${stamp}`)];
  const { appId, typeId, formUrl, listUrl } = app;
  const lists = async (who, query) => (await who.go(`${listUrl}&${query}`)).text;
  await submit(app, author, home(`Sea view ${stamp}`));

const adminForm = await submit(app, admin, home(`Vault ${stamp}`, { 'fields.secret': `hush${stamp}`, state: '1', featured: '0', access: '1' }));
  check('control: someone with access sees the hidden field', adminForm.text.includes(`hush${stamp}`), adminForm.url);
  const adminList = await call('records.list', { appId });
  const idOf = (title) => adminList.data.items.find((item) => item.title === `${title} ${stamp}`)?.id;
  const recordUrl = (id) => `index.php?option=com_joomcck&view=record&id=${id}&app_id=${appId}`;
  const guestVault = await guest.go(recordUrl(idOf('Vault')));
  check('hidden field: not on the record page', guestVault.status === 200 && !guestVault.text.includes(`hush${stamp}`) && !/jcck-field-secret/.test(guestVault.text));
  check('hidden field: search does not find it', !has(await lists(guest, `q=hush${stamp}`), 'Vault'));
  check('control: search finds it for someone with access', has(await lists(admin, `q=hush${stamp}`), 'Vault'));
  const secretFilter = await lists(guest, 'filter[secret]=zzzz');
  check('hidden field: filter is ignored', has(secretFilter, 'Vault') && !secretFilter.includes('name="filter[secret]'));
  const offered = await lists(admin, '');
  check('control: filter and sort are offered to someone with access', offered.includes('name="filter[secret]') && offered.includes('value="secret.asc"'));
  check('hidden field: sort is not offered', !(await lists(guest, 'sort=secret.asc')).includes('value="secret.asc"'));

  const forged = await submit(app, author, home(`Forged ${stamp}`, { 'fields.secret': 'planted', featured: '1', access: '3', created_by: '1', hits: '99' }));
  const forgedRow = (await call('records.list', { appId, search: 'Forged' })).data.items[0];
  check('extra form values are dropped', forgedRow && !forgedRow.featured && !(await admin.go(recordUrl(forgedRow.id))).text.includes('planted'), forged.url);

  await call('records.state', { id: idOf('Vault'), state: 0 });
  check('unpublished record is 404 for a guest', (await guest.go(recordUrl(idOf('Vault')))).status === 404);
  check('unpublished record is 404 for another author', (await other.go(recordUrl(idOf('Vault')))).status === 404);
  check('unpublished record is not in the list', !has((await guest.go(listUrl)).text, 'Vault'));
  check('control: a manager of the App still opens it', (await admin.go(recordUrl(idOf('Vault')))).status === 200);

  const editUrl = `${formUrl}&id=${idOf('Sea view')}`;
  check('control: the author can edit the own record', formIn(await author.go(editUrl)) !== null);
  check('another author gets no edit form', (await other.go(editUrl)).status === 403);
  const stolen = await submit(app, other, home(`Stolen ${stamp}`), formUrl, { id: String(idOf('Sea view')) });
  check('another author cannot save it', stolen.status === 403 && has((await guest.go(listUrl)).text, 'Sea view'), stolen.status);
  const trashed = await press(other, formUrl, 'record.trash', { id: String(idOf('Sea view')) });
  check('another author cannot trash it', trashed.status === 403 && has((await guest.go(listUrl)).text, 'Sea view'), trashed.status);
  check('control: a member of the submit level gets the form', formIn(await member.go(formUrl)) !== null);
  check('a guest is sent to the login page', /view=login|\/login|user\.login/.test((await guest.go(formUrl)).text));
  const moved = await submit(app, author, home(`Sea view ${stamp}`, { 'fields.city': 'Tangier' }), editUrl, { id: String(idOf('Sea view')), app_id: String(second.data.id) });
  check('an edit keeps the record in its own App', moved.text.includes('Tangier') && has((await guest.go(listUrl)).text, 'Sea view'), moved.url);
  const noToken = await author.post('index.php?option=com_joomcck&task=record.save&format=json', { app_id: appId, type_id: typeId, data: JSON.stringify({ title: `CSRF ${stamp}`, fields: { city: 'X' } }) });
  check('saving without the form token does nothing', noToken.status === 403 && !has((await admin.go(listUrl)).text, 'CSRF'), noToken.status);
  const odd = await Promise.all(['', '[]', '"x"', '{"title":{"a":1},"fields":"x"}', '{"fields":{"city":[[[[]]]]},"categories":{"a":{}},"tags":[{}]}', '['.repeat(40)].map(async (data) => author.go('index.php?option=com_joomcck&task=record.save&format=json', { method: 'POST', headers: { 'X-CSRF-Token': await author.readToken('') }, body: new URLSearchParams({ app_id: appId, type_id: typeId, data }) })));
  check('strange data is refused without an error', odd.every((answer) => answer.status === 422 && !NOTICE.test(answer.text)), odd.map((answer) => `${answer.status} ${answer.text.slice(0, 80)}`).join(' | '));

  const xss = await submit(app, author, home(`XSS ${stamp} <img src=x onerror=alert(1)>`, { 'fields.city': '"><script>alert(1)</script>' }));
  const xssList = (await guest.go(`${listUrl}&q=${encodeURIComponent('"><script>alert(2)</script>')}`)).text + (await guest.go(listUrl)).text;
  check('scripts in values and in the search box do not run', !/<img src=x|<script>alert\(/.test(xss.text + xssList));
  for (const query of ["sort=price.asc,(select sleep(20))", "sort=title' or 1=1--", "filter[price][min]=1 or 1=1", "filter[kind]=flat')) or 1=1-- ", "filter[city]=' or '1'='1", 'filter[price]=x&filter[kind][a][b]=1&filter=1', "q=\\' or 1=1 -- "]) {
    // Under load a page can take seconds. One that runs what is in the address takes 20 or more.
    const started = Date.now();
    const answer = await visitor().go(`${listUrl}&${encodeURI(query)}`);
    check(`SQL in the address is harmless: ${query}`, answer.status === 200 && Date.now() - started < 15000 && !has(answer.text, 'Vault') && !NOTICE.test(answer.text), `${answer.status} ${answer.text.match(NOTICE)?.[0] ?? ''}`);
  }
}

// Who may add, change and remove records: settings of the content type for authors, access levels for fields.
export default async function (w) {
  const { check, guest, call, submit, stamp, has } = w;
  const [author, other, member, admin] = await Promise.all(['author1', 'author2', 'member1', 'admin'].map((name) => w.person(name)));
  const made = await w.makeApp(`Rights ${stamp}`);
  const ids = { appId: made.data.id, typeId: made.data.types[0] };
  const formUrl = `index.php?option=com_joomcck&view=form&app_id=${ids.appId}&type_id=${ids.typeId}`;
  const listUrl = `index.php?option=com_joomcck&view=records&app_id=${ids.appId}`;
  const page = (id) => `index.php?option=com_joomcck&view=record&app_id=${ids.appId}&id=${id}`;
  const rules = (params) => call('types.save', { id: ids.typeId, values: { title: `Right ${stamp}`, state: '1', params: { submit_access: '2', autopublish: '1', review_edits: '0', default_access: '1', edit_own: '1', delete_own: '0', ...params } } });
  const field = (label, extra) => call('fields.save', { id: 0, type: 'text', typeId: ids.typeId, values: { label, state: '1', show_record: '1', show_list: '1', access_view: '1', access_submit: '1', access_edit: '1', params: {}, ...extra } });
  const once = await field('Once', { access_edit: '0' });
  check('a field can be closed for changes', once.status === 200, once.raw);
  await field('Later', { access_submit: '6', access_edit: '3' });
  await rules({});

  // ---- Adding
  const values = (title, more = {}) => ({ 'jform[title]': `${title} ${stamp}`, 'jform[fields][once]': 'first', ...more });
  const mine = await submit(ids, member, values('Mine', { 'jform[fields][later]': 'too early' }));
  check('a registered member of the level adds a record', has(mine.text, 'Mine') && mine.text.includes('jcck-record'), mine.url);
  check('a field closed for new records is not saved', !mine.text.includes('too early') && !(await member.go(formUrl)).text.includes('jform[fields][later]'));
  const id = (await call('records.list', { appId: ids.appId, search: 'Mine' })).data.items[0].id;
  const editUrl = `${formUrl}&id=${id}`;

  // ---- Changing the own record
  const form = await member.go(editUrl);
  check('a field closed for changes is not in the form', form.text.includes('jform[title]') && !form.text.includes('jform[fields][once]'));
  const changed = await submit(ids, member, values('Mine too', { 'jform[fields][once]': 'second' }), editUrl, { id: String(id) });
  check('and a posted value is ignored', has(changed.text, 'Mine too') && changed.text.includes('first') && !changed.text.includes('second'), changed.url);
  check('another member level sees no edit form', (await other.go(editUrl)).status === 403);
  await rules({ edit_own: '0' });
  check('authors can be kept from changing their records', (await member.go(editUrl)).status === 403);
  const blocked = await submit(ids, member, values('Sneaked in'), formUrl, { id: String(id) });
  check('also when the form is posted', blocked.status === 403 && !has((await guest.go(listUrl)).text, 'Sneaked in'), blocked.status);
  check('control: the people who look after records still can', (await admin.go(editUrl)).text.includes('jform[title]'));

  // ---- Removing the own record
  const trash = (who) => who.go(page(id)).then(async ({ text }) => submit(ids, who, {}, page(id), { task: 'record.trash', id: String(id) }).then((answer) => ({ ...answer, offered: text.includes('record.trash') })));
  const refused = await trash(member);
  check('authors can not remove their records by default', refused.status === 403 && !refused.offered && (await guest.go(page(id))).status === 200, refused.status);
  await rules({ delete_own: '1' });
  const foreign = await trash(other);
  check('and never those of others', foreign.status === 403 && !foreign.offered && (await guest.go(page(id))).status === 200, foreign.status);

  // ---- Archived: out of the lists, but links to it still work
  await call('records.state', { id, state: 2 });
  check('an archived record is not in the list', !has((await guest.go(listUrl)).text, 'Mine too') && !has((await admin.go(listUrl)).text, 'Mine too'));
  check('and its page still opens', (await guest.go(page(id))).status === 200);
  await call('records.state', { id, state: 1 });
  check('control: published again it is back', has((await guest.go(listUrl)).text, 'Mine too'));

  const gone = await trash(member);
  check('when it is allowed, the author has a button and it works', gone.offered && (await guest.go(page(id))).status === 404 && (await member.go(page(id))).status === 404, `${gone.offered} ${gone.status}`);
  check('trashed records are not in the list of the website', !has((await admin.go(listUrl)).text, 'Mine too'));
  check('control: managers find them in the app', (await call('records.list', { appId: ids.appId, state: -2 })).data.items.some((item) => item.id === id));

  // ---- Who may add
  await rules({ submit_access: '3' });
  check('people outside the level get no form', (await member.go(formUrl)).status === 403 && (await author.go(formUrl)).text.includes('jform[title]'));
  const closed = await rules({ submit_access: '0' });
  check('"Nobody" closes it for everybody', closed.status === 200 && (await author.go(formUrl)).status === 403, closed.raw);
  await rules({ submit_access: '1' });
  check('"Public" opens it for guests', (await guest.go(formUrl)).text.includes('jform[title]'));
}

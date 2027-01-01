// Who may use the management API, on both lanes. Every refusal has a control.
import { readFileSync } from 'node:fs';
import { decode } from '../lib/browser.mjs';

export default async function (w) {
  const { site, check, guest, call, makeApp, field, stamp, visitor } = w;
  const [author, member, admin, manager] = await Promise.all([
    w.person('author1'), w.person('member1'), w.person('admin'), visitor().loginAdmin('manager1'),
  ]);
  const made = await makeApp(`Homes ${stamp}`);
  const [appId, typeId] = [made.data.id, made.data.types[0]];
  // ---- The management API
  const actions = ['apps.create', 'apps.import', 'apps.export', 'packages.list', 'apps.list', 'apps.get', 'apps.save', 'types.list', 'types.get', 'types.save', 'fields.types', 'fields.get', 'fields.save', 'fields.order', 'forms.get', 'forms.draw', 'forms.add', 'forms.save', 'forms.order', 'forms.delete', 'filters.get', 'filters.draw', 'filters.combine', 'filters.add', 'filters.save', 'filters.order', 'filters.delete', 'themes.list', 'themes.get', 'themes.draw', 'themes.add', 'themes.save', 'themes.delete', 'themes.export', 'themes.import', 'records.list', 'records.state', 'categories.list', 'categories.get', 'categories.save', 'categories.add', 'categories.move', 'categories.state', 'categories.delete', 'tags.list', 'tags.add', 'tags.rename', 'tags.merge', 'tags.delete', 'comments.list', 'comments.state', 'comments.delete', 'ratings.list', 'ratings.delete', 'upgrade.status', 'upgrade.run', 'upgrade.undo', 'upgrade.convert'];
  for (const [name, who] of [['guest', guest], ['member', member], ['author', author]]) {
    const answers = await Promise.all(actions.map((action) => who.api(action, { id: appId, appId, typeId, type: 'text' })));
    check(`every API action is refused for a ${name}`, answers.every((a) => a.status === 403 && !a.data), answers.map((a) => a.status).join());
  }
  const lane = await manager.api('apps.list', {}, { lane: 'administrator/' });
  check('backend login without "manage" on JoomCCK is refused', lane.status === 403 && !lane.data, lane.status);
  check('control: the website lane works for an administrator', (await admin.api('apps.list')).data?.length >= 2);
  check('API without the token is refused', (await admin.api('apps.list', {}, { lane: 'administrator/', token: '' })).status === 403);
  check('an unknown action is refused', (await call('apps.destroy')).status === 404);
  const manage = await admin.go('index.php?option=com_joomcck&view=manage');
  check('management page works on the website and calls the website API', manage.status === 200 && decode(manage.text.match(/data-boot="([^"]*)"/)?.[1] ?? '').replaceAll('\\/', '/').includes(`"api":"/${site}/index.php`), manage.status);
  check('management page is refused for an author', (await author.go('index.php?option=com_joomcck&view=manage')).status === 403);

  // The list above is the whole API: a new action has to be added to this test.
  const kernel = readFileSync(new URL('../../administrator/components/com_joomcck/src/Api/Kernel.php', import.meta.url), 'utf8');
  const known = [...kernel.matchAll(/^\s+'([a-z]+\.[a-z]+)'\s*=> \[Ability::/gm)].map((m) => m[1]);
  check('this test covers every API action', known.length > 0 && known.every((action) => actions.includes(action)), known.filter((action) => !actions.includes(action)).join());

  // ---- Someone who builds Apps but is no Super User. Level 6 is Super Users, 3 is Special (which they have).
  const builder = await visitor().loginAdmin('builder1');
  const build = (action, data) => builder.api(action, data, { lane: 'administrator/' });
  const secret = await field(typeId, 'text', 'Secret', { access_view: '6', access_edit: '6' });
  const values = (view, edit) => ({ label: 'Secret', access_view: view, access_edit: edit, params: {} });
  const opened = await build('fields.save', { id: secret.data.id, values: values('1', '1') });
  check('nobody opens a field that is closed to them', opened.status === 403, `${opened.status} ${opened.raw}`);
  const closed = await build('fields.save', { id: 0, type: 'text', typeId, values: values('6', '1') });
  check('nor gives a level they do not have', closed.status === 403, `${closed.status} ${closed.raw}`);
  const kept = await build('fields.save', { id: secret.data.id, values: { ...values('6', '6'), description: 'Help' } });
  check('control: they can change its other settings', kept.status === 200, kept.raw);
  const special = await build('fields.save', { id: 0, type: 'text', typeId, values: { ...values('3', '3'), label: 'Special' } });
  check('control: they can use the levels they have', special.status === 200, special.raw);
  const smuggled = await build('apps.import', { blueprint: { joomcck: 1, app: { title: `Smuggled ${stamp}` }, types: [{ title: 'T', fields: [{ type: 'text', label: 'A', access_view: 'Super Users' }] }] } });
  check('an App file is held to the same rule', smuggled.status === 403, `${smuggled.status} ${smuggled.raw}`);

  // ---- Values the forms refuse
  const list = await call('apps.save', { id: 0, values: { title: ['a', 'b'], params: {} } });
  check('a list sent for a text is refused, not an error', list.status === 422, `${list.status} ${list.raw}`);
  const named = await call('apps.save', { id: 0, values: { title: `Sly ${stamp}`, package: '../../../tmp', state: '1', access: '1', params: {} } });
  const slyRow = await call('apps.get', { id: named.data?.id });
  check('the package of an App cannot be set from outside', named.status === 200 && slyRow.data?.package === '', slyRow.raw);
}

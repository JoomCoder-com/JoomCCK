// The settings of Apps, types, fields and categories: what is asked, what is refused, and what stays as it is.
import { sql } from '../lib/cli.mjs';
import { asked, changed, dig } from '../lib/settings.mjs';

export default async function (w) {
  const { site, check, call, makeApp, stamp, visitor } = w;
  const made = await makeApp(`Settings ${stamp}`);
  const [appId, typeId] = [made.data.id, made.data.types[0]];
  const app = async () => (await call('apps.get', { id: appId })).data.form;
  const saveApp = (values) => call('apps.save', { id: appId, values });

  // ---- What is asked
  const blank = asked((await call('apps.get', { id: 0 })).data.form);
  const starts = Object.fromEntries(['access', 'state', 'params.list_layout', 'params.limit', 'params.featured_first', 'params.show_chosen'].map((path) => [path, blank[path]?.value]));
  check('something new starts with the usual settings', Object.values(starts).join() === '1,1,cards,12,1,1', JSON.stringify(starts));
  const kinds = (await call('fields.types')).data;
  const category = (await call('categories.add', { appId, titles: 'One' })).data.items[0].id;
  const admin = await w.person('admin');
  const forms = [['apps.get', { id: appId }], ['types.get', { id: typeId }], ['categories.get', { id: category }], ...kinds.map(({ type }) => ['fields.get', { id: 0, type }])];
  for (const [side, ask] of [['backend', call], ['website', (action, data) => admin.api(action, data)]]) {
    const answers = await Promise.all(forms.map(([action, data]) => ask(action, data)));
    const raw = answers.flatMap((answer) => answer.raw.match(/"(?:label|text|help|title)":"[A-Z]+_[A-Z_]+"/g) ?? []);
    check(`every form opens in the ${side}, with its words`, answers.every((answer) => answer.data?.form.blocks.length) && raw.length === 0, answers.filter((answer) => !answer.data).map((answer) => answer.raw).join(' ') + raw.join(' '));
  }
  const picture = (await call('categories.get', { id: category })).data.form.drawn?.image ?? '';
  check('the picture is chosen with the media manager of Joomla', picture.includes('<joomla-field-media'), picture);

  // ---- What is refused, and where
  const wrong = await saveApp({ title: ' ', state: '7', params: { limit: '0', list_layout: 'nope', styles: { cards: { columns: 'x' } } } });
  check('every mistake is named at its question', wrong.status === 422 && Object.keys(wrong.errors ?? {}).sort().join() === 'params.limit,params.list_layout,state,title' && Object.values(wrong.errors).flat().every((text) => text && !text.includes('JOOMCCK')), wrong.raw);
  check('and nothing was saved', asked(await app()).title.value === `Settings ${stamp}`);
  const list = await call('categories.save', { id: category, values: { metadesc: ['a'], title: { a: 'b' } } });
  check('a list is no text', list.status === 422 && Object.keys(list.errors ?? {}).sort().join() === 'metadesc,title', list.raw);

  // ---- What stays
  const before = await app();
  const part = await saveApp({ params: { limit: '5' } });
  const after = await app();
  check('what is not sent stays', part.status === 200 && JSON.stringify(changed(after, { 'params.limit': '12' })) === JSON.stringify(before.values) && dig(after.values, 'params.limit') === '5', `${part.raw} ${JSON.stringify(after.values)}`);
  await saveApp({ params: { styles: { cards: { columns: '3' } } } });
  const table = await saveApp({ params: { list_layout: 'table', styles: { cards: { columns: 'x' } } } });
  const hidden = await app();
  check('what is hidden now is kept, without the nonsense', table.status === 200 && dig(hidden.values, 'params.styles.cards.columns') === '3', JSON.stringify(hidden.values));
  await saveApp({ package: 'events', created_by: 1, params: { evil: '1', limit: '' } });
  const [row, params] = (await sql(site, `SELECT CONCAT(package, '|', title), params FROM jc7_joomcck_apps WHERE id=${appId}`)).split('\t');
  const stored = JSON.parse(params);
  check('what is not asked is not saved', row === `|Settings ${stamp}` && !('evil' in stored), row + params);
  check('numbers are stored as numbers, and an empty one as usual', stored.limit === 12 && stored.show_chosen === 1 && stored.styles.cards.columns === 3 && stored.list_layout === 'table', params);

  // ---- You only give access you have: 6 is Super Users, which this person is not
  const builder = await visitor().loginAdmin('builder1');
  const build = (action, data) => builder.api(action, data, { lane: 'administrator/' });
  const field = (values) => build('fields.save', { id: 0, type: 'file', typeId, values: { label: 'Papers', ...values } });
  const levels = await Promise.all([field({ access_view: '6' }), field({ params: { download_access: '6' } }), build('types.save', { id: typeId, values: { params: { submit_access: '6' } } }), build('apps.save', { id: appId, values: { access: '6' } })]);
  check('a level is refused at its question, wherever it is', levels.map((answer) => `${answer.status} ${Object.keys(answer.errors ?? {})}`).join() === '403 access_view,403 params.download_access,403 params.submit_access,403 access', levels.map((answer) => answer.raw).join(' '));
  check('control: with their own levels they save', (await field({ access_view: '3', params: { download_access: '3' } })).status === 200);
}

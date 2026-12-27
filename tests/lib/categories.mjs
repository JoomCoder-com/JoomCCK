// What both tests about categories start with.
import { sql } from './cli.mjs';
import { asked, changed } from './settings.mjs';

export const link = (query) => `index.php?option=com_joomcck&${query}`;

/** An App with a tree of categories, of which "Secret" is for Super Users only. */
export async function categoryApp(w, title) {
  const { site, call, makeApp, stamp } = w;
  const app = await makeApp(`${title} ${stamp}`);
  const ids = { appId: app.data.id, typeId: app.data.types[0] };
  const type = (params = {}) => call('types.save', { id: ids.typeId, values: { title: `Cat ${stamp}`, state: '1', params: { submit_access: '2', autopublish: '1', review_edits: '0', default_access: '1', categories_max: '2', category_access: '1', category_required: '1', categories_limit: '', ...params } } });
  const setApp = (params = {}) => call('apps.save', { id: ids.appId, values: { title: `${title} ${stamp}`, access: '1', state: '1', types: [String(ids.typeId)], params: { list_layout: 'rows', limit: '12', sort: 'title', show_search: '1', ...params } } });
  await type();
  const added = await call('categories.add', { appId: ids.appId, parentId: 0, titles: 'News\n- Tips & tricks\n-- Deep\n\nHouses\n- Flats\n--- Lofts\nSecret' });
  const cat = Object.fromEntries((added.data?.items ?? []).map((row) => [row.title.split(' ')[0].toLowerCase(), row.id]));

  const settings = async (id) => (await call('categories.get', { id })).data.form;
  /** The questions of the settings form, by path. */
  const form = async (id) => asked(await settings(id));
  /** Saves the form like a person who changes only this. */
  const save = async (id, change, who = call) => who('categories.save', { id, values: changed(await settings(id), change) });
  await save(cat.secret, { access: '6' });

  const record = (name, chosen, more = {}) => ({ title: `${name} ${stamp}`, categories: [chosen].flat().map(String), ...more });
  /** Tip and Loft and so on: one record per category, and two that nobody or everybody sees. */
  const fill = async (member, admin) => {
    for (const [name, chosen] of [['Tip', [cat.tips, cat.flats]], ['Deep one', cat.deep], ['Flat', cat.flats], ['Loft', cat.lofts]]) await w.submit(ids, member, record(name, chosen));
    for (const [name, chosen] of [['Hush', cat.secret], ['Both', [cat.secret, cat.news]]]) await w.submit(ids, admin, record(name, chosen, { state: '1', access: '1' }));
    const rows = await sql(site, `SELECT id, title FROM jc7_joomcck_records WHERE app_id=${ids.appId}`);

    return Object.fromEntries(rows.split('\n').map((row) => row.split('\t')).map(([id, name]) => [name.trim().replace(` ${stamp}`, ''), Number(id)]));
  };

  return { ids, type, setApp, added, cat, form, save, record, fill, listUrl: link(`view=records&app_id=${ids.appId}`), pageOf: (id, more = '') => link(`view=category&id=${id}${more}`) };
}

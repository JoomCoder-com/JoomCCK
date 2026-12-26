// The categories of an App: the tree, its settings, choosing them in the form, and who sees what is in them.
import { decode } from '../lib/browser.mjs';
import { categoryApp, link } from '../lib/categories.mjs';
import { sql } from '../lib/cli.mjs';

export default async function (w) {
  const { site, check, clean, guest, call, makeApp, submit, stamp, has, visitor } = w;
  const [member, admin] = await Promise.all(['member1', 'admin'].map((name) => w.person(name)));
  const [app, second] = [await categoryApp(w, 'Cats'), await makeApp(`Other ${stamp}`)];
  const { ids, added, cat, form, save, record, fill, listUrl, pageOf } = app;

  // ---- The tree
  const outline = (answer) => (answer.data?.items ?? []).map((row) => `${'-'.repeat(row.level)}${row.title}`).join('|');
  check('many are added at once, with their levels', outline(added) === 'News|-Tips & tricks|--Deep|Houses|-Flats|--Lofts|Secret', added.raw);
  const other = (await call('categories.add', { appId: second.data.id, titles: 'Elsewhere' })).data.items[0].id;
  const twin = await call('categories.add', { appId: ids.appId, parentId: cat.houses, titles: 'Tips & tricks\nTips & tricks' });
  const twins = twin.data.items.filter((row) => row.title === 'Tips & tricks' && row.parentId === cat.houses).map((row) => row.id);
  const names = [cat.tips, ...twins].map(async (id) => (await form(id)).alias.value);
  check('an address is only taken next to it', (await Promise.all(names)).join() === 'tips-tricks,tips-tricks,tips-tricks-2', (await Promise.all(names)).join());
  const moved = await call('categories.move', { id: twins[1], parentId: 0, before: cat.houses });
  check('a category can be moved', outline(moved) === 'News|-Tips & tricks|--Deep|Tips & tricks|Houses|-Flats|--Lofts|-Tips & tricks|Secret', outline(moved));
  const loop = await Promise.all([call('categories.move', { id: cat.news, parentId: cat.deep }), call('categories.move', { id: cat.news, parentId: cat.news }), call('categories.move', { id: cat.news, parentId: other }), save(cat.news, { parent_id: String(cat.deep) }), save(cat.news, { parent_id: String(other) })]);
  check('but not into itself or another App', loop.every((answer) => [400, 422].includes(answer.status)) && outline(await call('categories.list', { appId: ids.appId })) === outline(moved), loop.map((answer) => answer.status).join());
  const early = await call('categories.delete', { id: twins[1] });
  await call('categories.state', { id: twins[1], state: -2 });
  const gone = await call('categories.delete', { id: twins[1] });
  check('it is deleted from the trash only', early.status === 400 && gone.status === 200 && !gone.data.items.some((row) => row.id === twins[1]), `${early.raw} ${gone.raw}`);
  await call('categories.state', { id: cat.houses, state: -2 });
  check('and only without others below it', (await call('categories.delete', { id: cat.houses })).status === 400);
  await call('categories.state', { id: cat.houses, state: 1 });
  const race = await Promise.all(Array.from({ length: 6 }, (_, i) => call('categories.add', { appId: second.data.id, titles: `Race\nRace ${i}` })));
  const orders = await sql(site, `SELECT COUNT(*), COUNT(DISTINCT ordering), COUNT(DISTINCT alias) FROM jc7_joomcck_categories WHERE app_id=${second.data.id}`);
  check('people adding at the same time do not get in each other\'s way', race.every((answer) => answer.status === 200) && orders === '13\t13\t13', `${race.map((answer) => answer.status).join()} ${orders}`);

  // ---- Settings
  const saved = await save(cat.news, { description: '<h3>All news</h3><script>alert(1)</script>', image: 'images/joomla_black.png', metadesc: 'News for you', 'params.meta_robots': 'noindex, follow' });
  check('a category is saved', saved.status === 200, saved.raw);
  check('a picture has to be a picture address', (await save(cat.news, { image: 'javascript:alert(1)' })).status === 422 && (await save(cat.news, { image: ['x'] })).status === 422);
  const builder = await visitor().loginAdmin('builder1');
  const build = (action, data) => builder.api(action, data, { lane: 'administrator/' });
  check('nobody opens a category that is closed to them', (await save(cat.secret, { access: '1' }, build)).status === 403 && (await save(cat.flats, { access: '6' }, build)).status === 403);
  check('control: they can change others', (await save(cat.flats, { description: 'Flats only' }, build)).status === 200);

  // ---- Choosing in the form
  const blank = await member.go(link(`view=form&app_id=${ids.appId}&type_id=${ids.typeId}&category_id=${cat.flats}`));
  const options = [...(blank.text.match(/<select[^>]*name="jform\[categories\][\s\S]*?<\/select>/)?.[0] ?? '').matchAll(/<option value="(\d*)"([^>]*)>([^<]*)/g)].map((m) => ({ id: Number(m[1]), marks: m[2], text: decode(m[3]).trim() }));
  check('the form offers the open ones', options.some((option) => option.id === cat.deep && option.text === '- - Deep') && !options.some((option) => option.id === cat.secret), JSON.stringify(options));
  check('the one it was opened from is chosen', options.find((option) => option.id === cat.flats)?.marks.includes('selected') && options.filter((option) => option.marks.includes('selected')).length === 1);
  clean('form', blank);
  const listed = async (who, url = listUrl) => (await who.go(url)).text;
  const tries = {
    'without one': record('Bad', []), 'with too many': record('Bad', [cat.news, cat.flats, cat.deep]),
    'with a closed one': record('Bad', cat.secret), 'with one of another App': record('Bad', other), 'with nonsense': record('Bad', "x' OR 1=1"),
  };
  for (const [name, values] of Object.entries(tries)) {
    const answer = await submit(ids, member, values);
    check(`a record ${name} is refused`, answer.text.includes('jform[title]') && !has(await listed(admin), 'Bad'), answer.url);
  }
  const tip = await submit(ids, member, record('First', [cat.tips, cat.flats]));
  check('control: with two it is saved, and shows both', tip.text.includes('jcck-record-categories') && tip.text.includes('Flats') && tip.text.includes('Tips &amp; tricks'), tip.url);
  clean('record', tip);
  const known = await fill(member, admin);
  const idOf = (title) => known[title];
  const recordUrl = (title) => link(`view=record&id=${idOf(title)}&app_id=${ids.appId}`);

  // ---- Closed categories
  const start = await listed(guest);
  check('a record is as closed as its category', !has(start, 'Hush') && (await guest.go(recordUrl('Hush'))).status === 404 && !has(await listed(guest, `${listUrl}&q=Hush`), 'Hush'));
  check('control: with an open one too, everybody sees it', has(start, 'Both') && (await guest.go(recordUrl('Both'))).status === 200);
  check('but not the name of the closed one', !(await listed(guest, recordUrl('Both'))).includes('>Secret<') && (await listed(admin, recordUrl('Both'))).includes('>Secret<'));
  check('its page is a 404', (await guest.go(pageOf(cat.secret))).status === 404 && (await admin.go(pageOf(cat.secret))).status === 200 && (await guest.go(pageOf(999999))).status === 404);
  check('the start page does not name it', !start.includes('>Secret<') && (await listed(admin)).includes('>Secret<'));
  await call('categories.state', { id: cat.houses, state: 0 });
  const less = await listed(guest);
  check('what is below an unpublished one is closed too', !has(less, 'Flat') && !has(less, 'Loft') && has(less, 'Tip') && (await guest.go(pageOf(cat.lofts))).status === 404, less.match(/jcck-count[^<]*<?[^<]*/)?.[0]);
  check('authors still find their own records', has(await listed(member), 'Loft') && (await member.go(recordUrl('Loft'))).status === 200);
  const editUrl = link(`view=form&app_id=${ids.appId}&type_id=${ids.typeId}&id=${idOf('Tip')}`);
  await submit(ids, member, record('Tip', cat.tips), editUrl, { id: String(idOf('Tip')) });
  const links = (title) => sql(site, `SELECT GROUP_CONCAT(category_id ORDER BY ordering) FROM jc7_joomcck_record_categories WHERE record_id=${idOf(title)}`);
  check('saving keeps a category the author cannot see', await links('Tip') === `${cat.tips},${cat.flats}`, await links('Tip'));
  await call('categories.state', { id: cat.houses, state: 1 });
  check('control: published again, everything is back', has(await listed(guest), 'Loft'));
}

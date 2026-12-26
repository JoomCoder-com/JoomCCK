// Categories on the website: their pages and addresses, starting a record from one, and Apps with them as files.
import { decode } from '../lib/browser.mjs';
import { categoryApp, link } from '../lib/categories.mjs';
import { sql } from '../lib/cli.mjs';

export default async function (w) {
  const { site, base, check, clean, guest, call, submit, stamp, has, visitor } = w;
  const [author, member, admin] = await Promise.all(['author1', 'member1', 'admin'].map((name) => w.person(name)));
  const { ids, type, setApp, cat, save, record, fill, listUrl, pageOf } = await categoryApp(w, 'Pages');
  const builder = await visitor().loginAdmin('builder1');
  const build = (action, data) => builder.api(action, data, { lane: 'administrator/' });
  const listed = async (who, url = listUrl) => (await who.go(url)).text;
  await save(cat.news, { description: '<h3>All news</h3><script>alert(1)</script>', image: 'images/joomla_black.png', metadesc: 'News for you', 'params.meta_robots': 'noindex, follow' });
  const known = await fill(member, admin);

  // ---- Pages
  await setApp({ category_records: 'below', category_styles: { index: { levels: '2', counts: 'all', text: 'short', scope: 'below', columns: '0', limit: '0', sort: 'order', tag: 'h3', image: '1', boxes: '1', empty: '1', title: '0' } } });
  const home = await guest.go(listUrl);
  clean('start page', home);
  const counts = Object.fromEntries([...home.text.matchAll(/>([^<>]+)<\/a>\s*<span class="jcck-category-count">(\d+)</g)].map((m) => [decode(m[1]).trim(), Number(m[2])]));
  check('it shows the categories with their numbers', counts.News === 3 && counts.Houses === 3 && counts.Flats === 3 && counts.Lofts === 1 && counts.Deep === 1, JSON.stringify(counts));
  check('with picture and text', /<img[^>]*joomla_black\.png/.test(home.text) && home.text.includes('All news'));
  const news = await guest.go(pageOf(cat.news));
  clean('category page', news);
  check('a category page has its title, text and records', /<h1[^>]*>News</.test(news.text) && news.text.includes('<h3>All news</h3>') && ['Tip', 'Deep one', 'Both'].every((title) => has(news.text, title)) && !has(news.text, 'Flat'), news.text.match(/<h1[^>]*>[^<]*/)?.[0]);
  check('and what search engines need', news.text.includes('News for you') && news.text.includes('noindex, follow') && /<link href="[^"]*" rel="canonical"/.test(news.text), news.text.match(/<link[^>]*canonical[^>]*/)?.[0]);
  check('no script in it', !/<script[^>]*>alert/.test(news.text));
  await save(cat.news, { 'params.records': 'own', 'params.list_layout': 'cards', 'params.category_layout': 'none' });
  const own = await listed(guest, pageOf(cat.news));
  check('a category can have its own settings', has(own, 'Both') && !has(own, 'Tip') && own.includes('"jcck-cards"') && !own.includes('jcck-index') && !(await listed(guest, pageOf(cat.flats))).includes('"jcck-cards"'));
  await save(cat.news, { 'params.records': '', 'params.list_layout': '', 'params.category_layout': '' });
  const found = await listed(guest, pageOf(cat.news, `&q=${stamp}`));
  check('a search stays in the category', has(found, 'Tip') && !has(found, 'Loft'));
  await setApp({ category_search: 'app', home_records: 'none' });
  check('or looks in the whole App', has(await listed(guest, pageOf(cat.news, `&q=${stamp}`)), 'Loft'));
  const bare = await listed(guest);
  check('the start page can show categories only', !has(bare, 'Tip') && !bare.includes('jcck-count') && bare.includes('jcck-categories') && has(await listed(guest, `${listUrl}&q=${stamp}`), 'Tip'));
  await type({ category_required: '0' });
  await submit(ids, member, record('Loose', []));
  await setApp({ home_records: 'root' });
  const root = await listed(guest);
  check('or records without a category', has(root, 'Loose') && !has(root, 'Tip'));

  // ---- Breadcrumbs without a menu item: the App, then the categories
  const crumbs = async (url) => [...((await guest.go(url)).text.match(/<ol class="mod-breadcrumbs[\s\S]*?<\/ol>/)?.[0] ?? '').matchAll(/<li class="mod-breadcrumbs__item[^>]*>(?:<a href="([^"]*)"[^>]*>)?<span>([^<]*)</g)].map((m) => [decode(m[2]), decode(m[1] ?? '')]).slice(1);
  const deep = await crumbs(pageOf(cat.deep));
  check('breadcrumbs start with the App', deep.map(([name]) => name).join('/') === `Pages ${stamp}/News/Tips & tricks/Deep` && deep[0][1].includes('/records/') && deep[1][1].includes(`/category/${cat.news}-`) && deep[3][1] === '', JSON.stringify(deep));
  const single = await crumbs(link(`view=record&id=${known['Deep one']}`));
  check('also on a record', single.map(([name]) => name).join('/') === `Pages ${stamp}/News/Tips & tricks/Deep/Deep one ${stamp}`, JSON.stringify(single));
  check('and on the start page there is only the App', (await crumbs(listUrl)).map(([name]) => name).join('/') === `Pages ${stamp}`);

  // ---- Who may choose
  await type({ category_access: '0' });
  const fixed = link(`view=form&app_id=${ids.appId}&type_id=${ids.typeId}&category_id=${cat.lofts}`);
  const hidden = (await member.go(fixed)).text;
  check('without the right to choose there is no choice', !/<select[^>]*jform\[categories\]/.test(hidden) && new RegExp(`name="jform\\[categories\\]"[^>]*value="${cat.lofts}"`).test(hidden), hidden.match(/<input[^>]*jform\[categories\][^>]*/)?.[0]);
  await submit(ids, member, { 'jform[title]': `Fixed ${stamp}`, 'jform[categories]': String(cat.lofts) }, fixed);
  await submit(ids, member, { 'jform[title]': `Forced ${stamp}`, 'jform[categories]': String(cat.secret) }, fixed);
  check('the record gets the category it was started from, never a closed one', has(await listed(guest, pageOf(cat.lofts)), 'Fixed') && !(await call('records.list', { appId: ids.appId, search: 'Forced' })).data.items.length);
  check('the start page offers no form that cannot be sent', !(await listed(member)).includes('jcck-button-primary" href') && (await listed(member, pageOf(cat.lofts))).includes(`category_id=${cat.lofts}`));
  await type({ category_access: '1', categories_limit: 'only', categories_list: [String(cat.houses)], categories_below: '1' });
  check('a type can be limited to some', (await submit(ids, member, record('Limited', cat.tips))).text.includes('jform[title]') && has((await submit(ids, member, record('Limited', cat.flats))).text, 'Limited'));
  await type();
  await save(cat.flats, { 'params.submission': '0' });
  check('a category can be closed for new records', (await submit(ids, member, record('Late', cat.flats))).text.includes('jform[title]') && !(await listed(member, pageOf(cat.flats))).includes(`category_id=${cat.flats}`));
  await save(cat.flats, { 'params.submission': '1', access: '3', 'params.inherit_access': '1' });
  await submit(ids, author, record('Staff', cat.flats));
  check('records can take over its access', await sql(site, `SELECT access FROM jc7_joomcck_records WHERE title='Staff ${stamp}'`) === '3');
  await save(cat.flats, { access: '1' });

  // ---- Addresses
  await setApp({ limit: '1' });
  const component = await sql(site, "SELECT extension_id FROM jc7_extensions WHERE element='com_joomcck'");
  const menu = (alias, query) => sql(site, `INSERT INTO jc7_menu (menutype,title,alias,path,link,type,published,parent_id,level,component_id,access,params,language,client_id,img,note,lft,rgt) SELECT 'mainmenu','${alias} ${stamp}','${alias}-${stamp}','${alias}-${stamp}','${link(query)}','component',1,1,1,${component},1,'{}','*',0,'','',MAX(rgt)+1,MAX(rgt)+2 FROM jc7_menu`);
  await menu('cats', `view=records&app_id=${ids.appId}`);
  try {
    const hrefs = (html) => [...html.matchAll(/href="([^"#]*)"/g)].map((m) => decode(m[1]));
    const path = `/${site}/index.php/cats-${stamp}`;
    const open = (url) => guest.go(new URL(url, `${base}/`).href);
    const top = await open(path);
    const tips = hrefs(top.text).find((href) => href.endsWith('/tips-tricks') && href.includes('/news/'));
    check('categories have readable addresses', tips === `${path}/news/tips-tricks`, tips);
    const inTips = await open(tips);
    check('and they open', inTips.status === 200 && /<h1[^>]*>Tips &amp; tricks</.test(inTips.text), inTips.url);
    check('with breadcrumbs to the ones above', hrefs(inTips.text).includes(`${path}/news`) && />\s*News\s*</.test(inTips.text));
    const next = hrefs(inTips.text).find((href) => href.includes('start=1'));
    check('page links stay in the category', next?.startsWith(tips) && has((await open(next)).text, 'Deep one') !== has(inTips.text, 'Deep one'), next);
    const short = hrefs((await open(`${path}/news/tips-tricks`)).text).find((href) => /\/\d+-(tip|deep-one)-/.test(href));
    check('records have a short address', new RegExp(`^${path}/\\d+-`).test(short ?? '') && (await open(short)).status === 200, short);
    await setApp({ limit: '1', record_address: 'category' });
    const long = hrefs((await open(`${path}/houses/flats/lofts`)).text).find((href) => /\/\d+-/.test(href));
    check('or one with their category', long?.startsWith(`${path}/houses/flats/lofts/`) && (await open(long)).status === 200, long);
    check('the short one still works, and names the right one', (await open(`${path}/${long?.split('/').pop()}`)).text.includes(`${long}" rel="canonical"`), long);
    const wrong = await Promise.all([`${path}/nothing`, `${path}/news/nothing`, `${path}/tips-tricks`, `${path}/news/tips-tricks/x/y`, `${path}/secret`].map(open));
    check('wrong addresses are a 404', wrong.every((answer) => answer.status === 404), wrong.map((answer) => answer.status).join());
    // A category that looks like the address of a record.
    const like = `${known.Loft}-loft-${stamp}`;
    await call('categories.add', { appId: ids.appId, parentId: cat.lofts, titles: like });
    const taken = hrefs((await open(`${path}/houses/flats/lofts`)).text);
    const record = taken.find((href) => /\/\d+-?$/.test(href));
    check('a category and a record never share an address', taken.includes(`${path}/houses/flats/lofts/${like}`) && (!record || (await open(record)).text.includes('jcck-record')), taken.filter((href) => href.includes('lofts/')).join(' '));

    await menu('flats', `view=category&id=${cat.flats}`);
    const direct = `/${site}/index.php/flats-${stamp}`;
    const flats = await open(direct);
    check('a menu item can lead to a category', flats.status === 200 && /<h1[^>]*>Flats</.test(flats.text), flats.url);
    check('and what is below it goes on from there', hrefs(flats.text).includes(`${direct}/lofts`) && (await open(`${direct}/lofts`)).status === 200, hrefs(flats.text).filter((href) => href.includes('lofts')).join());
  } finally {
    await sql(site, `DELETE FROM jc7_menu WHERE alias IN ('cats-${stamp}','flats-${stamp}')`);
  }

  // ---- The App as a file
  await type({ categories_limit: 'only', categories_list: [String(cat.tips), String(cat.houses)] });
  await save(cat.news, { 'params.types': [String(ids.typeId)] });
  const file = await call('apps.export', { id: ids.appId });
  const [first] = file.data?.categories ?? [];
  check('categories are in the file, by name', first?.title === 'News' && first.children[0].alias === 'tips-tricks' && first.params.types[0] === file.data.types[0].alias && file.data.types[0].params.categories_list.join() === 'news/tips-tricks,houses' && file.data.categories.at(-1).access === 'Super Users', JSON.stringify(file.data?.categories).slice(0, 250));
  const copy = await call('apps.import', { blueprint: file.data });
  const again = await call('apps.export', { id: copy.data?.id });
  const strip = (data) => JSON.stringify(data.categories.map((item) => ({ ...item, picture: 0, params: { ...item.params, types: [] } })));
  check('and come back the same', copy.status === 200 && strip(again.data) === strip(file.data) && again.data.types[0].params.categories_list.join() === 'news/tips-tricks,houses', `${copy.raw} ${again.raw?.slice(0, 200)}`);
  check('it says that pictures are missing', copy.data?.notes.length === 1, copy.raw);
  const closed = await build('apps.import', { blueprint: file.data });
  check('nobody gets a closed category open this way', closed.status === 403, closed.raw);
  const late = await call('categories.state', { id: cat.lofts, state: -2 }).then(() => call('categories.delete', { id: cat.lofts }));
  check('a category with records stays', late.status === 400 && late.raw.includes('empty'), late.raw);
}

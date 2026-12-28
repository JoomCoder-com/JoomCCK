// Layouts, template overrides, page links and closed Apps.
import { existsSync, mkdirSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { decode } from '../lib/browser.mjs';
import { removeOverride } from '../lib/files.mjs';

export default async function (w) {
  const { site, base, check, clean, guest, call, makeApp, stamp, submit, home, has } = w;
  const author = await w.person('author1');
  const [app, second] = [await w.homes(), await makeApp(`Second ${stamp}`)];
  const { appId, typeId, listUrl } = app;
  for (const title of ['Sea view', 'Cheap room', 'Attic']) await submit(app, author, home(`${title} ${stamp}`));

  await call('apps.save', { id: second.data.id, values: { title: `Second ${stamp}`, access: '1', state: '0', params: { list_layout: 'table', limit: '12', sort: 'newest', featured_first: '1' }, types: [String(typeId)] } });
  check('an unpublished App is 404', (await guest.go(`index.php?option=com_joomcck&view=records&app_id=${second.data.id}`)).status === 404);
  check('the component without a view is a clean 404', (await guest.go('index.php?option=com_joomcck')).status === 404);

  // ---- Template overrides
  const appRow = (await call('apps.list')).data.find((row) => row.id === appId);
  const template = `${resolve(import.meta.dirname, '../../..')}/${site}/templates/cassiopeia/html/com_joomcck`;
  const forAll = `${template}/layouts/list/empty.php`;
  if (existsSync(forAll)) check('template override test', false, `${forAll} exists already; not touched`);
  else {
    try {
      mkdirSync(`${template}/apps/${appRow.alias}/fields/city`, { recursive: true });
      mkdirSync(`${template}/layouts/list`, { recursive: true });
      writeFileSync(`${template}/apps/${appRow.alias}/fields/city/output.php`, "<?php defined('_JEXEC') or die; ?>CITY-OVERRIDE <?php echo $this->escape($displayData['texts'][0]); ?>");
      writeFileSync(forAll, "<?php defined('_JEXEC') or die; ?>EMPTY-OVERRIDE");
      const third = await makeApp(`Third ${stamp}`);
      check('override of one field in one App', (await guest.go(listUrl)).text.includes('CITY-OVERRIDE'));
      check('override for every App', (await guest.go(`index.php?option=com_joomcck&view=records&app_id=${third.data.id}`)).text.includes('EMPTY-OVERRIDE'));
      await call('apps.save', { id: third.data.id, values: { title: `Third ${stamp}`, access: '1', state: '0', types: third.data.types.map(String), params: {} } });
    } finally {
      removeOverride(forAll);
      removeOverride(`${template}/apps/${appRow.alias}`);
    }
    check('without the override the core layout is back', !(await guest.go(listUrl)).text.includes('CITY-OVERRIDE'));
  }

  for (const style of ['rows', 'table']) {
    await call('apps.save', { id: appId, values: { title: `Homes ${stamp}`, alias: appRow.alias, access: '1', state: '1', types: [String(typeId)], params: { list_layout: style, limit: '2', sort: 'title', featured_first: '1' } } });
    const html = await guest.go(listUrl);
    check(`"${style}" layout`, html.text.includes(`jcck-${style}`) && has(html.text, 'Cheap room'));
    clean(`"${style}" layout`, html);
  }
  const odd = '& 100% fair + more';
  const paged = await guest.go(`${listUrl}&filter[price][min]=1&q=${stamp}&filter[about]=${encodeURIComponent(odd)}&filter[secret]=x`);
  const next = [...paged.text.matchAll(/href="([^"]*start=2[^"]*)"/g)].map((m) => decode(m[1]))[0];
  check('page links keep search and filters', next && [['q', stamp], ['filter[about]', odd], ['filter[price][min]', '1']].every(([k, v]) => new URL(next, base).searchParams.get(k) === v), next);
  check('page links leave out filters that do not exist', next && !next.includes('secret'), next);
  if (next) {
    const two = await guest.go(new URL(next, `${base}/`).href);
    check('page two opens, with other records', two.text.includes('jcck-table') && has(two.text, 'Sea view') !== has(paged.text, 'Sea view'), next);
  }
}

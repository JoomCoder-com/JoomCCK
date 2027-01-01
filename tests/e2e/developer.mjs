// The commands for developers: make a field and an App package, use them, and check custom code.
import { dirname } from 'node:path';
import { existsSync, mkdirSync, readdirSync, readFileSync, rmdirSync, rmSync, writeFileSync } from 'node:fs';
import { categoryApp } from '../lib/categories.mjs';
import { isDeepStrictEqual as same } from 'node:util';
import { talk } from '../lib/comments.mjs';
import { folderOf, joomla, sql } from '../lib/cli.mjs';

export default async function (w) {
  const { site, check, clean, guest, call, submit, stamp } = w;
  const root = folderOf(site);
  const [field, app, listener] = [`f${stamp}`, `a${stamp}`, `p${stamp}`];

  try {
    const wrong = await Promise.all([['joomcck:make:field', '../x'], ['joomcck:make:app', 'Bad Name'], ['joomcck:make:field', 'stars', '--app=../../x'], ['joomcck:make:app', 'fine', '--vendor=1x']].map((args) => joomla(site, args)));
    check('unsafe names are refused', wrong.every((answer) => answer.code === 1) && !existsSync(`${root}/plugins/joomcckapps/fine`), wrong.map((answer) => answer.text).join(' | '));

    const made = await joomla(site, ['joomcck:make:field', field, '--vendor=Acme']);
    check('a field is made', made.code === 0 && made.text.includes('ready to use'), made.text);
    const package_ = await joomla(site, ['joomcck:make:app', app, '--vendor=Acme']);
    check('an App package is made', package_.code === 0 && package_.text.includes('is ready'), package_.text);
    const inside = await joomla(site, ['joomcck:make:field', 'open_hours', `--app=${app}`]);
    check('a field is added to the package', inside.code === 0, inside.text);
    const twice = await joomla(site, ['joomcck:make:field', 'open_hours', `--app=${app}`]);
    check('nothing is replaced when it exists', twice.code === 1 && twice.text.includes('exists already'), twice.text);

    // ---- They work at once
    const kinds = (await call('fields.types')).data ?? [];
    check('both fields can be picked', [field, `${app}_openhours`].every((type) => kinds.some((kind) => kind.type === type && !kind.title.startsWith('PLG_'))), JSON.stringify(kinds));
    const created = await call('apps.create', { package: app });
    check('an App is made from the package', created.status === 200, created.raw);
    const ids = { appId: created.data.id, typeId: created.data.types[0] };
    for (const [type, label] of [[field, 'Mine'], [`${app}_openhours`, 'Open']]) {
      const saved = await call('fields.save', { id: 0, type, typeId: ids.typeId, values: { label, state: '1', show_record: '1', show_list: '1', filterable: '1', access_view: '1', access_edit: '1', params: { maxlength: '5' } } });
      check(`the settings of "${label}" are saved`, saved.status === 200, saved.raw);
    }
    const admin = await w.person('admin');
    const values = (mine) => ({ title: `One ${stamp}`, 'fields.about': 'Text', 'fields.mine': mine, 'fields.open': '<b>9', state: '1', access: '1' });
    const { scripts } = w.formIn(await admin.go(`index.php?option=com_joomcck&view=form&app_id=${ids.appId}&type_id=${ids.typeId}`));
    const drawn = await Promise.all(['fields.mine', 'fields.open'].map((path) => guest.go(new URL(scripts[path] ?? '/none', w.base).href)));
    check('both have a script that draws them', drawn.every((answer) => answer.status === 200 && answer.text.includes('export default')), JSON.stringify(scripts));
    const long = await submit(ids, admin, values('123456'));
    check('its own check runs', long.text.includes('Use 5 characters or fewer.'), long.url);
    const record = await submit(ids, admin, values('12345'));
    check('a record with both fields is saved and shown', record.text.includes(`<span class="jcck-${field}">12345</span>`) && record.text.includes(`<span class="jcck-${app}_openhours">`) && !record.text.includes('<b>9'), record.url);
    clean('record with made fields', record);
    const list = await guest.go(`index.php?option=com_joomcck&view=records&app_id=${ids.appId}`);
    check('the list uses the made layout', list.text.includes(`class="${app}-list"`) && list.text.includes(`One ${stamp}`), list.status);
    clean('made layout', list);

    // ---- The own part for forms, as the guide has it
    const guide = readFileSync(new URL('../../docs/forms.md', import.meta.url), 'utf8').replaceAll('\r\n', '\n');
    const code = (language, part) => [...guide.matchAll(/```(\w+)\n([\s\S]*?)```/g)].find(([, name, text]) => name === language && text.includes(part))[2].replaceAll('Recipes', name).replaceAll('recipes', app);
    const provider = `${root}/plugins/joomcckapps/${app}/services/provider.php`;
    const before = readFileSync(provider, 'utf8');
    const name = before.match(/(\w+)'\);/)[1];
    writeFileSync(`${root}/plugins/joomcckapps/${app}/src/${name}.php`, `<?php\n${code('php', 'recipes_notice')}`);
    mkdirSync(`${root}/media/plg_joomcckapps_${app}`, { recursive: true });
    writeFileSync(`${root}/media/plg_joomcckapps_${app}/notice.js`, code('js', 'role="note"'));
    writeFileSync(provider, before.replace(/return new AppPackageProvider.*;/, code('php', 'return new AppPackageProvider').trim()));
    const input = (path) => ({ is: 'input', path });
    const notice = (props) => [{ is: `${app}_notice`, key: 'n', props }, { is: 'box', key: 'b', blocks: [input('title')] }];
    const form = { typeId: ids.typeId, alias: 'main' };
    const offered = (await call('forms.get', form)).data.kinds.find((kind) => kind.name === `${app}_notice`);
    check('an own part is in the form builder', offered?.title === 'Notice' && Object.keys(offered.form.inputs).join() === 'text,strong', JSON.stringify(offered));
    const empty = await call('forms.save', { ...form, layout: { blocks: notice({ strong: '1' }), inputs: {}, unused: [] } });
    check('its settings are checked', empty.status === 422 && 'n.text' in empty.errors, empty.raw);
    await call('forms.save', { ...form, layout: { blocks: notice({ text: 'Mind the step', strong: '1' }), inputs: {}, unused: [] } });
    const formUrl = `index.php?option=com_joomcck&view=form&app_id=${ids.appId}&type_id=${ids.typeId}`;
    const own = w.formIn(await admin.go(formUrl));
    const drawer = await guest.go(new URL(own.parts?.[`${app}_notice`] ?? '/none', w.base).href);
    check('the website draws it with its script', same(own.form.blocks[0], { is: `${app}_notice`, props: { text: 'Mind the step', strong: 1 } }) && drawer.text.includes('role="note"'), JSON.stringify([own.form.blocks[0], own.parts]));
    // Without the plugin: a form with an own box and own tabs around questions.
    await sql(site, `UPDATE jc7_joomcck_arrangements SET layout = REPLACE(REPLACE(layout, '"is":"box"', '"is":"gone_tabs"'), '{"is":"input","path":"title"}', '{"is":"page","props":{"title":"One"},"blocks":[{"is":"input","path":"title"}]}') WHERE kind = 'form' AND subject_id = ${ids.typeId}`);
    writeFileSync(provider, before);
    const left = w.formIn(await admin.go(formUrl)).form;
    check('without the plugin the questions stay', left.blocks[0].is === 'column' && left.blocks[0].blocks[0].is === 'box' && left.blocks[0].blocks[0].blocks[0].path === 'title' && 'fields.mine' in left.inputs, JSON.stringify(left.blocks));
    const opened = (await call('forms.get', form)).data;
    check('and the builder still has the part', opened.layout.blocks[0].is === `${app}_notice` && !opened.kinds.some((kind) => kind.name === `${app}_notice`), JSON.stringify(opened.layout));
    await call('forms.delete', form);

    // ---- A plugin that hears what happens, as the guide has it
    const events = readFileSync(new URL('../../docs/events.md', import.meta.url), 'utf8').replaceAll('\r\n', '\n');
    const log = `${root}/administrator/logs/${listener}.php`;
    for (const [, text] of events.matchAll(/```(?:xml|php)\n([\s\S]*?)```/g)) {
      const mine = text.replaceAll("'points", `'${listener}`).replaceAll('"points', `"${listener}`).replaceAll('/points', `/${listener}`);
      const file = `${root}/${mine.match(/plugins\/\S+/)[0]}`;
      mkdirSync(dirname(file), { recursive: true });
      writeFileSync(file, mine.replace(/^<!--.*-->\n/, ''));
    }
    await joomla(site, ['extension:discover']);
    await joomla(site, ['extension:discover:install', `--eid=${await sql(site, `SELECT extension_id FROM jc7_extensions WHERE element='${listener}'`)}`]);
    await sql(site, `UPDATE jc7_extensions SET enabled=1 WHERE element='${listener}'`);
    const author = await w.person('author1');
    const waits = await submit(ids, author, { title: `Waits ${stamp}`, 'fields.about': 'Text', 'fields.mine': '1', 'fields.open': '9' });
    const heard = await submit(ids, admin, { state: '1', title: `Heard ${stamp}`, 'fields.about': 'Text', 'fields.mine': '1', 'fields.open': '9' });
    const lines = existsSync(log) ? readFileSync(log, 'utf8') : '';
    check('a plugin hears what happens', heard.text.includes(`Heard ${stamp}`) && lines.split(`admin +10 Heard ${stamp}`).length === 2 && waits.text.includes(`Waits ${stamp}`) && !lines.includes('Waits'), `${heard.text.slice(0, 200)} ${lines.slice(-300)}`);
    writeFileSync(`${root}/plugins/joomcck/${listener}/src/Extension/Points.php`, readFileSync(`${root}/plugins/joomcck/${listener}/src/Extension/Points.php`, 'utf8').replace('$points = match', "throw new \\RuntimeException('Broken');\n        $points = match"));
    await new Promise((next) => { setTimeout(next, 2500); });
    const broken = await submit(ids, author, { title: `Still ${stamp}`, 'fields.about': 'Text', 'fields.mine': '1', 'fields.open': '9' });
    check('a mistake in it stops nobody', broken.text.includes(`Still ${stamp}`), broken.text.slice(0, 300));
    clean('a record with a broken listener', broken);

    // ---- A package from an App that exists, with its layouts from the template
    const alias = (await call('apps.list')).data.find((row) => row.id === ids.appId).alias;
    const override = `${root}/templates/cassiopeia/html/com_joomcck/apps/${alias}`;
    mkdirSync(`${override}/fields/mine`, { recursive: true });
    writeFileSync(`${override}/fields/mine/output.php`, "<?php defined('_JEXEC') or die; ?>MINE <?php echo $this->escape($displayData['texts'][0]); ?>");
    const copied = await joomla(site, ['joomcck:make:app', `${app}b`, `--from=${ids.appId}`]);
    const json = copied.code === 0 ? JSON.parse(readFileSync(`${root}/plugins/joomcckapps/${app}b/app.json`, 'utf8')) : {};
    check('a package is made from an App', json.types?.[0].fields.length === 3 && existsSync(`${root}/plugins/joomcckapps/${app}b/layouts/fields/mine/output.php`), copied.text);

    // ---- Checking code
    const good = await Promise.all([`plugins/joomcck/${field}`, `plugins/joomcckapps/${app}`, 'components/com_joomcck/layouts', 'plugins/joomcck/url', 'plugins/joomcck/select', 'plugins/joomcckapps/events', `templates/cassiopeia/html/com_joomcck/apps/${alias}`].map((path) => joomla(site, ['joomcck:check', path])));
    check('made code and our own layouts pass the check', good.every((answer) => answer.code === 0), good.map((answer) => answer.text).filter((text) => !text.includes('[OK]')).join(' | '));

    const bad = `${root}/plugins/joomcckapps/${app}/layouts/bad`;
    mkdirSync(bad);
    const samples = {
      nodie: ["<?php echo 1;", '_JEXEC'],
      old: ["<?php defined('_JEXEC') or die; $x = JoomcckApi::getField(1);", 'JoomcckApi is gone'],
      table: ["<?php defined('_JEXEC') or die; $sql = 'SELECT * FROM #__js_res_record';", 'belong to JoomCCK 6'],
      request: ["<?php defined('_JEXEC') or die; $x = $_GET['x'];", '$_GET'],
      echo: ["<?php defined('_JEXEC') or die; echo '<b>' . $record->title;", '$record is printed'],
      short: ["<?php defined('_JEXEC') or die; ?><?= $title ?>", '$title is printed'],
      elvis: ["<?php defined('_JEXEC') or die; echo $title ?: 'x';", '$title is printed'],
      half: ["<?php defined('_JEXEC') or die; echo $this->escape($a) . $b;", '$b is printed'],
      sql: ["<?php defined('_JEXEC') or die; $q->where('id = ' . $id);", 'goes into SQL'],
      sqltext: ["<?php defined('_JEXEC') or die; $db->setQuery(\"DELETE FROM x WHERE id = $id\");", 'goes into SQL'],
      evil: ["<?php defined('_JEXEC') or die; \\unserialize($x);", 'unserialize() is not safe'],
      broken: ["<?php defined('_JEXEC') or die; if (", "PHP can't read"],
      fine: ["<?php defined('_JEXEC') or die; echo $a ? 'x' : 'y', (int) $b, $this->escape($c . $d), $ui->field($record, 'x'); $q->where($db->quoteName($x) . ' = :id');", null],
    };
    for (const [name, [code]] of Object.entries(samples)) writeFileSync(`${bad}/${name}.php`, code);
    const report = (await joomla(site, ['joomcck:check', `plugins/joomcckapps/${app}/layouts/bad`])).raw.split('\n').filter((line) => /bad\/\w+\.php:/.test(line));
    for (const [name, [, message]] of Object.entries(samples)) {
      const lines = report.filter((line) => line.includes(`/${name}.php:`));
      check(`joomcck:check: ${name}`, message ? lines.some((line) => line.includes(message)) : lines.length === 0, lines.join(' | ') || 'nothing reported');
    }
    const everything = await joomla(site, ['joomcck:check']);
    check('without a folder it checks all custom code, not ours', everything.text.includes(`${app}/layouts/bad/old.php`) && !everything.text.includes('joomcckapps/events'), everything.text.slice(-200));
    rmSync(`${root}/templates/cassiopeia/html/com_joomcck/apps/${alias}`, { recursive: true, force: true });
    // Also the folders around it, when nothing else is in them.
    for (const folder of ['com_joomcck/apps', 'com_joomcck']) try { rmdirSync(`${root}/templates/cassiopeia/html/${folder}`); } catch { /* not empty */ }
  } finally {
    // Only what this run made. The names hold its stamp.
    rmSync(`${root}/administrator/logs/${listener}.php`, { force: true });
    for (const [group, name] of [['joomcck', field], ['joomcck', listener], ['joomcckapps', app], ['joomcckapps', `${app}b`]]) {
      const id = await sql(site, `select extension_id from jc7_extensions where type='plugin' and folder='${group}' and element='${name}'`);
      if (id) await joomla(site, ['extension:remove', id], 'yes\n');
      rmSync(`${root}/plugins/${group}/${name}`, { recursive: true, force: true });
      rmSync(`${root}/media/plg_${group}_${name}`, { recursive: true, force: true });
    }
  }
  // Joomla's language filter changes every address of the site, so this is here and not with the other categories.
  const { ids, cat, added, save, record, listUrl } = await categoryApp(w, 'Tongues');
  // French is not installed here, so the form does not offer it.
  await sql(site, `update jc7_joomcck_categories set language='fr-FR' where id=${cat.flats}`);
  await submit(ids, await w.person('member1'), record('Maison', cat.flats));
  const shows = async () => {
    const { text } = await guest.go(listUrl);
    return ['>News<', '>Houses<', '>Flats<', `Maison ${stamp}`].map((word) => text.includes(word)).join();
  };
  const before = await shows();
  await sql(site, "update jc7_extensions set enabled=1 where element='languagefilter' and folder='system'");
  try {
    const english = await save(cat.houses, { language: 'en-GB' });
    const after = await shows();
    check('on a site with more languages, categories of another one are not listed', added.status === 200 && english.status === 200 && before === 'true,true,true,true' && after === 'true,true,false,true', `${before} ${after} ${english.raw}`);
    check('the language of a category is saved', await sql(site, `select language from jc7_joomcck_categories where id=${cat.houses}`) === 'en-GB');
    await tongues(w);
    await remarks(w);
  } finally {
    await sql(site, "update jc7_extensions set enabled=0 where element='languagefilter' and folder='system'");
  }
  const left = await sql(site, `select element from jc7_extensions where element like '%${stamp}%'`);
  const media = readdirSync(`${root}/media`).filter((name) => name.includes(stamp));
  check('the test plugins are removed again', left === '' && media.length === 0, `${left} ${media}`);
}

/** The language of a record: only on a website that has several. */
async function tongues({ site, check, call, submit, guest, formIn, stamp, person, homes }) {
  const ids = await homes('Many tongues');
  const { appId, formUrl: url, listUrl } = ids;
  const [admin, member] = await Promise.all([person('admin'), person('member1')]);
  const form = (await formIn(await admin.go(url))).form;
  check('who publishes is asked for the language of a record', form.values.language === '*' && form.inputs.language.options.map(({ value }) => value).join() === '*,en-GB,de-DE', JSON.stringify(form.inputs.language));
  check('others are not', !('language' in formIn(await member.go(url)).form.inputs));
  const add = (who, title, more = {}, at = url) => submit(ids, who, { title: `${title} ${stamp}`, 'fields.city': 'Rabat', ...more }, at);
  await add(admin, 'Haus', { language: 'de-DE' });
  await add(admin, 'House', { language: 'en-GB' });
  await add(member, 'Any');
  const wrong = await add(admin, 'Wrong', { language: 'xx-XX' });
  check('only one the website has', Object.keys(wrong.errors ?? {}).join() === 'language', wrong.text);
  const seen = async (lang) => {
    const { text } = await guest.go(`${listUrl}&lang=${lang}`);
    return ['Haus', 'House', 'Any', 'Later'].filter((title) => text.includes(`${title} ${stamp}`)).join();
  };
  check('a list shows all of them', await seen('en') === 'Haus,House,Any' && await seen('de') === 'Haus,House,Any', `${await seen('en')} / ${await seen('de')}`);
  const params = async (values) => call('apps.save', { id: appId, values: { params: values } });
  const own = await params({ record_languages: 'own' });
  check('or only those in the language of the page', own.status === 200 && await seen('en') === 'House,Any' && await seen('de') === 'Haus,Any', `${await seen('en')} / ${await seen('de')} ${own.raw}`);
  await add(member, 'Later', {}, `${url}&lang=de`);
  check('then a new one gets the language it is written in', await sql(site, `select language from jc7_joomcck_records where title='Later ${stamp}'`) === 'de-DE', await sql(site, `select language from jc7_joomcck_records where title='Later ${stamp}'`));
  check('the numbers fit to the list', await seen('en') === 'House,Any' && await seen('de') === 'Haus,Any,Later');
  const id = await sql(site, `select id from jc7_joomcck_records where title='Haus ${stamp}'`);
  check('a link to a record works in every language', (await guest.go(`index.php?option=com_joomcck&view=record&id=${id}&lang=en`)).status === 200);
}

/** The language of a comment: of the page it was written on. */
async function remarks(w) {
  const { check, guest, call, stamp, person } = w;
  const { ids, settings, add, page, write, texts, link } = await talk(w, `Tongues of talk ${stamp}`);
  const admin = await person('admin');
  await settings({ comments_language: 'current' });
  await call('apps.save', { id: ids.appId, values: { params: { search_comments: '1' } } });
  const id = await add(admin, 'House');
  await write(admin, id, 'Good morning', { query: '&lang=en' });
  await write(admin, id, 'Guten Morgen', { query: '&lang=de' });
  const seen = async (lang) => texts(await page(guest, id, `&lang=${lang}`));
  const found = async (words, lang) => (await guest.go(link(`view=records&app_id=${ids.appId}&lang=${lang}&q=${words}`))).text.includes('>House<');
  check('comments in the language of the page', await seen('en') === 'Good morning' && await seen('de') === 'Guten Morgen', `${await seen('en')} / ${await seen('de')}`);
  check('found there only', await found('morning', 'en') && !await found('morning', 'de') && await found('Morgen', 'de') && !await found('Morgen', 'en'));
  await settings({ comments_language: 'all' });
  check('or all of them', await seen('en') === 'Good morning|Guten Morgen' && await seen('de') === 'Good morning|Guten Morgen' && await found('Morgen', 'en'), await seen('de'));
}

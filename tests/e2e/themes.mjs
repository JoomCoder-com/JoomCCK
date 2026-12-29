// Themes: those that are files, and those made in the editor. What is in one can only ever be a value of a style.
import { mkdirSync, rmdirSync, rmSync, writeFileSync } from 'node:fs';
import { sql, folderOf } from '../lib/cli.mjs';
import { asked, changed } from '../lib/settings.mjs';

export default async function (w) {
  const { site, check, clean, guest, call, makeApp, stamp } = w;
  const list = async () => (await call('themes.list')).data;
  const one = async (name) => (await list()).items.find((row) => row.name === name);
  const get = (name) => call('themes.get', { name });
  const save = async (name, change, more = {}) => call('themes.save', { name, values: changed((await get(name)).data.form, change), ...more });
  const draw = async (name, change, more = {}) => call('themes.draw', { name, values: changed((await get(name)).data.form, change), ...more });
  const add = async (title, from = 'clean') => (await call('themes.add', { title: `${title} ${stamp}`, from })).data?.name;

  // ---- What is there
  const ready = await call('themes.list');
  check('the ready themes are listed', ['clean', 'compact', 'soft', 'underline'].every((name) => ready.data?.items.some((row) => row.name === name && !row.isOwn && row.from === 'JoomCCK')), ready.raw);
  check('with their colours, for a sample', ready.data?.items.find((row) => row.name === 'clean')?.values.accent?.join() === '#1d4ed8,#9db8ff', ready.raw);

  // ---- A new one
  check('a theme needs a name', (await call('themes.add', { title: ' ', from: 'clean' })).status === 422);
  check('and something to start with', (await call('themes.add', { title: 'X', from: '../clean' })).status === 404);
  const name = await add('Harbour');
  check('a theme is made', name === `harbour-${stamp}`, name);
  check('one with the same title gets another name', await add('Harbour') === `harbour-${stamp}-2`);
  const kanji = (await call('themes.add', { title: 'テーマ', from: 'clean' })).data?.name;
  check('a title in another script gets a name that can be one', /^[a-z0-9_-]{1,60}$/.test(kanji ?? ''), kanji);
  const soft = (await call('themes.add', { title: 'Soft', from: 'clean' })).data?.name;
  check('and never the one of a ready theme', soft !== 'soft' && /^soft-\d+$/.test(soft ?? ''), soft);
  const form = (await get(name)).data?.form;
  const questions = asked(form);
  check('every colour is asked for light and dark', ['accent', 'page', 'surface', 'field', 'danger'].every((color) => questions[`colors.${color}.light`] && questions[`colors.${color}.dark`]), Object.keys(questions).join());
  check('it starts like the theme below it', !questions['colors.accent.light'].value && questions.based_on.value === 'clean', JSON.stringify(questions['colors.accent.light']));

  // ---- Values that are more than a value
  const bad = {
    'ends the rule': 'red;} body{display:none', 'loads a file': 'url(https://example.com/x.png)', 'loads a set': 'image-set("x" 1x)', 'an open bracket': 'rgb(1 2 3',
    'a closed one too many': 'red)', 'a comment': 'red /* x', 'ends the style': '</style><script>alert(1)</script>', 'a quote': '"red"', 'an escape': '\\72 ed', 'a list': ['red'],
  };
  for (const [what, value] of Object.entries(bad)) {
    const [drawn, saved] = await Promise.all([draw(name, { 'colors.accent.light': value }), save(name, { 'colors.accent.light': value })]);
    check(`refused: ${what}`, drawn.status === 422 && saved.status === 422 && 'colors.accent.light' in (saved.errors ?? {}), `${drawn.raw} ${saved.raw}`);
  }
  for (const value of ['1rem;}', 'calc(1rem + 2px)', '-1rem', '1 rem']) check(`refused as a size: ${value}`, (await save(name, { 'sizes.radius': value })).status === 422);
  check('refused: a choice that is not offered', (await save(name, { 'sizes.box-shadow': '0 0 9px red' })).status === 422);
  for (const value of ['#1d4ed8', '#abc', 'teal', 'rgb(29 78 216 / 50%)', 'oklch(60% 0.15 250)', 'color-mix(in srgb, currentColor 18%, transparent)', 'var(--bs-primary, #1d4ed8)']) {
    const drawn = await draw(name, { 'colors.accent.light': value });
    check(`control: ${value} is a colour`, drawn.data?.css.light.includes(value), drawn.raw);
  }

  // ---- The preview, which saves nothing
  const shown = await draw(name, { 'colors.accent.light': 'teal', 'sizes.radius': '2rem' });
  check('a draft is drawn', shown.data?.css.light.includes('--jcck-accent:light-dark(teal,#9db8ff);') && shown.data.css.light.includes('--jcck-radius:2rem;') && shown.data.css.light.includes('color-scheme:light;') && shown.data.css.dark.includes('color-scheme:dark;'), shown.raw);
  check('and nothing of it is saved', (await one(name)).values.accent[0] === '#1d4ed8');
  const following = await draw(name, {}, { follows: true });
  check('it can follow the site template', following.data?.base.accent[0].includes('--bs-primary') && !following.data.css.light.includes('.jcck-page{'), following.raw);

  // ---- Saving
  const before = (await get(name)).data;
  const saved = await save(name, { 'colors.accent.light': 'teal', 'colors.accent.dark': '#88ddcc', 'sizes.radius': '2rem', 'sizes.box-shadow': 'none' }, { version: before.version });
  check('a theme is saved', saved.status === 200 && saved.data.version !== before.version, saved.raw);
  const kept = asked((await get(name)).data.form);
  check('also the colours that were not on the screen', kept['colors.accent.dark'].value === '#88ddcc' && kept['colors.accent.light'].value === 'teal', JSON.stringify(kept['colors.accent.dark']));
  const late = await call('themes.save', { name, version: before.version, values: changed(before.form, { title: 'Too late' }) });
  check('somebody who had it open longer undoes nothing', late.status === 409 && (await one(name)).title === `Harbour ${stamp}`, late.raw);

  const app = (await makeApp(`Themed ${stamp}`, { theme: name, color_mode: 'light' })).data;
  const url = `index.php?option=com_joomcck&view=records&app_id=${app.id}`;
  const page = await guest.go(url);
  clean('themed list', page);
  check('the App has the theme on the website', page.text.includes('--jcck-accent:light-dark(teal,#88ddcc)') && page.text.includes('--jcck-radius:2rem'), page.text.match(/\.com-joomcck\{[^}]{0,200}/)?.[0]);
  check('and the list of themes says so', (await one(name)).apps.some(({ id }) => id === app.id));

  // ---- Based on each other
  const upper = (await call('themes.add', { title: `Upper ${stamp}`, from: 'clean' })).data.name;
  const based = await save(upper, { based_on: name, 'sizes.gap': '3rem' });
  check('a theme can be based on an own one', based.status === 200 && (await one(upper)).values.accent[0] === 'teal' && (await one(upper)).values.gap[0] === '3rem', based.raw);
  check('but not on itself, nor in a circle', (await save(name, { based_on: name })).status === 422 && (await save(name, { based_on: upper })).status === 422 && !asked((await get(name)).data.form).based_on.options.some((option) => [name, upper].includes(option.value)));
  const copy = await add('Copy', name);
  check('a copy has the values of an own theme, and stands alone', asked((await get(copy)).data.form)['colors.accent.light'].value === 'teal' && asked((await get(copy)).data.form).based_on.value === 'clean');

  // ---- As files
  const file = (await call('themes.export', { name: upper })).data?.theme;
  check('a file has everything that is only on this site', file?.based_on === 'clean' && file.colors.accent.join() === 'teal,#88ddcc' && file.sizes.gap === '3rem' && file.sizes.radius === '2rem' && file.name === `Upper ${stamp}`, JSON.stringify(file));
  const back = await call('themes.import', { theme: { ...file, name: `Back ${stamp}` } });
  const { name: _one, title: _two, ...same } = await one(back.data?.name);
  check('and comes in again as the same', back.status === 200 && back.data.notes.length === 0 && JSON.stringify(same.values) === JSON.stringify((await one(upper)).values), back.raw);
  const far = await call('themes.import', { theme: { name: `Far ${stamp}`, based_on: 'nowhere', colors: { accent: '#123456' } } });
  check('a theme below it that is not here is named', far.data?.notes.length === 1 && far.data.notes[0].includes('nowhere') && (await one(far.data.name)).values.accent.join() === '#123456,#123456', far.raw);
  const sly = await call('themes.import', { theme: { name: `Sly<script>alert(1)</script> ${stamp}`, colors: { accent: 'red;}*{color:red', 'text};x{': 'red', muted: 'gray' }, sizes: { gap: 'url(//example.com)', 'field-padding': '1px 2px' }, scripts: ['x.js'] } });
  const slyRow = await one(sly.data?.name);
  check('what is no value is left out', sly.status === 200 && slyRow.values.accent[0] === '#1d4ed8' && slyRow.values.muted[0] === 'gray' && slyRow.values.gap[0] === '1.25rem' && !slyRow.title.includes('<'), JSON.stringify(slyRow));
  const own = asked((await get(sly.data.name)).data.form)['sizes.field-padding'];
  check('a value the menu does not have is offered as it is, and stays', own.value === '1px 2px' && own.options.some((option) => option.value === '1px 2px') && (await save(sly.data.name, { 'sizes.gap': '1rem' })).status === 200 && (await one(sly.data.name)).values['field-padding'][0] === '1px 2px', JSON.stringify(own));
  const odd = await call('themes.import', { theme: { name: `Odd ${stamp}`, colors: { 'my-colour': ['red', 'blue'] }, follow: { accent: ['var(--mine, red)', ''] } } });
  await save(odd.data.name, { 'sizes.gap': '1rem' });
  const oddFile = (await call('themes.export', { name: odd.data.name })).data.theme;
  check('and what the editor does not know is not lost', oddFile.colors['my-colour']?.join() === 'red,blue' && oddFile.follow?.accent[0] === 'var(--mine, red)' && oddFile.sizes.gap === '1rem', JSON.stringify(oddFile));
  for (const [what, theme] of Object.entries({ nothing: undefined, text: 'x', list: [1], empty: {}, 'an App': { joomcck: 1, app: { title: 'x' } }, 'only wrong values': { name: 'x', colors: { accent: 'url(x)' } } })) {
    check(`not a theme is refused: ${what}`, (await call('themes.import', { theme })).status === 422);
  }

  // ---- With an App
  await call('apps.save', { id: app.id, values: { params: { theme: upper } } });
  const blueprint = (await call('apps.export', { id: app.id })).data;
  check('the file of an App brings its own theme', blueprint?.theme?.name === upper && blueprint.theme.theme.sizes.gap === '3rem', JSON.stringify(blueprint?.theme));
  const twin = await call('apps.import', { blueprint });
  check('one that is here already is not made twice', twin.data?.notes.length === 0 && (await one(upper)).apps.some(({ id }) => id === twin.data.id), twin.raw);
  const changedFile = structuredClone(blueprint);
  changedFile.theme.theme.sizes.gap = '2.5rem';
  const cousin = await call('apps.import', { blueprint: changedFile });
  check('another one of the same name does not change the first', (await one(upper)).values.gap[0] === '3rem' && (await one(`${upper}-2`))?.values.gap[0] === '2.5rem' && (await one(`${upper}-2`)).apps.some(({ id }) => id === cousin.data.id), cousin.raw);
  const lost = structuredClone(blueprint);
  delete lost.theme;
  lost.app.params.theme = 'nowhere';
  const poor = await call('apps.import', { blueprint: lost });
  check('a theme that is not here is named', poor.data?.notes.some((note) => note.includes('nowhere')), poor.raw);

  // ---- Files come first, and their CSS comes with them
  const folder = `${folderOf(site)}/templates/cassiopeia/html/com_joomcck`;
  const inFile = `file-${stamp}`;
  try {
    mkdirSync(`${folder}/themes/${inFile}`, { recursive: true });
    writeFileSync(`${folder}/themes/${inFile}/theme.json`, JSON.stringify({ name: 'From a file', based_on: 'soft', colors: { accent: '#4d5b1f' } }));
    writeFileSync(`${folder}/themes/${inFile}/theme.css`, '.com-joomcck .jcck-title { letter-spacing: 1px; }');
    const row = await one(inFile);
    check('a theme of the site template is listed', row?.from.includes('cassiopeia') && row.basedOn === 'Soft' && !row.isOwn, JSON.stringify(row));
    check('and not changed in the editor', (await get(inFile)).status === 404 && (await call('themes.delete', { name: inFile })).status === 404);
    const above = await add('Above', inFile);
    check('the editor knows the CSS below a theme', (await draw(above, {})).data?.files.some((address) => address.includes(`/themes/${inFile}/theme.css`)));
    await call('apps.save', { id: app.id, values: { params: { theme: above } } });
    const dressed = await guest.go(url);
    check('and so has the page', new RegExp(`<link href="/${site}/templates/[^"]*/themes/${inFile}/theme\\.css\\?\\d+"`).test(dressed.text) && dressed.text.includes('--jcck-accent:#4d5b1f;'), dressed.text.match(/<link[^>]*com_joomcck[^>]*>/g)?.join(' '));
    await sql(site, `UPDATE jc7_joomcck_themes SET name = '${inFile}' WHERE name = '${copy}'`);
    check('an own one a file stands before is named', (await list()).hidden.some((hidden) => hidden.name === inFile));
    await sql(site, `UPDATE jc7_joomcck_themes SET name = '${copy}' WHERE name = '${inFile}'`);
  } finally {
    rmSync(`${folder}/themes/${inFile}`, { recursive: true, force: true });
    for (const path of ['/themes', '']) try { rmdirSync(folder + path); } catch { /* not empty */ }
  }

  // ---- Deleting
  await call('apps.save', { id: app.id, values: { params: { theme: name } } });
  const looks = JSON.stringify((await one(upper)).values);
  check('a theme is deleted', (await call('themes.delete', { name })).status === 200 && !await one(name));
  check('those based on it keep their look', JSON.stringify((await one(upper)).values) === looks && asked((await get(upper)).data.form).based_on.value === 'clean', JSON.stringify((await one(upper)).values));
  const usual = await guest.go(url);
  check('and its Apps get that of the website', usual.status === 200 && usual.text.includes('--jcck-accent:light-dark(#1d4ed8,#9db8ff)') && asked((await call('apps.get', { id: app.id })).data.form)['params.theme'].value === '', usual.status);
  check('what is gone is a 404', (await get(name)).status === 404 && (await save(upper, {})).status === 200 && (await call('themes.delete', { name })).status === 404);

  // ---- The page with the examples: nothing on it is from this website
  const samples = await guest.go('index.php?option=com_joomcck&view=preview&layout=theme&tmpl=component');
  clean('examples', samples);
  check('the examples are there for the editor, and for no search engine', samples.status === 200 && samples.text.includes('jcck-card-featured') && samples.text.includes('data-jcck-form') && /noindex/.test(samples.text), samples.status);
  check('and lead nowhere', (await guest.post('index.php?option=com_joomcck&task=preview.nothing&format=json', { data: '{}' })).status === 404);
}

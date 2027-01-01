// Texts in the other languages of the website: who reads which, and that nothing else depends on the language.
import { isDeepStrictEqual as same } from 'node:util';
import { sql } from '../lib/cli.mjs';
import { withMail } from '../lib/mail.mjs';
import { changed, dig } from '../lib/settings.mjs';

const DE = 'params.languages.de-DE';
const input = (path) => ({ is: 'input', path });

export default async function (w) {
  const { site, check, clean, call, submit, guest, formIn, stamp, home } = w;
  const [german, author, member] = await Promise.all(['german1', 'author1', 'member1'].map((name) => w.person(name)));
  const ids = await w.homes('Languages');
  const { appId, typeId, listUrl, formUrl } = ids;
  const fields = Object.fromEntries((await call('types.get', { id: typeId })).data.fields.map((field) => [field.name, field.id]));
  const get = (name) => call('fields.get', { id: fields[name] });
  const set = async (name, change) => call('fields.save', { id: fields[name], values: changed((await get(name)).data.form, change) });
  const typeForm = async () => (await call('types.get', { id: typeId })).data.form;
  const label = (page, name) => page.form.inputs[name].label;

  // ---- What can be written
  const { form } = (await get('city')).data;
  check('a text has a question for every other language', form.inputs.label.languages?.join() === `${DE}.label` && form.inputs[`${DE}.label`]?.label === 'Label in German (Germany)' && !form.inputs[`${DE}.label`].required, JSON.stringify(form.inputs.label));
  check('not for the language of the website, and not for what is no text', !Object.keys(form.inputs).some((path) => path.includes('en-GB')) && !form.inputs.name.languages && !form.inputs.access_view.languages, Object.keys(form.inputs).join());
  check('control: nothing is stored while nobody wrote any', !(await sql(site, `select params from jc7_joomcck_fields where id=${fields.city}`)).includes('languages'));

  const long = await set('city', { [`${DE}.label`]: 'x'.repeat(256) });
  check('they have the rules of the text', long.status === 422 && Object.keys(long.errors ?? {}).join() === `${DE}.label`, long.raw);
  const saves = await Promise.all([
    set('city', { description: 'Where it is', [`${DE}.label`]: 'Stadt <b>fett</b>', [`${DE}.description`]: 'Wo es ist', [`${DE}.params.placeholder`]: 'z. B. Fès', 'params.placeholder': 'e.g. Fes' }),
    set('price', { 'params.suffix': ' per month', [`${DE}.label`]: 'Preis', [`${DE}.params.suffix`]: ' im Monat' }),
    set('kind', { [`${DE}.label`]: 'Art', [`${DE}.params.option_texts`]: 'flat | Wohnung\nroom | Zimmer\nboat | Boot' }),
    set('garden', { label: 'JGLOBAL_TITLE' }),
    call('types.save', { id: typeId, values: changed(await typeForm(), { [`${DE}.title`]: `Haus ${stamp}`, 'params.rating_access': '1', 'params.rating_own': '1', 'params.rating_lines': 'Price\nService', [`${DE}.params.rating_line_texts`]: 'Price | Preis-Leistung\nNothing | Nichts' }) }),
    call('apps.save', { id: appId, values: changed((await call('apps.get', { id: appId })).data.form, { 'params.list_layout': 'table', [`${DE}.title`]: `Häuser ${stamp}`, [`${DE}.description`]: '<p>Auf Deutsch</p><script>1</script>' }) }),
  ]);
  check('they are saved', saves.every(({ status }) => status === 200), saves.map(({ raw }) => raw).join().slice(0, 300));
  const kept = await call('fields.save', { id: fields.city, values: { label: 'City' } });
  check('what is not sent stays', kept.status === 200 && dig((await get('city')).data.form.values, `${DE}.description`) === 'Wo es ist');

  // ---- Who reads which
  const [ours, theirs] = (await Promise.all([author, german].map((who) => who.go(formUrl)))).map(formIn);
  const city = [ours, theirs].map((page) => page.form.inputs['fields.city']);
  check('a form asks in the language of the person', city[1].label === 'Stadt fett' && city[1].help === 'Wo es ist' && city[1].placeholder === 'z. B. Fès', JSON.stringify(city[1]));
  check('control: others read the text without a language', city[0].label === 'City' && city[0].help === 'Where it is' && city[0].placeholder === 'e.g. Fes', JSON.stringify(city[0]));
  check('where a language says nothing, it is the same for all', label(theirs, 'fields.about') === 'About');
  check('the name of a language text becomes that text', label(ours, 'fields.garden') === 'Title' && label(theirs, 'fields.garden') === 'Titel');
  const choices = (page) => page.form.inputs['fields.kind'].options.map(({ value, text }) => `${value}=${text}`).join();
  check('choices have other words and the same values', choices(theirs) === 'flat=Wohnung,house=House & garden,room=Zimmer' && choices(ours) === 'flat=Flat,house=House & garden,room=room', `${choices(ours)} / ${choices(theirs)}`);

  const made = await submit(ids, german, home('Haus am Meer', { 'fields.kind': ['flat'] }));
  const id = Number(made.text.match(/data-jcck-record="(\d+)"|[?&]id=(\d+)/)?.slice(1).find(Boolean) ?? await sql(site, `select max(id) from jc7_joomcck_records where app_id=${appId}`));
  const url = `index.php?option=com_joomcck&view=record&id=${id}`;
  const [record, recordEn, list, listEn] = await Promise.all([german.go(url), guest.go(url), german.go(listUrl), guest.go(listUrl)]);
  for (const [name, page] of Object.entries({ 'the German record': record, 'the German list': list })) clean(name, page);
  check('so does a record', ['Stadt fett', 'Preis', 'im Monat', 'Wohnung', '<dt>Titel'].every((text) => record.text.includes(text)) && !record.text.includes('JGLOBAL_TITLE') && !record.text.includes('<b>fett'), record.text.match(/<dl[\s\S]*?<\/dl>/)?.[0]);
  check('control: in English it says the other', ['City', 'Price', 'per month', 'Flat', '<dt>Title'].every((text) => recordEn.text.includes(text)) && !/Stadt|Monat|Wohnung/.test(recordEn.text));
  check('so does a list with its filters', [`Häuser ${stamp}`, 'Auf Deutsch', 'Stadt fett', 'Wohnung'].every((text) => list.text.includes(text)) && !list.text.includes('<script>1'), list.text.match(/<h1[\s\S]*?<\/h1>/)?.[0]);
  check('control: also in English', [`Languages ${stamp}`, 'Demo', 'City', 'Flat'].every((text) => listEn.text.includes(text)) && !/Häuser|Stadt|Wohnung/.test(listEn.text));
  check('what is stored is the same in every language', (await sql(site, `select group_concat(v.value_string order by v.value_string) from jc7_joomcck_values v where v.record_id=${id} and v.field_id=${fields.kind}`)) === 'flat');

  // ---- Stars belong to a line, whatever it is called
  const rate = async (who, stars) => { const page = await who.go(url); return who.post('index.php?option=com_joomcck', { task: 'record.rate', id, 'stars[0]': stars, 'stars[1]': stars, [page.text.match(/name="([a-f0-9]{32})" value="1"/)[1]]: '1' }); };
  const rated = [await rate(german, 4), await rate(member, 2)];
  const lines = (page) => [...page.text.matchAll(/<label for="jcck-stars-\d+"[^>]*>([^<]*)/g)].map(([, text]) => text.trim()).join();
  check('the lines of a rating are translated', lines(record) === 'Preis-Leistung,Service' && lines(rated[1]) === 'Price,Service', `${lines(record)} / ${lines(rated[1])}`);
  const votes = await sql(site, `select concat(count(*), ' ', count(distinct line)) from jc7_joomcck_votes where record_id=${id}`).catch(async () => sql(site, 'show columns from jc7_joomcck_votes'));
  check('and both rate the same ones', votes === '4 2', votes);

  // ---- An arrangement
  const layout = {
    blocks: [
      { is: 'box', key: 'b', props: { title: 'The house', languages: { 'de-DE': { title: 'Das Haus' }, 'fr-FR': { title: 'La maison' }, '../x': { title: 'No' } } }, blocks: [input('title'), input('fields.city'), input('fields.kind')] },
      { is: 'text', key: 't', props: { html: '<p>Welcome</p>', languages: { 'de-DE': { html: '<p onclick="alert(1)">Willkommen</p>' } } } },
    ],
    inputs: { 'fields.city': { label: 'Which town?', languages: { 'de-DE': { label: 'Welche Stadt?', help: '' } } }, title: { languages: { 'de-DE': { label: 'Name des Hauses' } } } },
    unused: [],
  };
  const buttons = [{ does: 'save', text: 'Send', languages: { 'de-DE': { text: 'Absenden' } } }, { does: 'cancel', text: '' }];
  const more = { params: { heading: 'own', heading_text: 'Your home', buttons, after_text: 'Thank you for {fields.city}', languages: { 'de-DE': { params: { heading_text: 'Dein Haus', after_text: 'Danke für {fields.city}' } } } } };
  const arranged = await call('forms.save', { typeId, alias: 'main', layout, values: more });
  const stored = (await call('forms.get', { typeId, alias: 'main' })).data;
  check('an arrangement keeps its texts, also in a language the website does not have', arranged.status === 200 && JSON.stringify(stored.layout.blocks[0].props.languages) === JSON.stringify({ 'de-DE': { title: 'Das Haus' }, 'fr-FR': { title: 'La maison' } }), JSON.stringify(stored.layout?.blocks?.[0] ?? arranged.raw));
  check('and nothing for what is empty', JSON.stringify(stored.layout.inputs['fields.city'].languages) === '{"de-DE":{"label":"Welche Stadt?"}}', JSON.stringify(stored.layout.inputs));
  const box = stored.kinds.find(({ name }) => name === 'box').form.inputs;
  check('the builder asks for both', box.title.languages?.join() === 'languages.de-DE.title,languages.fr-FR.title' && stored.questions.find(({ path }) => path === 'title').form.inputs.label.languages.length === 2, JSON.stringify(box.title));
  const builder = await w.visitor().loginAdmin('builder1');
  const theirs2 = await w.draw('forms', { typeId, alias: 'main', appId, layout, language: 'de-DE' }, builder);
  check('HTML in them is cleaned, as Joomla does for the group of a person', JSON.stringify(theirs2.data?.form.blocks).includes('<p>Willkommen</p>'), theirs2.raw.slice(0, 900));
  const pages = await Promise.all([author, german].map((who) => who.go(formUrl)));
  const around = pages.map((page) => `${page.text.match(/<h1 class="jcck-title">([^<]*)/)?.[1]} ${formIn(page).buttons.map(({ text }) => text).join('|')}`);
  check('with its heading and buttons', around.join() === 'Your home Send|,Dein Haus Absenden|', around.join());
  const [en, de] = pages.map((page) => formIn(page).form);
  check('the form is drawn in each language', de.blocks[0].props.title === 'Das Haus' && de.blocks[1].props.html.includes('Willkommen</p>') && de.inputs['fields.city'].label === 'Welche Stadt?' && de.inputs.title.label === 'Name des Hauses' && de.inputs['fields.city'].help === 'Wo es ist', JSON.stringify(de.blocks));
  check('control: and in English', en.blocks[0].props.title === 'The house' && en.blocks[1].props.html === '<p>Welcome</p>' && en.inputs['fields.city'].label === 'Which town?' && en.inputs.title.label === 'Title');
  check('the page gets one language only', !JSON.stringify(de).includes('languages') && !JSON.stringify(en).includes('Haus'), JSON.stringify(en.blocks));

  await call('fields.save', { id: fields.city, values: { name: 'town' } });
  const thanks = [await submit(ids, german, home('Zwei', { 'fields.town': 'Rabat', 'fields.city': undefined })), await submit(ids, author, home('Two', { 'fields.town': 'Rabat', 'fields.city': undefined }))];
  check('the message after saving too, also after a field got another name', thanks[0].text.includes('Danke für Rabat') && thanks[1].text.includes('Thank you for Rabat'), thanks.map(({ text }) => text.match(/(Danke|Thank)[^<]*/)?.[0] ?? text.slice(0, 150)).join(' / '));

  const raw = (await Promise.all([url, listUrl, formUrl].map((page) => german.go(page)))).flatMap(({ text }) => text.match(/\b(COM|PLG|MOD)_[A-Z]+_[A-Z_]+/g) ?? []);
  check('what a translation does not say is English, and never the name of a text', raw.length === 0, [...new Set(raw)].join());

  // ---- The preview
  const { layout: now } = (await call('forms.get', { typeId, alias: 'main' })).data;
  const views = await Promise.all(['de-DE', 'en-GB', 'xx-XX', '../../x'].map((language) => w.draw('forms', { typeId, alias: 'main', appId, layout: now, language })));
  check('the preview speaks the language somebody chose', views[0].data?.form.blocks[0].props.title === 'Das Haus' && views[0].data.texts.required === 'Pflichtfeld' && views[0].data.form.inputs['fields.garden']?.label === 'Titel', views[0].raw.slice(0, 300));
  check('and otherwise the one of the website', views.slice(1).every(({ data }) => data?.form.blocks[0].props.title === 'The house' && data.texts.required !== 'Pflichtfeld'), views.map(({ status }) => status).join());
  const filters = await w.draw('filters', { appId, alias: 'main', layout: { blocks: [{ is: 'box', key: 'b', props: { title: 'Find', languages: { 'de-DE': { title: 'Finden' } } }, blocks: [input('fields.kind')] }], inputs: { 'fields.kind': { help: 'Whatever', languages: { 'de-DE': { help: 'Beliebig' } } } }, unused: [] }, language: 'de-DE' });
  check('for filters as well', ['Finden', 'Beliebig', 'Wohnung'].every((text) => filters.text.includes(text)) && !filters.text.includes('Whatever'), filters.text.slice(0, 300));
  const { languages } = (await call('forms.get', { typeId, alias: 'main' })).data;
  check('the builder knows what there is to choose', languages.map(({ tag }) => tag).sort().join() === 'de-DE,en-GB' && languages.every(({ isRtl }) => isRtl === false), JSON.stringify(languages));

  // ---- A file
  const file = (await call('apps.export', { id: appId })).data;
  const [type] = file.types;
  const exported = type.fields.find(({ name }) => name === 'garden');
  check('a file has the texts as they were typed', exported.label === 'JGLOBAL_TITLE' && file.app.title === `Languages ${stamp}` && file.app.params.languages['de-DE'].title === `Häuser ${stamp}` && type.params.languages['de-DE'].params.rating_line_texts.startsWith('Price'), JSON.stringify(file.app.params.languages));
  file.app.params.languages['fr-FR'] = { title: 'Maisons', access: '6', params: { limit: '1' } };
  const copy = (await call('apps.import', { blueprint: file })).data;
  const [again, there] = await Promise.all([call('apps.export', { id: copy.id }), german.go(`index.php?option=com_joomcck&view=records&app_id=${copy.id}`)]);
  check('a copy made from it has them all', JSON.stringify(again.data.app.params.languages['de-DE']) === JSON.stringify(file.app.params.languages['de-DE']) && same(again.data.types[0].forms, type.forms) && there.text.includes(`Häuser ${stamp}`), JSON.stringify(again.data.app.params.languages));
  check('and only texts', JSON.stringify(again.data.app.params.languages['fr-FR']) === '{"title":"Maisons"}', JSON.stringify(again.data.app.params.languages['fr-FR']));

  // ---- Mails
  await withMail(site, async (mails) => {
    const mail = { mail_when: 'new', mail_to: [{ address: 'one@example.com' }], mail_author: '1', mail_subject: 'New: {title}', mail_text: '{app}, kind: {fields.kind}', languages: { 'de-DE': { params: { mail_subject: 'Neu: {title}', mail_text: '{app}, Art: {fields.kind}' } } } };
    const set2 = await call('forms.save', { typeId, alias: 'main', layout: now, values: { params: mail } });
    await submit(ids, german, home('Drei', { 'fields.town': 'Rabat', 'fields.city': undefined, 'fields.kind': ['flat'] }));
    const [owner, author2] = mails;
    check('who saved a record gets the mail in their language', author2?.to.join() === 'german1@example.com' && author2.subject === 'Neu: Drei' && author2.text === `Häuser ${stamp}, Art: Wohnung`, JSON.stringify([set2.raw.slice(0, 200), author2]));
    check('and the addresses in the form get everything in the first one', owner?.to.join() === 'one@example.com' && owner.subject === 'New: Drei' && owner.text === `Languages ${stamp}, kind: Flat`, JSON.stringify(owner));
  });

  // ---- Taken away again
  const gone = await set('kind', { [`${DE}.label`]: '', [`${DE}.params.option_texts`]: '' });
  check('an empty text gives way to the first one', gone.status === 200 && label(formIn(await german.go(formUrl)), 'fields.kind') === 'Kind' && !(await sql(site, `select params from jc7_joomcck_fields where id=${fields.kind}`)).includes('de-DE'), gone.raw);
}

// Building an App, adding records, and finding them again.
export default async function (w) {
  const { check, clean, guest, boss, call, makeApp, stamp, submit, home, has, visitor } = w;
  const author = await w.person('author1');

  const page = await boss.go('administrator/index.php?option=com_joomcck');
  check('admin page opens', page.status === 200 && page.text.includes('id="joomcck-app"'), page.status);
  clean('admin page', page);
  const js = page.text.match(/src="([^"]*com_joomcck\.app(?:\.min)?\.js[^"]*)"/)?.[1];
  check('app script loads', js && (await boss.go(`http://localhost${js}`)).status === 200, js);

  const schema = await call('apps.get', { id: 0 });
  check('App form is described from its XML', schema.data?.form?.some((set) => set.fields.some((f) => f.path === 'params.list_layout' && f.options.some((o) => o.value === 'table'))), schema.raw);
  const noTitle = await call('apps.save', { id: 0, values: { title: '' } });
  check('App without a title is refused by the Joomla form', noTitle.status === 422, noTitle.raw);


  const empty = await makeApp(`Empty ${stamp}`);
  check('App is created with a content type', empty.data?.types.length === 1, empty.raw);

  const kinds = await call('fields.types');
  check('the core field types are installed', ['boolean', 'date', 'email', 'number', 'select', 'text', 'textarea', 'url'].every((type) => kinds.data?.some((kind) => kind.type === type)), JSON.stringify(kinds.data));

  const app = await w.homes();
  const { typeId, listUrl, formUrl, fieldIds: ids } = app;
  const type = await call('types.get', { id: typeId });
  const names = type.data?.fields.map((f) => f.name).join();
  check('field names come from the labels', names === 'city,about,price,garden,free_from,kind,contact,website,secret', names);
  await call('fields.order', { typeId, ids: [ids[2], ids[0], ids[1], ...ids.slice(3)] });
  const ordered = await call('types.get', { id: typeId });
  check('fields can be reordered', ordered.data.fields[0].name === 'price', ordered.raw);
  check('an incomplete order is refused', (await call('fields.order', { typeId, ids: ids.slice(1) })).status === 409);

  const form = await author.go(formUrl);
  check('author gets the form', form.status === 200 && form.text.includes('jform[fields][city]'), form.status);
  clean('form', form);
  check('a field the author may not see is not in the form', !form.text.includes('secret'));
  check('state, access and featured are not offered to an author', !/jform\[(state|access|featured)\]/.test(form.text));

  const one = await submit(app, author, home(`Sea view ${stamp}`));
  check('record is saved and shown', one.text.includes('jcck-record') && one.text.includes(`Sea view ${stamp}`), one.url);
  clean('record', one);
  check('number is formatted', one.text.includes('€ 1,250.50'), one.text.match(/jcck-field-price[\s\S]{0,200}/)?.[0]);
  check('choice labels are escaped', one.text.includes('Flat, House &amp; garden'), one.text.match(/jcck-field-kind[\s\S]{0,200}/)?.[0]);
  check('line breaks are kept', /Line one<br \/>\s*Line two/.test(one.text));
  check('date is shown as the day entered', /28 February 2027/.test(one.text), one.text.match(/jcck-field-free_from[\s\S]{0,200}/)?.[0]);
  await submit(app, author, home(`Cheap room ${stamp}`, { 'jform[fields][price]': '300', 'jform[fields][city]': 'Agadir', 'jform[fields][garden]': '0', 'jform[fields][kind][]': ['room'], 'jform[fields][free_from]': '2027-06-01' }));

  const typed = await submit(app, author, home(`Broken ${stamp}`, { 'jform[fields][price]': 'abc', 'jform[fields][website]': 'javascript:alert(1)', 'jform[fields][free_from]': '2027-02-31', 'jform[fields][kind][]': ['castle'] }));
  check('wrong values are refused, and what was typed is kept', typed.text.includes('jform[title]') && typed.text.includes(`Broken ${stamp}`), typed.url);
  const lists = async (who, query) => (await who.go(`${listUrl}&${query}`)).text;
  check('the broken record was not stored', !has(await lists(author, `q=Broken`), 'Broken').valueOf() || !/jcck-card-title[\s\S]{0,200}Broken/.test(await lists(author, 'q=Broken')));

  // Each of these is refused by the field itself, one mistake at a time.
  for (const [what, value] of Object.entries({ website: 'javascript:alert(1)', price: '-5', free_from: '2027-02-31', contact: 'nobody', city: 'x'.repeat(41) })) {
    const answer = await submit(app, author, home(`Bad ${what} ${stamp}`, { [`jform[fields][${what}]`]: value }));
    check(`a wrong ${what} is refused`, answer.text.includes('jform[title]') && !answer.text.includes('jcck-record'), answer.url);
  }
  const third = await submit(app, author, home(`Bad decimals ${stamp}`, { 'jform[fields][price]': '10.125' }));
  check('a third decimal is refused when two are allowed', third.text.includes('Use 2 decimals or fewer.') && /jform\[fields\]\[price\][^>]*step="0\.01"|step="0\.01"[^>]*jform\[fields\]\[price\]/.test(third.text), third.text.match(/<input[^>]*fields\]\[price\][^>]*>/)?.[0]);

  // ---- List, search, filters, sorting
  const list = await guest.go(listUrl);
  check('guest sees both records', list.status === 200 && has(list.text, 'Sea view') && has(list.text, 'Cheap room'), list.status);
  clean('list', list);
  const tests = {
    'search in a field': ['q=Agadir', false, true], 'number range': ['filter[price][min]=1000', true, false],
    'number range, both ends': ['filter[price][min]=200&filter[price][max]=400', false, true], 'choice filter': ['filter[kind]=flat', true, false],
    'yes/no filter': ['filter[garden]=0', false, true], 'date range': ['filter[free_from][min]=2027-05-01', false, true],
    'text filter': ['filter[city]=rab', true, false], 'a "%" is an ordinary character': ['q=R%25t', false, false], 'control: the same letters without it': ['q=Rabat', true, false],
  };
  await Promise.all(Object.entries(tests).map(async ([name, [query, sea, cheap]]) => {
    const html = await lists(visitor(), query);
    check(name, has(html, 'Sea view') === sea && has(html, 'Cheap room') === cheap, `${query} ${has(html, 'Sea view')} ${has(html, 'Cheap room')}`);
  }));
  const up = await lists(guest, 'sort=price.asc');
  const down = await lists(guest, 'sort=price.desc');
  check('sorting by a number field', up.indexOf('Cheap room') < up.indexOf('Sea view') && down.indexOf('Cheap room') > down.indexOf('Sea view'));
}

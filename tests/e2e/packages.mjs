// App packages: an App with its own layout and field, and Apps as files.
export default async function (w) {
  const { check, clean, guest, call, submit, stamp } = w;
  const admin = await w.person('admin');

  const packages = await call('packages.list');
  check('the Events package is installed', packages.data?.some((item) => item.name === 'events' && item.title === 'Events'), packages.raw);
  const kinds = await call('fields.types');
  check('its field can be used in every App', kinds.data?.some((kind) => kind.type === 'events_hours' && kind.title === 'Time (Events)'), JSON.stringify(kinds.data));
  check('an unknown package is a 404', (await call('apps.create', { package: '../events' })).status === 404);

  const made = await call('apps.create', { package: 'events' });
  check('an App is made from the package', made.status === 200 && made.data?.notes.length === 0, made.raw);
  if (!made.data) return;
  const app = { appId: made.data.id, typeId: made.data.types[0] };
  const type = await call('types.get', { id: app.typeId });
  check('with its fields in order', type.data?.fields.map((field) => field.name).join() === 'day,hours,place,price,about,website', type.raw);
  const settings = await call('apps.get', { id: app.appId });
  const all = settings.data.form.flatMap((set) => set.fields.map((field) => ({ ...field, set })));
  const style = all.find((field) => field.path === 'params.list_layout');
  check('its list style can be chosen', style?.value === 'agenda' && style.options.some((option) => option.value === 'agenda' && option.label === 'Agenda'), JSON.stringify(style));
  const months = all.find((field) => field.path === 'params.styles.agenda.months');
  check('the settings of a style show only with that style', months?.set.showon[0]?.path === 'params.list_layout' && months.set.showon[0].values.join() === 'agenda', JSON.stringify(months));
  check('an App can be sorted by its fields', all.find((field) => field.path === 'params.sort')?.value === 'day.asc');
  const other = await call('apps.get', { id: 0 });
  check('control: another App is not offered the style', !JSON.stringify(other.data).includes('agenda'));

  // ---- The App on the website
  const event = (title, day, hours) => ({ 'jform[title]': `${title} ${stamp}`, 'jform[fields][day]': day, 'jform[fields][hours]': hours, 'jform[fields][place]': 'Town hall', 'jform[fields][price]': '5', 'jform[state]': '1', 'jform[access]': '1' });
  const wrong = await submit(app, admin, event('Wrong', '2027-05-01', 'late'));
  check('the package field checks its value', wrong.text.includes('Write a time like 18:30') && wrong.text.includes('jform[title]'), wrong.url);
  const concert = await submit(app, admin, event('Concert', '2027-06-12', '9.30 – 21:00'));
  check('and shows it its own way', /jcck-hours[^>]*>09:30 – 21:00</.test(concert.text), concert.text.match(/jcck-field-hours[\s\S]{0,200}/)?.[0]);
  clean('event', concert);
  await submit(app, admin, event('Fair', '2027-05-03', '18:30'));
  const listUrl = `index.php?option=com_joomcck&view=records&app_id=${app.appId}`;
  const list = await guest.go(listUrl);
  clean('agenda', list);
  check('the list uses the layout of the package', list.text.includes('jcck-agenda-item') && list.text.includes('June 2027') && list.text.includes('plg_joomcckapps_events/css/agenda'), list.status);
  check('and its order', list.text.indexOf('Fair') > 0 && list.text.indexOf('Fair') < list.text.indexOf('Concert'));
  check('a day is not moved by the time zone', /datetime="2027-06-12"[\s\S]{0,120}<strong>12<\/strong>/.test(list.text));

  // ---- Apps as files
  const file = await call('apps.export', { id: app.appId });
  check('an App can be exported', file.data?.joomcck === 1 && file.data.package === 'events' && file.data.types[0].fields.length === 6, file.raw);
  check('levels are written by name', file.data.app.access === 'Public' && file.data.types[0].params.submit_access === 'Registered', file.raw);
  check('the file holds no records', !file.raw.includes('Concert') && !file.raw.includes('Town hall'));
  const copy = await call('apps.import', { blueprint: file.data });
  check('and imported again', copy.status === 200 && copy.data.id !== app.appId && copy.data.notes.length === 0, copy.raw);
  const again = await call('apps.export', { id: copy.data?.id });
  const plain = (data) => JSON.stringify({ ...data, app: { ...data.app, alias: '' }, types: data.types.map((item) => ({ ...item, alias: '' })) });
  check('the copy is the same App', plain(again.data) === plain(file.data), again.raw);

  const change = (edit) => { const data = structuredClone(file.data); edit(data); return data; };
  const unknown = await call('apps.import', { blueprint: change((data) => { data.types[0].fields.push({ type: 'hologram', label: 'X' }); }) });
  check('a missing field type is named', unknown.status === 422 && unknown.raw.includes('hologram'), unknown.raw);
  const half = await call('apps.import', { blueprint: change((data) => { data.types[0].title = `Half ${stamp}`; data.types[0].fields[5].label = ''; }) });
  check('a file with a mistake makes nothing at all', half.status === 422 && !(await call('types.list')).raw.includes(`Half ${stamp}`), half.raw);
  for (const [name, blueprint] of Object.entries({ text: 'x', list: [1], empty: {}, 'no types': { joomcck: 1, app: { title: 'x' } }, 'another format': { ...file.data, joomcck: 99 } })) {
    check(`not an App is refused: ${name}`, (await call('apps.import', { blueprint })).status === 422);
  }
  const elsewhere = await call('apps.import', { blueprint: change((data) => {
    data.package = 'nowhere'; data.app.access = 'Board members'; data.app.params.list_layout = 'mosaic';
  }) });
  const closed = (await call('apps.list')).data.find((row) => row.id === elsewhere.data?.id);
  check('what this site does not know is reported, and stays closed', elsewhere.data?.notes.length === 3 && closed?.state === 0, elsewhere.raw);
  const secret = await call('apps.import', { blueprint: change((data) => { data.types[0].fields[2].access_view = 'Board members'; }) });
  const place = (await call('types.get', { id: secret.data?.types[0] })).data?.fields.find((field) => field.name === 'place');
  check('a field with an unknown level is unpublished, not public', place?.state === 0, secret.raw);

  // A copy made by a later mistake must not stay half done either: the App row is written after its types.
  const late = await call('apps.import', { blueprint: change((data) => { data.types[0].title = `Late ${stamp}`; data.app.title = ''; }) });
  check('also when the mistake is in the App itself', late.status === 422 && !(await call('types.list')).raw.includes(`Late ${stamp}`), late.raw);
}

// Several people at the same moment, and two people in the same record.
export default async function (w) {
  const { check, guest, submit, home, stamp, has } = w;
  const people = await Promise.all(['admin', 'author1', 'author2'].map((name) => w.person(name)));
  const [admin, author] = people;
  const app = await w.homes();

  const answers = [];
  for (let round = 0; round < 4; round++) {
    answers.push(...await Promise.all([...people, ...people].map((who, i) => submit(app, who, home(`R${round}x${i} ${stamp}`, { state: '1', access: '1' })))));
  }
  const lost = answers.filter((answer) => !answer.text.includes('jcck-record'));
  check('24 records saved six at a time are all there', lost.length === 0, `${lost.length} lost: ${lost[0]?.status} ${lost[0]?.url}`);

  // ---- One record, six changes at once: the values end up as one of the six, never mixed or doubled
  const id = answers[1].url.match(/record\/(\d+)|[?&]id=(\d+)/).slice(1).find(Boolean);
  const edit = `index.php?option=com_joomcck&view=form&app_id=${app.appId}&type_id=${app.typeId}&id=${id}`;
  const page = `index.php?option=com_joomcck&view=record&id=${id}&app_id=${app.appId}`;
  const kinds = [['flat'], ['house'], ['room'], ['flat', 'house'], ['house', 'room'], ['flat', 'house', 'room']];
  const edits = await Promise.all(kinds.map((kind, i) => submit(app, i % 2 ? admin : author, home(`Shared ${stamp}`, { 'fields.kind': kind, 'fields.price': String(1000 + i), state: '1', access: '1', version: '' }), edit, { id })));
  check('six changes to one record at once all work', edits.every((answer) => answer.status === 200 && answer.text.includes('jcck-record')), edits.map((answer) => answer.status).join());
  const after = (await guest.go(page)).text;
  const price = after.match(/€ 1,00(\d)\.00/)?.[1];
  const labels = { flat: 'Flat', house: 'House &amp; garden', room: 'room' };
  check('and one of them is stored whole', price !== undefined && new RegExp(`jcck-field-kind[\\s\\S]{0,200}>\\s*${kinds[price].map((kind) => labels[kind]).join(', ')}\\s*<`).test(after), `${price} ${after.match(/jcck-field-kind[\s\S]{0,160}/)?.[0]}`);

  // ---- The form was opened before someone else saved
  const opened = w.formIn(await author.go(edit))?.form.values.version;
  check('the form knows the version of the record', Number(opened) > 1, opened);
  const first = await submit(app, admin, home(`Newer ${stamp}`, { version: opened, state: '1', access: '1' }), edit, { id });
  check('control: the first to save succeeds', first.text.includes('jcck-record') && has(first.text, 'Newer'), first.url);
  const late = await submit(app, author, home(`Older ${stamp}`, { version: opened }), edit, { id });
  check('the second is told, and nothing is overwritten', late.status === 422 && late.text.includes('Someone else changed this') && has((await guest.go(page)).text, 'Newer'), late.url);
  const again = await submit(app, author, home(`Older ${stamp}`, { version: late.version }), edit, { id });
  check('and can save after seeing it', again.text.includes('jcck-record') && has(again.text, 'Older'), again.url);
}

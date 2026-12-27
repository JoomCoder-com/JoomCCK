// Fields that hold more than plain text: several links with a text, and formatted text.
export default async function (w) {
  const { check, clean, guest, call, submit, formIn, stamp, has } = w;
  const author = await w.person('author1');
  const made = await w.makeApp(`Rich ${stamp}`);
  const ids = { appId: made.data.id, typeId: made.data.types[0] };
  const formUrl = `index.php?option=com_joomcck&view=form&app_id=${ids.appId}&type_id=${ids.typeId}`;
  const listUrl = `index.php?option=com_joomcck&view=records&app_id=${ids.appId}`;
  await call('types.save', { id: ids.typeId, values: { title: `Rich ${stamp}`, state: '1', params: { submit_access: '2', autopublish: '1', review_edits: '0', default_access: '1' } } });
  const all = [
    await w.field(ids.typeId, 'url', 'Links', {}, { max: '3', labels: '1' }),
    await w.field(ids.typeId, 'url', 'Source', {}, { max: '1', labels: '1' }),
    await w.field(ids.typeId, 'html', 'Story', {}, { excerpt: '40' }),
  ];
  check('the fields are made', all.every((answer) => answer.status === 200), all.map((answer) => answer.raw).join(' '));

  const form = await author.go(formUrl);
  const inputs = formIn(form)?.form.inputs ?? {};
  check('the form has rows for links and an editor', inputs['fields.links']?.is === 'rows' && inputs['fields.links'].inputs.url?.is === 'link' && inputs['fields.story']?.is === 'editor' && /<template data-jcck-drawn="fields\.story">[\s\S]*?<textarea/.test(form.text), JSON.stringify(inputs));
  clean('form with rows', form);

  const story = '<h2>Title here</h2><p>First <strong>bold</strong> line</p><p>Second &amp; last, which is quite a bit longer</p>';
  const good = [{ url: 'https://example.com/one', label: 'First "one" <b>' }, { url: 'https://www.example.org/two/', label: '' }];
  const values = (title, more = {}) => ({ title: `${title} ${stamp}`, 'fields.links': good, 'fields.story': story, ...more });

  const page = await submit(ids, author, values('Good'));
  check('links show with their text, or their short address', /href="https:\/\/example\.com\/one"[^>]*>First &quot;one&quot; &lt;b&gt;<|href="https:\/\/example\.com\/one"[^>]*>First &quot;one&quot;\s*</.test(page.text) && />example\.org\/two</.test(page.text), page.text.match(/jcck-links[\s\S]{0,500}/)?.[0] ?? page.url);
  check('formatted text keeps its formatting', page.text.includes('First <strong>bold</strong> line'), page.text.match(/jcck-html[\s\S]{0,300}/)?.[0]);
  clean('record with links and text', page);
  const list = await guest.go(listUrl);
  check('the list shows a short plain text', list.text.includes('Title here First bold line Second &amp;…') || /Title here First bold line Second[^<]{0,12}…/.test(list.text), list.text.match(/Title here[^<]*/)?.[0]);
  const id = (await call('records.list', { appId: ids.appId, search: 'Good' })).data.items[0].id;
  const edit = await author.go(`${formUrl}&id=${id}`);
  check('the edit form holds both links again', formIn(edit).form.values.fields.links.map((link) => link.url).join() === 'https://example.com/one,https://www.example.org/two/', JSON.stringify(formIn(edit).form.values));

  // ---- Search looks at the text, not at how it is stored
  const found = async (query) => has((await guest.go(`${listUrl}&${query}`)).text, 'Good');
  check('search finds the text of a link and of a story', await found('q=First') && await found('q=quite') && await found('filter[links]=example.org'));
  check('and not the names or tags around it', !(await found('q=label')) && !(await found('q=strong')) && !(await found('q=url')));

  // ---- What is refused
  const bad = await submit(ids, author, values('Bad link', { 'fields.links': [good[0], { url: 'javascript:alert(1)', label: 'Click' }] }));
  check('a script as the second link is refused', bad.errors?.['fields.links.1.url']?.[0].includes('starts with http'), JSON.stringify(bad.errors));
  const many = await submit(ids, author, values('Many', { 'fields.links': [...good, { url: 'https://a.example/' }, { url: 'https://b.example/' }] }));
  check('more links than allowed are refused', many.text.includes('Add 3 links or fewer.'), many.url);
  const strange = await submit(ids, author, values('Strange', { 'fields.links': ['text', good[0], { url: [1] }], 'fields.source': 'text' }));
  check('something that is not a row causes no error', strange.status === 200 && has(strange.text, 'Strange'), `${strange.status} ${strange.url}`);
  const evil = await submit(ids, author, values('Evil', { 'fields.story': '<p onclick="alert(1)">Hello</p><script>alert(2)</script><iframe src="https://evil.example"></iframe><a href="javascript:alert(3)">x</a><img src=x onerror=alert(4)>' }));
  const html = evil.text.match(/jcck-html">([\s\S]*?)<\/div>/)?.[1] ?? '';
  check('scripts in formatted text are removed', html.includes('Hello') && !/<script|<iframe|onclick|onerror|javascript:/i.test(html), html || evil.url);
  const empty = await submit(ids, author, values('Empty', { 'fields.story': '<p></p>' }));
  check('an empty editor is no value', has(empty.text, 'Empty') && !empty.text.includes('jcck-field-story'), empty.url);
}

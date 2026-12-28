// Tags: in the form, on the page of a record, as a filter, and for the people who manage them.
import { Browser, decode } from '../lib/browser.mjs';

const link = (query) => `index.php?option=com_joomcck&${query}`;

export default async function (w) {
  const { check, clean, guest, call, makeApp, submit, stamp, visitor } = w;
  const [author1, author2, member, admin] = await Promise.all(['author1', 'author2', 'member1', 'admin'].map((name) => w.person(name)));
  const word = (name) => `${name} ${stamp}`;
  const made = await makeApp(`Tagged ${stamp}`, { limit: '1' });
  const [appId, typeId] = [made.data.id, made.data.types[0]];
  const filters = await call('filters.save', { appId, values: { state: '1' }, layout: { blocks: ['search', 'tag', 'sort'].map((path) => ({ is: 'input', path })) } });
  check('the filters can have the tags', filters.status === 200, filters.raw);
  const ids = { appId, typeId };
  const settings = (more = {}) => call('types.save', { id: typeId, values: { title: `Tagged ${stamp}`, state: '1', params: { submit_access: '1', autopublish: '1', review_edits: '0', default_access: '1', tags_access: '1', tags_add_access: '2', tags_new: '1', tags_max: '3', tags_size: 'records', tags_number: 'both', ...more } } });
  const saved = await settings();
  check('the settings of tags are saved', saved.status === 200 && (await call('types.get', { id: typeId })).data.form.values.params.tags_max === '3', saved.raw);

  const add = (who, title, tags, more = {}) => submit(ids, who, { title, tags: [tags].flat(), ...more });
  const idOf = (page) => Number(page.text.match(/name="id" value="(\d+)"/)?.[1] ?? page.text.match(/view=form&(?:amp;)?[^"]*?id=(\d+)/)?.[1] ?? 0);
  const listed = (html) => [...html.matchAll(/class="jcck-tag[^"]*" href="([^"]*)"[^>]*>([^<]*)</g)].map((m) => ({ url: new URL(decode(m[1]), w.base).href, title: decode(m[2]) }));
  const names = (html) => listed(html).map((tag) => tag.title);

  // ---- The form
  const form = await author1.go(link(`view=form&app_id=${appId}&type_id=${typeId}`));
  const asked = w.formIn(form)?.form.inputs.tags;
  check('the form asks for tags', asked?.is === 'words' && asked.props.isOpen === true && asked.props.url.includes('tags.suggest') && asked.help === 'At most 3 tags.', JSON.stringify(asked));
  clean('form with tags', form);
  const evil = `<img src=x onerror=alert(1)> & "${stamp}"`;
  const first = await add(author1, 'First', [word('Joomla'), word('PHP 8'), evil]);
  check('a record is saved with its tags', names(first.text).join('|') === [word('Joomla'), word('PHP 8'), `img src=x onerror=alert(1) & "${stamp}"`].join('|'), names(first.text).join('|') || first.url);
  check('nothing in a tag becomes HTML', !first.text.includes('<img src=x'));
  clean('record with tags', first);
  const firstId = idOf(first);
  const second = await add(author1, 'Second', [word('JOOMLA'), ` ${word('joomla')}  `]);
  const secondId = idOf(second);
  check('another spelling is the same tag', names(second.text).join() === word('Joomla'), names(second.text).join());
  const many = await add(author1, 'Many', ['a', 'b', 'c', 'd'].map(word));
  check('too many are refused', many.errors?.tags?.includes('At most 3 tags.'), JSON.stringify(many.errors));
  const edited = await submit(ids, author1, { title: 'First', tags: [word('Joomla'), word('PHP 8')] }, link(`view=form&id=${firstId}`));
  check('a tag can be taken away in the form', names(edited.text).join('|') === [word('Joomla'), word('PHP 8')].join('|'), names(edited.text).join('|'));

  // ---- The list of a tag
  const joomla = listed(first.text)[0];
  const tagId = Number(joomla.url.match(/tag=(\d+)-joomla/)?.[1] ?? 0);
  const open = (who, tag, more = '') => who.go(link(`view=records&app_id=${appId}&tag=${tag}${more}`));
  const page = await guest.go(joomla.url);
  check('its link opens the records with it', page.text.includes('2 results') && new RegExp(`<small>Tag:</small>\\s*${word('Joomla')}`).test(page.text.replace(/\s+/g, ' ')) && page.text.includes(`<title>${word('Joomla')} - Tagged`), page.text.match(/<title>[^<]*/)?.[0]);
  const next = decode(page.text.match(/<a[^>]*href="([^"]*(?:start|limitstart)=1[^"]*)"/)?.[1] ?? '');
  const two = await guest.go(new URL(next || '/', w.base).href);
  check('the next page keeps the tag', next.includes(`tag=${tagId}`) && two.text.includes('2 results') && names(two.text).length > 0, next);
  clean('list of a tag', page);
  const both = await open(guest, `${tagId},${listed(first.text)[1].url.match(/tag=(\d+)/)[1]}`);
  check('two tags: only records with both', both.text.includes('1 result') && both.text.includes('First') && !both.text.includes('>Second<'));
  check('the filter offers the tags of this App', page.text.includes(`<option value="${tagId}-joomla-${stamp}" selected>`) && !page.text.includes(`>${word('d')}<`), page.text.match(/<select[^>]*id="jcck-tag"[\s\S]{0,300}/)?.[0]);
  check('the search finds a tag', (await guest.go(link(`view=records&app_id=${appId}&q=php+8+${stamp}`))).text.includes('1 result'));
  check('search engines are asked not to follow', /class="jcck-tag[^"]*" href="[^"]*" rel="nofollow"/.test(page.text));
  const cloud = await guest.go(link(`view=record&id=${firstId}`));
  check('the page has sizes and numbers', cloud.text.includes('jcck-tag-5') && cloud.text.includes('jcck-tag-1') && /2 records[\s\S]{0,200}Opened once/.test(cloud.text) && !cloud.text.includes('jcck-tag-tools'), cloud.text.match(/<div class="jcck-tags">[\s\S]{0,500}/)?.[0]);

  // ---- On the page of a record
  const change = async (who, id, values, token = true) => {
    const at = await who.go(link(`view=record&id=${id}`));
    const body = new URLSearchParams({ task: 'record.tags', id: String(id) });
    const known = Browser.token(at.text) || Browser.token((await who.go('index.php?option=com_users&view=login')).text);
    if (token) body.append(known, '1');
    for (const [name, value] of Object.entries(values)) for (const item of [value].flat()) body.append(name, item);
    return who.go('index.php?option=com_joomcck', { method: 'POST', body });
  };
  const byMember = await change(member, firstId, { 'tags[]': word('Member') });
  check('people who may tag can add one', names(byMember.text).includes(word('Member')) && byMember.text.includes('The tags are saved.'), names(byMember.text).join());
  clean('tagged on the page', byMember);
  const removes = (html) => [...html.matchAll(/name="remove" value="(\d+)"/g)].map((m) => Number(m[1]));
  const memberTag = removes(byMember.text);
  check('and take away only what they added', memberTag.length === 1 && removes((await author1.go(link(`view=record&id=${firstId}`))).text).length === 3, memberTag.join());
  const foreign = await change(member, firstId, { remove: String(tagId) });
  check('not what others added', foreign.status === 403 && names((await guest.go(link(`view=record&id=${firstId}`))).text).includes(word('Joomla')), foreign.status);
  const full = await change(member, firstId, { 'tags[]': word('Fourth') });
  check('the limit counts here too', full.text.includes('At most 3 tags.') && !names(full.text).includes(word('Fourth')), names(full.text).join());
  const back = await change(member, firstId, { remove: String(memberTag[0]) });
  check('control: their own goes', !names(back.text).includes(word('Member')));
  const tries = [await change(guest, firstId, { 'tags[]': word('Guest') }), await change(member, firstId, { 'tags[]': word('No token') }, false)];
  check('guests and requests without the token are refused', !names((await guest.go(link(`view=record&id=${firstId}`))).text).some((name) => /Guest|token/.test(name)) && tries[0].status === 403, tries.map((answer) => answer.status).join());
  const older = await author1.go(link(`view=form&id=${firstId}`));
  await change(member, firstId, { 'tags[]': word('Late') });
  const { version } = w.formIn(older).form.values;
  const late = await submit(ids, author1, { title: 'First', tags: [word('Joomla')], version }, link(`view=form&id=${firstId}`));
  check('an open form does not undo it unseen', late.text.includes('Someone else changed this') && names((await guest.go(link(`view=record&id=${firstId}`))).text).includes(word('Late')), late.url);

  // ---- Names of tags on records that are not for everybody
  const closed = idOf(await submit(ids, admin, { title: 'Closed', state: '1', access: '6', tags: [word('Merger'), word('Joomla')] }));
  const suggest = (who, like, more = '') => who.go(link(`task=tags.suggest&format=json&app_id=${appId}&type_id=${typeId}&like=${encodeURIComponent(like)}${more}`));
  const [seen, hidden, all] = [await suggest(member, `jOOm`), await suggest(member, 'merg'), await suggest(admin, 'merg')];
  check('suggestions are found by a part of the word', JSON.parse(seen.text).some((tag) => tag.value === word('Joomla')), seen.text);
  check('a tag of a closed record is not suggested', !hidden.text.includes('Merger') && all.text.includes('Merger'), `${hidden.text} ${all.text}`);
  const secret = JSON.parse((await call('tags.list', { search: word('Merger') })).raw).data.items[0];
  const lists = [await open(guest, secret.id), await open(guest, tagId), await open(admin, tagId)];
  check('nor listed, named or counted', !lists[0].text.includes('Merger') && lists[0].text.includes('No results') && lists[1].text.includes('2 results') && lists[2].text.includes('3 results'), lists.map((answer) => answer.text.match(/\d+ results?|No results/)?.[0]).join());
  check('a record one can not open gives nothing', (await suggest(member, 'joom', `&id=${closed}`)).status === 403 && (await change(member, closed, { 'tags[]': 'x' })).status === 404);

  // ---- Only tags that exist
  await settings({ tags_new: '0' });
  const strict = await add(author2, 'Strict', word('Unknown'));
  const known = await add(author2, 'Strict', word('Merger'));
  const good = await add(author2, 'Strict', word('php 8'));
  check('new ones can be switched off', strict.text.includes(`There is no tag: ${word('Unknown')}`) && names(good.text).join() === word('PHP 8'), strict.text.match(/There is no tag[^<]*/)?.[0] ?? strict.url);
  check('a hidden one gets the same answer', known.text.includes(`There is no tag: ${word('Merger')}`), known.text.match(/There is no tag[^<]*/)?.[0] ?? known.url);
  check('who looks after the records can still make them', names((await change(admin, secondId, { 'tags[]': word('Made') })).text).includes(word('Made')));

  // ---- Who may
  await settings({ tags_add_access: '-1', submit_access: '2' });
  const tools = async (who, id) => (await who.go(link(`view=record&id=${id}`))).text.includes('jcck-tag-tools');
  check('only the author of a record', await tools(author1, secondId) && !(await tools(member, secondId)) && !(await tools(author2, secondId)) && (await suggest(member, 'joom', `&id=${secondId}`)).status === 403);
  check('others are refused', (await change(member, secondId, { 'tags[]': 'x' })).status === 403);
  await settings({ tags_access: '6' });
  const shut = await guest.go(link(`view=record&id=${secondId}`));
  const [shutList, noList, shutSearch] = [await open(guest, tagId), await open(guest, 999999), await guest.go(link(`view=records&app_id=${appId}&q=joomla+${stamp}`))];
  const number = (page) => page.text.match(/\d+ results?|No results/)?.[0];
  check('people who may not see tags do not find them either', !shut.text.includes('jcck-tag') && !shutList.text.includes(word('Joomla')) && number(shutList) === number(noList) && shutSearch.text.includes('No results'), `${number(shutList)}, ${number(noList)}, ${number(shutSearch)}`);
  const unseen = await submit(ids, author1, { title: 'Second', tags: [word('Sly')] }, link(`view=form&id=${secondId}`));
  await settings({ tags_access: '0' });
  const none = await admin.go(link(`view=record&id=${secondId}`));
  await settings();
  const after = names((await guest.go(link(`view=record&id=${secondId}`))).text);
  check('nobody means nobody', !none.text.includes('jcck-tag'));
  check('saving without the field keeps the tags', unseen.status === 200 && after.includes(word('Joomla')) && after.includes(word('Made')) && !after.includes(word('Sly')), after.join());

  // ---- The people who manage tags
  const builder = await visitor().loginAdmin('builder1');
  const refused = await Promise.all([builder.api('tags.list', {}, { lane: 'administrator/' }), author1.api('tags.delete', { ids: [tagId] })]);
  check('building Apps is not managing tags', refused.every((answer) => answer.status === 403), refused.map((answer) => answer.status).join());
  const added = await call('tags.add', { titles: `${word('Fresh')}\n${word('joomla')}\n\n${word('Fresher')}` });
  const unused = await call('tags.list', { search: stamp, unused: true, sort: 'newest' });
  check('several at once, none twice', added.data?.added === 2 && unused.data.items.some((tag) => tag.title === word('Fresh')) && unused.data.items.every((tag) => tag.records === 0), added.raw);
  const fresh = unused.data.items.find((tag) => tag.title === word('Fresh')).id;
  const [taken, empty, renamed] = [await call('tags.rename', { id: fresh, title: word('JOOMLA') }), await call('tags.rename', { id: fresh, title: ' <> ' }), await call('tags.rename', { id: fresh, title: word('CMS') })];
  check('a tag can be renamed, but not to one that exists', taken.status === 422 && empty.status === 422 && renamed.status === 200 && (await call('tags.rename', { id: 999999999, title: 'x' })).status === 404, taken.raw);
  const recase = await call('tags.rename', { id: tagId, title: word('joomla!') });
  check('old addresses still work then', recase.status === 200 && (await guest.go(joomla.url)).text.includes(word('joomla!')));
  const before = (await call('tags.list', { search: stamp, sort: 'records' })).data.items;
  const php = before.find((tag) => tag.title === word('PHP 8'));
  const merged = await call('tags.merge', { ids: [php.id, tagId], into: fresh });
  const now = (await call('tags.list', { search: stamp })).data.items;
  const cms = now.find((tag) => tag.id === fresh);
  check('merged tags are one, once per record', merged.status === 200 && !now.some((tag) => [php.id, tagId].includes(tag.id)) && cms.records === 4 && names((await guest.go(link(`view=record&id=${firstId}`))).text).filter((name) => name === word('CMS')).length === 1, JSON.stringify(now));
  check('and keep their numbers', cms.hits >= php.hits, `${cms.hits} ${php.hits}`);
  const deleted = await call('tags.delete', { ids: [fresh] });
  check('a deleted tag leaves the records', deleted.status === 200 && !names((await guest.go(link(`view=record&id=${firstId}`))).text).includes(word('CMS')) && (await guest.go(link(`view=record&id=${firstId}`))).status === 200);
}

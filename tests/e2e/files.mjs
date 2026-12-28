// Pictures, sound, videos and other files: uploading, showing, changing and removing them.
import { existsSync, readdirSync, rmSync } from 'node:fs';
import { dirname } from 'node:path';
import { decode } from '../lib/browser.mjs';
import { folderOf, sql } from '../lib/cli.mjs';
import { asked } from '../lib/settings.mjs';
import { animation, film, pdf, photo, png, sizeOf, sound } from '../lib/files.mjs';

const links = (html, part) => [...html.matchAll(/(?:src|href|srcset)="([^"]+)"/g)].map((match) => decode(match[1])).filter((url) => url.includes(part));

export default async function (w) {
  const { site, check, clean, guest, call, submit, stamp, upload, rows } = w;
  const author = await w.person('author1');
  const root = folderOf(site);
  const made = await w.makeApp(`Files ${stamp}`);
  const ids = { appId: made.data.id, typeId: made.data.types[0] };
  const formUrl = `index.php?option=com_joomcck&view=form&app_id=${ids.appId}&type_id=${ids.typeId}`;
  const listUrl = `index.php?option=com_joomcck&view=records&app_id=${ids.appId}`;
  await call('types.save', { id: ids.typeId, values: { title: `File ${stamp}`, state: '1', params: { submit_access: '2', autopublish: '1', review_edits: '0', default_access: '1' } } });

  const settings = await call('fields.get', { id: 0, type: 'image' });
  const look = asked(settings.data?.form)['params.enlarge'];
  check('a setting with several choices starts with its default', JSON.stringify(look?.value) === '["record"]', JSON.stringify(look));
  const fields = {};
  const field = async (type, label, params = {}, extra = {}) => {
    const answer = await w.field(ids.typeId, type, label, extra, params);
    check(`the field "${label}" is made`, answer.status === 200, answer.raw);
    fields[label.toLowerCase().replaceAll(' ', '_')] = answer.data?.id;
  };
  await field('image', 'Cover', { titles: '1', list_width: '320', list_height: '200', list_crop: '1', record_width: '400', record_height: '0', enlarge: ['record'] });
  await field('gallery', 'Shots', { titles: '1', texts: '1', zip: '1', download_access: '1', max: '3', largest_width: '500', style: 'rows', row_height: '100' });
  await field('audio', 'Songs', { style: 'player', tags: ['artist'], download_access: '0' });
  await field('video', 'Films', { sites: ['youtube', 'vimeo', 'file'], hosts: 'https://player.example.org/x', max_links: '4', titles: '1' });
  await field('file', 'Papers', { titles: '1', in_record: ['size', 'downloads'], click: 'open' });
  const wrong = await w.field(ids.typeId, 'file', 'Wrong', {}, { formats: 'pdf, php, svg' });
  check('programs and web pages can not be allowed', wrong.status === 422 && wrong.raw.includes('php, svg'), wrong.raw);

  const form = await author.go(formUrl);
  clean('form with uploads', form);
  const areas = Object.values(w.formIn(form)?.form.inputs ?? {}).filter((input) => input.is === 'files');
  check('the form has five upload areas', areas.length === 5 && areas.every((input) => input.props.url && input.props.part > 0), form.status);

  // ---- Uploading
  const send = (name, file, bytes, more = {}) => upload(author, { ids, field: fields[name], name: file, bytes, ...more });
  const cover = await send('cover', 'My façade & co.png', png(300, 200, true), { part: 70000 });
  check('a picture is sent in parts', cover.data?.done && cover.data.name === 'My façade & co.png', cover.raw);
  const [one, two, three, song, second, movie, paper] = await Promise.all([
    send('shots', 'one.png', png(900, 600)), send('shots', 'phone.jpg', photo()), send('shots', 'moves.gif', animation()),
    send('songs', 'a.mp3', sound('First song', 'The <b>Band</b>')), send('songs', 'b.mp3', sound('Second', 'Others')),
    send('films', 'film.mp4', film()), send('papers', 'plan.pdf', pdf()),
  ]);
  check('all kinds of files arrive', [one, two, three, song, second, movie, paper].every((answer) => answer.data?.done), [one, two, three, song, second, movie, paper].map((answer) => answer.raw).join(' '));
  check('a picture that is larger than the field keeps is made smaller', (await sql(site, `select concat(width,'x',height) from jc7_joomcck_files where id=${one.id}`)) === '500x333');
  const own = await author.go(`index.php?option=com_joomcck&task=file.picture&id=${cover.id}&size=form&format=raw`);
  check('the uploader sees the picture before saving', own.status === 200 && own.headers.get('content-type') === 'image/webp' && sizeOf(own.bytes).join() === '160,160', `${own.status} ${own.headers.get('content-type')} ${sizeOf(own.bytes)}`);

  // ---- Showing
  const values = {
    title: `House ${stamp}`,
    ...rows('cover', [{ file: cover.id, title: 'The "front"' }]),
    ...rows('shots', [{ file: two.id, title: 'Phone' }, { file: one.id, title: 'One', text: 'Line <i>1</i>' }, { file: three.id }]),
    ...rows('songs', [{ file: song.id }, { file: second.id }]),
    ...rows('films', [{ url: 'https://youtu.be/dQw4w9WgXcQ?t=10' }, { file: movie.id, title: 'Own film' }, { url: '<iframe src="//player.vimeo.com/video/123456789?h=abcdef1234" onload="alert(1)"></iframe>' }, { url: 'https://player.example.org/embed/7' }]),
    ...rows('papers', [{ file: paper.id, title: 'The plan' }]),
  };
  const saved = await submit(ids, author, values);
  check('the record is saved', saved.text.includes('Saved.') && saved.text.includes('jcck-field-cover'), saved.text.match(/alert[\s\S]{0,400}/)?.[0] ?? saved.url);
  clean('record with files', saved);
  const item = (await call('records.list', { appId: ids.appId, search: 'House' })).data.items[0];
  const recordUrl = `index.php?option=com_joomcck&view=record&id=${item.id}&app_id=${ids.appId}`;
  const page = await guest.go(recordUrl);
  clean('record for a guest', page);
  check('the picture has its size and a text', /<img src="[^"]+"[^>]* width="300" height="200"[^>]*alt="The &quot;front&quot;"/.test(page.text), page.text.match(/<figure class="jcck-picture[\s\S]{0,700}/)?.[0]);
  const first = links(page.text, 'file.picture').find((url) => new RegExp(`[?&]id=${cover.id}(&|$)`).test(url));
  const copy = await guest.go(new URL(first, w.base).href);
  check('the first look makes a public copy', copy.status === 200 && copy.url.includes('/media/com_joomcck/pictures/') && copy.headers.get('content-type') === 'image/webp', `${copy.status} ${copy.url}`);
  let direct = [];
  // Another part of the test that saves settings at this moment removes all public copies: look again then.
  for (let i = 0; i < 4 && !direct.length; i++) {
    if (i) await guest.go(new URL(first, w.base).href);
    direct = links((await guest.go(recordUrl)).text.match(/<figure class="jcck-picture[\s\S]*?<\/figure>/)?.[0] ?? '', '/media/com_joomcck/pictures/');
  }
  check('after that the page links the copy itself', direct.length > 0 && !direct[0].includes('index.php'), direct.join(' '));
  // ---- Many people look right after all copies were removed: each makes them, and the folders for them
  const looked = [cover.id, two.id, three.id].flatMap((id) => links(page.text, `id=${id}&`)).filter((url) => url.includes('size=')).slice(0, 4);
  const crowd = await Promise.all(Array.from({ length: 12 }, async () => { const who = w.visitor(); await who.go('index.php?option=com_users&view=login'); return who; }));
  const looks = [];
  const see = async (who, url) => {
    const answer = await who.go(url);
    // Another part of the test can remove all copies just before the browser gets there: then once more.
    return answer.status === 404 && answer.url.includes('/media/com_joomcck/pictures/') ? who.go(url) : answer;
  };
  for (let round = 0; round < 4; round++) {
    // Only those of this record: the others belong to other parts of the test.
    for (const { url } of looks.slice(-crowd.length)) if (url.includes('/media/com_joomcck/pictures/')) rmSync(dirname(`${root}/media/${url.split('/media/')[1]}`), { recursive: true, force: true });
    looks.push(...await Promise.all(crowd.map((who, i) => see(who, new URL(looked[i % looked.length], w.base).href))));
  }
  check('twelve people at once all get the pictures', looked.length > 1 && looks.every((answer) => answer.status === 200 && answer.headers.get('content-type').startsWith('image/')), looks.filter((answer) => answer.status !== 200).map((answer) => `${answer.status} ${answer.url}`).join(' '));
  const phone = await guest.go(new URL(links(page.text, `id=${two.id}&`).find((url) => url.includes('size=record')) ?? '/', w.base).href);
  check('a photo from a phone stands upright', sizeOf(phone.bytes).join() === '30,60', sizeOf(phone.bytes).join());
  const moving = await guest.go(new URL(links(page.text, `id=${three.id}&`).find((url) => url.includes('size=record')) ?? '/', w.base).href);
  check('an animation keeps moving', moving.headers.get('content-type') === 'image/gif' && moving.bytes.equals(animation()), moving.headers.get('content-type'));
  const gallery = page.text.match(/<ul class="jcck-gallery[\s\S]*?<\/ul>/)?.[0] ?? '';
  check('the gallery keeps the order and the texts', gallery.indexOf('Phone') > 0 && gallery.indexOf('Phone') < gallery.indexOf('"One"') && gallery.includes('data-jcck-text="Line &lt;i&gt;1&lt;/i&gt;"'), gallery.slice(0, 900));

  const audio = page.text.match(/<div class="jcck-audio"[\s\S]*?<\/div>/)?.[0] ?? '';
  check('sound has a player, and shows what is in the file', audio.includes('data-jcck-playlist') && audio.includes('The &lt;b&gt;Band&lt;/b&gt;') && !audio.includes('download=1'), audio.slice(0, 700));
  const part = await guest.go(new URL(links(audio, 'file.open')[0], w.base).href, { headers: { Range: 'bytes=0-99' } });
  check('a player can ask for a part of it', part.status === 206 && part.bytes.length === 100 && part.headers.get('content-range')?.startsWith('bytes 0-99/') && part.headers.get('content-type') === 'audio/mpeg', `${part.status} ${part.headers.get('content-range')}`);
  const films = page.text.match(/<div class="jcck-videos">[\s\S]*?<\/div>/)?.[0] ?? '';
  check('links to videos become our own players', films.includes('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ') && films.includes('https://player.vimeo.com/video/123456789?h=abcdef1234&amp;dnt=1') && films.includes('https://player.example.org/embed/7') && !films.includes('onload') && !films.includes('<iframe'), films.slice(0, 1500));
  check('an uploaded film plays on the page', /<video[^>]*src="[^"]*file\.open[^"]*"/.test(films) && films.includes('Own film'));

  const paperLink = links(page.text.match(/<ul class="jcck-file-list"[\s\S]*?<\/ul>/)?.[0] ?? '', 'file.open')[0] ?? '/';
  const got = await guest.go(new URL(paperLink, w.base).href);
  check('a PDF opens in the browser under its own name', got.status === 200 && got.bytes.equals(pdf()) && got.headers.get('content-type') === 'application/pdf' && got.headers.get('content-disposition') === "inline; filename=\"plan.pdf\"; filename*=UTF-8''plan.pdf", got.headers.get('content-disposition'));
  const save = await guest.go(new URL(`${paperLink}&download=1`, w.base).href);
  check('and is saved when asked', save.headers.get('content-disposition')?.startsWith('attachment'));
  check('downloads are counted', (await guest.go(recordUrl)).text.includes('2 downloads'));
  const zip = await guest.go(new URL(links(page.text, 'file.zip')[0] ?? '/', w.base).href);
  check('all pictures come as one ZIP file', zip.status === 200 && zip.bytes.subarray(0, 2).toString() === 'PK' && ['one.png', 'phone.jpg', 'moves.gif'].every((name) => zip.bytes.includes(name)), `${zip.status} ${zip.text.slice(0, 80)}`);

  // ---- In the list and the search
  const list = await guest.go(listUrl);
  clean('list with files', list);
  check('the first picture is on top of the card, once', (list.text.match(/jcck-card-cover/g) ?? []).length === 1 && !list.text.includes('jcck-field-cover'), list.text.match(/<article[\s\S]{0,900}/)?.[0]);
  const found = async (query) => (await guest.go(`${listUrl}&q=${encodeURIComponent(query)}`)).text.includes(`House ${stamp}`);
  check('search finds the titles and names of files', await found('The plan') && await found('façade') && !(await found('width')));

  // ---- Changing
  const editUrl = `${formUrl}&id=${item.id}`;
  const edit = await author.go(editUrl);
  const held = w.formIn(edit)?.form;
  const known = Object.values(held?.inputs ?? {}).flatMap((input) => Object.entries(input.props?.files ?? {}));
  check('the edit form shows the files again', [cover, one, two, three, song, movie, paper].every((file) => known.some(([id]) => Number(id) === file.id)) && held.values.fields.films[0].url === 'https://www.youtube.com/watch?v=dQw4w9WgXcQ' && known.some(([, file]) => file.name === 'My façade & co.png' && file.image !== ''), JSON.stringify(held?.values));
  const withoutTitle = await submit(ids, author, { ...values, title: '' }, editUrl);
  check('a mistake changes nothing', withoutTitle.errors?.title && (await author.go(recordUrl)).text.includes(`House ${stamp}`), JSON.stringify(withoutTitle.errors));
  const changed = await submit(ids, author, { ...values, ...rows('shots', [{ file: one.id, title: 'Now first' }, { file: two.id }]) }, editUrl, { id: String(item.id) });
  const order = changed.text.match(/<ul class="jcck-gallery[\s\S]*?<\/ul>/)?.[0] ?? '';
  check('files can be sorted, renamed and removed', order.indexOf('Now first') > 0 && order.indexOf(`id=${three.id}&`) === -1 && (order.match(/<li/g) ?? []).length === 2, order.slice(0, 600));
  const gone = await author.go(`index.php?option=com_joomcck&task=file.open&id=${three.id}&format=raw`);
  check('a removed file leaves the server', gone.status === 404 && (await sql(site, `select count(*) from jc7_joomcck_files where id=${three.id}`)) === '0', gone.status);

  // ---- Pictures of the website itself
  await field('image', 'Banner', { source: 'media', titles: '1', record_width: '200' });
  await field('image', 'Logo', { source: 'folder', directory: '', subfolders: '0', standard: 'images/joomla_black.png' });
  const more = await author.go(formUrl);
  const logo = w.formIn(more)?.form.inputs['fields.logo'];
  check('a picture can be chosen from a folder', logo?.options.some((option) => option.value === 'images/powered_by.png') && !logo.options.some((option) => option.value.startsWith('images/banners')), JSON.stringify(logo));
  const site1 = await submit(ids, author, { title: `Website ${stamp}`, 'fields.banner': { imagefile: 'images/joomla_black.png#joomlaImage://local-images/joomla_black.png?width=225&height=50', alt_text: 'Joomla' }, 'fields.logo': 'images/powered_by.png' });
  // A run before this one made the copy already when the page links it.
  const figure = site1.text.match(/jcck-field-banner[\s\S]*?<\/figure>/)?.[0] ?? '';
  const banner = links(figure, 'size=record')[0] ?? links(figure, '/pictures/')[0];
  const shown = banner ? await guest.go(new URL(banner, w.base).href) : {};
  check('a picture of the media manager gets copies too', shown.status === 200 && shown.url.includes('/pictures/') && sizeOf(shown.bytes)[0] === 200, `${shown.status} ${shown.url} ${site1.url}`);
  const without = await submit(ids, author, { title: `Without ${stamp}` });
  check('a record without a picture shows the standard one', without.text.includes('jcck-field-logo') && !without.text.includes('jcck-field-banner'), without.url);
  const outside = await submit(ids, author, { title: `Outside ${stamp}`, 'fields.logo': 'images/banners/../../configuration.php' });
  check('nothing outside of the folder can be chosen', outside.errors?.['fields.logo'], JSON.stringify(outside));

  // ---- The folders
  const folder = `${root}/media/com_joomcck/files`;
  check('uploads lie in a closed folder under other names', existsSync(`${folder}/.htaccess`) && !readdirSync(folder, { recursive: true }).some((name) => /\.(png|jpg|pdf|mp3|gif|mp4)$/.test(name) && !name.startsWith('copies')));
}

// A small site of JoomCCK 6 with the odd things that real sites have. The numbers are high, so the Apps that
// the other parts of the test made on the same site stay out of the way.
import { existsSync, mkdirSync, readdirSync, readFileSync, rmdirSync, rmSync, writeFileSync } from 'node:fs';
import { basename, dirname } from 'node:path';
import { animation, film, pdf, photo, png, sound } from './files.mjs';
import { folderOf, sql } from './cli.mjs';

export const SECRET = 'sk-old-secret-key';
const quote = (value) => value === null ? 'NULL' : typeof value === 'number' ? String(value) : `'${String(value).replace(/\\/g, '\\\\').replace(/'/g, "\\'").replace(/\n/g, '\\n')}'`;
const insert = (table, rows) => rows.map((row) => `INSERT INTO \`#__js_res_${table}\` (${Object.keys(row).map((name) => `\`${name}\``).join(',')}) VALUES (${Object.values(row).map(quote).join(',')});`).join('\n');
const json = (value) => JSON.stringify(value);

const F = 900100;
export const FIELD = { city: F, notes: F + 1, price: F + 2, color: F + 3, tags: F + 4, day: F + 5, mail: F + 6, links: F + 7, story: F + 8, garden: F + 9, stars: F + 10, sql: F + 11, gone: F + 12, size: F + 13, photo: F + 14, logo: F + 15, pics: F + 16, papers: F + 17, song: F + 18, film: F + 19 };
const field = (id, type, label, alias, params = {}, core = {}, more = {}) => ({
  id, type_id: 900001, field_type: type, label, alias, published: 1, ordering: id - F, user_id: 0,
  params: json({ core: { show_intro: '1', show_full: '1', searchable: '1', required: '0', field_view_access: '1', field_submit_access: '1', field_edit_access: '1', ...core }, params }), ...more,
});

// ---- The saved settings of forms: version 6 kept them in files
const CONFIGS = 'administrator/components/com_joomcck/version6';
const shown = (levels) => Object.fromEntries(Object.entries(levels).map(([name, level]) => [`form_show_${name}`, String(level)]));
const FORMS = {
  'default.home': {
    tmpl_params: { form_grouping_type: '1', tab_main: 'Your home', tab_main_descr: '<p>Tell us <b>everything</b></p><script>alert(7)</script>', css: '', js: '' },
    tmpl_core: {
      form_heading: '1', form_heading_text: 'Offer a <i>home</i> &amp; more', form_public_alert: 'You are not registerd. You will not be able to edit your post later.', form_button_position: '1',
      ...shown({ ctime: 3, extime: 2, langs: 0, ftime: 3, user_id: 3, published: 3, featured: 0, access: 1, alias: 2, meta_descr: 1, meta_key: 0, meta_robots: 0, apply_button: 0, save_button: 1, savenew_button: 2, savecopy_button: 0, close_button: 1 }),
      form_label_title: 'Name of the home', form_label_category: 'Category', form_label_ctime: 'Start from', form_label_extime: 'Free until', form_label_save_button: 'Send it', form_label_savenew_button: 'Save &amp; New', form_label_close_button: 'Cancel',
    },
  },
  // "mine.5" has no settings of its own.
  mine: { tmpl_params: { form_grouping_type: '2', css: 'form { color: red }' }, tmpl_core: { form_heading: '0', form_button_position: '2', ...shown({ ctime: 987654, extime: 3, published: 3, savenew_button: 0, apply_button: 0, savecopy_button: 0 }) } },
};
// The look of comments and of one list. "my_own.456" shows no numbers of comments.
const LOOKS = {
  'comments_default.7': { tmpl_params: {}, tmpl_core: { comments_sort: 'ctime DESC', comments_nested: '3', comments_pagination: '15', comemnts_limit_box: '0', comments_author_avatar: '0', comments_title_lbl: 'What <i>others</i> &amp; I say', comments_editor: 'none', textarea_height: '200' } },
  'list_my_own.456': { tmpl_params: {}, tmpl_core: { item_comments_num: '0' } },
};
const SETTINGS = Object.fromEntries([...Object.entries(FORMS).map(([name, settings]) => [`form_${name}`, settings]), ...Object.entries(LOOKS)]);
export const forms6 = {
  write(site) {
    const folder = `${folderOf(site)}/${CONFIGS}`;
    forms6.remove(site);
    if (existsSync(folder)) throw new Error(`${folder} is not from this test`);
    mkdirSync(`${folder}/configs`, { recursive: true });
    for (const [name, settings] of Object.entries(SETTINGS)) writeFileSync(`${folder}/configs/default_${name}.json`, json(settings));
  },
  /** Only the files of this test, and the folders when nothing else is in them. */
  remove(site) {
    for (const name of Object.keys(SETTINGS)) rmSync(`${folderOf(site)}/${CONFIGS}/configs/default_${name}.json`, { force: true });
    for (const folder of [`${CONFIGS}/configs`, CONFIGS].map((path) => `${folderOf(site)}/${path}`)) if (existsSync(folder) && readdirSync(folder).length === 0) rmdirSync(folder);
  },
};

const category = (id, title, lft, more = {}, params = {}) => ({
  id, title, alias: title.toLowerCase().replace(/\W+/g, '-'), lft, rgt: lft + 1, level: 1, parent_id: 1, section_id: 900001, published: 1, access: 1, language: '*', description: '', image: '',
  created_time: '2019-01-02 03:04:05', metadata: '{"author":"","robots":""}', ...more,
  params: json({ submission: '1', access_level: '0', orderby: '', records_mode: '', featured_first: '', posttype: [''], tmpl_list: [''], tmpl_category: '', ...params }),
});

const type = (id, name, submission = {}, properties = {}, limit = {}, comments = {}) => ({
  id, name, published: 1, params: json({
    submission: { submission: '2', can_edit: '-1', access: '1', autopublish: '0', edit_autopublish: '1', ...submission },
    properties: { item_can_moderate: '3', item_edit: '1', item_delete: '0', ...properties },
    category_limit: limit, comments,
  }),
});

const section = (id, name, alias, general, more = {}, settings = {}, events = {}) => ({ id, name, title: name, alias, description: '', published: 1, access: 1, params: json({ general: { status: '1', ...general }, more: settings, events }), ...more });
// "Old Homes" has words of its own, one code that is gone and one text of a language file. In "Old Trips" nobody could follow a record.
const EVENTS = {
  homes: {
    subscribe_section: '2', subscribe_category: '2', subscribe_record: '2', subscribe_user: '2', user_manage: '1',
    event: {
      record_new: { notif: '3', msg_pers: '<b>[USER]</b> offers [RECORD] in [900100] {now} [CAT]' }, record_edited: { notif: '0', msg_pers: 'EVENT_RECORD_EDITED_PERS' },
      comment_reply: { notif: '2', msg_pers: 'EVENT_COMMENT_REPLY_PERS' }, comment_rated: { notif: '2', msg_pers: 'MY_OWN_TEXT' },
    },
  },
  shop: { subscribe_section: '2', subscribe_category: '0', subscribe_record: '3', subscribe_user: '0', user_manage: '0' },
  trips: { subscribe_section: '2', subscribe_category: '0', subscribe_record: '0', subscribe_user: '0', user_manage: '1' },
};

/** The number a comment answers is 1 when it answers nothing: version 6 had one tree for all of them. */
const comment = (number, recordId, text, more = {}) => ({
  id: 900000 + number, record_id: recordId, comment: text, user_id: 0, name: 'A guest', email: '', ip: '10.0.0.9', ctime: '2021-02-03 04:05:06', published: 1, access: 1, langs: 'en-GB', parent_id: 1, private: 0, rate: 0, rate_num: 0, attachment: '',
  section_id: 900001, type_id: 900001, ...more,
});
const COMMENTS = {
  comments: 'core', comments_approve: '0', comments_approve_public: '1', comments_access_post: '2', comments_access_access: '3', comments_access_view: '1', comments_access_moderate: '6', comments_lang_mode: '0', comments_approve_author: '1', comments_author_block: '1',
  comments_comment_author_edit: '1', comments_comment_author_delete: '0', comments_private: '2', comments_hide_access: '987654', comments_hide_access_author: '1', comments_rate_rate: '2', comments_rate_view: '1', comments_rate_delete: '5', comments_rss: '1',
  comment_attach: '2', comments_attachment_hit: '0', comments_attachment_size: '1', comments_allowed_formats: 'pdf, zip, php, tar', comments_attachment_max: '3145728', comments_max_count: '4',
};

const record = (id, title, fields, more = {}) => ({
  id, title, alias: title.toLowerCase().replace(/\W+/g, '-'), section_id: 900001, type_id: 900001, user_id: 0, published: 1, access: 1, langs: '*', hidden: 0, archive: 0,
  ctime: '2020-05-06 07:08:09', mtime: '2021-05-06 07:08:09', extime: null, version: 3, hits: 41, featured: 0, meta_descr: 'About it',
  fields: typeof fields === 'string' ? fields : json(fields), ...more,
});

// ---- Uploads: where version 6 put them, and their rows
const UPLOADS = 'media/com_joomcck/uploads';
const PLACES = { 1: 'gallery/2021-05/1_beach.png', 2: 'gallery/2021-05/2_lost.png', 3: 'docs/2021-05/3_plan.pdf', 4: 'audio/2021-05/4_song.mp3', 5: 'video/2021-05/5_own.mp4', 6: 'image/2021-05/6_house.jpg', 7: 'gallery/2021-05/7_orphan.png', 8: 'gallery/2021-05/8_deleted.png', 9: 'docs/../../../../configuration.php', 10: 'gallery/2021-05/10_moving.gif', 12: 'comment/2021-05/12_note.pdf', 13: 'comment/2021-05/13_lost.pdf' };
const BYTES = { 1: png(900, 600), 3: pdf('Plan of the house'), 4: sound('Rain', 'The Band'), 5: film(), 6: photo(false), 7: png(20, 20), 8: png(30, 30), 10: animation(), 12: pdf('A note') };
/** A picture that is in no table: only the record knows its path. */
export const LOOSE = `${UPLOADS}/image/2021-05/11_loose.png`;

export const uploads6 = {
  id: (number) => 900000 + number,
  bytes: BYTES,
  /** Did anything change in what version 6 has? */
  same: (site) => Object.entries(BYTES).every(([number, bytes]) => readFileSync(`${folderOf(site)}/${UPLOADS}/${PLACES[number]}`).equals(bytes)),
  write(site) {
    // A run that was stopped leaves its own files. Anything else is not from this test.
    const folder = `${folderOf(site)}/${UPLOADS}`;
    const mine = [...Object.values(PLACES), LOOSE].map((path) => basename(path));
    const other = existsSync(folder) ? readdirSync(folder, { recursive: true, withFileTypes: true }).filter((entry) => entry.isFile() && !mine.includes(entry.name)) : [];
    if (other.length) throw new Error(`${folder} has files that are not from this test: ${other[0].name}`);
    for (const [path, bytes] of [...Object.entries(BYTES).map(([number, body]) => [`${UPLOADS}/${PLACES[number]}`, body]), [LOOSE, png(200, 100)]]) {
      const file = `${folderOf(site)}/${path}`;
      mkdirSync(dirname(file), { recursive: true });
      writeFileSync(file, bytes);
    }
  },
  remove: (site) => rmSync(`${folderOf(site)}/${UPLOADS}`, { recursive: true, force: true }),
};

const file = (number, fieldId, realname, more = {}) => {
  const place = PLACES[number];
  return { id: 900000 + number, filename: place.split('/').pop(), realname, ctime: '2021-05-06 07:08:09', saved: 1, section_id: 900001, record_id: 900001, type_id: 900001, field_id: fieldId, ext: place.split('.').pop(), hits: 7, size: 5,
    fullpath: fieldId === FIELD.photo ? `${UPLOADS}/${place}` : place.replace(/^[a-z]+\//, ''), ...more };
};
/** What version 6 stored in the record about an upload. */
const stored = (number, realname, more = {}) => ({ id: String(900000 + number), filename: PLACES[number].split('/').pop(), realname, ext: 'x', size: '5', title: '', description: '', ...more });

// The type and the App that came later have lower numbers: on a test site those behind the first ones are taken by now.
/** @param owner The id of the user "author2" @param many How many more records there are */
/** @param lost A number version 6 has a vote for, but no record any more */
/** @param people The ids of "member1", "german1" and "author1" */
export function version6(owner, many = 450, lost = 900999, people = { member: 0, german: 0, author: 0 }) {
  const f = FIELD;
  const good = {
    [f.city]: 'Fès & Rabat', [f.notes]: 'First line\nA <strong>bold</strong> <script>alert(1)</script> word', [f.price]: '1250,50', [f.color]: 'Red^#f00', [f.tags]: ['A|B', 'typed in'],
    [f.day]: ['2024-02-29'], [f.mail]: 'owner@example.com', [f.links]: [{ url: 'example.com/a', label: 'My "site"' }, { url: 'https://example.org', label: '' }],
    [f.story]: '<p onclick="x()">Long <em>story</em></p><hr id="system-readmore" /><script>alert(2)</script>', [f.garden]: -1, [f.stars]: { rating: '4 of 5' }, [f.sql]: ['7'], [f.size]: 'Big',
    [f.photo]: { image: `${UPLOADS}//${PLACES[6]}`, realname: 'My house.jpg', filename: '6_house.jpg', image_title: 'The &quot;house&quot;' }, [f.logo]: { image: 'images/joomla_black.png' },
    [f.pics]: [stored(1, 'beach.png', { title: 'Sea &amp; sand', description: 'In <b>May</b>' }), stored(2, 'lost.png'), stored(1, 'beach.png'), stored(10, 'moving.gif')],
    [f.papers]: [stored(3, 'The plan')], [f.song]: [stored(4, 'song.mp3')], [f.film]: { link: ['https://youtu.be/dQw4w9WgXcQ'], embed: [], files: [stored(5, 'own.mp4')] },
  };

  return readFileSync(new URL('../fixtures/version6.sql', import.meta.url), 'utf8') + [
    insert('sections', [
      section(900001, 'Old Homes', 'old-homes', { type: ['900001'], orderby: 'r.ctime ASC', tmpl_list: ['blog.123'], tmpl_list_default: 'blog', featured_first: '1', section_home_items: '2', records_mode: '1', filter_mode: '1', tmpl_category: 'default.9' }, { description: '<h2>Hello</h2><script>alert(3)</script>' }, { search_comments: '1' }, EVENTS.homes),
      section(900002, 'Old Shop', 'old-homes', { type: ['900001', '900002'], orderby: 'r.hits DESC', tmpl_list: ['my_own.456'], tmpl_list_default: 'my_own', status: '0', section_home_items: '0', tmpl_category: 'mine.5' }, {}, {}, EVENTS.shop),
      section(900003, 'Old Staff', 'old-staff', { type: ['899003'] }, { access: 987654 }),
      section(899004, 'Old Trips', 'old-trips', { type: ['899003', '900002'], lang_mode: '1', orderby: 'r.comments DESC' }, {}, {}, EVENTS.trips),
    ]),
    insert('types', [type(900001, 'Old Home', { public_alert: '1', public_edit: '0', allow_category: '2', first_category: '1', multi_category: '1', multi_max_num: '4' }, { tmpl_articleform: 'default.home', tmpl_comment: 'default.7', item_title: '1', item_title_unique: '1', item_title_limit: '40', item_can_view_tag: '1', item_can_add_tag: '3', item_can_attach_tag: '2', item_tags_max: '7', item_tag_relevance: '2', item_tag_num: '1', rate_access: '2', rate_access_author: '1', rate_mode: '2', rate_multirating: '1', rate_multirating_options: 'Price::star\nService\n' }, { category: ['900003'], allow: '0', category_limit_mode: '1', show_restricted: '1' }, COMMENTS), type(900002, 'Old Thing', { submission: '3' }, { item_can_moderate: '6', tmpl_articleform: 'mine.5', item_title: '0', item_title_unique: '1' }, {}, { comments: 'disqus' }),
      type(899003, 'Old Trip', { submission: '2', autopublish: '1' }, { item_title: '2', item_title_composite: 'From [899130]  by [899131] [899132][899130::0] [USER]', item_title_limit: '999' })]),
    insert('fields_group', [[1, 'Inside', 2, 'home--arrow.png', '<p>What is <i>in</i> it</p><script>alert(8)</script>'], [2, 'Contact', 1, 'mail-open.png', ''], [3, 'Empty', 3, '', ''], [4, 'Of a trip', 1, 'yin-yang.png', null, 899003]]
      .map(([id, title, ordering, icon, description, type_id = 900001]) => ({ id: 900000 + id, title, ordering, icon, description, type_id }))),
    insert('fields', [
      field(f.city, 'text', 'City', 'city', { maxlength: '5', sortable: '1', filter_enable: '1' }, { required: '1' }),
      field(f.notes, 'textarea', 'Notes', 'notes', { allow_html: '2', intro: '0' }),
      field(f.price, 'digits', 'Price', 'price', { decimals_num: '0', prepend: '<b>EUR</b> ', val_min: '', val_max: '' }, {}, { group_id: 900001 }),
      field(f.color, 'select', 'Color', 'color', { values: 'Red^#f00\nGreen^#0f0' }, {}, { group_id: 900004 }),
      field(f.tags, 'checkbox', 'Tags', 'tags', { values: 'A|B\nC' }),
      field(f.day, 'datetime', 'Day', 'day', { template_input: 'single.php' }),
      field(f.mail, 'email', 'Mail', 'mail', { view_mail: '2' }, {}, { group_id: 900002 }),
      field(f.links, 'url', 'Links', 'links', { limit: '1', label: '0' }, {}, { group_id: 900002 }),
      field(f.story, 'html', 'Story', 'title', {}),
      field(f.garden, 'boolean', 'Garden', 'garden', { true: 'Has one', false: 'Has none' }, {}, { group_id: 900001 }),
      field(f.stars, 'mystars', 'Stars', 'stars', { api_key: SECRET }),
      field(f.sql, 'select', 'From SQL', 'from_sql', { sql_source: '1', sql: `SELECT '${SECRET}'` }),
      field(f.gone, 'text', 'No level', 'no_level', {}, { field_view_access: '987654' }),
      field(f.size, 'text', 'City', 'city', {}, { show_intro: '0' }, { published: 0 }),
      field(f.photo, 'image', 'Photo', 'photo', { select_type: '2', allow_caption: '1' }),
      field(f.logo, 'image', 'Logo', 'logo', { select_type: '1' }),
      field(f.pics, 'gallery', 'Pics', 'pics', { max_count: '1', allow_edit_title: '1', allow_add_descr: '1', allow_download: '1', file_formats: 'png,gif,jpg', max_size: '2' }),
      field(f.papers, 'uploads', 'Papers', 'papers', { subfolder: 'docs', allow_download: '1', file_formats: 'pdf,zip' }),
      field(f.song, 'audio', 'Song', 'song', { allow_download: '1' }),
      field(f.film, 'video', 'Film', 'film', { allow_download: '1' }),
      field(899130, 'text', 'Town', 'town', {}, {}, { type_id: 899003, ordering: 1 }),
      field(899131, 'select', 'By', 'by', { values: 'Train\nBoat' }, {}, { type_id: 899003, ordering: 2, group_id: 900004 }),
      field(899132, 'gallery', 'Seen', 'seen', {}, {}, { type_id: 899003, ordering: 3 }),
    ]),
    insert('record', [
      record(900001, 'Good home', good, { user_id: owner, featured: 1, votes: 2, votes_result: 75, multirating: '{"0":{"sum":90,"num":2},"1":{"sum":60,"num":1}}', tags: '{"900002":"Sea & sand","900001":"Old House","900003":"old HOUSE","900005":"x","999999":"Gone"}' }),
      record(900002, 'Archived home', { [f.city]: 'X' }, { archive: 1, tags: '{"900003":"old HOUSE"}' }),
      record(900003, 'Hidden home', { [f.city]: 'X' }, { hidden: 1, user_id: owner }),
      record(900004, 'Future home', { [f.city]: 'X' }, { ctime: '2099-01-01 00:00:00' }),
      record(900005, 'Expired home', { [f.city]: 'X' }, { extime: '2021-01-01 00:00:00' }),
      record(900006, '', { [f.city]: 'X' }, { ctime: '0000-00-00 00:00:00', mtime: null, extime: '0000-00-00 00:00:00', langs: '', version: 0 }),
      record(900007, 'Broken home', '{"900100":"cut o', { tags: '{"900001' }),
      record(900008, 'Wrong values', { [f.price]: 'a lot', [f.day]: ['31.12.2020'], [f.links]: [{ url: 'javascript:alert(4)', label: 'x' }], [f.city]: 'Long city name', [f.papers]: [stored(9, 'configuration.pdf')], [f.photo]: 'configuration.php' }),
      record(900009, 'Secret home', { [f.city]: 'X' }, { access: 6 }),
      record(900010, 'Other type', { [f.city]: 'X' }, { type_id: 900002 }),
      record(900011, 'No section', { [f.city]: 'X' }, { section_id: 999999 }),
      record(900012, 'Waiting home', { [f.city]: 'X', [f.pics]: [stored(1, 'beach.png')], [f.photo]: { image: LOOSE, realname: 'loose.png' } }, { published: 0, user_id: owner }),
      record(900013, 'Shut home', { [f.city]: 'X' }, { categories: '{"900003":"Shut"}' }),
      record(900014, 'Buried home', { [f.city]: 'X' }, { categories: '{"900007":"Lost"}' }),
      record(900015, 'Rescued home', { [f.city]: 'X' }, { categories: '{"900007":"Lost"}', params: '{"comments":{"comments_access_post":0}}' }),
      ...Array.from({ length: many }, (_, i) => record(900100 + i, `Number ${i}`, { [f.city]: `Town ${i}`, [f.price]: String(i) }, { ctime: '2022-01-01 00:00:00' })),
    ]),
    // Version 6 had one tree for the whole site, below a root of its own.
    insert('categories', [
      { ...category(1, 'ROOT', 0), section_id: 0, parent_id: 0, published: 0, access: 0 },
      category(900001, 'Flats', 1, { description: '<p>All <b>flats</b></p><script>alert(5)</script>', image: 'images/joomla_black.png', metadesc: 'Flats here', metakey: 'flat, rent', metadata: '{"author":"Ada","robots":"noindex, follow"}' }, { orderby: 'r.title ASC', records_mode: '0', posttype: ['900001'], tmpl_list: ['simple_list.1'], tmpl_category: '0', access_level: '1' }),
      category(900002, 'Attics', 2, { parent_id: 900001, published: 1 }, { records_mode: '1', orderby: 'RAND() ' }),
      category(900003, 'Shut', 4, { published: 0 }),
      category(900004, 'Staff', 6, { access: 99, language: 'en-GB' }),
      category(900005, 'Flats', 8, { image: 'javascript:alert(6)' }),
      category(900006, 'Shop shelf', 10, { section_id: 900002, parent_id: 900001 }),
      category(900007, 'Lost', 12, { section_id: 999999 }),
    ]),
    insert('record_category', [[900001, 900002, 1], [900001, 900001, 1], [900001, 900007, 1], [900013, 900003, 0], [900014, 900007, 0], [900015, 900007, 1]].map(([record_id, catid, published]) => ({ record_id, catid, published, section_id: 900001, access: 1 }))),
    insert('files', [
      file(1, f.pics, 'beach.png', { user_id: owner }), file(2, f.pics, 'lost.png'), file(3, f.papers, 'The plan'), file(4, f.song, 'song.mp3'), file(5, f.film, 'own.mp4'), file(6, f.photo, 'My house.jpg'),
      file(7, f.pics, 'orphan.png', { saved: 0, record_id: 0 }), file(8, f.pics, 'deleted.png', { saved: 2 }), file(9, f.papers, 'configuration.pdf', { record_id: 900008, ext: 'pdf' }), file(10, f.pics, 'moving.gif'),
      // Those of comments had no field, or the number of the record in its place.
      file(12, 0, 'A note.pdf', { hits: 3 }), file(13, 900001, 'lost.pdf'),
    ]),
    insert('tags', [[1, 'Old House'], [2, '<b>Sea & sand</b>'], [3, ' old  HOUSE'], [4, 'Unused'], [5, '<>'], [6, 'Taken off']].map(([id, tag]) => ({ id: 900000 + id, tag, ctime: '2020-02-03 04:05:06' }))),
    // Its history keeps rows of tags that were taken off, some twice. What the record itself holds counts.
    insert('tags_history', [[1, 1, owner, 3], [1, 1, 0, 2], [1, 2, 0, 1], [1, 6, 0, 4], [2, 3, 0, 10]].map(([record_id, tag_id, user_id, hits]) => ({ record_id: 900000 + record_id, tag_id: 900000 + tag_id, user_id, hits, ctime: '2020-06-07 08:09:10', section_id: 900001 }))),
    // Two lines, a vote twice, one for a line that is gone, two for a record that is gone, and one for a comment.
    insert('vote', [[1, 0, 100, owner, ''], [1, 1, 60, owner, ''], [1, 0, 80, 0, '127.0.0.1'], [1, 0, 80, 0, '127.0.0.1'], [1, 7, 20, 0, '10.0.0.2'], [lost - 900000, 0, 20, owner, ''], [lost - 900000, 500, 20, owner, ''], [10, 500, 28, 0, '10.0.0.3']]
      .map(([id, idx, vote, user_id, ip], i) => ({ id: 900001 + i, ref_id: 900000 + id, idx, vote, user_id, ip, ref_type: 'record', ctime: '2020-07-08 09:10:11', section_id: 900001 }))
      // Good is 1 and bad is 0. The last one is for a comment that is gone.
      .concat([[1, 1, owner, ''], [1, 0, 0, '10.0.0.4'], [1, 1, 0, '10.0.0.5'], [777, 1, owner, '']].map(([id, vote, user_id, ip], i) => ({ id: 900020 + i, ref_id: 900000 + id, idx: 0, vote, user_id, ip, ref_type: 'comment', ctime: '2020-07-08 09:10:11', section_id: 900001 })))),
    insert('comments', [
      { ...comment(1, 0, ' ', { ip: ' ', name: '', parent_id: 0 }), id: 1 },
      comment(1, 900001, '<h3>Nice</h3><div>A <strong onclick="x()">big</strong> house</div><script>alert(9)</script>', { user_id: owner, name: 'Somebody', rate: 1, rate_num: 3 }),
      // Its tree said nothing in old versions: the number of the comment it answers is what counts.
      comment(2, 900001, 'First line\nTom &amp; Ann, see https://example.com/rooms', { name: 'Ann <b>Guest</b>', email: 'ann@example.com', parent_id: 900001, root_id: 0 }),
      comment(3, 900001, '<p>Deep down</p>', { parent_id: 900002, langs: '' }),
      comment(4, 900001, '<p>For your eyes only</p>', { private: 1 }),
      comment(5, 900001, '<p>Waits for approval</p>', { published: 0 }),
      comment(6, 900001, '<p>Look <img src="images/x/house.jpg?a=1" alt=""> and <a href="javascript:alert(10)">here</a></p>', { parent_id: 900999 }),
      comment(7, lost, '<p>Of a record that is gone</p>'),
      comment(8, 900008, '<p>Answers another record</p>', { parent_id: 900001 }),
      comment(9, 900001, '<p>Staff only</p>', { access: 6 }),
      // One file is missing, and one is a picture of the record.
      comment(10, 900001, '<p>With a note</p>', { attachment: json([12, 13, 6].map((number) => ({ id: String(900000 + number), filename: basename(PLACES[number]), realname: 'x' }))) }),
      comment(11, 900015, '<p>Before it was closed</p>'),
      ...Array.from({ length: 230 }, (_, i) => comment(100 + i, 900102, `<p>Talk ${i}</p>`, { parent_id: i ? 900100 : 1 })),
    ]),
    insert('moderators', [{ user_id: owner, section_id: 900001 }]),
    // Twice the same, one's own record, somebody who is gone, and a record that is gone.
    insert('subscribe', [[people.member, 900001, 'section'], [people.member, 900001, 'record', null], [people.member, 900001, 'section'], [owner, 900001, 'record'], [999999, 900001, 'section'], [people.member, lost, 'record'], [people.author, 900002, 'section']]
      .map(([user_id, ref_id, type, ctime = '2020-08-09 10:11:12'], i) => ({ id: i + 1, user_id, ref_id, type, ctime, section_id: 900001 }))),
    // The last one says it is of a section it is not in.
    insert('subscribe_cat', [[people.member, 900001, 1], [people.german, 900002, 0], [people.german, 900006, 0]].map(([user_id, cat_id, exclude]) => ({ user_id, cat_id, exclude, section_id: 900001, ctime: '2020-08-09 10:11:12' }))),
    insert('subscribe_user', [[people.german, owner, 0], [people.member, people.author, 1], [owner, owner, 0]].map(([user_id, u_id, exclude]) => ({ user_id, u_id, exclude, section_id: 900001, ctime: '2020-08-09 10:11:12' }))),
    insert('user_options', [
      { user_id: people.member, schedule: 2, lastsend: null, params: json({ schedule: '2', language: 'en-GB', notification: { 900001: { record_new: '0', comment_edited: '0', comment_new: '1', record_rated: '0' }, 900002: { record_new: '1' } } }) },
      { user_id: people.member, schedule: 0, lastsend: null, params: null },
      { user_id: people.german, schedule: 3, lastsend: '2021-02-03 04:05:06', params: json({ language: 'de-DE' }) },
      { user_id: people.author, schedule: 0, lastsend: null, params: '{"cut o' },
      { user_id: 999999, schedule: 1, lastsend: null, params: '{}' },
    ]),
    insert('user_options_autofollow', [people.member, people.german, 999999].map((user_id) => ({ user_id, section_id: 900001 }))),
    insert('notifications', [{ user_id: people.member, type: 'record_new', ref_1: 900001, ref_2: 900001 }]),
  ].join('\n');
}

/** Takes the tables of version 6 away again: all that the file with the test data makes. */
export function dropVersion6(site) {
  const made = readFileSync(new URL('../fixtures/version6.sql', import.meta.url), 'utf8').matchAll(/CREATE TABLE `#__(js_res_\w+)/g);
  return sql(site, `DROP TABLE IF EXISTS ${[...new Set([...made].map(([, name]) => `jc7_${name}`))].join(', ')}`);
}

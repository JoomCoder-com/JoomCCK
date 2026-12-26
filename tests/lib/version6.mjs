// A small site of JoomCCK 6 with the odd things that real sites have. The numbers are high, so the Apps that
// the other parts of the test made on the same site stay out of the way.
import { readFileSync } from 'node:fs';

export const SECRET = 'sk-old-secret-key';
const quote = (value) => value === null ? 'NULL' : typeof value === 'number' ? String(value) : `'${String(value).replace(/\\/g, '\\\\').replace(/'/g, "\\'").replace(/\n/g, '\\n')}'`;
const insert = (table, rows) => rows.map((row) => `INSERT INTO \`#__js_res_${table}\` (${Object.keys(row).map((name) => `\`${name}\``).join(',')}) VALUES (${Object.values(row).map(quote).join(',')});`).join('\n');
const json = (value) => JSON.stringify(value);

const F = 900100;
export const FIELD = { city: F, notes: F + 1, price: F + 2, color: F + 3, tags: F + 4, day: F + 5, mail: F + 6, links: F + 7, story: F + 8, garden: F + 9, stars: F + 10, sql: F + 11, gone: F + 12, size: F + 13 };
const field = (id, type, label, alias, params = {}, core = {}, more = {}) => ({
  id, type_id: 900001, field_type: type, label, alias, published: 1, ordering: id - F, user_id: 0,
  params: json({ core: { show_intro: '1', show_full: '1', searchable: '1', required: '0', field_view_access: '1', field_submit_access: '1', field_edit_access: '1', ...core }, params }), ...more,
});

const category = (id, title, lft, more = {}, params = {}) => ({
  id, title, alias: title.toLowerCase().replace(/\W+/g, '-'), lft, rgt: lft + 1, level: 1, parent_id: 1, section_id: 900001, published: 1, access: 1, language: '*', description: '', image: '',
  created_time: '2019-01-02 03:04:05', metadata: '{"author":"","robots":""}', ...more,
  params: json({ submission: '1', access_level: '0', orderby: '', records_mode: '', featured_first: '', posttype: [''], tmpl_list: [''], tmpl_category: '', ...params }),
});

const type = (id, name, submission = {}, properties = {}, limit = {}) => ({
  id, name, published: 1, params: json({
    submission: { submission: '2', can_edit: '-1', access: '1', autopublish: '0', edit_autopublish: '1', ...submission },
    properties: { item_can_moderate: '3', item_edit: '1', item_delete: '0', ...properties },
    category_limit: limit,
  }),
});

const section = (id, name, alias, general, more = {}) => ({ id, name, title: name, alias, description: '', published: 1, access: 1, params: json({ general: { status: '1', ...general } }), ...more });

const record = (id, title, fields, more = {}) => ({
  id, title, alias: title.toLowerCase().replace(/\W+/g, '-'), section_id: 900001, type_id: 900001, user_id: 0, published: 1, access: 1, langs: '*', hidden: 0, archive: 0,
  ctime: '2020-05-06 07:08:09', mtime: '2021-05-06 07:08:09', extime: null, version: 3, hits: 41, featured: 0, meta_descr: 'About it',
  fields: typeof fields === 'string' ? fields : json(fields), ...more,
});

/** @param owner The id of the user "author2" @param many How many more records there are */
export function version6(owner, many = 450) {
  const f = FIELD;
  const good = {
    [f.city]: 'Fès & Rabat', [f.notes]: 'First line\nA <strong>bold</strong> <script>alert(1)</script> word', [f.price]: '1250,50', [f.color]: 'Red^#f00', [f.tags]: ['A|B', 'typed in'],
    [f.day]: ['2024-02-29'], [f.mail]: 'owner@example.com', [f.links]: [{ url: 'example.com/a', label: 'My "site"' }, { url: 'https://example.org', label: '' }],
    [f.story]: '<p onclick="x()">Long <em>story</em></p><hr id="system-readmore" /><script>alert(2)</script>', [f.garden]: -1, [f.stars]: { rating: '4 of 5' }, [f.sql]: ['7'], [f.size]: 'Big',
  };

  return readFileSync(new URL('../fixtures/version6.sql', import.meta.url), 'utf8') + [
    insert('sections', [
      section(900001, 'Old Homes', 'old-homes', { type: ['900001'], orderby: 'r.ctime ASC', tmpl_list: ['blog.123'], tmpl_list_default: 'blog', featured_first: '1', section_home_items: '2', records_mode: '1', filter_mode: '1', tmpl_category: 'default.9' }, { description: '<h2>Hello</h2><script>alert(3)</script>' }),
      section(900002, 'Old Shop', 'old-homes', { type: ['900001', '900002'], orderby: 'r.hits DESC', tmpl_list: ['my_own.456'], tmpl_list_default: 'my_own', status: '0', section_home_items: '0', tmpl_category: 'mine.5' }),
      section(900003, 'Old Staff', 'old-staff', { type: ['900001'] }, { access: 987654 }),
    ]),
    insert('types', [type(900001, 'Old Home', { allow_category: '2', first_category: '1', multi_category: '1', multi_max_num: '4' }, {}, { category: ['900003'], allow: '0', category_limit_mode: '1', show_restricted: '1' }), type(900002, 'Old Thing', { submission: '3' }, { item_can_moderate: '6' })]),
    insert('fields', [
      field(f.city, 'text', 'City', 'city', { maxlength: '5', sortable: '1', filter_enable: '1' }, { required: '1' }),
      field(f.notes, 'textarea', 'Notes', 'notes', { allow_html: '2', intro: '0' }),
      field(f.price, 'digits', 'Price', 'price', { decimals_num: '0', prepend: '<b>EUR</b> ', val_min: '', val_max: '' }),
      field(f.color, 'select', 'Color', 'color', { values: 'Red^#f00\nGreen^#0f0' }),
      field(f.tags, 'checkbox', 'Tags', 'tags', { values: 'A|B\nC' }),
      field(f.day, 'datetime', 'Day', 'day', { template_input: 'single.php' }),
      field(f.mail, 'email', 'Mail', 'mail', { view_mail: '2' }),
      field(f.links, 'url', 'Links', 'links', { limit: '1', label: '0' }),
      field(f.story, 'html', 'Story', 'title', {}),
      field(f.garden, 'boolean', 'Garden', 'garden', { true: 'Has one', false: 'Has none' }),
      field(f.stars, 'mystars', 'Stars', 'stars', { api_key: SECRET }),
      field(f.sql, 'select', 'From SQL', 'from_sql', { sql_source: '1', sql: `SELECT '${SECRET}'` }),
      field(f.gone, 'text', 'No level', 'no_level', {}, { field_view_access: '987654' }),
      field(f.size, 'text', 'City', 'city', {}, { show_intro: '0' }, { published: 0 }),
    ]),
    insert('record', [
      record(900001, 'Good home', good, { user_id: owner, featured: 1 }),
      record(900002, 'Archived home', { [f.city]: 'X' }, { archive: 1 }),
      record(900003, 'Hidden home', { [f.city]: 'X' }, { hidden: 1, user_id: owner }),
      record(900004, 'Future home', { [f.city]: 'X' }, { ctime: '2099-01-01 00:00:00' }),
      record(900005, 'Expired home', { [f.city]: 'X' }, { extime: '2021-01-01 00:00:00' }),
      record(900006, '', { [f.city]: 'X' }, { ctime: '0000-00-00 00:00:00', mtime: null, extime: '0000-00-00 00:00:00', langs: '', version: 0 }),
      record(900007, 'Broken home', '{"900100":"cut o'),
      record(900008, 'Wrong values', { [f.price]: 'a lot', [f.day]: ['31.12.2020'], [f.links]: [{ url: 'javascript:alert(4)', label: 'x' }], [f.city]: 'Long city name' }),
      record(900009, 'Secret home', { [f.city]: 'X' }, { access: 6 }),
      record(900010, 'Other type', { [f.city]: 'X' }, { type_id: 900002 }),
      record(900011, 'No section', { [f.city]: 'X' }, { section_id: 999999 }),
      record(900012, 'Waiting home', { [f.city]: 'X' }, { published: 0, user_id: owner }),
      record(900013, 'Shut home', { [f.city]: 'X' }, { categories: '{"900003":"Shut"}' }),
      record(900014, 'Buried home', { [f.city]: 'X' }, { categories: '{"900007":"Lost"}' }),
      record(900015, 'Rescued home', { [f.city]: 'X' }, { categories: '{"900007":"Lost"}' }),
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
    insert('moderators', [{ user_id: owner, section_id: 900001 }]),
  ].join('\n');
}

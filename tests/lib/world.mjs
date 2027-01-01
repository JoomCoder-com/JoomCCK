// What every part of the end-to-end test starts with: people, and an App with nine fields.
import { Browser } from './browser.mjs';

export const NOTICE = /(<b>(Warning|Notice|Deprecated|Fatal error)<\/b>|(Warning|Notice|Deprecated|Fatal error): )[^<]{0,200}(<b>[^<]*<\/b>)?/;

const FIELDS = [
    ['text', 'City', { required: '1' }, { maxlength: '40' }],
    ['textarea', 'About'],
    ['number', 'Price', {}, { min: '0', max: '1000000', decimals: '2', prefix: '€ ' }],
    ['boolean', 'Garden'],
    ['date', 'Free from'],
    ['select', 'Kind', {}, { options: 'flat | Flat\nhouse | House & garden\nroom', multiple: '1' }],
    ['email', 'Contact'],
    ['url', 'Website'],
    // Level 6 is Super Users. Authors are in 3 (Special) on a default Joomla.
    ['text', 'Secret', { access_view: '6', access_edit: '6' }],
];

export async function world(site, results, part) {
  const base = `http://localhost/${site}`;
  const check = (name, ok, detail = '') => results.push({ name, ok: Boolean(ok), detail: String(detail).replace(/\s+/g, ' ').slice(0, Number(process.env.JCCK_DETAIL ?? 260)) });
  const clean = (name, page) => check(`${name}: no PHP errors`, !NOTICE.test(page.text), page.text.match(NOTICE)?.[0]);
  const stamp = part + Date.now().toString(36);
  const guest = new Browser(base);
  const has = (html, title) => html.includes(`${title} ${stamp}`);

  // One admin session for the backend, and one for the website.
  const people = {};
  const person = (name) => people[name] ??= new Browser(base).login(name);
  const boss = await new Browser(base).loginAdmin('admin');
  const call = (action, data) => boss.api(action, data, { lane: 'administrator/' });
  const makeApp = (title, params = {}, extra = {}) => call('apps.save', { id: 0, values: { title, description: 'Demo', access: '1', state: '1', params: { list_layout: 'cards', limit: '12', sort: 'newest', featured_first: '1', ...params }, ...extra } });
  const field = (typeId, type, label, extra = {}, params = {}) => call('fields.save', { id: 0, type, typeId, values: { label, state: '1', required: '0', show_list: '1', show_record: '1', searchable: '1', filterable: '1', sortable: '1', access_view: '1', access_edit: '1', ...extra, params } });

  /** An App in which registered people with the Create permission add records that are published at once. */
  async function homes(title = 'Homes') {
    const app = await makeApp(`${title} ${stamp}`);
    if (!app.data) throw new Error(`No App: ${app.raw}`);
    const [typeId] = app.data.types;
    const made = [];
    for (const args of FIELDS) made.push(await field(typeId, ...args));
    const bad = made.find((answer) => answer.status !== 200);
    if (bad) throw new Error(`No field: ${bad.raw}`);
    await call('types.save', { id: typeId, values: { title: `Home ${stamp}`, state: '1', params: { submit_access: '2', autopublish: '1', review_edits: '0', default_access: '1' } } });
    const appId = app.data.id;

    return { appId, typeId, fieldIds: made.map((answer) => answer.data.id), formUrl: formOf(appId, typeId), listUrl: `index.php?option=com_joomcck&view=records&app_id=${appId}` };
  }

  const formOf = (appId, typeId) => `index.php?option=com_joomcck&view=form&app_id=${appId}&type_id=${typeId}`;

  /** What the page says about its form: { form: { inputs, values, blocks }, send, texts, ... }, or null without one. */
  const formIn = (page) => {
    const data = page.text.match(/<script type="application\/json" data-jcck-data>([\s\S]*?)<\/script>/);
    return data ? JSON.parse(data[1]) : null;
  };

  /**
   * Fills in the form of an App like a person: opens it, changes these answers, and sends all of them.
   * Returns the next page, or { status, errors, version, text } when the form is refused.
   *
   * @param {object} values By path: { title: 'One', 'fields.city': 'Rabat' }
   * @param {object} extra  Sent beside the answers, to try what the page does not offer
   */
  async function submit({ appId, typeId }, who, values, url = formOf(appId, typeId), extra = {}) {
    const page = await who.go(url);
    const known = formIn(page);
    const data = structuredClone(known?.form.values ?? {});
    for (const [path, value] of Object.entries(values)) {
      const [first, name] = path.split(/\.(.*)/s);
      if (name === undefined) data[first] = value;
      else data[first] = { ...data[first], [name]: value };
    }

    const token = known?.send.token ?? Browser.token(page.text) ?? '';
    const body = new URLSearchParams({ app_id: String(appId), type_id: String(typeId), ...known?.send.with, ...extra, data: JSON.stringify(data) });
    const sent = await who.go(known ? new URL(known.send.url, base).href : 'index.php?option=com_joomcck&task=record.save&format=json', { method: 'POST', headers: { 'X-CSRF-Token': token }, body });
    let answer = {};
    try { answer = JSON.parse(sent.text); } catch { /* an error page */ }

    if (answer.data) return who.go(new URL(answer.data.url, base).href);
    return { ...sent, ...answer, errors: answer.errors ?? { '': [sent.text] }, text: Object.values(answer.errors ?? {}).flat().join(' ') || sent.text };
  }

  /** Presses a button of a page, such as "Move to trash": opens the page and posts this task with its token. */
  async function press(who, url, task, fields) {
    const page = await who.go(url);
    const answer = await who.post('index.php?option=com_joomcck', { task, ...fields, [Browser.token(page.text)]: '1' });
    return { ...answer, offered: page.text.includes(task) };
  }

  const home = (title, more = {}) => ({
    title, 'fields.city': 'Rabat', 'fields.about': 'Line one\nLine two & 100% fair + more', 'fields.price': '1250.5', 'fields.garden': '1',
    'fields.free_from': '2027-02-28', 'fields.kind': ['flat', 'house'], 'fields.contact': 'owner@example.com', 'fields.website': 'https://www.example.com/', ...more,
  });

  /**
   * Sends a file like the upload script does, in parts. Returns the last answer of the server.
   *
   * @param {{ids: object, field: number, name: string, bytes: Buffer, part?: number, record?: number, more?: object, token?: string}} file
   */
  async function upload(who, { ids, field: fieldId, name, bytes, part = 1e6, record = 0, more = {}, token }) {
    token ??= who.tokens[''] ??= await who.readToken('');
    let [id, offset, answer] = [0, 0, {}];

    do {
      const body = new FormData();
      const fields = { app_id: ids.appId, type_id: ids.typeId, field_id: fieldId, id: record, file_id: id, name, size: bytes.length, offset, ...more };
      for (const [key, value] of Object.entries(fields)) body.append(key, String(value));
      body.append('part', new Blob([bytes.subarray(offset, offset + part)]), 'part');
      const sent = await who.go('index.php?option=com_joomcck&task=file.upload&format=json', { method: 'POST', headers: { 'X-CSRF-Token': token }, body });
      try { answer = JSON.parse(sent.text); } catch { answer = {}; }
      answer = { status: sent.status, raw: sent.text, ...answer, id: answer.data?.id ?? 0 };
      if (answer.data) [id, offset] = [answer.data.id, answer.data.received];
    } while (answer.data && !answer.data.done);

    return answer;
  }

  /** What somebody builds, as its preview shows it: the management app seals the draft, and the website draws it. */
  async function draw(kind, data, who = { api: (action, sent) => call(action, sent) }) {
    const sealed = await who.api(`${kind}.draw`, data, { lane: 'administrator/' });
    if (!sealed.data) return sealed;
    const page = await guest.post(`index.php?option=com_joomcck&format=raw&task=preview.${kind === 'forms' ? 'form' : 'filters'}`, { draft: sealed.data.sealed });
    return { status: page.status, raw: page.text, text: page.text, sealed: sealed.data.sealed, data: kind === 'forms' && page.status === 200 ? JSON.parse(page.text) : null };
  }

  /** The answer of a file field: { file: 12, title: '...' } or { url: '...' } for each row. */
  const rows = (name, items) => ({ [`fields.${name}`]: items });

  return { upload, draw, rows, formIn, press, site, base, stamp, check, clean, guest, person, boss, call, makeApp, field, homes, submit, home, has, visitor: () => new Browser(base) };
}

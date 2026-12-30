// What both tests about changing one answer need.
import { decode } from './browser.mjs';
import { sql } from './cli.mjs';

export function changes(w, { appId, typeId }) {
  const { site, check } = w;

  /** The pencils of a page: what they say => where they ask. */
  const pencils = (page) => Object.fromEntries([...page.text.matchAll(/<a [^>]*data-jcck-change="([^"]*)"[^>]*>/g)].map(([tag, url]) => [decode(tag.match(/aria-label="([^"]*)"/)[1]), decode(url)]));
  const json = (page) => { try { return { ...page, ...JSON.parse(page.text) }; } catch { return page; } };
  const ask = async (who, id, path) => json(await who.go(`index.php?option=com_joomcck&task=record.question&format=json&id=${id}&path=${encodeURIComponent(path)}`));
  /** Answers one question like the dialog does: it asks for it first, and sends what comes with it. */
  async function change(who, id, path, value, { version, token, method = 'POST', extra = {}, with: more = {} } = {}) {
    const question = (await ask(who, id, path)).data;
    const [group, name] = path.split('.');
    const data = { version: version ?? question?.page.form.values.version ?? (await stateOf(id)).row.version, ...(name === undefined ? { [group]: value } : { [group]: { [name]: value } }), ...more };
    const body = new URLSearchParams({ app_id: appId, type_id: typeId, id, path, ...question?.page.send.with, ...extra, data: JSON.stringify(data) });
    const url = 'index.php?option=com_joomcck&task=record.change&format=json';
    return json(method === 'GET' ? await who.go(`${url}&${body}`) : await who.go(url, { method, headers: { 'X-CSRF-Token': token ?? question?.page.send.token ?? await who.readToken('') }, body }));
  }

  /** The record as it is stored, in one query: { row: { title, alias, ... }, answers: { city: 'Rabat', ... }, all: 'text to compare' }. */
  async function stateOf(id) {
    const parts = ['version', 'title', 'alias', 'state', 'access', 'featured', 'modified_by'];
    const text = await sql(site, `select concat('row.', x.name), case x.name ${parts.map((name) => `when '${name}' then r.${name}`).join(' ')} end from jc7_joomcck_records r join (${parts.map((name) => `select '${name}' name`).join(' union all ')}) x where r.id = ${id};
      select concat('answers.', f.name), group_concat(coalesce(v.value_text, v.value_string, v.value_number + 0e0, v.value_date, '') order by v.ordering separator '|') from jc7_joomcck_values v join jc7_joomcck_fields f on f.id = v.field_id where v.record_id = ${id} group by f.name order by f.name`);
    const state = { row: {}, answers: {}, all: text };
    for (const line of text.split(/\r?\n/).filter(Boolean)) {
      const [name, value] = line.split('\t');
      const [group, key] = name.split('.');
      state[group][key] = value;
    }
    return state;
  }

  /** Sends what has to be refused, a few at a time, and looks whether the record is still the same after all of them. */
  async function refused(id, tries) {
    const before = await stateOf(id);
    const answers = {};
    const waiting = Object.entries(tries);
    while (waiting.length) {
      await Promise.all(waiting.splice(0, 5).map(async ([name, [send, status, at]]) => {
        const sent = answers[name] = await send();
        check(`refused: ${name}`, [status].flat().includes(sent.status) && (at === undefined || at in (sent.errors ?? {})), `${sent.status} ${sent.text}`);
      }));
    }
    const after = await stateOf(id);
    check(`and the record is as it was: ${Object.keys(tries)[0]} ...`, after.all === before.all, `${before.all} => ${after.all}`);
    return answers;
  }

  const idOf = (page) => Number(page.url.match(/record\/(\d+)-/)?.[1] ?? 0);
  const recordUrl = (id) => `index.php?option=com_joomcck&view=record&id=${id}`;

  return { pencils, ask, change, stateOf, refused, idOf, recordUrl };
}

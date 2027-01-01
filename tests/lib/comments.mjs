// What people do with comments, for the tests: an App whose records have comments, writing like the script of the page, and reading what a page shows.
import { Browser } from './browser.mjs';
import { sql } from './cli.mjs';

const link = (query) => `index.php?option=com_joomcck&${query}`;
/** What the tests start from: settings that are not sent stay as they are. */
const DEFAULTS = {
  comments_by: 'comments', comments_access: '1', comments_write_access: '2', comments_approve: 'none', comments_edit_own: '1', comments_delete_own: '1', comments_author_moderates: '0',
  comments_author_closes: '1', comments_level_access: '0', comments_private_write_access: '0', comments_private_access: '0', comments_private_author: '1', comments_vote_access: '0',
  comments_votes_access: '1', comments_unpublish_at: '0', comments_show: ['title', 'name', 'date', 'avatar'], comments_sort: 'oldest', comments_limit: '20', comments_limit_choice: '0',
  comments_depth: '5', comments_fold: '0', comments_editor: '0',
  comments_files_access: '0', comments_files_formats: 'pdf, png, txt', comments_files_size: '0.02', comments_files_most: '2', comments_files_show: ['size', 'downloads'],
};
const SEND = 'index.php?option=com_joomcck&format=json&task=comment.';

/** @param name Of the App, different for every test */
export async function talk(w, name) {
  const { site, base, call, makeApp, submit, formIn } = w;
  const made = await makeApp(name);
  const ids = { appId: made.data.id, typeId: made.data.types[0] };
  const settings = (more = {}) => call('types.save', { id: ids.typeId, values: { title: name, state: '1', params: { submit_access: '1', autopublish: '1', review_edits: '0', default_access: '1', edit_own: '1', ...DEFAULTS, ...more } } });
  const idOf = (page) => Number(page.url.match(/record\/(\d+)|[?&]id=(\d+)/)?.slice(1).find(Boolean) ?? 0);
  const add = async (who, title, more = {}) => idOf(await submit(ids, who, { title, ...more }));
  const page = (who, id, query = '') => who.go(link(`view=record&id=${id}${query}`));
  const count = (id) => sql(site, `SELECT comments FROM jc7_joomcck_records WHERE id=${id}`);

  /** What a page shows of the comments: [{ id, name, text, depth, tools }] in the order of the page. */
  const read = ({ text: whole }) => {
    const text = whole.slice(whole.indexOf('data-jcck-part="list"'));
    const found = [];
    let depth = -1;
    for (const [piece, id] of text.matchAll(/<ol class="jcck-comment-list">|<\/ol>|<li class="jcck-comment[^"]*" id="comment-(\d+)">[\s\S]*?(?=<ol class="jcck-comment-list">|<\/ol>|<li class="jcck-comment)/g)) {
      if (piece.startsWith('<ol')) depth++;
      else if (piece === '</ol>') depth--;
      else found.push({
        id: Number(id), depth, piece,
        name: piece.match(/jcck-comment-name">([^<]*)/)?.[1] ?? '',
        text: piece.match(/<div class="jcck-comment-text">([\s\S]*?)<\/div>/)?.[1] ?? '-',
        tools: ['Answer', 'Edit', 'Unpublish', 'Publish', 'Delete'].filter((tool) => new RegExp(`>${tool}<`).test(piece)).join(),
      });
    }
    return found;
  };
  const texts = (at) => read(at).map(({ text }) => text.replace(/<[^>]*>/g, '')).join('|');

  /** Writes like the script of the page. "answer" and "edit" open the page with that form. */
  async function write(who, id, text, { answer = 0, edit = 0, more = {}, extra = {}, query = '' } = {}) {
    const open = await page(who, id, query + (answer ? `&answer=${answer}` : edit ? `&edit=${edit}` : ''));
    const form = formIn(open);
    const body = new URLSearchParams({ id: String(id), ...(answer ? { answer } : {}), ...(edit ? { edit } : {}), ...form?.send.with, ...extra, data: JSON.stringify({ ...form?.form.values, text, ...more }) });
    return send(who, 'save', body, form?.send.token ?? await tokenOf(who, open), form);
  }
  async function send(who, task, body, token, form = null) {
    // To where the form says, which also holds the language of the page.
    const sent = await who.go(form ? new URL(form.send.url, base).href : SEND + task, { method: 'POST', headers: { 'X-CSRF-Token': token ?? '' }, body: new URLSearchParams(body) });
    let answer = {};
    try { answer = JSON.parse(sent.text); } catch { /* an error page */ }
    const next = answer.data ? await who.go(new URL(answer.data.url, base).href) : null;
    return { status: sent.status, raw: sent.text, form, ...answer, wrong: Object.values(answer.errors ?? {}).flat().join(' '), id: Number(answer.data?.url.match(/comment=(\d+)/)?.[1] ?? 0), next };
  }
  const tokenOf = async (who, at) => Browser.token(at.text) ?? Browser.token((await who.go('index.php?option=com_users&view=login')).text);
  const act = async (who, id, task, fields) => send(who, task, { id, ...fields }, await tokenOf(who, await page(who, id)));
  /**
   * As if all comments were an hour older: nobody writes ten in ten minutes, except the people in a test. The two parts
   * about comments run at the same time with different people, so each of them leaves the comments of the other one alone.
   */
  const later = (title = "NOT LIKE 'Files %'") => sql(site, `UPDATE jc7_joomcck_comments c INNER JOIN jc7_joomcck_records r ON r.id=c.record_id SET c.created=c.created - INTERVAL 1 HOUR WHERE r.title ${title}`);

  return { ids, settings, add, page, count, read, texts, write, send, act, later, link };
}

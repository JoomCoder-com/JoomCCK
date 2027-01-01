// Comments without loading the page again: writing, answering, voting and so on. Without this script each of them loads a page.
import type { Running } from '../forms/run';
import { go, pageAt, say } from './page';

/** What the server says after something was done: where it can be seen, and a text for people. */
interface Done { url: string; text: string }

const COMMENTS = '[data-jcck-comments]';
const running = new Map<HTMLFormElement, Running>();
/** The link that opened a form, to go back to. */
const openers = new WeakMap<HTMLFormElement, HTMLElement>();

const partOf = (around: ParentNode, name: string): HTMLElement | null => around.querySelector(`[data-jcck-part="${name}"]`);
const placeOf = (around: ParentNode, at = ''): HTMLElement | null => around.querySelector(`[data-jcck-at="${CSS.escape(at)}"]`);
const atOf = (element: Element): string => element.closest<HTMLElement>('[data-jcck-at]')?.dataset.jcckAt ?? '0';
/** An editor or a check for spam: only a page that was loaded with them has their scripts. */
const needsJoomla = (element: Element | null): boolean => element?.querySelector('template[data-jcck-drawn]') != null;

async function begin(form: HTMLFormElement): Promise<Running | null> {
  const at = atOf(form);
  const { run } = await import('../forms/run');
  const found = 'jcckReady' in form.dataset ? null : run(form, { done: (saved) => renew(saved as Done, { sent: form }), prefix: at === '0' ? '' : `jcck-comment-${at}` });
  if (found) running.set(form, found);
  return found;
}

function end(form: HTMLFormElement): void {
  running.get(form)?.stop();
  running.delete(form);
  form.remove();
}

/** Moves a form with everything that is typed into it, and where people are in it. */
function move(form: HTMLFormElement, place: HTMLElement): void {
  const keeps = place as HTMLElement & { moveBefore?: (node: Node, before: Node | null) => void };
  if (keeps.moveBefore) keeps.moveBefore(form, null);
  else place.append(form);
}

/** Puts what changed in its place. Forms people are writing in stay, and so does what they opened. */
async function renew({ url, text }: Done, { sent, key = '' }: { sent?: HTMLFormElement; key?: string } = {}): Promise<void> {
  const old = document.querySelector<HTMLElement>(COMMENTS);
  const fresh = (await pageAt(url))?.querySelector<HTMLElement>(COMMENTS);
  const [form, nextForm] = [old && partOf(old, 'form'), fresh ? partOf(fresh, 'form') : null];
  const isOther = Boolean(sent && form?.contains(sent)) || Boolean(form?.querySelector('form')) !== Boolean(nextForm?.querySelector('form'));

  // A layout of somebody else may not say what its parts are.
  if (!old || !fresh || !partOf(old, 'list') || !partOf(fresh, 'list') || (isOther && needsJoomla(nextForm))) {
    go(url);
    return;
  }

  for (const name of ['head', 'list', 'note', ...(isOther ? ['form'] : [])]) {
    const [was, is] = [partOf(old, name), partOf(fresh, name)];
    if (!was || !is) continue;

    was.before(document.adoptNode(is));
    for (const fold of was.querySelectorAll('li[id] > details[open]')) is.querySelector(`#${CSS.escape(fold.parentElement!.id)} > details`)?.setAttribute('open', '');
    for (const one of was.querySelectorAll<HTMLFormElement>('form[data-jcck-comment]')) {
      const place = one === sent || !('jcckOpened' in one.dataset) ? null : placeOf(is, atOf(one));
      if (place) move(one, place);
      else end(one);
    }
    was.remove();
  }

  start();
  if (sent) history.replaceState(history.state, '', url);
  // The button that was pressed, or else what the address leads to.
  const button = key ? old.querySelector<HTMLElement>(`[data-jcck-key="${CSS.escape(key)}"]`) : null;
  const target = button ?? document.getElementById(new URL(url, location.href).hash.slice(1)) ?? old;
  if (!button) target.tabIndex = -1;
  target.focus({ preventScroll: !sent });
  if (text) say(text);
}

/** Opens the form to answer or change a comment where the comment is. */
async function open(link: HTMLAnchorElement, place: HTMLElement): Promise<void> {
  if (link.ariaBusy === 'true') return;
  link.ariaBusy = 'true';
  const page = await pageAt(link.href);
  link.ariaBusy = null;

  const form = page && placeOf(page, place.dataset.jcckAt)?.querySelector<HTMLFormElement>('form[data-jcck-comment]');
  if (!form || needsJoomla(form)) {
    location.assign(link.href);
    return;
  }

  const there = place.querySelector<HTMLFormElement>('form[data-jcck-comment]');
  // Pressed twice: what is typed already stays.
  if (there && 'jcckEdits' in there.dataset === 'jcckEdits' in form.dataset) {
    there.querySelector<HTMLElement>('textarea, input')?.focus();
    return;
  }

  if (there) end(there);
  place.append(document.adoptNode(form));
  form.dataset.jcckOpened = '';
  // The one below all comments has it too.
  form.removeAttribute('id');
  openers.set(form, link);
  const [found, { focusOn }] = await Promise.all([begin(form), import('../forms/send')]);
  if (found) await focusOn(found.form, 'text');
}

/** A button that does something at once. */
async function press(form: HTMLFormElement, button: HTMLElement | null): Promise<void> {
  if (form.ariaBusy === 'true') return;
  form.ariaBusy = 'true';
  const { post } = await import('../forms/send');
  const body = new URLSearchParams([...new FormData(form)].map(([name, value]) => [name, String(value)]));
  const url = form.dataset.jcckSend!;
  const answer = await post<Done>({ url, token: '', with: {} }, url, body);
  form.ariaBusy = null;

  if (answer.data) await renew(answer.data, { key: button?.dataset.jcckKey });
  else if (answer.errors) say(Object.values(answer.errors).flat().join(' '));
  // The browser says best why the website can't be reached.
  else form.submit();
}

function start(): void {
  for (const form of document.querySelectorAll<HTMLFormElement>('form[data-jcck-comment]:not([data-jcck-ready])')) void begin(form);
}

document.addEventListener('click', (event) => {
  const link = (event.target as Element).closest<HTMLAnchorElement>(`${COMMENTS} a[href]`);
  // A new tab stays a new tab.
  if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

  const form = link.closest<HTMLFormElement>('form[data-jcck-opened]');
  const place = 'jcckOpen' in link.dataset ? link.closest('.jcck-comment')?.querySelector<HTMLElement>(':scope > [data-jcck-at]') : null;

  if (place) {
    event.preventDefault();
    void open(link, place);
  } else if (form && link.closest('jcck-buttons')) {
    // Cancel: nothing was sent, so nothing is different.
    event.preventDefault();
    end(form);
    openers.get(form)?.focus();
  }
});

document.addEventListener('submit', (event) => {
  const form = (event.target as Element).closest<HTMLFormElement>(`${COMMENTS} form[data-jcck-send]`);
  if (!form || event.defaultPrevented) return;
  event.preventDefault();
  void press(form, event.submitter);
});

start();
document.addEventListener('joomla:updated', start);

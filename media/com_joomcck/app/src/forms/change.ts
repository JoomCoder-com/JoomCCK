// The pencils next to the answers of a record. Without this script they lead to the form.
import { createApp } from 'vue';
import ChangeDialog from './ChangeDialog.vue';
import type { Answer, Question, Saved } from './types';

/** The parts of a page that are made again after a change, the list first: records are inside it. */
const PLACES = ['[data-jcck-results]', '.jcck-record'];
/** Joomla's module shows the title of the record as well. */
const TRAIL = '.mod-breadcrumbs';

/** What happened, in words. Not inside the page of the record: that part is replaced after a change. */
const status = document.createElement('p');
status.className = 'jcck-changed';
status.setAttribute('role', 'status');
const place = document.createElement('div');
place.className = 'com-joomcck';
place.append(status);
document.body.append(place);
let timer = 0;

function say(text: string): void {
  status.textContent = text;
  window.clearTimeout(timer);
  timer = window.setTimeout(() => { status.textContent = ''; }, 6000);
}

/** Gets the page once more and puts the new part in its place, so people stay where they are. */
async function renew(link: HTMLAnchorElement): Promise<void> {
  const part = PLACES.find((selector) => link.closest(selector));
  const old = part && link.closest(part);
  const response = old ? await fetch(location.href, { cache: 'no-store' }).catch(() => null) : null;
  const page = response?.ok ? new DOMParser().parseFromString(await response.text(), 'text/html') : null;
  const fresh = part && page?.querySelector(part);

  if (!page || !old || !fresh) {
    location.reload();
    return;
  }

  document.title = page.title;
  const trail = page.querySelector(TRAIL);
  if (trail) document.querySelector(TRAIL)?.replaceWith(document.adoptNode(trail));

  old.replaceWith(document.adoptNode(fresh));
  fresh.dispatchEvent(new CustomEvent('joomla:updated', { bubbles: true, cancelable: true }));

  // The pencil can be gone: a rule closed the question, or the record is not in this list any more.
  const next = [...fresh.querySelectorAll<HTMLAnchorElement>('[data-jcck-change]')].find((one) => one.dataset.jcckChange === link.dataset.jcckChange);
  const target = next ?? (fresh as HTMLElement);
  if (!next) target.tabIndex = -1;
  target.focus({ preventScroll: true });
}

async function open(link: HTMLAnchorElement): Promise<void> {
  if (link.ariaBusy === 'true') return;
  link.ariaBusy = 'true';
  const answer = await fetch(link.dataset.jcckChange!).then((response) => response.json() as Promise<Answer<Question>>).catch((): Answer<Question> => ({}));
  link.ariaBusy = null;

  // Another answer closed the question, or nobody is logged in any more: the form says why.
  if (!answer.data) {
    location.assign(link.href);
    return;
  }

  const question = answer.data;
  // Ids of this form must not meet those of another one on the page.
  question.page.prefix = 'jcck-change';
  question.page.cancel = '#';

  const around = link.closest('.com-joomcck') ?? document.body;
  const root = document.createElement('div');
  around.append(root);
  let saved = '';

  const app = createApp(ChangeDialog, {
    question,
    whole: link.href,
    done: async ({ text, url }: Saved) => {
      if (url) {
        location.assign(url);
        return;
      }
      saved = text;
    },
    onClose: () => {
      app.unmount();
      root.remove();
      if (!saved) return;
      // Only now: behind an open dialog nobody hears it.
      say(saved);
      void renew(link);
    },
  });
  app.mount(root);
}

document.addEventListener('click', (event) => {
  const link = (event.target as Element).closest<HTMLAnchorElement>('a[data-jcck-change]');

  // A new tab stays a new tab.
  if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
  event.preventDefault();
  void open(link);
});

export {};

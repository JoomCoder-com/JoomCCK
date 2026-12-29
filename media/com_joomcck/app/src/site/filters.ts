// The filters of a list: rules between them, choices that count at once, and the sheet on phones.
// Without this file they are normal forms, and the server follows the same rules.
import { met } from '../forms/conditions';
import type { Condition } from '../forms/types';

type Rule = { options: string[]; when?: Condition };

const FORMS = 'form[data-jcck-filters]';
const NAMES = /^(q|sort|tag|category|rating|filter|start|limitstart)(\[|$)/;
const phone = matchMedia('(max-width: 40rem)');

const results = (): HTMLElement | null => document.querySelector('[data-jcck-results]');
const forms = (): HTMLFormElement[] => [...document.querySelectorAll<HTMLFormElement>(FORMS)];

// ---- What is chosen

/** The path a rule uses for an input: "fields.city" for filter[city], "search" for q */
function pathOf(name: string): string {
  const field = /^filter\[([^\]]+)\]/.exec(name);
  const word = name.replace(/\[.*$/, '');
  return field ? `fields.${field[1]}` : word === 'q' ? 'search' : word;
}

/** "12-new" is the tag 12. */
const plain = (path: string, value: string): string => (path === 'tag' || path === 'category' ? String(Number.parseInt(value, 10)) : value);

function chosenIn(form: HTMLFormElement): (path: string) => string[] {
  const known = JSON.parse(form.dataset.jcckKnown ?? '{}') as Record<string, string[]>;
  const chosen: Record<string, string[]> = {};

  for (const [name, value] of new FormData(form)) {
    if (typeof value !== 'string' || value === '' || name.endsWith('[match]')) continue;
    const path = pathOf(name);
    (chosen[path] ??= []).push(...value.split(path === 'tag' || path === 'category' ? ',' : '\n').map((one) => plain(path, one)));
  }

  return (path) => [...(chosen[path] ?? []), ...(known[path] ?? [])];
}

/** The address with everything that is chosen, as short as the server writes it. */
function addressOf(form: HTMLFormElement): URL {
  const url = new URL(form.getAttribute('action') || location.pathname, location.href);
  const lists = new Map<string, string[]>();
  const modes = new Map<string, string>();

  for (const [name, value] of new FormData(form)) {
    if (typeof value !== 'string' || value.trim() === '' || (name === 'sort' && value === form.dataset.jcckUsual)) continue;
    const base = name.replace(/\[(match|\d*)\]$/, '');
    if (name.endsWith('[match]')) modes.set(base, value);
    else lists.set(base, [...(lists.get(base) ?? []), value.trim()]);
  }

  for (const [name, values] of lists) {
    const mode = values.length > 1 ? modes.get(name) : undefined;
    if (mode === undefined && /^(tag|category)$/.test(name)) url.searchParams.set(name, values.join(','));
    else if (values.length === 1) url.searchParams.set(name, values[0]);
    else for (const value of values) url.searchParams.append(`${name}[]`, value);
    if (mode !== undefined) url.searchParams.set(`${name}[match]`, mode);
  }

  return url;
}

// ---- Rules

/** Shows what fits to the choices, until nothing changes any more. */
export function settle(form: HTMLFormElement): void {
  for (let turn = 0, isOpen = true; isOpen && turn < 10; turn++) {
    const valueOf = chosenIn(form);
    isOpen = false;

    for (const part of form.querySelectorAll<HTMLElement>('[data-jcck-when]')) {
      const isShown = met(JSON.parse(part.dataset.jcckWhen!) as Condition, valueOf);
      const lock = part.querySelector<HTMLFieldSetElement>(':scope > .jcck-lock');
      if (part.hidden !== isShown) continue;
      part.hidden = !isShown;
      if (lock) lock.disabled = !isShown;
      isOpen = true;
    }

    for (const part of form.querySelectorAll<HTMLElement>('[data-jcck-only]')) isOpen = offer(part, valueOf) || isOpen;
  }

  for (const menu of form.querySelectorAll<HTMLDetailsElement>('[data-jcck-menu]')) describe(menu);
}

function offer(part: HTMLElement, valueOf: (path: string) => string[]): boolean {
  const fits = (JSON.parse(part.dataset.jcckOnly!) as Rule[]).filter(({ when }) => !when || met(when, valueOf));
  const allowed = fits.length ? new Set(fits.flatMap(({ options }) => options)) : null;
  let hasChanged = false;

  for (const choice of part.querySelectorAll<HTMLOptionElement | HTMLInputElement>('option, input[type="checkbox"], input[type="radio"]')) {
    if (choice.value === '') continue;
    const name = choice instanceof HTMLInputElement ? choice.name : choice.closest('select')?.name ?? '';
    const isOut = allowed !== null && !allowed.has(plain(pathOf(name), choice.value));
    if (choice.disabled === isOut) continue;

    if (isOut && choice instanceof HTMLOptionElement && choice.selected) choice.closest('select')!.selectedIndex = 0;
    if (isOut && choice instanceof HTMLInputElement && choice.checked) {
      choice.checked = false;
      if (choice.type === 'radio') part.querySelector<HTMLInputElement>('input[type="radio"][value=""]')?.click();
    }
    choice.disabled = isOut;
    (choice instanceof HTMLOptionElement ? choice : choice.closest('label') ?? choice).hidden = isOut;
    hasChanged = true;
  }

  return hasChanged;
}

// ---- Menus with several choices, and long lists

function describe(menu: HTMLDetailsElement): void {
  const text = menu.querySelector('.jcck-menu-text');
  const chosen = [...menu.querySelectorAll<HTMLInputElement>('input:checked')].map((input) => input.closest('label')?.textContent?.trim() ?? '');
  if (text) text.textContent = chosen.join(', ') || (menu.dataset.any ?? '');
}

/** Finds a choice in a list by typing. It has no name, so it is never sent. */
function addFinder(list: HTMLElement): void {
  if (list.querySelector('.jcck-find')) return;
  const input = document.createElement('input');
  input.type = 'search';
  input.className = 'jcck-control jcck-find';
  input.placeholder = list.dataset.jcckFind!;
  input.setAttribute('aria-label', list.dataset.jcckFind!);
  input.addEventListener('input', () => {
    const words = input.value.trim().toLocaleLowerCase();
    for (const label of list.querySelectorAll('.jcck-choice')) label.toggleAttribute('data-out', !label.textContent!.toLocaleLowerCase().includes(words));
  });
  input.addEventListener('keydown', (event) => { if (event.key === 'Enter') event.preventDefault(); });
  list.prepend(input);
}

function closeMenus(except?: Element | null): void {
  for (const menu of document.querySelectorAll<HTMLDetailsElement>(`${FORMS} [data-jcck-menu][open]`)) if (menu !== except) menu.open = false;
}

document.addEventListener('pointerdown', ({ target }) => closeMenus((target as Element).closest('[data-jcck-menu]')));
document.addEventListener('focusin', ({ target }) => closeMenus((target as Element).closest('[data-jcck-menu]')));
document.addEventListener('keydown', (event) => {
  const menu = event.key === 'Escape' && (event.target as Element).closest<HTMLDetailsElement>('[data-jcck-menu][open]');
  if (!menu) return;
  // Only the menu, not also the sheet around it.
  event.preventDefault();
  menu.open = false;
  menu.querySelector('summary')?.focus();
});

// ---- A new list without a new page

let running: AbortController | null = null;
let shown = location.href.replace(/#.*$/, '');
let wasTyping = false;
const status = document.createElement('p');
status.className = 'jcck-unseen';
status.setAttribute('role', 'status');

/** Is that the list on this page, only with other choices? People may have come here by another address of it. */
function isHere(url: URL): boolean {
  const list = results()?.dataset.jcckResults;

  return list !== undefined && [new URL(list, location.href), new URL(location.href)].some((here) => url.origin === here.origin && url.pathname === here.pathname
    && [...url.searchParams].every(([name, value]) => NAMES.test(name) || here.searchParams.get(name) === value));
}

const countsAtOnce = ({ dataset }: HTMLFormElement): boolean => dataset.jcckFilters === 'live' || (dataset.jcckFilters === 'computer' && !phone.matches);
const isLive = (form: HTMLFormElement): boolean => countsAtOnce(form) && isHere(addressOf(form));

async function load(url: URL, how: { history: 'push' | 'replace' | ''; from?: HTMLFormElement; toTop?: boolean }): Promise<void> {
  running?.abort();
  const mine = running = new AbortController();
  results()?.setAttribute('aria-busy', 'true');

  try {
    const response = await fetch(url, { signal: mine.signal });
    const page = new DOMParser().parseFromString(await response.text(), 'text/html');
    const fresh = page.querySelector('[data-jcck-results]');
    const region = results();
    if (mine.signal.aborted) return;
    if (!response.ok || !fresh || !region) throw new Error(response.statusText);

    if (how.history) history[how.history === 'push' ? 'pushState' : 'replaceState'](history.state, '', url);
    shown = url.href;
    document.title = page.title;

    const active = document.activeElement;
    region.replaceChildren(...fresh.childNodes);
    for (const form of forms()) renew(form, page.getElementById(form.id), form === how.from);
    region.removeAttribute('aria-busy');
    status.textContent = region.querySelector('.jcck-count')?.textContent ?? '';

    // The link that was pressed is gone, and with it the place of people who use the keyboard.
    if (active && active !== document.body && !active.isConnected) {
      region.tabIndex = -1;
      region.focus({ preventScroll: true });
    }
    if (how.toTop && region.getBoundingClientRect().top < 0) region.scrollIntoView({ block: 'start' });
    region.dispatchEvent(new CustomEvent('joomla:updated', { bubbles: true, cancelable: true }));
  } catch {
    // Whatever it was: the page itself shows it better.
    if (!mine.signal.aborted) location.assign(url);
  }
}

/** The form somebody uses right now stays as it is, only what depends on the choices is new. */
function renew(form: HTMLFormElement, fresh: Element | null, isInUse: boolean): void {
  if (!(fresh instanceof HTMLElement)) return;

  if (!isInUse) {
    form.replaceWith(document.adoptNode(fresh));
    prepare(fresh as HTMLFormElement);
    return;
  }

  for (const input of form.querySelectorAll(':scope > input[type="hidden"]')) input.remove();
  form.prepend(...fresh.querySelectorAll(':scope > input[type="hidden"]'));
  for (const part of ['.jcck-filters-clear', '.jcck-filters-open']) {
    const old = form.querySelector(part);
    const next = fresh.querySelector(part);
    if (old && next) old.replaceChildren(...next.childNodes);
  }
}

let wait = 0;

function apply(form: HTMLFormElement, isTyping: boolean): void {
  clearTimeout(wait);
  const url = addressOf(form);
  if (url.href === shown) return;
  // Going back should not go through every letter.
  void load(url, { history: isTyping && wasTyping ? 'replace' : 'push', from: form });
  wasTyping = isTyping;
}

document.addEventListener('input', (event) => {
  const input = event.target as HTMLInputElement;
  const form = input.form;
  if (!form?.matches(FORMS) || !input.name) return;

  settle(form);
  const isTyping = input instanceof HTMLInputElement && !['checkbox', 'radio'].includes(input.type);
  if (!isLive(form)) return;
  clearTimeout(wait);
  if (isTyping) wait = window.setTimeout(() => apply(form, true), 500);
  else apply(form, false);
});

document.addEventListener('submit', (event) => {
  const form = event.target as HTMLFormElement;
  if (event.defaultPrevented || !form.matches(FORMS)) return;

  event.preventDefault();
  if (isLive(form)) {
    apply(form, false);
    form.querySelector('dialog')?.close();
  } else {
    location.assign(addressOf(form));
  }
});

document.addEventListener('click', (event) => {
  const link = (event.target as Element).closest<HTMLAnchorElement>('a[data-jcck-list], [data-jcck-results] .jcck-pagination a[href]');
  if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

  const url = new URL(link.href);
  if (!forms().some(isLive) || !isHere(url)) return;
  event.preventDefault();
  wasTyping = false;
  link.closest('dialog')?.close();
  void load(url, { history: 'push', toTop: !link.hasAttribute('data-jcck-list') });
});

addEventListener('popstate', () => {
  const url = new URL(location.href.replace(/#.*$/, ''));
  if (url.href !== shown && isHere(url)) void load(url, { history: '' });
});

// ---- The sheet on phones

const move = (to: Element, node: Element): void => {
  if ('moveBefore' in to && to.isConnected && node.isConnected) (to as Element & { moveBefore: (node: Element, before: null) => void }).moveBefore(node, null);
  else to.append(node);
};

function sheetOf(form: HTMLFormElement, opener: HTMLButtonElement): HTMLDialogElement {
  const old = form.querySelector('dialog');
  if (old) return old;

  const dialog = document.createElement('dialog');
  const title = document.createElement('h1');
  const close = document.createElement('button');
  const body = document.createElement('div');
  dialog.className = 'jcck-sheet';
  dialog.setAttribute('closedby', 'any');
  dialog.setAttribute('aria-labelledby', `${form.id}-title`);
  title.className = 'jcck-sheet-title';
  title.id = `${form.id}-title`;
  title.textContent = form.getAttribute('aria-label');
  close.type = 'button';
  close.className = 'jcck-sheet-close';
  close.setAttribute('aria-label', opener.dataset.close ?? '');
  close.textContent = '×';
  close.addEventListener('click', () => dialog.close());
  body.className = 'jcck-sheet-body';
  dialog.append(title, close, body);
  form.append(dialog);

  dialog.addEventListener('close', () => {
    const rest = body.querySelector('.jcck-filters-rest');
    if (rest) move(form.querySelector('.jcck-filters-parts')!, rest);
  });

  if (!('closedBy' in HTMLDialogElement.prototype)) {
    // Where it was pressed counts, not on what: the space between the parts belongs to the dialog too.
    const isOutside = ({ clientX, clientY }: MouseEvent): boolean => {
      const { left, right, top, bottom } = dialog.getBoundingClientRect();
      return clientX < left || clientX > right || clientY < top || clientY > bottom;
    };
    let hasStarted = false;
    dialog.addEventListener('pointerdown', (event) => { hasStarted = isOutside(event); });
    dialog.addEventListener('pointerup', (event) => { if (hasStarted && isOutside(event)) dialog.close(); });
  }

  return dialog;
}

document.addEventListener('click', ({ target }) => {
  const opener = (target as Element).closest<HTMLButtonElement>('.jcck-filters-open');
  const rest = opener?.form?.querySelector('.jcck-filters-rest');
  if (!opener?.form || !rest) return;

  const dialog = sheetOf(opener.form, opener);
  move(dialog.querySelector('.jcck-sheet-body')!, rest);
  dialog.showModal();
});

phone.addEventListener('change', () => {
  for (const form of forms()) {
    form.querySelector('dialog')?.close();
    form.toggleAttribute('data-jcck-live', isLive(form));
  }
});

// ---- Start

export function prepare(form: HTMLFormElement, isPreview = false): void {
  for (const list of form.querySelectorAll<HTMLElement>('[data-jcck-find]')) addFinder(list);
  settle(form);
  form.toggleAttribute('data-jcck-live', isPreview ? countsAtOnce(form) : isLive(form));
}

results()?.after(status);
for (const form of forms()) prepare(form);

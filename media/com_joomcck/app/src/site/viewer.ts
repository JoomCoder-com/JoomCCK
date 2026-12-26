// Opens large pictures on top of the page. Without this script the same links lead to the picture itself.
interface JoomlaTexts { Joomla?: { Text?: { _: (key: string) => string } } }

const text = (key: string): string => (window as unknown as JoomlaTexts).Joomla?.Text?._(`COM_JOOMCCK_VIEWER_${key}`) ?? '';

let links: HTMLAnchorElement[] = [];
let at = 0;

const dialog = document.createElement('dialog');
const image = document.createElement('img');
const stage = document.createElement('div');
const title = document.createElement('p');
const words = document.createElement('p');
const place = document.createElement('p');
const save = document.createElement('a');

function button(name: 'CLOSE' | 'NEXT' | 'PREVIOUS', sign: string, action: () => void): HTMLButtonElement {
  const element = document.createElement('button');
  element.type = 'button';
  element.className = `jcck-viewer-button jcck-viewer-${name.toLowerCase()}`;
  element.textContent = sign;
  element.setAttribute('aria-label', text(name));
  element.addEventListener('click', action);

  return element;
}

const previous = button('PREVIOUS', '‹', () => show(at - 1));
const next = button('NEXT', '›', () => show(at + 1));
const close = button('CLOSE', '×', () => dialog.close());

function show(index: number): void {
  at = (index + links.length) % links.length;
  const link = links[at];

  image.src = link.href;
  image.alt = link.querySelector('img')?.alt ?? '';
  title.textContent = link.dataset.jcckTitle ?? '';
  words.textContent = link.dataset.jcckText ?? '';
  place.textContent = links.length > 1 ? text('OF').replace('%1$s', String(at + 1)).replace('%2$s', String(links.length)) : '';
  save.hidden = !link.dataset.jcckSave;
  save.href = link.dataset.jcckSave || '#';
  previous.hidden = next.hidden = links.length < 2;

  // The next one is ready before it is asked for.
  if (links.length > 1) new Image().src = links[(at + 1) % links.length].href;
}

function build(): void {
  const about = document.createElement('div');
  dialog.className = 'com-joomcck jcck-viewer';
  dialog.setAttribute('aria-label', text('LABEL'));
  stage.className = 'jcck-viewer-stage';
  about.className = 'jcck-viewer-about';
  title.className = 'jcck-viewer-title';
  place.className = 'jcck-viewer-place';
  about.setAttribute('aria-live', 'polite');
  save.className = 'jcck-viewer-save';
  save.textContent = text('SAVE');
  close.autofocus = true;
  stage.append(image);
  about.append(title, words, place, save);
  dialog.append(close, previous, stage, next, about);
  document.body.append(dialog);

  // Beside the picture is outside of it.
  stage.addEventListener('click', (event) => { if (event.target === stage) dialog.close(); });
  dialog.addEventListener('close', () => image.removeAttribute('src'));
  dialog.addEventListener('keydown', (event) => {
    const step = { ArrowRight: 1, ArrowLeft: -1 }[event.key];
    if (step) show(at + (getComputedStyle(dialog).direction === 'rtl' ? -step : step));
  });

  let from = 0;
  stage.addEventListener('touchstart', (event) => { from = event.touches.length === 1 ? event.touches[0].clientX : 0; }, { passive: true });
  stage.addEventListener('touchend', (event) => {
    const moved = event.changedTouches[0].clientX - from;
    if (from && Math.abs(moved) > 50 && (window.visualViewport?.scale ?? 1) === 1) show(at + (moved < 0 ? 1 : -1));
  });
}

document.addEventListener('click', (event) => {
  const link = (event.target as Element).closest<HTMLAnchorElement>('a[data-jcck-view]');

  // A new tab stays a new tab.
  if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

  event.preventDefault();
  if (!dialog.isConnected) build();
  links = [...document.querySelectorAll<HTMLAnchorElement>('a[data-jcck-view]')].filter((item) => item.dataset.jcckView === link.dataset.jcckView);
  show(links.indexOf(link));
  dialog.showModal();
});

export {};

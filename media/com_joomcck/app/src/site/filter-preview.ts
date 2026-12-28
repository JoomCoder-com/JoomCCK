// The page inside the builder for a set of filters. The website draws the set as it is now, and this puts it here.
import type { FilterMessage } from './filter-messages';
import { prepare } from './filters';

const builder = window.parent;
const root = document.querySelector<HTMLElement>('[data-jcck-filter-preview]');

if (root && builder !== window) {
  const say = (message: FilterMessage): void => builder.postMessage(message, location.origin);
  let latest = 0;
  let picked = '';

  const draw = async ({ sealed, alias, isNarrow }: FilterMessage & { type: 'jcck-filters' }): Promise<void> => {
    const mine = ++latest;
    const response = await fetch(root.dataset.jcckFilterPreview!, { method: 'POST', body: new URLSearchParams({ draft: sealed }) });
    const html = await response.text();
    if (mine !== latest || !response.ok) return;

    root.className = `com-joomcck jcck-page jcck-app-${alias}${isNarrow ? ' jcck-preview-narrow' : ''}`;
    root.innerHTML = html;
    for (const form of root.querySelectorAll('form')) prepare(form, true);
    mark(false);
  };

  const mark = (hasMoved: boolean): void => {
    for (const marked of root.querySelectorAll('.jcck-preview-picked')) marked.classList.remove('jcck-preview-picked');
    // Around a part is only its rule, which has no place of its own.
    let found = root.querySelector(`[data-jcck-key="${CSS.escape(picked)}"]`);
    while (found && getComputedStyle(found).display === 'contents' && found.firstElementChild) found = found.firstElementChild;
    if (!found) return;
    found.classList.add('jcck-preview-picked');
    const { top, bottom, height } = found.getBoundingClientRect();
    if (hasMoved && (top < 0 || (bottom > innerHeight && height < innerHeight))) scrollBy(0, top - Math.max(16, (innerHeight - height) / 2));
  };

  addEventListener('message', ({ origin, source, data }: MessageEvent<FilterMessage>) => {
    if (origin !== location.origin || source !== builder) return;
    if (data.type === 'jcck-filters') void draw(data);
    if (data.type === 'jcck-show') {
      picked = data.part;
      mark(true);
    }
  });

  root.addEventListener('click', (event) => {
    const target = event.target as Element;
    if (target.closest('a')) event.preventDefault();
    const part = target.closest<HTMLElement>('[data-jcck-key]');
    if (part?.dataset.jcckKey) say({ type: 'jcck-pick', part: part.dataset.jcckKey });
  });
  // Nothing leads away from here.
  addEventListener('submit', (event) => event.preventDefault(), true);

  say({ type: 'jcck-ready' });
}

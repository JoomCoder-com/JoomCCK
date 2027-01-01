// The public pages work without this file. It loads what a page needs, and only there.
const PARTS: [selector: string, load: () => Promise<unknown>][] = [
  ['form[data-jcck-filters]', () => import('./site/filters')],
  ['[data-jcck-filter-preview]', () => import('./site/filter-preview')],
  ['[data-jcck-form]', () => import('./forms/mount')],
  ['[data-jcck-change]', () => import('./forms/change')],
  ['[data-jcck-comments]', () => import('./site/comments')],
  ['form[data-jcck-follow]', () => import('./site/follow')],
  ['[data-jcck-preview]', () => import('./forms/preview')],
  ['[data-jcck-stars]', () => import('./site/stars')],
  ['[data-jcck-view]', () => import('./site/viewer')],
  ['[data-jcck-player], [data-jcck-playlist]', () => import('./site/players')],
];

const start = (): void => {
  for (const [selector, load] of PARTS) if (document.querySelector(selector)) void load();
};

start();
// Another page of a list can have what this one had not.
document.addEventListener('joomla:updated', start);

export {};

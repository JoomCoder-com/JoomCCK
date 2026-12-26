// The public pages work without this file. It opens the filters on a phone, and loads the rest only where it is used.
for (const toggle of document.querySelectorAll<HTMLButtonElement>('.jcck-filters-toggle')) {
  toggle.addEventListener('click', () => {
    const open = toggle.form?.toggleAttribute('data-open') ?? false;
    toggle.setAttribute('aria-expanded', String(open));
  });
}

if (document.querySelector('[data-jcck-files]')) void import('./site/uploads');
if (document.querySelector('[data-jcck-stars]')) void import('./site/stars');
if (document.querySelector('[data-jcck-view]')) void import('./site/viewer');
if (document.querySelector('[data-jcck-player], [data-jcck-playlist]')) void import('./site/players');

export {};

// The public pages work without this file. It only opens and closes the filters on a phone.
for (const toggle of document.querySelectorAll<HTMLButtonElement>('.jcck-filters-toggle')) {
  toggle.addEventListener('click', () => {
    const open = toggle.form?.toggleAttribute('data-open') ?? false;
    toggle.setAttribute('aria-expanded', String(open));
  });
}

export {};

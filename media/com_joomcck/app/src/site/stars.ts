// Stars instead of the slider of the browser. It stays a slider: keyboard, touch and screen readers work as always.
for (const input of document.querySelectorAll<HTMLInputElement>('input[data-jcck-stars]')) {
  const show = (): void => {
    const stars = Number(input.value);
    input.style.setProperty('--jcck-value', input.value);
    input.setAttribute('aria-valuetext', stars > 0 ? (input.dataset.jcckStars ?? '%s').replace('%s', input.value) : input.dataset.none ?? '');
  };
  const leave = (): void => { input.style.removeProperty('--jcck-hover'); };

  input.dataset.ready = '';
  show();
  input.addEventListener('input', () => { leave(); show(); });
  // The browser puts old values back after "Back" without an event.
  window.addEventListener('pageshow', show);

  input.addEventListener('pointermove', (event) => {
    if (event.pointerType === 'touch' || input.disabled) return;

    const { left, right, width } = input.getBoundingClientRect();
    const from = getComputedStyle(input).direction === 'rtl' ? right - event.clientX : event.clientX - left;
    const places = Number(input.max) + 1;
    input.style.setProperty('--jcck-hover', String(Math.min(places - 1, Math.max(0, Math.floor((from / width) * places)))));
  });

  for (const name of ['pointerleave', 'pointercancel', 'blur']) input.addEventListener(name, leave);
}

export {};

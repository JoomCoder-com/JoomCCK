let isPressed = false;
for (const [type, is] of [['pointerdown', true], ['pointerup', false], ['pointercancel', false]] as const) {
  document.addEventListener(type, () => { isPressed = is; }, true);
}

/**
 * Runs a change of the page that follows from leaving a field, once a click that is going on is over. Otherwise the
 * page moves between pressing and letting go of the mouse, and the click misses the button.
 */
export function afterPress(change: () => void): void {
  if (!isPressed) {
    window.setTimeout(change);
    return;
  }

  const stop = new AbortController();
  const go = (): void => {
    stop.abort();
    window.setTimeout(change);
  };
  document.addEventListener('pointerup', go, { signal: stop.signal });
  document.addEventListener('pointercancel', go, { signal: stop.signal });
}

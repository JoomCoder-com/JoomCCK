// For scripts that change a part of a page and leave the rest as it is.

// On the page from the start: people who hear it are told only what changes in a region that is there already.
// Not inside a part that is made again.
const status = document.createElement('p');
status.className = 'jcck-changed';
status.setAttribute('role', 'status');
const place = document.createElement('div');
place.className = 'com-joomcck';
place.append(status);
document.body.append(place);
let timer = 0;

/** What happened, in words, for everybody. */
export function say(text: string): void {
  status.textContent = text;
  window.clearTimeout(timer);
  timer = window.setTimeout(() => { status.textContent = ''; }, 6000);
}

/** A page of this website as it is now, or null when it can't be had. */
export async function pageAt(url: string): Promise<Document | null> {
  const response = await fetch(url, { cache: 'no-store' }).catch(() => null);
  if (!response?.ok) return null;

  const page = new DOMParser().parseFromString(await response.text(), 'text/html');
  // Here it is read as if there were no scripts, so what is in these would be real inputs.
  for (const element of page.querySelectorAll('noscript')) element.remove();
  return page;
}

/** Opens an address. One that only differs by what is after the # would not load the page again. */
export function go(url: string): void {
  const [next, here] = [new URL(url, location.href), location];
  const isSame = next.pathname === here.pathname && next.search === here.search && next.hash !== '';
  location.assign(url);
  if (isSame) location.reload();
}

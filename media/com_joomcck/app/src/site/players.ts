// Players of other websites load after a click, and one audio player goes through a list of titles.
document.addEventListener('click', (event) => {
  const link = (event.target as Element).closest<HTMLAnchorElement>('a[data-jcck-player]');

  if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

  const url = new URL(link.dataset.jcckPlayer ?? '', location.href);
  // The click was the permission to play: these three understand it.
  if (/(^|\.)(youtube-nocookie\.com|vimeo\.com|dailymotion\.com)$/.test(url.hostname)) url.searchParams.set('autoplay', '1');

  const frame = document.createElement('iframe');
  frame.className = 'jcck-video-frame';
  frame.title = link.dataset.jcckTitle ?? '';
  frame.allow = link.dataset.jcckAllow ?? '';
  frame.referrerPolicy = 'strict-origin-when-cross-origin';
  frame.setAttribute('sandbox', 'allow-scripts allow-same-origin allow-presentation allow-popups');
  frame.src = url.href;

  event.preventDefault();
  link.replaceWith(frame);
  frame.focus();
});

function prepare(list: HTMLElement): void {
  const player = list.querySelector('audio');
  const tracks = [...list.querySelectorAll<HTMLAnchorElement>('[data-jcck-track]')];

  if (!player || list.hasAttribute('data-ready')) return;
  list.dataset.ready = '';

  const mark = (link: HTMLAnchorElement): void => {
    for (const track of tracks) track.removeAttribute('aria-current');
    link.setAttribute('aria-current', 'true');
  };
  const play = (link: HTMLAnchorElement): void => {
    mark(link);
    player.src = link.href;
    // A browser can refuse to start sound: the person can still press play.
    player.play().catch(() => undefined);
  };

  if (tracks[0]) mark(tracks[0]);
  for (const track of tracks) {
    track.addEventListener('click', (event) => {
      if (event.ctrlKey || event.metaKey || event.shiftKey) return;
      event.preventDefault();
      play(track);
    });
  }
  player.addEventListener('ended', () => {
    const following = tracks[tracks.findIndex((track) => track.hasAttribute('aria-current')) + 1];
    if (following) play(following);
  });
}

const start = (): void => document.querySelectorAll<HTMLElement>('[data-jcck-playlist]').forEach(prepare);

start();
document.addEventListener('joomla:updated', start);

export {};

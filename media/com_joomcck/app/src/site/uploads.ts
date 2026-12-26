// The uploads of a record form. Files go to the server in parts while the person fills in the rest; the form only
// sends their numbers. Everything is checked again on the server: the checks here only save time.
interface Settings {
  url: string;
  token: string;
  send: Record<string, number>;
  most: number;
  bytes: number;
  endings: string[];
  part: number;
  texts: Record<'wait' | 'failed' | 'check' | 'most' | 'done' | 'removed' | 'ending' | 'large', string>;
}

interface Answer { data?: { id: number; received: number; done: boolean; name: string }; error?: string }

const AT_ONCE = 2;
const PAUSES = [1500, 4000, 8000];

/** Refused by the server, with a text for the person. Any other failure is worth another try. */
class Refused extends Error {}

const fill = (text: string, value: string): string => text.replace('%s', value);

function start(root: HTMLElement): void {
  const settings = JSON.parse(root.dataset.jcckFiles ?? '{}') as Settings;
  const rows = root.querySelector<HTMLElement>('[data-jcck-rows]');
  const input = root.querySelector<HTMLInputElement>('input[type="file"]');
  const status = root.querySelector<HTMLElement>('[data-jcck-status]');
  const form = root.closest('form');
  const queue: { file: File; row: HTMLElement }[] = [];
  const running = new Map<HTMLElement, XMLHttpRequest | null>();
  let count = 0;
  let sendAfter: { button: HTMLElement | null } | null = null;

  if (!rows) return;

  const say = (text: string): void => { if (status) status.textContent = text; };
  const nameOf = (row: HTMLElement): string => row.querySelector('[data-jcck-name]')?.textContent ?? '';
  const files = (): HTMLElement[] => [...rows.children].filter((row): row is HTMLElement => row.querySelector('[data-jcck-name]') !== null && !row.classList.contains('jcck-file-failed'));
  const isBusy = (): boolean => queue.length > 0 || running.size > 0;

  function add(kind: 'file' | 'link', name: string): HTMLElement | null {
    const template = root.querySelector<HTMLTemplateElement>(`template[data-jcck-new="${kind}"]`);
    const row = template?.content.firstElementChild?.cloneNode(true) as HTMLElement | undefined;

    if (!row || !rows) return null;

    count += 1;
    for (const part of row.querySelectorAll<HTMLElement>('[name]')) part.setAttribute('name', (part.getAttribute('name') ?? '').replace('__new__', `n${count}`));
    for (const part of row.querySelectorAll<HTMLElement>('[aria-label]')) part.setAttribute('aria-label', (part.getAttribute('aria-label') ?? '').replace('__name__', name));
    const label = row.querySelector('[data-jcck-name]');
    if (label) label.textContent = name;
    rows.append(row);

    return row;
  }

  function fail(row: HTMLElement, text: string): void {
    const error = row.querySelector<HTMLElement>('[data-jcck-error]');
    row.classList.add('jcck-file-failed');
    row.querySelector('[data-jcck-progress]')?.setAttribute('hidden', '');
    if (error) {
      error.hidden = false;
      error.textContent = text;
    }
  }

  function choose(chosen: Iterable<File>): void {
    for (const file of chosen) {
      // Where only one file fits, the new one takes the place of the old one.
      if (settings.most === 1) for (const old of files()) remove(old, false);

      if (files().length >= settings.most) {
        say(fill(settings.texts.most, String(settings.most)));
        return;
      }

      const row = add('file', file.name);
      if (!row) return;

      if (!settings.endings.includes(file.name.split('.').pop()?.toLowerCase() ?? '')) {
        fail(row, fill(settings.texts.ending, settings.endings.join(', ')));
      } else if (file.size > settings.bytes) {
        fail(row, settings.texts.large);
      } else {
        preview(row, file);
        row.querySelector('[data-jcck-progress]')?.removeAttribute('hidden');
        queue.push({ file, row });
      }
    }

    next();
  }

  function preview(row: HTMLElement, file: File): void {
    const holder = row.querySelector('[data-jcck-preview]');

    if (!holder || !file.type.startsWith('image/') || file.size > 3e7) return;

    const image = new Image();
    image.alt = '';
    image.onload = image.onerror = () => URL.revokeObjectURL(image.src);
    image.src = URL.createObjectURL(file);
    holder.replaceChildren(image);
  }

  function next(): void {
    while (running.size < AT_ONCE && queue.length) {
      const { file, row } = queue.shift()!;
      running.set(row, null);
      send(file, row)
        .then((id) => {
          const hidden = row.querySelector<HTMLInputElement>('input[type="hidden"]');
          if (hidden) hidden.value = String(id);
          row.querySelector('[data-jcck-progress]')?.setAttribute('hidden', '');
          say(fill(settings.texts.done, nameOf(row)));
        })
        .catch((reason: unknown) => fail(row, reason instanceof Refused ? reason.message : settings.texts.failed))
        .finally(() => {
          running.delete(row);
          next();
        });
    }

    if (!isBusy()) finish();
  }

  /** Sends the form that waited for the uploads, unless one of them needs a look. */
  function finish(): void {
    if (!sendAfter || !form) return;

    const { button } = sendAfter;
    sendAfter = null;

    if (rows?.querySelector('.jcck-file-failed')) say(settings.texts.check);
    else form.requestSubmit(button);
  }

  async function send(file: File, row: HTMLElement): Promise<number> {
    const bar = row.querySelector<HTMLProgressElement>('[data-jcck-progress]');
    let [id, offset, tries] = [0, 0, 0];

    for (;;) {
      try {
        const answer = await sendPart(file, row, id, offset, (done) => { if (bar) bar.value = (done / file.size) * 100; });
        if (answer.done) return answer.id;
        // The server says how much it has, so a part that got lost is sent again.
        if (id > 0 && answer.received <= offset && ++tries > PAUSES.length) throw new Refused(settings.texts.failed);
        [id, offset] = [answer.id, answer.received];
      } catch (reason) {
        if (reason instanceof Refused || !running.has(row) || tries >= PAUSES.length) throw reason;
        await new Promise((resolve) => { setTimeout(resolve, PAUSES[tries]); });
        tries += 1;
      }
    }
  }

  function sendPart(file: File, row: HTMLElement, id: number, offset: number, progress: (done: number) => void): Promise<NonNullable<Answer['data']>> {
    return new Promise((resolve, reject) => {
      if (!running.has(row)) {
        reject(new Error('removed'));
        return;
      }

      const data = new FormData();
      const request = new XMLHttpRequest();
      for (const [name, value] of Object.entries({ ...settings.send, file_id: id, name: file.name, size: file.size, offset })) data.append(name, String(value));
      data.append('part', file.slice(offset, offset + settings.part), 'part');

      running.set(row, request);
      request.open('POST', settings.url);
      request.setRequestHeader('X-CSRF-Token', settings.token);
      request.upload.onprogress = (event) => progress(Math.min(file.size, offset + event.loaded));
      request.onerror = request.onabort = () => reject(new Error('network'));
      request.onload = () => {
        let answer: Answer = {};
        try { answer = JSON.parse(request.responseText) as Answer; } catch { /* Not from us: handled below. */ }

        if (request.status === 200 && answer.data) resolve(answer.data);
        else if (request.status >= 500 || !answer.error) reject(new Error(String(request.status)));
        else reject(new Refused(answer.error));
      };
      request.send(data);
    });
  }

  function remove(row: HTMLElement, tell = true): void {
    const request = running.get(row);
    const waiting = queue.findIndex((item) => item.row === row);
    const name = nameOf(row);
    const near = (row.nextElementSibling ?? row.previousElementSibling)?.querySelector<HTMLElement>('[data-jcck-do="remove"]');

    running.delete(row);
    if (waiting >= 0) queue.splice(waiting, 1);
    row.remove();
    request?.abort();

    if (tell) {
      (near ?? input ?? root.querySelector<HTMLElement>('[data-jcck-link]'))?.focus();
      say(fill(settings.texts.removed, name));
    }
  }

  rows.addEventListener('click', (event) => {
    const button = (event.target as Element).closest<HTMLElement>('[data-jcck-do]');
    const row = button?.closest('li');

    if (!button || !row) return;

    if (button.dataset.jcckDo === 'remove') remove(row);
    else if (button.dataset.jcckDo === 'up') row.previousElementSibling?.before(row);
    else row.nextElementSibling?.after(row);

    if (row.isConnected) button.focus();
  });

  // With a mouse a row can also be dragged by its picture. The buttons do the same for everybody else.
  let dragged: HTMLElement | null = null;
  rows.addEventListener('pointerover', (event) => {
    const handle = (event.target as Element).closest<HTMLElement>('[data-jcck-preview]');
    if (!handle || !rows.querySelector('[data-jcck-do="up"]')) return;
    handle.draggable = true;
    // By itself a browser drags the picture as a file, not the row it is in.
    for (const image of handle.querySelectorAll('img')) image.draggable = false;
  });
  rows.addEventListener('dragstart', (event) => {
    dragged = (event.target as Element).closest('li');
    if (!dragged) return;
    event.dataTransfer?.setData('text/plain', '');
    event.dataTransfer?.setDragImage(dragged, 20, 20);
    dragged.classList.add('jcck-file-dragged');
  });
  rows.addEventListener('dragend', () => {
    dragged?.classList.remove('jcck-file-dragged');
    dragged = null;
  });
  rows.addEventListener('dragover', (event) => {
    const over = (event.target as Element).closest('li');
    if (!dragged) return;
    event.preventDefault();
    if (!over || over === dragged) return;
    const box = over.getBoundingClientRect();
    if (event.clientY < box.top + box.height / 2) over.before(dragged);
    else over.after(dragged);
  });

  root.querySelector('[data-jcck-link]')?.addEventListener('click', () => add('link', '')?.querySelector<HTMLElement>('input:not([type="hidden"])')?.focus());

  if (input) {
    const holdsFiles = (event: DragEvent): boolean => dragged === null && (event.dataTransfer?.types.includes('Files') ?? false);

    input.addEventListener('change', () => {
      choose([...(input.files ?? [])]);
      // The same file can be chosen again after a mistake.
      input.value = '';
    });
    root.addEventListener('dragover', (event) => {
      if (!holdsFiles(event)) return;
      event.preventDefault();
      root.classList.add('jcck-files-over');
    });
    root.addEventListener('dragleave', (event) => { if (!root.contains(event.relatedTarget as Node | null)) root.classList.remove('jcck-files-over'); });
    root.addEventListener('drop', (event) => {
      if (!holdsFiles(event)) return;
      event.preventDefault();
      root.classList.remove('jcck-files-over');
      choose([...(event.dataTransfer?.files ?? [])]);
    });
  }

  form?.addEventListener('submit', (event) => {
    if (!isBusy()) return;
    event.preventDefault();
    sendAfter = { button: event.submitter };
    say(settings.texts.wait);
  });
}

for (const root of document.querySelectorAll<HTMLElement>('[data-jcck-files]')) start(root);

export {};

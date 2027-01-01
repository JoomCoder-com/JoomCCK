// The page inside the form builder: it draws what the builder sends, and says what was clicked.
import { createApp, nextTick, shallowReactive, toRaw } from 'vue';
import { drawnBy, dress, type PreviewMessage } from '../site/preview-messages';
import PreviewRoot from './PreviewRoot.vue';
import { ready, refuse } from './send';
import { createForm, type FormState } from './state';
import type { InputSchema, PreviewSettings } from './types';

/** Joomla draws these on the real page. Here something with the same place stands for them. */
const PLAIN: Record<string, string> = { editor: 'textarea', media: 'text' };

const builder = window.parent;
const root = document.querySelector<HTMLElement>('[data-jcck-preview]');
const element = root?.querySelector('form');

if (root && element && builder !== window) {
  const shown = shallowReactive<{ form: FormState | null; turn: number }>({ form: null, turn: 0 });
  const say = (message: PreviewMessage): void => builder.postMessage(message, location.origin);
  const kept: Record<string, unknown> = {};

  createApp(PreviewRoot, { shown }).mount(element);

  let latest = 0;
  let picked = { part: '', path: '' };

  const draw = async (message: PreviewMessage & { type: 'jcck-draw' }): Promise<void> => {
    const mine = ++latest;
    const page = await (await drawnBy(root.dataset.jcckPreview!, message.sealed, () => mine === latest))?.json() as PreviewSettings | undefined;
    if (!page || mine !== latest) return;

    if (shown.form) {
      for (const path of Object.keys(shown.form.inputs)) {
        if (shown.form.isFilledIn(path)) delete kept[path];
        else kept[path] = toRaw(shown.form.get(path));
      }
      shown.form.stop();
    }
    for (const [path, input] of Object.entries(page.form.inputs)) page.form.inputs[path] = plain(input, path in page.scripts);

    // What was typed to try something stays, also when a question changes its place.
    const form = createForm(page, element);
    for (const path of Object.keys(page.form.inputs)) if (path in kept) form.set(path, kept[path]);
    dress(root, message);
    shown.form = form;
    shown.turn += 1;
    await show();
  };

  const show = async (): Promise<void> => {
    const { part, path } = picked;
    if (path) shown.form?.reveal(path);
    await nextTick();
    for (const marked of element.querySelectorAll('.jcck-preview-picked')) marked.classList.remove('jcck-preview-picked');
    const found = element.querySelector(`[data-jcck-key="${CSS.escape(part)}"], [data-jcck-path="${CSS.escape(part)}"]`);
    found?.classList.add('jcck-preview-picked');
    if (!found) return;
    // Not scrollIntoView(): that would move the page of the builder too.
    const { top, bottom, height } = found.getBoundingClientRect();
    if (top < 0 || (bottom > innerHeight && height < innerHeight)) scrollBy(0, top - Math.max(16, (innerHeight - height) / 2));
  };

  window.addEventListener('message', ({ origin, source, data }: MessageEvent<PreviewMessage>) => {
    if (origin !== location.origin || source !== builder) return;
    if (data.type === 'jcck-draw') void draw(data);
    if (data.type === 'jcck-show') {
      picked = data;
      void show();
    }
  });

  element.addEventListener('click', (event) => {
    const target = event.target as HTMLElement;
    if (target.closest('a')) event.preventDefault();
    const part = target.closest<HTMLElement>('[data-jcck-path], [data-jcck-key]');
    if (part) say({ type: 'jcck-pick', part: part.dataset.jcckPath ?? part.dataset.jcckKey ?? '' });
  });

  // Nothing leaves this page. Trying to save shows the mistakes, as the real form does.
  element.addEventListener('submit', (event) => {
    event.preventDefault();
    const { form } = shown;
    if (form?.steps.value?.next && !form.steps.value.isFree) form.steps.value.next();
    else if (form) void ready(form).then((isFine) => (isFine ? undefined : refuse(form)));
  });
  for (const name of ['change', 'drop']) {
    element.addEventListener(name, (event) => {
      if (name === 'drop' || (event.target as HTMLInputElement).type === 'file') {
        event.preventDefault();
        event.stopImmediatePropagation();
      }
    }, true);
  }

  say({ type: 'jcck-ready' });
}

function plain(input: InputSchema, isOwn: boolean): InputSchema {
  if (isOwn) return input;
  if (input.is === 'files') return { ...input, props: { ...input.props, files: {}, canSend: true, canLink: false, url: '', send: {}, part: 1 } };
  return PLAIN[input.is] ? { ...input, is: PLAIN[input.is], props: { rows: 6 } } : input;
}

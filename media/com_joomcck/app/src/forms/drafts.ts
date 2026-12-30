// Keeps what is filled in, so that nobody has to type it twice. Where the website keeps no draft, such as for guests,
// people are asked before they leave the page.
import { onMounted, onScopeDispose, ref } from 'vue';
import { post } from './send';
import type { FormState } from './state';
import type { PageSettings } from './types';

const LOOK = 2000;
/** Who types without a break gets a new draft this often. */
const LONGEST = 10_000;
const RETRY = 15_000;
/** What browsers send after the page is gone. */
const LATE = 60_000;

export function useDraft(form: FormState, page: PageSettings) {
  const { draft } = page;
  /** What the server says about the last one: when it was kept. */
  const kept = ref('');
  const isFailed = ref(false);
  // An older draft that waits for a decision is not written over.
  const isOn = draft !== undefined && (!draft.found || draft.found.isOpen);

  let start = '';
  let seen = '';
  let last = '';
  let next = 0;
  let isTouched = false;
  let isOver = false;
  let work: Promise<void> | null = null;

  const answers = (): string => JSON.stringify({ ...form.values, version: undefined });

  function bodyFor(now: string): URLSearchParams {
    // Everything as it was at the start is no draft.
    return new URLSearchParams(now === start && !draft?.found ? { drop: '1' } : { data: JSON.stringify(form.values) });
  }

  async function keep(now: string, isLeaving = false): Promise<void> {
    const answer = await post<string>(page.send, draft!.url, bodyFor(now), { isLeaving });
    const isFirst = kept.value === '';
    const wasFailed = isFailed.value;
    isFailed.value = answer.data === undefined;
    next = Date.now() + (isFailed.value ? RETRY : LONGEST);

    if (isFailed.value) {
      if (!wasFailed) form.message.value = form.text('draftFailed');
      return;
    }

    seen = now;
    kept.value = answer.data ?? '';
    // Once is enough for people who only hear it.
    if (isFirst && kept.value) form.message.value = kept.value;
  }

  async function look(): Promise<void> {
    if (work || isOver || form.isBusy.value) return;
    await form.read();
    const now = answers();

    // Editors and other inputs put things in order when they start. Only what people do counts.
    if (!isTouched) start = seen = now;
    const isPause = now === last;
    last = now;
    if (!isOn || now === seen || Date.now() < next && (isFailed.value || !isPause)) return;

    work = keep(now).finally(() => { work = null; });
    await work;
  }

  const isUnkept = (): boolean => !isOver && isTouched && answers() !== seen;

  function leave(event: BeforeUnloadEvent): void {
    void form.read();
    const isSafe = isOn && !isFailed.value && bodyFor(answers()).toString().length < LATE;
    if (!isOver && (form.waiting.value > 0 || (isUnkept() && !isSafe))) event.preventDefault();
  }

  function touch(): void {
    if (isTouched) return;
    isTouched = true;
    window.addEventListener('beforeunload', leave);
  }

  function hide(): void {
    if (!isOn || document.visibilityState !== 'hidden' || form.isBusy.value) return;
    void form.read();
    if (isUnkept()) void keep(answers(), true);
  }
  // An editor is a page of its own: all that is known is that people went into it.
  const blur = (): void => { if (document.activeElement?.tagName === 'IFRAME' && form.element.contains(document.activeElement)) touch(); };
  const signs = ['pointerdown', 'keydown', 'input', 'change', 'drop'];
  let timer = 0;

  form.isWatched.value = true;

  onMounted(() => {
    start = seen = last = answers();
    timer = window.setInterval(() => void look(), LOOK);
    for (const sign of signs) form.element.addEventListener(sign, touch, { capture: true });
    window.addEventListener('blur', blur);
    document.addEventListener('visibilitychange', hide);
  });
  onScopeDispose(() => {
    window.clearInterval(timer);
    for (const sign of signs) form.element.removeEventListener(sign, touch, { capture: true });
    window.removeEventListener('blur', blur);
    window.removeEventListener('beforeunload', leave);
    document.removeEventListener('visibilitychange', hide);
  });

  return {
    kept, isFailed,
    /** Before the form is sent: a draft that comes later would stay after the record is saved. */
    settled: async (): Promise<void> => { await work; },
    /** After it was saved, people may leave. */
    end: (): void => { isOver = true; },
    /** The browser shows a page again that people left. */
    begin: (): void => { isOver = false; start = seen = answers(); },
    /** Forgets the draft, and shows the form without it. */
    async drop(): Promise<void> {
      isOver = true;
      await work;
      const answer = await post(page.send, draft!.url, new URLSearchParams({ drop: '1' }));

      if (answer.data === undefined) {
        isOver = false;
        form.message.value = form.text('failed');
        return;
      }
      location.replace(draft!.found!.back);
    },
  };
}

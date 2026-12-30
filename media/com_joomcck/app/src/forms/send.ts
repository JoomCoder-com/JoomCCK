import { nextTick } from 'vue';
import type { FormState } from './state';
import type { Answer, Errors, PageSettings } from './types';

/** Lets the inputs finish and checks all answers. Returns whether they can be sent. */
export async function ready(form: FormState, extra = new URLSearchParams()): Promise<boolean> {
  form.dropEmptyRows();
  const late = await form.prepare(extra);
  form.checkAll();
  Object.assign(form.errors, late);
  return Object.keys(form.errors).length === 0;
}

interface How {
  /** Goes on after the page is gone. */
  isLeaving?: boolean;
  /** Is the answer a whole page? Mistakes come as JSON all the same. */
  isPage?: boolean;
}

/** Sends something about a form. Nothing comes back when the server could not be reached. */
export async function post<Data>(target: PageSettings['send'], url: string, body: URLSearchParams, how: How = {}, isAgain = false): Promise<Answer<Data>> {
  for (const [name, value] of Object.entries(target.with)) body.set(name, String(value));

  try {
    const response = await fetch(url, { method: 'POST', body, headers: { 'X-CSRF-Token': target.token }, keepalive: how.isLeaving });
    if (how.isPage && response.ok) return { data: await response.text() as Data };
    const answer = await response.json() as Answer<Data>;

    // The page was open longer than the session: the server gave a new token.
    if (answer.token) target.token = answer.token;
    return answer.token && !isAgain ? await post(target, url, body, how, true) : answer;
  } catch {
    return {};
  }
}

const TARGET = 'input:not([type="hidden"]), select, textarea, button, iframe';

/** Takes people to a question, also when it is in a tab or step that is not open. */
export async function focusOn(form: FormState, path: string): Promise<void> {
  form.reveal(path);
  await nextTick();

  const field = form.element.querySelector(`[data-jcck-path="${CSS.escape(path)}"]`);
  (field?.querySelector<HTMLElement>('[aria-invalid="true"]') ?? field?.querySelector<HTMLElement>(TARGET))?.focus();
}

/** Shows what is wrong, and takes people to the first question they have to look at. */
export async function refuse(form: FormState, found: Errors = {}): Promise<void> {
  Object.assign(form.errors, found);
  form.isRefused.value = true;
  form.message.value = form.text('wrong');
  await nextTick();

  const first = [...form.element.querySelectorAll<HTMLElement>('[data-jcck-path]')]
    .map(({ dataset }) => dataset.jcckPath ?? '')
    .find((path) => path in form.errors && form.isAsked(form.questionOf(path)));

  if (first === undefined) form.element.querySelector<HTMLElement>('jcck-errors [tabindex], .jcck-form-errors')?.focus();
  else await focusOn(form, first);
}

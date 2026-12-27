import { nextTick } from 'vue';
import type { FormState } from './state';
import type { Errors } from './types';

/** Lets the inputs finish and checks all answers. Returns whether they can be sent. */
export async function ready(form: FormState, extra = new URLSearchParams()): Promise<boolean> {
  form.dropEmptyRows();
  const late = await form.prepare(extra);
  form.checkAll();
  Object.assign(form.errors, late);
  return Object.keys(form.errors).length === 0;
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

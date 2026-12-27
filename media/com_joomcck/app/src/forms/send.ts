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

/** Shows what is wrong, and takes people to the first question they have to look at. */
export async function refuse(form: FormState, found: Errors = {}): Promise<void> {
  Object.assign(form.errors, found);
  form.isRefused.value = true;
  form.message.value = form.text('wrong');
  await nextTick();

  const first = [...form.element.querySelectorAll<HTMLElement>('[data-jcck-path]')]
    .find(({ dataset }) => (dataset.jcckPath ?? '') in form.errors && form.isAsked((dataset.jcckPath ?? '').replace(/\.\d+(\..*)?$/, '')));
  const target = first?.querySelector<HTMLElement>('[aria-invalid="true"], input:not([type="hidden"]), select, textarea, button, iframe')
    ?? form.element.querySelector<HTMLElement>('jcck-errors [tabindex], .jcck-form-errors');
  target?.focus();
}

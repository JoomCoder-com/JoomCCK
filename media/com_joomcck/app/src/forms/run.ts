import { createApp } from 'vue';
import FormRoot from './FormRoot.vue';
import { createForm, type FormState } from './state';
import type { PageSettings } from './types';

/** A form on a page that works now, and how to end it. */
export interface Running { form: FormState; stop: () => void }

interface How {
  /** What happens after it was saved. Without it people go to the next page. */
  done?: (saved: unknown) => Promise<void>;
  /** Start of every id, for a second form on the same page. */
  prefix?: string;
}

/** Draws a form in the element PHP made for it, from the data inside. */
export function run(element: HTMLFormElement, { done, prefix }: How = {}): Running | null {
  const data = element.querySelector('script[data-jcck-data]');
  if (!data) return null;

  const page = JSON.parse(data.textContent ?? '{}') as PageSettings;
  if (prefix) page.prefix = prefix;
  const form = createForm(page, element);
  const root = document.createElement('div');
  root.hidden = true;
  element.append(root);
  // The questions say what is wrong, not the browser.
  element.noValidate = true;
  const app = createApp(FormRoot, { form, page, done });
  app.mount(root);
  element.dataset.jcckReady = '';

  return { form, stop: () => { app.unmount(); form.stop(); } };
}

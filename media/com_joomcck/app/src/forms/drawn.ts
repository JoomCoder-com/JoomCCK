import { onMounted, type ShallowRef } from 'vue';
import type { FormState } from './state';

/** What Joomla drew for an input: sent with the form, or in a <template> of the page. */
function contentOf(form: FormState, path: string): DocumentFragment | undefined {
  const html = form.settings.form.drawn?.[path];
  if (html === undefined) return form.element.querySelector<HTMLTemplateElement>(`template[data-jcck-drawn="${CSS.escape(path)}"]`)?.content;

  const template = document.createElement('template');
  template.innerHTML = html;
  return template.content;
}

/** Puts it in its place, and tells Joomla's scripts. */
export function useDrawn(form: FormState, path: string, host: Readonly<ShallowRef<HTMLElement | null>>, ready: (host: HTMLElement) => void): void {
  onMounted(() => {
    const content = contentOf(form, path);
    if (!host.value || !content) return;
    host.value.append(document.importNode(content, true));
    host.value.dispatchEvent(new CustomEvent('joomla:updated', { bubbles: true, cancelable: true }));
    ready(host.value);
  });
}

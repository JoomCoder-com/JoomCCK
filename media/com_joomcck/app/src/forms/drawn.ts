import { onMounted, type ShallowRef } from 'vue';
import type { FormState } from './state';

/** Puts what Joomla drew for this input in its place, and tells Joomla's scripts. */
export function useDrawn(form: FormState, path: string, host: Readonly<ShallowRef<HTMLElement | null>>, ready: (host: HTMLElement) => void): void {
  onMounted(() => {
    const template = form.element.querySelector<HTMLTemplateElement>(`template[data-jcck-drawn="${CSS.escape(path)}"]`);
    if (!host.value || !template) return;
    host.value.append(document.importNode(template.content, true));
    host.value.dispatchEvent(new CustomEvent('joomla:updated', { bubbles: true, cancelable: true }));
    ready(host.value);
  });
}

import { createApp } from 'vue';
import FormRoot from './FormRoot.vue';
import { createForm } from './state';
import type { FormSettings } from './types';

for (const element of document.querySelectorAll<HTMLFormElement>('form[data-jcck-form]')) {
  const data = element.querySelector('script[data-jcck-data]');

  if (data) {
    const form = createForm(JSON.parse(data.textContent ?? '{}') as FormSettings, element);
    const root = document.createElement('div');
    root.hidden = true;
    element.append(root);
    createApp(FormRoot, { form }).mount(root);
    element.dataset.jcckReady = '';
  }
}

import { createApp } from 'vue';
import FormRoot from './FormRoot.vue';
import { createForm } from './state';
import type { PageSettings } from './types';

for (const element of document.querySelectorAll<HTMLFormElement>('form[data-jcck-form]')) {
  const data = element.querySelector('script[data-jcck-data]');

  if (data) {
    const page = JSON.parse(data.textContent ?? '{}') as PageSettings;
    const form = createForm(page, element);
    const root = document.createElement('div');
    root.hidden = true;
    element.append(root);
    createApp(FormRoot, { form, page }).mount(root);
    element.dataset.jcckReady = '';
  }
}

<script setup lang="ts">
// Runs a form. The page around it comes from PHP; every part is put in the place the page has for it.
import { computed, nextTick, provide } from 'vue';
import BlockSlot from './BlockSlot.vue';
import { partFor } from './registry';
import { FORM, type FormState } from './state';
import type { Errors } from './types';

const props = defineProps<{ form: FormState }>();
const { form } = props;
provide(FORM, form);

const place = (name: string, make: (element: HTMLElement) => void): HTMLElement => {
  const found = form.element.querySelector<HTMLElement>(name);
  if (found) return found;
  const element = document.createElement(name);
  make(element);
  return element;
};
const fields = [...form.element.querySelectorAll<HTMLElement>('jcck-field[name]')]
  .map((element) => ({ element, path: element.getAttribute('name') ?? '' }))
  .filter(({ path }, i, all) => path in form.inputs && all.findIndex((other) => other.path === path) === i);
const placed = fields.map(({ path }) => path);
const rest = place('jcck-fields', (element) => form.element.append(element));
const buttons = place('jcck-buttons', (element) => form.element.append(element));
const summary = place('jcck-errors', (element) => form.element.prepend(element));

const part = (name: string) => partFor(name, form.settings.parts[name]);
const fieldPart = part('field');
const summaryPart = part('summary');
const buttonsPart = part('buttons');

/** Messages with no question on the page to stand next to. */
const general = computed(() => Object.entries(form.errors)
  .filter(([path]) => !(path.split('.').slice(0, path.startsWith('fields.') ? 2 : 1).join('.') in form.inputs) || path === 'version')
  .flatMap(([, texts]) => texts));

async function refuse(found: Errors): Promise<void> {
  Object.assign(form.errors, found);
  form.isRefused.value = true;
  form.message.value = form.text('wrong');
  await nextTick();

  const first = [...form.element.querySelectorAll<HTMLElement>('[data-jcck-path]')].find((element) => (element.dataset.jcckPath ?? '') in form.errors);
  const target = first?.querySelector<HTMLElement>('[aria-invalid="true"], input:not([type="hidden"]), select, textarea, button, iframe') ?? summary.querySelector<HTMLElement>('[tabindex]');
  target?.focus();
}

async function send(event: SubmitEvent): Promise<void> {
  event.preventDefault();
  if (form.isBusy.value) return;

  form.isBusy.value = true;
  form.message.value = form.text(form.waiting.value > 0 ? 'fileWait' : 'busy');

  const extra = new URLSearchParams();
  form.dropEmptyRows();
  const late = await form.prepare(extra);
  form.checkAll();

  if (Object.keys(late).length || Object.keys(form.errors).length) {
    form.isBusy.value = false;
    await refuse(late);
    return;
  }

  form.message.value = form.text('busy');
  const answer = await ask(extra);

  if (answer.data) {
    location.assign(answer.data.url);
    return;
  }

  form.isBusy.value = false;
  if (answer.version !== undefined) form.set('version', answer.version);
  await refuse(answer.errors ?? { '': [form.text('failed')] });
}

interface Answer { data?: { id: number; url: string }; errors?: Errors; version?: string; token?: string }

async function ask(extra: URLSearchParams, isAgain = false): Promise<Answer> {
  const { send: target } = form.settings;
  const body = new URLSearchParams(extra);
  for (const [name, value] of Object.entries(target.with)) body.set(name, String(value));
  body.set('data', JSON.stringify(form.values));

  try {
    const response = await fetch(target.url, { method: 'POST', body, headers: { 'X-CSRF-Token': target.token } });
    const answer = await response.json() as Answer;

    // The page was open longer than the session: the server gave a new token.
    if (answer.token) target.token = answer.token;
    return answer.token && !isAgain ? await ask(extra, true) : answer;
  } catch {
    return {};
  }
}

form.element.addEventListener('submit', (event) => void send(event));
// Back from the next page: the browser shows this one as it was left.
window.addEventListener('pageshow', (event) => { if (event.persisted) form.isBusy.value = false; });
</script>

<template>
  <Teleport :to="summary">
    <p class="jcck-unseen" role="status">{{ form.message.value }}</p>
    <component :is="summaryPart" :general="general" />
  </Teleport>
  <Teleport v-for="{ element, path } in fields" :key="path" :to="element">
    <component :is="fieldPart" :path="path" :input="form.inputs[path]" />
  </Teleport>
  <Teleport :to="rest">
    <BlockSlot v-for="(block, i) in form.blocks" :key="block.path ?? i" :block="block" :placed="placed" />
  </Teleport>
  <Teleport :to="buttons">
    <component :is="buttonsPart" :cancel="form.settings.cancel" />
  </Teleport>
</template>

<script setup lang="ts">
// Runs a form. The page around it comes from PHP; every part is put in the place the page has for it.
import { provide } from 'vue';
import BlockSlot from './BlockSlot.vue';
import { partFor } from './registry';
import { ready, refuse } from './send';
import { FORM, type FormState } from './state';
import type { Errors, PageSettings } from './types';

const { form, page } = defineProps<{ form: FormState; page: PageSettings }>();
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

const part = (name: string) => partFor(name, page.parts[name]);
const fieldPart = part('field');
const summaryPart = part('summary');
const buttonsPart = part('buttons');

let movedAt = -500;

async function send(event: SubmitEvent): Promise<void> {
  event.preventDefault();
  if (form.isBusy.value) return;

  // The second click of a double click on "Next" can hit "Save".
  if (event.timeStamp - movedAt < 500) return;

  if (form.steps.value?.next && !form.steps.value.isFree) {
    movedAt = event.timeStamp;
    form.steps.value.next();
    return;
  }

  form.isBusy.value = true;
  form.message.value = form.text(form.waiting.value > 0 ? 'fileWait' : 'busy');

  const extra = new URLSearchParams();
  let isReady: boolean;

  try {
    isReady = await ready(form, extra);
  } catch (error) {
    // An input could not say what is in it: nothing is sent, so nothing is lost.
    form.isBusy.value = false;
    await refuse(form, { '': [form.text('failed')] });
    throw error;
  }

  if (!isReady) {
    form.isBusy.value = false;
    await refuse(form);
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
  await refuse(form, answer.errors ?? { '': [form.text('failed')] });
}

interface Answer { data?: { id: number; url: string }; errors?: Errors; version?: string; token?: string }

async function ask(extra: URLSearchParams, isAgain = false): Promise<Answer> {
  const { send: target } = page;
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
    <component :is="summaryPart" :general="form.general.value" />
  </Teleport>
  <Teleport v-for="{ element, path } in fields" :key="path" :to="element">
    <component :is="fieldPart" :path="path" :input="form.inputs[path]" />
  </Teleport>
  <Teleport :to="rest">
    <BlockSlot v-for="(block, i) in form.blocks" :key="block.path ?? i" :block="block" :placed="placed" />
  </Teleport>
  <Teleport :to="buttons">
    <component :is="buttonsPart" :cancel="page.cancel" />
  </Teleport>
</template>

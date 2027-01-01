<script setup lang="ts">
// Runs a form. The page around it comes from PHP; every part is put in the place the page has for it.
import { provide, ref } from 'vue';
import BlockSlot from './BlockSlot.vue';
import PreviewDialog from './PreviewDialog.vue';
import { partFor } from './registry';
import { useDraft } from './drafts';
import { post, ready, refuse } from './send';
import { FORM, type FormState } from './state';
import type { PageSettings } from './types';

const { form, page, done } = defineProps<{
  form: FormState;
  page: PageSettings;
  /** For a form that is only a part of its page: what happens after it was saved. Without it people go to the next page. */
  done?: (saved: unknown) => Promise<void>;
}>();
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
const summary = place('jcck-errors', (element) => form.element.prepend(element));
// A layout that has a place for them decides. Otherwise it is a setting of the form.
const buttons = [...form.element.querySelectorAll<HTMLElement>('jcck-buttons')];
if (!buttons.length) {
  const make = (): HTMLElement => buttons[buttons.push(document.createElement('jcck-buttons')) - 1];
  if (page.place === 'above' || page.place === 'both') summary.after(make());
  if (page.place !== 'above') form.element.append(make());
}

const part = (name: string) => partFor(name, page.parts[name]);
const fieldPart = part('field');
const summaryPart = part('summary');
const buttonsPart = part('buttons');
const draftPart = part('draft');
const draft = useDraft(form, page);
const { kept, isFailed } = draft;

let movedAt = -500;
/** What a button that is not one of the form itself wants. */
let wish = '';

function sendFor(then: string): void {
  wish = then;
  form.element.requestSubmit();
}

async function send(event: SubmitEvent): Promise<void> {
  event.preventDefault();
  const then = wish || ((event.submitter as HTMLButtonElement | null)?.value ?? '');
  wish = '';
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
  await draft.settled();
  extra.set('data', JSON.stringify(form.values));
  if (then !== '' && then !== 'save') extra.set('then', then);
  const answer = await post<{ id: number; url: string }>(page.send, page.send.url, extra);

  if (answer.data) {
    draft.end();
    if (done) await done(answer.data);
    else location.assign(answer.data.url);
    return;
  }

  form.isBusy.value = false;
  if (answer.version !== undefined) form.set('version', answer.version);
  await refuse(form, answer.errors ?? { '': [form.text('failed')] });
}

/** The page of the record as it would be, or '' while nobody looks at it. */
const preview = ref('');

async function look(): Promise<void> {
  if (form.isBusy.value) return;
  form.isBusy.value = true;
  form.message.value = form.text(form.waiting.value > 0 ? 'fileWait' : 'busy');

  const extra = new URLSearchParams();
  try {
    await form.prepare(extra, true);
    extra.set('data', JSON.stringify(form.values));
    const answer = await post<string>(page.send, page.preview!, extra, { isPage: true });
    form.message.value = '';
    if (answer.data !== undefined) preview.value = answer.data;
    else await refuse(form, answer.errors ?? { '': [form.text('failed')] });
  } finally {
    form.isBusy.value = false;
  }
}

form.element.addEventListener('submit', (event) => void send(event));
// Back from the next page: the browser shows this one as it was left.
window.addEventListener('pageshow', (event) => {
  if (!event.persisted) return;
  form.isBusy.value = false;
  draft.begin();
});
</script>

<template>
  <Teleport v-if="page.preview" :to="form.element">
    <PreviewDialog v-model="preview" />
  </Teleport>
  <Teleport :to="summary">
    <p class="jcck-unseen" role="status">{{ form.message.value }}</p>
    <component :is="draftPart" v-if="page.draft?.found" :found="page.draft.found" :drop="draft.drop" />
    <component :is="summaryPart" :general="form.general.value" />
  </Teleport>
  <Teleport v-for="{ element, path } in fields" :key="path" :to="element">
    <component :is="fieldPart" :path="path" :input="form.inputs[path]" />
  </Teleport>
  <Teleport :to="rest">
    <BlockSlot v-for="(block, i) in form.blocks" :key="block.path ?? i" :block="block" :placed="placed" />
  </Teleport>
  <Teleport v-for="(element, i) in buttons" :key="`buttons-${i}`" :to="element">
    <component :is="buttonsPart" :cancel="page.cancel" :preview="page.preview ? look : null" :buttons="page.buttons" :send="sendFor" />
    <p v-if="(isFailed || kept) && i === buttons.length - 1" class="jcck-draft-kept" :class="{ 'jcck-draft-failed': isFailed }">{{ isFailed ? form.text('draftFailed') : kept }}</p>
  </Teleport>
</template>

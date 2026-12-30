<script setup lang="ts">
// One question about a record, asked where people read the answer.
import { nextTick, onMounted, onScopeDispose, ref, shallowRef, useId, useTemplateRef } from 'vue';
import FormRoot from './FormRoot.vue';
import { focusOn } from './send';
import { createForm, type FormState } from './state';
import type { Question, Saved } from './types';

const { question, whole } = defineProps<{
  question: Question;
  /** The address of the form with all questions. */
  whole: string;
  /** Runs after it was saved, before the dialog closes. */
  done: (saved: Saved) => Promise<void>;
}>();
const emit = defineEmits<{ close: [] }>();

const dialog = useTemplateRef<HTMLDialogElement>('dialog');
const element = useTemplateRef<HTMLFormElement>('element');
const form = shallowRef<FormState | null>(null);
const title = useId();
const isWarned = ref(false);
let start = '';

const answer = (): string => JSON.stringify(form.value?.get(question.path) ?? null);

onMounted(async () => {
  form.value = createForm(question.page, element.value!);
  start = answer();
  await nextTick();
  dialog.value?.showModal();
  await focusOn(form.value, question.path);
});
onScopeDispose(() => form.value?.stop());

/** Escape closes it. What somebody typed is only given up when they press it again. */
function cancel(event: Event): void {
  if (isWarned.value || answer() === start) return;
  event.preventDefault();
  isWarned.value = true;
}

/** Cancel is a link, also in buttons somebody made: here it stays on the page. */
function press(event: MouseEvent): void {
  const link = (event.target as Element).closest<HTMLAnchorElement>('a[href]');
  if (link?.getAttribute('href') !== question.page.cancel) return;
  event.preventDefault();
  dialog.value?.close();
}
</script>

<template>
  <dialog ref="dialog" class="jcck-change-dialog" :aria-labelledby="title" @cancel="cancel" @click="press" @close="emit('close')">
    <h2 :id="title">{{ question.title }}</h2>
    <p v-if="question.note" class="jcck-change-note">{{ question.note }}</p>
    <form ref="element" class="jcck-form" novalidate />
    <FormRoot v-if="form" :form="form" :page="question.page" :done="async (saved) => { await done(saved as Saved); dialog?.close(); }" />
    <p class="jcck-change-more" role="alert"><template v-if="isWarned">{{ question.unsaved }}</template></p>
    <p class="jcck-change-more"><a :href="whole">{{ question.more }}</a></p>
  </dialog>
</template>

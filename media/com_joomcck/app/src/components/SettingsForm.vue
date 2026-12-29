<script setup lang="ts">
// The settings of an App, a content type, a field or a category, with the parts of the public forms.
import { computed, onMounted, ref, shallowRef, useTemplateRef, watch } from 'vue';
import { isEmpty, wrongIn } from '../forms/rules';
import { ready, refuse } from '../forms/send';
import { createForm, type FormState } from '../forms/state';
import type { FormSchema } from '../forms/types';
import { type ApiError, formTexts, t } from '../lib/api';
import { useUnsaved } from '../lib/unsaved';
import SettingsBlocks from './SettingsBlocks.vue';

const props = defineProps<{
  /** Its own on the page: every id starts with it. */
  name: string;
  form: FormSchema;
  save: (values: Record<string, unknown>) => Promise<void>;
  cancel?: () => void;
  heading?: number;
  /** With a list of its parts to jump to. */
  hasList?: boolean;
  /** Told about every change, for a preview, and whether the server would take the answers. */
  changed?: (values: Record<string, unknown>, isFine: boolean) => void;
}>();

const element = useTemplateRef<HTMLFormElement>('element');
const state = shallowRef<FormState>();
const turn = ref(0);
const isBusy = ref(false);
const isSaved = ref(false);
let saved = '';
const now = (): string => JSON.stringify(state.value?.values);
useUnsaved(() => now() !== saved);

const boxes = computed(() => (state.value?.blocks ?? [])
  .map((block, i) => ({ id: state.value!.id(`box-${i}`), title: String(block.props?.title ?? ''), isShown: state.value!.isMet(block.when) }))
  .filter(({ title, isShown }) => title && isShown));

function start(): void {
  state.value = createForm({ form: props.form, prefix: `jcck-${props.name}`, heading: props.heading ?? 3, parts: {}, scripts: {}, texts: formTexts() }, element.value!);
  turn.value += 1;
  saved = now();
}
onMounted(start);
if (props.changed) watch(now, () => {
  const form = state.value;
  if (form) props.changed!(form.values, Object.entries(form.inputs).every(([path, input]) => (isEmpty(form.get(path)) ? !form.isRequired(input) : wrongIn(input, form.get(path)) === null)));
});
watch(() => props.form, start);

function go(id: string): void {
  const title = document.getElementById(id)?.querySelector<HTMLElement>('.jcck-form-title');
  title?.setAttribute('tabindex', '-1');
  title?.focus({ preventScroll: true });
  title?.scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
}

async function submit(): Promise<void> {
  const form = state.value;
  if (isBusy.value || !form) return;

  isBusy.value = true;
  isSaved.value = false;

  try {
    if (!await ready(form)) {
      await refuse(form);
      return;
    }

    form.isRefused.value = false;
    // Saving can open another page, which is no reason to ask.
    const last = saved;
    saved = now();
    await props.save(form.values).catch((reason) => {
      saved = last;
      throw reason;
    });
    isSaved.value = true;
  } catch (reason) {
    const { errors, messages, message } = reason as ApiError;
    await refuse(form, Object.keys(errors ?? {}).length ? errors : { '': messages?.length ? messages : [message] });
  } finally {
    isBusy.value = false;
  }
}
</script>

<template>
  <div class="jcck-settings">
    <div class="jcck-settings-columns" :class="{ 'jcck-settings-listed': hasList }">
      <nav v-if="hasList" class="jcck-settings-list" :aria-label="t('ON_THIS_PAGE')">
        <ul><li v-for="box in boxes" :key="box.id"><button type="button" @click="go(box.id)">{{ box.title }}</button></li></ul>
      </nav>
      <form ref="element" class="jcck-form" novalidate @submit.prevent="submit" @input="isSaved = false" @change="isSaved = false">
        <SettingsBlocks v-if="state" :key="turn" :form="state" />
        <div class="jcck-savebar">
          <button type="submit" class="jcck-btn jcck-btn-primary" :aria-disabled="isBusy || undefined">{{ t(isBusy ? 'SAVING' : 'SAVE') }}</button>
          <button v-if="cancel" type="button" class="jcck-btn" @click="cancel">{{ t('CANCEL') }}</button>
          <span role="status" class="jcck-saved">{{ isSaved ? t('SAVED') : '' }}</span>
        </div>
      </form>
    </div>
  </div>
</template>

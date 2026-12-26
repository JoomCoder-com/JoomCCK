<script setup lang="ts">
import { ref, useId, watch } from 'vue';
import { ApiError, t } from '../lib/api';
import { initialValues, isShown, nested, readHtmlField, type FormValues, type SchemaSet } from '../lib/form';

const props = defineProps<{ sets: SchemaSet[]; save: (values: Record<string, unknown>) => Promise<void>; cancel?: () => void }>();

const uid = useId();
const values = ref<FormValues>(initialValues(props.sets));
const errors = ref<string[]>([]);
const busy = ref(false);
const done = ref(false);
const root = ref<HTMLElement>();

watch(() => props.sets, (sets) => { values.value = initialValues(sets); });

async function submit(): Promise<void> {
  if (busy.value) return;

  busy.value = true;
  done.value = false;
  errors.value = [];

  const all = { ...values.value };

  for (const field of props.sets.flatMap((set) => set.fields)) {
    if (field.type === 'html') delete all[field.path];
  }

  for (const holder of root.value?.querySelectorAll<HTMLElement>('[data-html-field]') ?? []) {
    Object.assign(all, readHtmlField(holder));
  }

  try {
    await props.save(nested(all));
    done.value = true;
  } catch (reason) {
    const error = reason as ApiError;
    errors.value = error.messages?.length ? error.messages : [error.message];
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <form ref="root" novalidate @submit.prevent="submit">
    <div v-if="errors.length" role="alert" class="jcck-alert">
      <p v-for="message in errors" :key="message" class="jcck:m-0">{{ message }}</p>
    </div>

    <section v-for="set in sets" v-show="isShown(set.showon, values)" :key="set.name" class="jcck-panel">
      <h3 class="jcck-panel-title">{{ set.label }}</h3>
      <div class="jcck:grid jcck:gap-4 jcck:md:grid-cols-2">
        <div v-for="field in set.fields" v-show="isShown(field.showon, values)" :key="field.path" :class="{ 'jcck:md:col-span-2': field.type === 'textarea' || field.type === 'html' }">
          <label v-if="!field.toggle" :for="field.inputId ?? `${uid}-${field.path}`" class="jcck-label">
            {{ field.label }}<span v-if="field.required" aria-hidden="true" class="jcck:text-rose-600"> *</span>
          </label>

          <label v-if="field.toggle" class="jcck:flex jcck:cursor-pointer jcck:items-center jcck:gap-3 jcck:py-1">
            <input
              type="checkbox" role="switch" class="jcck-switch" :checked="values[field.path] === '1'"
              :aria-describedby="field.description ? `${uid}-${field.path}-help` : undefined"
              @change="values[field.path] = ($event.target as HTMLInputElement).checked ? '1' : '0'"
            >
            <span class="jcck:text-sm jcck:font-medium">{{ field.label }}</span>
          </label>

          <div v-else-if="field.type === 'select' && field.multiple" class="jcck:flex jcck:gap-x-5 jcck:gap-y-2" :class="(field.options?.length ?? 0) > 12 ? 'jcck:max-h-72 jcck:flex-col jcck:overflow-y-auto' : 'jcck:flex-wrap'" role="group" :aria-label="field.label">
            <label v-for="option in field.options" :key="option.value" class="jcck:flex jcck:items-center jcck:gap-2 jcck:text-sm">
              <input v-model="values[field.path]" type="checkbox" :value="option.value"> {{ option.label }}
            </label>
            <span v-if="!field.options?.length" class="jcck-help">{{ t('NOTHING_YET') }}</span>
          </div>

          <select v-else-if="field.type === 'select'" :id="`${uid}-${field.path}`" v-model="values[field.path]" class="jcck-input">
            <option v-for="option in field.options" :key="option.value" :value="option.value">{{ option.label }}</option>
          </select>

          <textarea v-else-if="field.type === 'textarea'" :id="`${uid}-${field.path}`" v-model="(values[field.path] as string)" class="jcck-input" :rows="field.rows" :required="field.required" />

          <!-- Made by Joomla's own form class on the server, for field types this app does not draw. -->
          <!-- eslint-disable-next-line vue/no-v-html -->
          <div v-else-if="field.type === 'html'" data-html-field v-html="field.html" />

          <input v-else :id="`${uid}-${field.path}`" v-model="values[field.path]" class="jcck-input" :type="field.type" :required="field.required">

          <p v-if="field.description" :id="`${uid}-${field.path}-help`" class="jcck-help">{{ field.description }}</p>
        </div>
      </div>
    </section>

    <div class="jcck:flex jcck:items-center jcck:gap-3">
      <button type="submit" class="jcck-btn jcck-btn-primary" :disabled="busy">{{ busy ? t('SAVING') : t('SAVE') }}</button>
      <button v-if="cancel" type="button" class="jcck-btn" @click="cancel">{{ t('CANCEL') }}</button>
      <span role="status" class="jcck:text-sm jcck:text-emerald-700 jcck:dark:text-emerald-300">{{ done ? t('SAVED') : '' }}</span>
    </div>
  </form>
</template>

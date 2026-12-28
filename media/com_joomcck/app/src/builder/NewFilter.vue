<script setup lang="ts">
// One filter that looks in several fields. Only fields with the same kind of filter can share one.
import { computed, ref } from 'vue';
import { t } from '../lib/api';

const { fields, make } = defineProps<{ fields: { name: string; label: string; kind: string }[]; make: (names: string[]) => Promise<void> }>();
const names = ref<string[]>([]);
const isBusy = ref(false);
const problem = ref('');
const details = ref<HTMLDetailsElement>();

const kind = computed(() => fields.find(({ name }) => name === names.value[0])?.kind);
/** Those that nothing fits to are not there at all. */
const possible = computed(() => fields.filter((field) => fields.some((other) => other !== field && other.kind === field.kind)));

async function add(): Promise<void> {
  if (isBusy.value || names.value.length < 2) return;
  isBusy.value = true;
  problem.value = '';

  try {
    // In the order of the list, so that the same fields are always the same filter.
    await make(fields.map(({ name }) => name).filter((name) => names.value.includes(name)));
    names.value = [];
    if (details.value) details.value.open = false;
  } catch (reason) {
    problem.value = (reason as Error).message;
  } finally {
    isBusy.value = false;
  }
}
</script>

<template>
  <details v-if="possible.length" ref="details" class="jcck-panel jcck-form-who jcck:mt-5">
    <summary>{{ t('COMBINE') }}</summary>
    <form class="jcck:pt-3" @submit.prevent="add">
      <fieldset class="jcck:m-0 jcck:border-0 jcck:p-0" aria-describedby="jcck-combine-help">
        <legend class="jcck-unseen">{{ t('FIELDS') }}</legend>
        <p id="jcck-combine-help" class="jcck-help jcck:mb-3!">{{ t('COMBINE_HELP') }}</p>
        <label v-for="field in possible" :key="field.name" class="jcck:flex jcck:items-center jcck:gap-2 jcck:py-1.5">
          <input v-model="names" type="checkbox" :value="field.name" :disabled="kind !== undefined && kind !== field.kind"> {{ field.label }}
        </label>
      </fieldset>
      <p v-if="problem" role="alert" class="jcck-error">{{ problem }}</p>
      <button type="submit" class="jcck-btn jcck:mt-3" :disabled="names.length < 2">{{ t('COMBINE_ADD') }}</button>
    </form>
  </details>
</template>

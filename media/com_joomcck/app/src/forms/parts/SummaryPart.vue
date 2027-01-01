<script setup lang="ts">
import { computed } from 'vue';
import { focusOn } from '../send';
import { useForm } from '../state';

defineProps<{ general: string[] }>();
const form = useForm();

/** The questions with a message, in the order of the form, as links to them. */
const wrong = computed(() => Object.keys(form.inputs).flatMap((name) => (!form.isAsked(name) ? [] : Object.keys(form.errors)
  .filter((path) => path === name || path.startsWith(`${name}.`))
  .map((path) => ({ path, label: labelOf(name, path) })))));

/** One in a row is named together with the question it belongs to, and with its number when there are several rows. */
function labelOf(name: string, path: string): string {
  const label = form.inputs[name].label ?? name;
  if (path === name) return label;
  const row = Number.parseInt(path.slice(name.length + 1), 10);
  const hasMore = (form.get(name) as unknown[] | undefined)?.length! > 1;
  return [hasMore ? `${label}, ${form.text('entry', row + 1)}` : label, form.inputAt(path)?.label].filter(Boolean).join(': ');
}
</script>

<template>
  <div v-if="form.isRefused.value && (general.length || wrong.length)" class="jcck-form-errors" tabindex="-1">
    <p v-for="text in general" :key="text">{{ text }}</p>
    <template v-if="wrong.length">
      <p>{{ form.text('wrong') }}</p>
      <ul><li v-for="{ path, label } in wrong" :key="path"><a :href="`#${form.id(path)}`" @click.prevent="focusOn(form, path)">{{ label }}</a></li></ul>
    </template>
  </div>
</template>

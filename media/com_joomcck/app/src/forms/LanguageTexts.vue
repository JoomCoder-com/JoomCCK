<script setup lang="ts">
// The same text in the other languages of the website, closed until somebody wants them.
import { computed, ref } from 'vue';
import FieldPart from './parts/FieldPart.vue';
import { isEmpty } from './rules';
import { useForm } from './state';
import type { InputSchema } from './types';

const props = defineProps<{ path: string; input: InputSchema }>();
const form = useForm();
const isOpen = ref(false);
const paths = computed(() => props.input.languages ?? []);
const written = computed(() => paths.value.filter((path) => !isEmpty(form.get(path))).length);
/** People see what they get while it is empty. Lines with values have a form of their own, which the help explains. */
const inputs = computed(() => {
  const text = form.get(props.path);
  return paths.value.map((path) => {
    const input = form.inputAt(path)!;
    return { path, input: typeof text === 'string' && !input.help ? { ...input, placeholder: text } : input };
  });
});

form.onReveal((_question, path) => { if (paths.value.includes(path)) isOpen.value = true; });
</script>

<template>
  <details class="jcck-languages" :open="isOpen" @toggle="isOpen = ($event.target as HTMLDetailsElement).open">
    <summary>{{ form.text('languages') }} <small>{{ form.text('languagesWritten', written, paths.length) }}</small></summary>
    <FieldPart v-for="one in inputs" :key="one.path" :path="one.path" :input="one.input" />
  </details>
</template>

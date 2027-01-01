<script setup lang="ts">
// The element people fill in, whichever component draws it.
import { computed } from 'vue';
import { lookOf, useField } from './field';
import { inputFor } from './registry';
import type { InputSchema } from './types';

const props = defineProps<{ path: string; input: InputSchema }>();
const { form, value, attrs, locked, leave } = useField(props);
/** In every row the same: "people.*.name". */
const component = computed(() => inputFor(props.input.is, form.settings.scripts[props.path.replace(/\.\d+\./g, '.*.')]));
/** With the options that can be chosen now. It keeps the look it has with all of them. */
const input = computed<InputSchema>(() => {
  const options = form.left(props.path);
  return options ? { ...props.input, options, props: { ...props.input.props, look: lookOf(props.input) } } : props.input;
});
</script>

<template>
  <!-- This way every input is locked, also one that doesn't know about it. It has no name, so it says nothing. -->
  <fieldset class="jcck-lock" role="none" :disabled="locked">
    <component :is="component" v-model="value" :path="path" :input="input" :attrs="attrs" @blur="leave" />
  </fieldset>
</template>

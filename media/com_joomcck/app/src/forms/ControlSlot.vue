<script setup lang="ts">
// The element people fill in, whichever component draws it.
import { computed } from 'vue';
import { useField } from './field';
import { inputFor } from './registry';
import type { InputSchema } from './types';

const props = defineProps<{ path: string; input: InputSchema }>();
const { form, value, attrs, leave } = useField(props);
const component = computed(() => inputFor(props.input.is, form.settings.scripts[props.path]));
</script>

<template>
  <component :is="component" v-model="value" :path="path" :input="input" :attrs="attrs" @blur="leave" />
</template>

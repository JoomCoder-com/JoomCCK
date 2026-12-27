<script setup lang="ts">
import { computed } from 'vue';
import type { InputProps } from '../field';
import SearchBox from './SearchBox.vue';

const props = defineProps<InputProps>();
const emit = defineEmits<{ 'update:modelValue': [value: string[]]; blur: [] }>();
const chosen = computed<string[]>(() => [props.modelValue ?? []].flat().map(String));
const options = computed(() => ((props.input.props?.offered ?? []) as string[]).map((word) => ({ value: word, text: word })));
</script>

<template>
  <SearchBox :input="input" :attrs="attrs" :options="options" :chosen="chosen" @choose="emit('update:modelValue', $event)" @blur="emit('blur')" />
</template>

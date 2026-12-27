<script setup lang="ts">
import { computed } from 'vue';
import type { InputProps } from '../field';
import TextCounter from './TextCounter.vue';

const props = defineProps<InputProps>();
const emit = defineEmits<{ 'update:modelValue': [value: string]; blur: [] }>();
const type = computed(() => ({ email: 'email', link: 'url' })[props.input.is] ?? 'text');
</script>

<template>
  <input
    v-bind="attrs" class="jcck-control" :type="type" :value="modelValue ?? ''" :placeholder="input.placeholder"
    @input="emit('update:modelValue', ($event.target as HTMLInputElement).value)" @blur="emit('blur')"
  >
  <TextCounter :input="input" :value="modelValue" />
</template>

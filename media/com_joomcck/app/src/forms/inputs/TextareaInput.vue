<script setup lang="ts">
import type { InputProps } from '../field';
import TextCounter from './TextCounter.vue';

defineProps<InputProps>();
const emit = defineEmits<{ 'update:modelValue': [value: string]; blur: [] }>();
</script>

<template>
  <textarea
    v-bind="attrs" class="jcck-control" :rows="Number(input.props?.rows ?? 5)" :value="modelValue ?? ''" :placeholder="input.placeholder"
    @input="emit('update:modelValue', ($event.target as HTMLTextAreaElement).value)" @blur="emit('blur')"
  />
  <TextCounter :input="input" :value="modelValue" />
</template>

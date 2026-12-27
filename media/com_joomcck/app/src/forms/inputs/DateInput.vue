<script setup lang="ts">
import type { InputProps } from '../field';

defineProps<InputProps>();
const emit = defineEmits<{ 'update:modelValue': [value: string]; blur: [] }>();
</script>

<template>
  <input
    v-bind="attrs" class="jcck-control jcck-control-date" :type="input.props?.time ? 'datetime-local' : 'date'" :value="modelValue ?? ''"
    @input="emit('update:modelValue', ($event.target as HTMLInputElement).value)" @blur="emit('blur')"
  >
</template>

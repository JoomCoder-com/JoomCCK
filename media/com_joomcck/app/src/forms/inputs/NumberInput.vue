<script setup lang="ts">
// A text box: the number box of browsers drops what it does not understand, such as 9,50, without a word.
import type { InputProps } from '../field';

const props = defineProps<InputProps>();
const emit = defineEmits<{ 'update:modelValue': [value: string]; blur: [] }>();
const near = (side: string): string => String(props.input.props?.[side] ?? '');
const described = (): string | undefined => [...['before', 'after'].filter(near).map((side) => `${props.attrs.id}-${side}`), props.attrs['aria-describedby']].filter(Boolean).join(' ') || undefined;
</script>

<template>
  <span class="jcck-with">
    <span v-if="near('before')" :id="`${attrs.id}-before`" class="jcck-with-text">{{ near('before') }}</span>
    <input
      v-bind="attrs" class="jcck-control" type="text" :inputmode="input.props?.decimals ? 'decimal' : 'numeric'" autocomplete="off" :aria-describedby="described()"
      :value="modelValue ?? ''" :placeholder="input.placeholder" @input="emit('update:modelValue', ($event.target as HTMLInputElement).value)" @blur="emit('blur')"
    >
    <span v-if="near('after')" :id="`${attrs.id}-after`" class="jcck-with-text">{{ near('after') }}</span>
  </span>
</template>

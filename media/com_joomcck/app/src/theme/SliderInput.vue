<script setup lang="ts">
// A size to slide or to write. Empty means like the theme below.
import { computed, inject, useTemplateRef } from 'vue';
import type { InputProps } from '../forms/field';
import { t } from '../lib/api';
import { LOOK } from './look';

const props = defineProps<InputProps>();
const emit = defineEmits<{ 'update:modelValue': [value: string]; blur: [] }>();
const look = inject(LOOK)!;
const text = useTemplateRef<HTMLInputElement>('text');
const option = (name: string): number => Number(props.input.props?.[name] ?? 0);
const base = computed(() => look.value.base[String(props.input.props?.name)]?.[0] ?? '');
const value = computed(() => String(props.modelValue || base.value));
/** "24px" is 1.5 rem on the slider. */
const place = computed(() => (Number.parseFloat(value.value) || 0) / (value.value.endsWith('px') ? 16 : 1));
/** The button is gone afterwards, so the keyboard goes to what it was about. */
function reset(): void {
  emit('update:modelValue', '');
  emit('blur');
  text.value?.focus();
}
</script>

<template>
  <span class="jcck-theme-value">
    <input
      v-bind="attrs" type="range" :min="option('min')" :max="option('max')" :step="option('step')" :value="place" :aria-valuetext="value"
      @input="emit('update:modelValue', `${($event.target as HTMLInputElement).value}rem`)" @blur="emit('blur')"
    >
    <input
      ref="text" class="jcck-control jcck-theme-size" type="text" spellcheck="false" autocomplete="off" :disabled="Boolean(attrs.disabled)" :value="modelValue ?? ''" :placeholder="base" :aria-label="t('WRITE_SIZE', input.label ?? '')"
      :aria-invalid="attrs['aria-invalid'] as 'true' | undefined" @input="emit('update:modelValue', ($event.target as HTMLInputElement).value)" @blur="emit('blur')"
    >
    <button type="button" class="jcck-icon-btn" :class="{ 'jcck-theme-same': !modelValue }" :title="t('LIKE_BASE')" :aria-label="t('LIKE_BASE_X', input.label ?? '')" @click="reset">&#8634;</button>
  </span>
</template>

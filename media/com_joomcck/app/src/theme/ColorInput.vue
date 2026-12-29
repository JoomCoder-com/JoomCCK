<script setup lang="ts">
// A colour to pick or to write. Empty means like the theme below, which is what the box then shows.
import { computed, inject, useTemplateRef } from 'vue';
import type { InputProps } from '../forms/field';
import { t } from '../lib/api';
import { LOOK } from './look';

const props = defineProps<InputProps>();
const emit = defineEmits<{ 'update:modelValue': [value: string]; blur: [] }>();
const look = inject(LOOK)!;
const text = useTemplateRef<HTMLInputElement>('text');
const name = computed(() => String(props.input.props?.name));
const scheme = computed(() => String(props.input.props?.scheme));
/** What it is on the page in the end. Of an empty one that is the colour of the theme below, whatever that says. */
const shown = computed(() => look.value.colors[`${name.value}.${scheme.value}`] ?? '');
/** The button is gone afterwards, so the keyboard goes to what it was about. */
function reset(): void {
  emit('update:modelValue', '');
  emit('blur');
  text.value?.focus();
}
</script>

<template>
  <span class="jcck-theme-value">
    <input class="jcck-swatch" type="color" :value="shown || '#ffffff'" :aria-label="t('PICK_COLOR', input.label ?? '')" @input="emit('update:modelValue', ($event.target as HTMLInputElement).value)" @change="emit('blur')">
    <input
      ref="text" v-bind="attrs" class="jcck-control" type="text" spellcheck="false" autocomplete="off" :value="modelValue ?? ''" :placeholder="shown"
      @input="emit('update:modelValue', ($event.target as HTMLInputElement).value)" @blur="emit('blur')"
    >
    <button type="button" class="jcck-icon-btn" :class="{ 'jcck-theme-same': !modelValue }" :title="t('LIKE_BASE')" :aria-label="t('LIKE_BASE_X', input.label ?? '')" @click="reset">&#8634;</button>
  </span>
</template>

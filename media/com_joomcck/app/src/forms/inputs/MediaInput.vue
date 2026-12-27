<script setup lang="ts">
// Joomla's media manager, with a text for people who do not see the picture.
import { computed, useTemplateRef } from 'vue';
import { useDrawn } from '../drawn';
import type { InputProps } from '../field';
import { useForm } from '../state';

const props = defineProps<InputProps>();
const emit = defineEmits<{ 'update:modelValue': [value: Record<string, string>] }>();
const form = useForm();
const host = useTemplateRef<HTMLElement>('host');
const value = computed(() => ({ imagefile: '', alt_text: '', ...(props.modelValue as Record<string, string> | undefined) }));
const change = (part: Record<string, string>): void => emit('update:modelValue', { ...value.value, ...part });

useDrawn(form, props.path, host, (element) => {
  const input = element.querySelector<HTMLInputElement>('input');
  if (!input) return;
  // The picker tells about a new picture with this event, and gives its input a name of Joomla's form.
  input.removeAttribute('name');
  input.setAttribute('aria-label', props.input.label ?? '');
  element.addEventListener('change', () => change({ imagefile: input.value }));
  form.beforeSend(props.path, () => { if (input.value !== value.value.imagefile) change({ imagefile: input.value }); });
});
</script>

<template>
  <div ref="host" />
  <label class="jcck-label jcck-label-small" :for="`${attrs.id}-alt`">{{ form.text('alt') }}</label>
  <input :id="`${attrs.id}-alt`" class="jcck-control" type="text" maxlength="190" :value="value.alt_text" @input="change({ alt_text: ($event.target as HTMLInputElement).value })">
</template>

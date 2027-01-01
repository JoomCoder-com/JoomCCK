<script setup lang="ts">
// Joomla's media manager. The answer is the address of the picture, or with "alt" also a text for people who do not see it.
import { computed, useTemplateRef } from 'vue';
import { useDrawn } from '../drawn';
import type { InputProps } from '../field';
import { useForm } from '../state';

const props = defineProps<InputProps>();
const emit = defineEmits<{ 'update:modelValue': [value: string | Record<string, string>]; blur: [] }>();
const form = useForm();
const host = useTemplateRef<HTMLElement>('host');
const hasText = props.input.props?.alt === true;
const value = computed<Record<string, string>>(() => ({ imagefile: '', alt_text: '', ...(hasText ? props.modelValue : { imagefile: props.modelValue ?? '' }) }));

function change(part: Record<string, string>): void {
  const answer = { ...value.value, ...part };
  emit('update:modelValue', hasText ? answer : answer.imagefile);
}

useDrawn(form, props.path, host, (element) => {
  const input = element.querySelector<HTMLInputElement>('input');
  if (!input) return;
  // The picker tells about a new picture with this event, and gives its input a name of Joomla's form.
  input.removeAttribute('name');
  input.setAttribute('aria-label', props.input.label ?? '');
  element.addEventListener('change', () => change({ imagefile: input.value }));
  form.beforeSend(props.path, () => { if (input.value !== value.value.imagefile) change({ imagefile: input.value }); }, true);
});
</script>

<template>
  <div ref="host" />
  <template v-if="hasText">
    <label class="jcck-label jcck-label-small" :for="`${attrs.id}-alt`">{{ form.text('alt') }}</label>
    <input :id="`${attrs.id}-alt`" class="jcck-control" type="text" maxlength="190" :value="value.alt_text" @input="change({ alt_text: ($event.target as HTMLInputElement).value })">
  </template>
</template>

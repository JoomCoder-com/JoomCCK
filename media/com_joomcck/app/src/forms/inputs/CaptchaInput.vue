<script setup lang="ts">
// The captcha plugin of the site. Whatever it adds to the page is sent the way it expects.
import { useTemplateRef, watch } from 'vue';
import { useDrawn } from '../drawn';
import type { InputProps } from '../field';
import { useForm } from '../state';

const props = defineProps<InputProps>();
const form = useForm();
const host = useTemplateRef<HTMLElement>('host');

useDrawn(form, props.path, host, (element) => {
  form.beforeSend(props.path, (extra) => {
    for (const input of element.querySelectorAll<HTMLInputElement | HTMLTextAreaElement>('[name]')) extra.set(input.name, input.value);
  });
});

// An answer only counts once, so a new one is needed after every try.
watch(() => form.isBusy.value, (isBusy) => {
  if (isBusy) return;
  const known = window as unknown as Record<string, { reset?: () => void } | undefined>;
  for (const name of ['grecaptcha', 'hcaptcha', 'turnstile']) {
    try { known[name]?.reset?.(); } catch { /* Not on this page. */ }
  }
});
</script>

<template>
  <div ref="host" />
</template>

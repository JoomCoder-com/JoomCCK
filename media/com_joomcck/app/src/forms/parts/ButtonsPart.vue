<script setup lang="ts">
import { useForm } from '../state';

defineProps<{ cancel: string }>();
const form = useForm();
</script>

<template>
  <div class="jcck-actions">
    <button class="jcck-button jcck-button-primary" type="submit" :aria-disabled="form.isBusy.value || undefined">{{ form.text(form.isBusy.value ? 'busy' : 'save') }}</button>
    <a v-if="cancel" class="jcck-button" :href="cancel">{{ form.text('cancel') }}</a>
  </div>
</template>

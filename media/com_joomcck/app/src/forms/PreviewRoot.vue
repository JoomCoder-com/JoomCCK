<script setup lang="ts">
import PreviewForm from './PreviewForm.vue';
import type { FormState } from './state';

defineProps<{ shown: { form: FormState | null; turn: number } }>();
</script>

<template>
  <PreviewForm v-if="shown.form" :key="shown.turn" :form="shown.form" />
</template>

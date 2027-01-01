<script setup lang="ts">
import { computed, provide } from 'vue';
import BlockSlot from './BlockSlot.vue';
import { partFor } from './registry';
import { FORM, type FormState } from './state';
import type { PreviewSettings } from './types';

const { form } = defineProps<{ form: FormState }>();
const page = form.settings as PreviewSettings;
provide(FORM, form);
const part = (name: string) => computed(() => partFor(name, form.settings.parts[name]));
const summary = part('summary');
const buttons = part('buttons');
</script>

<template>
  <h1 v-if="page.title" class="jcck-title jcck-preview-title">{{ page.title }}</h1>
  <!-- eslint-disable-next-line vue/no-v-html -- PHP cleaned it -->
  <div v-if="page.note" class="jcck-form-note" v-html="page.note" />
  <component :is="summary" :general="form.general.value" />
  <component :is="buttons" v-if="page.place === 'above' || page.place === 'both'" cancel="#" :buttons="page.buttons" />
  <BlockSlot v-for="(block, i) in form.blocks" :key="block.key ?? block.path ?? i" :block="block" :placed="[]" />
  <component :is="buttons" v-if="page.place !== 'above'" cancel="#" :buttons="page.buttons" />
</template>

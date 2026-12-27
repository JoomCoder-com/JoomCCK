<script setup lang="ts">
import { computed, provide } from 'vue';
import BlockSlot from './BlockSlot.vue';
import { partFor } from './registry';
import { FORM, type FormState } from './state';

const { form } = defineProps<{ form: FormState }>();
provide(FORM, form);
const part = (name: string) => computed(() => partFor(name, form.settings.parts[name]));
const summary = part('summary');
const buttons = part('buttons');
</script>

<template>
  <component :is="summary" :general="form.general.value" />
  <BlockSlot v-for="(block, i) in form.blocks" :key="block.key ?? block.path ?? i" :block="block" :placed="[]" />
  <component :is="buttons" cancel="#" />
</template>

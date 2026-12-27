<script setup lang="ts">
// What is asked. It is drawn again when the server sends the settings anew.
import { provide } from 'vue';
import BlockSlot from '../forms/BlockSlot.vue';
import SummaryPart from '../forms/parts/SummaryPart.vue';
import { FORM, type FormState } from '../forms/state';

const { form } = defineProps<{ form: FormState }>();
provide(FORM, form);
</script>

<template>
  <SummaryPart :general="form.general.value" />
  <BlockSlot v-for="(block, i) in form.blocks" :id="form.id(`box-${i}`)" :key="block.path ?? i" :block="block" :placed="[]" />
</template>

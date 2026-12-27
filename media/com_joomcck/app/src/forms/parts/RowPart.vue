<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{ widths?: string }>();
/** "2-1": the first one is twice as wide. */
const columns = computed(() => (/^[1-9](-[1-9])+$/.test(props.widths ?? '')
  ? { '--jcck-row': props.widths!.split('-').map((width) => `minmax(0, ${width}fr)`).join(' ') }
  : undefined));
</script>

<template>
  <div class="jcck-form-row" :class="{ 'jcck-form-row-widths': columns }" :style="columns"><slot /></div>
</template>

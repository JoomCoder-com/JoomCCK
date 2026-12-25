<script setup lang="ts">
import { computed } from 'vue';
import { t } from '../lib/api';

const props = defineProps<{ state: number }>();
const look = computed(() => {
  if (props.state === 1) return ['STATE_PUBLISHED', 'jcck:bg-emerald-100 jcck:text-emerald-900 jcck:dark:bg-emerald-950 jcck:dark:text-emerald-200'];
  if (props.state === -2) return ['STATE_TRASHED', 'jcck:bg-rose-100 jcck:text-rose-900 jcck:dark:bg-rose-950 jcck:dark:text-rose-200'];
  if (props.state === 2) return ['STATE_ARCHIVED', 'jcck:bg-slate-200 jcck:text-slate-900 jcck:dark:bg-slate-800 jcck:dark:text-slate-200'];

  return ['STATE_UNPUBLISHED', 'jcck:bg-amber-100 jcck:text-amber-900 jcck:dark:bg-amber-950 jcck:dark:text-amber-200'];
});
</script>

<template>
  <span class="jcck:rounded-full jcck:px-2 jcck:py-0.5 jcck:text-xs jcck:font-medium jcck:whitespace-nowrap" :class="look[1]">{{ t(look[0]) }}</span>
</template>

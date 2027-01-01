<script setup lang="ts">
// Previous and next, with what is shown now. Nothing when everything is on one page.
import { t } from '../lib/api';

defineProps<{ start: number; size: number; total: number }>();
const emit = defineEmits<{ go: [start: number] }>();
</script>

<template>
  <div v-if="total > size" class="jcck:mt-4 jcck:flex jcck:items-center jcck:gap-3">
    <button type="button" class="jcck-btn" :disabled="start === 0" @click="emit('go', start - size)">{{ t('PREVIOUS') }}</button>
    <span class="jcck:text-sm">{{ t('RANGE', start + 1, Math.min(start + size, total), total) }}</span>
    <button type="button" class="jcck-btn" :disabled="start + size >= total" @click="emit('go', start + size)">{{ t('NEXT') }}</button>
  </div>
</template>

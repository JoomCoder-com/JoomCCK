<script setup lang="ts">
// What can be done with the chosen rows. Deleting is asked about first.
import { t } from '../lib/api';

defineProps<{ count: number; busy: boolean; ask: string }>();
const asking = defineModel<boolean>('asking', { required: true });
const emit = defineEmits<{ delete: []; cancel: [] }>();
</script>

<template>
  <section v-if="count" class="jcck-panel" :aria-label="t('N_CHOSEN', count)">
    <div class="jcck:flex jcck:flex-wrap jcck:items-center jcck:gap-2">
      <span class="jcck:grow">{{ asking ? ask : t('N_CHOSEN', count) }}</span>
      <slot v-if="!asking" />
      <button v-if="!asking" type="button" class="jcck-btn" :disabled="busy" @click="asking = true">{{ t('DELETE') }}</button>
      <button v-else type="button" class="jcck-btn jcck-btn-primary" :disabled="busy" @click="emit('delete')">{{ t('DELETE') }}</button>
      <button type="button" class="jcck-btn" @click="emit('cancel')">{{ t(asking ? 'KEEP' : 'CANCEL') }}</button>
    </div>
  </section>
</template>

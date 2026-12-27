<script setup lang="ts">
import { useTemplateRef, watch } from 'vue';
import { useRouter } from 'vue-router';
import { t } from '../lib/api';
import { arrived, leaving } from '../lib/unsaved';

const dialog = useTemplateRef<HTMLDialogElement>('dialog');
useRouter().afterEach(arrived);
watch(leaving, (answer) => { if (answer) dialog.value?.showModal(); else dialog.value?.close(); }, { flush: 'post' });
</script>

<template>
  <dialog ref="dialog" class="jcck-dialog" aria-labelledby="jcck-leave" @cancel.prevent="leaving?.(false)">
    <p id="jcck-leave" class="jcck:mt-0">{{ t('LEAVE_ASK') }}</p>
    <div class="jcck:flex jcck:flex-wrap jcck:gap-2">
      <button type="button" class="jcck-btn jcck-btn-primary" @click="leaving?.(false)">{{ t('STAY') }}</button>
      <button type="button" class="jcck-btn" @click="leaving?.(true)">{{ t('LEAVE') }}</button>
    </div>
  </dialog>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { useForm } from '../state';
import type { FoundDraft } from '../types';

const props = defineProps<{ found: FoundDraft; drop: () => Promise<void> }>();
const form = useForm();
const isBusy = ref(false);

async function drop(): Promise<void> {
  if (isBusy.value) return;
  isBusy.value = true;
  await props.drop();
  isBusy.value = false;
}
</script>

<template>
  <div class="jcck-draft">
    <p>{{ found.text }}</p>
    <div class="jcck-actions">
      <a v-if="!found.isOpen" class="jcck-button jcck-button-primary" :href="found.go">{{ form.text('draftGo') }}</a>
      <button class="jcck-button" type="button" :aria-disabled="isBusy || undefined" @click="drop">{{ form.text(found.isNew ? 'draftAgain' : 'draftDrop') }}</button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { useForm } from '../state';
import type { FormButton } from '../types';

const props = defineProps<{ cancel: string; preview?: (() => Promise<void>) | null; buttons?: FormButton[]; send?: (then: string) => void }>();
const form = useForm();
const steps = computed(() => form.steps.value);
/** With steps, people save after the last one; in a record that exists, everywhere. */
const canSave = computed(() => !steps.value?.next || steps.value.isFree);
const shown = computed(() => (props.buttons ?? ['save', 'cancel'].map((is) => ({ is, text: '' }))).filter(({ is }) => is === 'cancel' || canSave.value));
const main = computed(() => shown.value.find(({ is }) => isSaving(is)));
const isSaving = (is: string): boolean => ['save', 'stay', 'another'].includes(is);
const textOf = ({ is, text }: FormButton): string => text || form.text(is);
</script>

<template>
  <div class="jcck-actions">
    <button v-if="steps?.back" class="jcck-button" type="button" @click="steps.back()">{{ form.text('back') }}</button>
    <!-- As the button that sends the form it also works with Enter; the form then goes to the next step. -->
    <button v-if="!canSave" key="next" class="jcck-button jcck-button-primary" type="submit">{{ form.text('next') }}</button>
    <button v-else-if="steps?.next" key="go" class="jcck-button" type="button" @click="steps.next()">{{ form.text('next') }}</button>
    <template v-for="button in shown" :key="button.is">
      <a v-if="button.is === 'cancel'" class="jcck-button" :href="cancel">{{ textOf(button) }}</a>
      <button v-else-if="button.is === 'preview'" class="jcck-button" type="button" :aria-disabled="form.isBusy.value || undefined" @click="preview?.()">{{ textOf(button) }}</button>
      <!-- Enter presses the first button that sends the form, and nobody means a copy with it. -->
      <button
        v-else class="jcck-button" :class="{ 'jcck-button-primary': button === main }" :type="isSaving(button.is) ? 'submit' : 'button'" :value="button.is"
        :aria-disabled="form.isBusy.value || undefined" @click="isSaving(button.is) || send?.(button.is)"
      >{{ form.isBusy.value && button === main ? form.text('busy') : textOf(button) }}</button>
    </template>
  </div>
</template>

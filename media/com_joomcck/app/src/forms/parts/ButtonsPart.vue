<script setup lang="ts">
import { computed } from 'vue';
import { useForm } from '../state';

defineProps<{ cancel: string; preview?: (() => Promise<void>) | null }>();
const form = useForm();
const steps = computed(() => form.steps.value);
/** With steps, people save after the last one; in a record that exists, everywhere. */
const canSave = computed(() => !steps.value?.next || steps.value.isFree);
</script>

<template>
  <div class="jcck-actions">
    <button v-if="steps?.back" class="jcck-button" type="button" @click="steps.back()">{{ form.text('back') }}</button>
    <!-- As the button that sends the form it also works with Enter; the form then goes to the next step. -->
    <button v-if="!canSave" key="next" class="jcck-button jcck-button-primary" type="submit">{{ form.text('next') }}</button>
    <button v-else-if="steps?.next" key="go" class="jcck-button" type="button" @click="steps.next()">{{ form.text('next') }}</button>
    <button v-if="canSave" key="save" class="jcck-button jcck-button-primary" type="submit" :aria-disabled="form.isBusy.value || undefined">{{ form.text(form.isBusy.value ? 'busy' : 'save') }}</button>
    <button v-if="canSave && preview" key="preview" class="jcck-button" type="button" :aria-disabled="form.isBusy.value || undefined" @click="preview()">{{ form.text('preview') }}</button>
    <a v-if="cancel" class="jcck-button" :href="cancel">{{ form.text('cancel') }}</a>
  </div>
</template>

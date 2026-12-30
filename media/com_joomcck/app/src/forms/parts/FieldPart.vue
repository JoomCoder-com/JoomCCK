<script setup lang="ts">
import { computed } from 'vue';
import ControlSlot from '../ControlSlot.vue';
import { lookOf, useField } from '../field';
import LanguageTexts from '../LanguageTexts.vue';
import type { InputSchema } from '../types';

const props = defineProps<{ path: string; input: InputSchema }>();
const { form, id, errors, required, locked, marked, group, shown, attrs } = useField(props);
const role = computed(() => (props.input.is === 'choice' && !props.input.multiple && lookOf(props.input) !== 'search' ? 'radiogroup' : 'group'));
</script>

<template>
  <div class="jcck-input" :class="[`jcck-input-${input.is}`, { 'jcck-input-wrong': errors.length, 'jcck-input-locked': locked }]" :data-jcck-path="path" :hidden="!shown">
    <component :is="group ? 'span' : 'label'" :id="`${id}-label`" class="jcck-label" :for="group ? undefined : id">
      {{ input.label }} <small v-if="marked" class="jcck-required">{{ form.text('required') }}</small>
      <small v-if="locked" class="jcck-locked">{{ form.text('locked') }}</small>
    </component>
    <div
      class="jcck-answer" :role="group ? role : undefined" :aria-labelledby="group ? `${id}-label` : undefined"
      :aria-describedby="group ? attrs['aria-describedby'] : undefined" :aria-required="group && role === 'radiogroup' && required ? 'true' : undefined"
    >
      <p v-if="input.help" :id="`${id}-help`" class="jcck-help">{{ input.help }}</p>
      <ControlSlot :path="path" :input="input" />
      <p v-if="errors.length" :id="`${id}-error`" class="jcck-error"><span v-for="error in errors" :key="error">{{ error }}</span></p>
      <LanguageTexts v-if="input.languages" :path="path" :input="input" />
    </div>
  </div>
</template>

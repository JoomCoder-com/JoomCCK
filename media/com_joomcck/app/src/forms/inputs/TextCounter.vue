<script setup lang="ts">
// Says how much room is left, once most of it is used. Typing on is possible: a text that is cut off tells nobody.
import { computed } from 'vue';
import { limitOf } from '../rules';
import { useForm } from '../state';
import type { InputSchema } from '../types';

const props = defineProps<{ input: InputSchema; value?: unknown }>();
const form = useForm();
const left = computed(() => {
  const most = limitOf(props.input, 'max_length');
  const used = [...String(props.value ?? '')].length;
  return most !== null && used > most * 0.8 ? most - used : null;
});
</script>

<template>
  <small v-if="left !== null" class="jcck-counter" :class="{ 'jcck-counter-over': left < 0 }" aria-hidden="true">{{ form.text('letters', left) }}</small>
</template>

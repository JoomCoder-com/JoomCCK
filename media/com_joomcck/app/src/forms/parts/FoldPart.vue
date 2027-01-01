<script setup lang="ts">
import { ref } from 'vue';
import { useForm } from '../state';

const props = defineProps<{ title?: string; icon?: string; open?: boolean | number; paths?: string[] }>();
const form = useForm();
const isOpen = ref(Boolean(props.open));
form.onReveal((path) => { if (props.paths?.includes(path)) isOpen.value = true; });
</script>

<template>
  <details class="jcck-form-fold" :open="isOpen" @toggle="isOpen = ($event.target as HTMLDetailsElement).open">
    <summary><span v-if="icon" :class="`jcck-icon fa fa-${icon}`" aria-hidden="true" /> {{ title || form.text('parts') }}</summary>
    <div class="jcck-form-page"><slot /></div>
  </details>
</template>

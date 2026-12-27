<script setup lang="ts">
import { useForm } from '../state';

defineProps<{ title?: string; text?: string; /** Cleaned by the server */ html?: string }>();
const { heading } = useForm();
</script>

<template>
  <div class="jcck-form-text">
    <component :is="heading" v-if="title" class="jcck-form-title">{{ title }}</component>
    <p v-if="text">{{ text }}</p>
    <div v-if="html" v-html="html" />
    <slot />
  </div>
</template>

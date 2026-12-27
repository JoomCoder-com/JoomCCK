<script setup lang="ts">
import { useForm } from '../state';

defineProps<{ title?: string }>();
const { heading } = useForm();
</script>

<template>
  <section class="jcck-form-box">
    <component :is="heading" v-if="title" class="jcck-form-title">{{ title }}</component>
    <slot />
  </section>
</template>

<script setup lang="ts">
import { useForm } from '../state';

defineProps<{ title?: string; icon?: string }>();
const { heading } = useForm();
</script>

<template>
  <section class="jcck-form-box">
    <component :is="heading" v-if="title" class="jcck-form-title"><span v-if="icon" :class="`jcck-icon fa fa-${icon}`" aria-hidden="true" /> {{ title }}</component>
    <slot />
  </section>
</template>

<script setup lang="ts">
defineProps<{ title?: string }>();
</script>

<template>
  <section class="jcck-form-box">
    <h2 v-if="title" class="jcck-form-title">{{ title }}</h2>
    <slot />
  </section>
</template>

<script setup lang="ts">
defineProps<{ title?: string; text?: string }>();
</script>

<template>
  <div class="jcck-form-text">
    <h2 v-if="title" class="jcck-form-title">{{ title }}</h2>
    <p v-if="text">{{ text }}</p>
    <slot />
  </div>
</template>

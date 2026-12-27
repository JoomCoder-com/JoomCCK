<script setup lang="ts">
defineProps<{ src?: string; alt?: string }>();
</script>

<template>
  <img v-if="src" class="jcck-form-picture" :src="src" :alt="alt ?? ''" loading="lazy">
</template>

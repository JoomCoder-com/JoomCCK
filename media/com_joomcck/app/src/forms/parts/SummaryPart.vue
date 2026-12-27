<script setup lang="ts">
import { computed } from 'vue';
import { focusOn } from '../send';
import { useForm } from '../state';

defineProps<{ general: string[] }>();
const form = useForm();

/** The questions with a message, in the order of the form, as links to them. */
const wrong = computed(() => Object.entries(form.inputs).flatMap(([name, input]) => (!form.isAsked(name) ? [] : Object.keys(form.errors)
  .filter((path) => path === name || path.startsWith(`${name}.`))
  .map((path) => ({ path, label: [input.label ?? name, input.inputs?.[path.split('.').pop()!]?.label].filter(Boolean).join(': ') })))));

</script>

<template>
  <div v-if="form.isRefused.value && (general.length || wrong.length)" class="jcck-form-errors" tabindex="-1">
    <p v-for="text in general" :key="text">{{ text }}</p>
    <template v-if="wrong.length">
      <p>{{ form.text('wrong') }}</p>
      <ul><li v-for="{ path, label } in wrong" :key="path"><a :href="`#${form.id(path)}`" @click.prevent="focusOn(form, path)">{{ label }}</a></li></ul>
    </template>
  </div>
</template>

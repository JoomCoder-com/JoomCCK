<script setup lang="ts">
import { computed, nextTick, onScopeDispose, ref, useTemplateRef, watchEffect } from 'vue';
import { usePages } from '../pages';
import { focusOn } from '../send';
import type { FormPage } from '../types';

const props = defineProps<{ pages: FormPage[]; title?: string; free?: boolean }>();
const { form, current, there, position, go, isWrong } = usePages(props);
const titles = useTemplateRef<HTMLElement[]>('titles');
/** How far people have come: they can go back to these. */
const farthest = ref(0);
const isOpen = (page: number): boolean => props.free || page <= farthest.value;
const step = computed(() => form.text('step', position.value + 1, there.value.length));

async function show(page: number): Promise<void> {
  go(page);
  farthest.value = Math.max(farthest.value, page);
  await nextTick();

  const title = titles.value?.find((element) => element.dataset.page === String(page));
  title?.focus({ preventScroll: true });
  form.element.scrollIntoView({ block: 'nearest', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
}

async function next(): Promise<void> {
  const { paths } = props.pages[current.value];

  if (!props.free && !form.checkThese(paths)) {
    const wrong = Object.keys(form.errors).find((path) => paths.includes(form.questionOf(path)));
    if (wrong !== undefined) await focusOn(form, wrong);
    return;
  }
  await show(there.value[position.value + 1]);
}

// The buttons of the form go through the steps, and save after the last one.
watchEffect(() => {
  form.steps.value = {
    back: position.value > 0 ? () => void show(there.value[position.value - 1]) : null,
    next: position.value < there.value.length - 1 ? () => void next() : null,
    isFree: props.free === true,
  };
});
onScopeDispose(() => { form.steps.value = null; });
</script>

<template>
  <div class="jcck-form-steps">
    <ol class="jcck-steps" :aria-label="title || form.text('parts')">
      <li v-for="(i, place) in there" :key="i" :class="{ 'jcck-steps-done': place < position }" :aria-current="i === current ? 'step' : undefined">
        <button v-if="isOpen(i)" type="button" @click="show(i)">{{ pages[i].title }}</button>
        <span v-else>{{ pages[i].title }}</span>
        <span v-if="isWrong(i)" class="jcck-wrong-mark"><span class="jcck-unseen">{{ form.text('wrongIn') }}</span></span>
      </li>
    </ol>
    <section v-for="(page, i) in pages" :key="i" :hidden="i !== current" class="jcck-form-page">
      <component :is="form.heading" ref="titles" class="jcck-form-title" tabindex="-1" :data-page="i">
        <span v-if="page.icon" :class="`jcck-icon fa fa-${page.icon}`" aria-hidden="true" /> {{ page.title }} <small class="jcck-steps-place">{{ step }}</small>
      </component>
      <slot :name="`page-${i}`" />
    </section>
  </div>
</template>

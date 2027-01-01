<script setup lang="ts">
import { computed, nextTick, useId, useTemplateRef, watch } from 'vue';
import { usePages } from '../pages';
import type { FormPage } from '../types';

const props = defineProps<{ pages: FormPage[]; title?: string }>();
const { form, current, there, go, isWrong } = usePages(props);
const name = useId();
const id = (kind: string, page: number): string => form.id(`${name}-${kind}-${page}`);
const tabs = useTemplateRef<HTMLElement[]>('tabs');
const isRtl = computed(() => getComputedStyle(form.element).direction === 'rtl');

/** With the arrow keys, the page of a tab opens as soon as people get to it. */
function move(event: KeyboardEvent): void {
  const pages = there.value;
  const at = pages.indexOf(current.value);
  const steps: Record<string, number> = { ArrowRight: isRtl.value ? -1 : 1, ArrowLeft: isRtl.value ? 1 : -1, Home: -at, End: pages.length - 1 - at };
  if (!(event.key in steps)) return;

  event.preventDefault();
  go(pages[(at + steps[event.key] + pages.length) % pages.length]);
  void nextTick(() => tabs.value?.find((tab) => tab.tabIndex === 0)?.focus());
}

watch(current, () => nextTick(() => tabs.value?.find((tab) => tab.tabIndex === 0)?.scrollIntoView({ block: 'nearest', inline: 'nearest' })));
</script>

<template>
  <div class="jcck-form-tabs">
    <div class="jcck-tabs" role="tablist" :aria-label="title || form.text('parts')" @keydown="move">
      <button
        v-for="(page, i) in pages" v-show="page.isShown" :id="id('tab', i)" :key="i" ref="tabs" type="button" role="tab"
        :aria-selected="i === current" :tabindex="i === current ? 0 : -1" @click="go(i)"
      >
        <span v-if="page.icon" :class="`jcck-icon fa fa-${page.icon}`" aria-hidden="true" /> {{ page.title }} <span v-if="isWrong(i)" class="jcck-wrong-mark"><span class="jcck-unseen">{{ form.text('wrongIn') }}</span></span>
      </button>
    </div>
    <!-- What the browser finds on the page can be in a tab that is closed: it opens by itself. -->
    <div
      v-for="(_, i) in pages" :key="i" role="tabpanel" :aria-labelledby="id('tab', i)"
      :hidden="(i === current ? false : 'until-found') as boolean" @beforematch="go(i)"
    >
      <div class="jcck-form-page"><slot :name="`page-${i}`" /></div>
    </div>
  </div>
</template>

<script setup lang="ts">
// A block with what is in it. Questions that have a place of their own on the page are left out here.
import { computed } from 'vue';
import { partFor } from './registry';
import { useForm } from './state';
import type { BlockSchema, FormPage } from './types';

const props = defineProps<{ block: BlockSchema; placed: string[] }>();
const form = useForm();

const isInput = computed(() => props.block.is === 'input');
const input = computed(() => form.inputs[props.block.path ?? '']);
const part = computed(() => partFor(isInput.value ? 'field' : props.block.is, form.settings.parts[isInput.value ? 'field' : props.block.is]));

const isPlaced = (path = ''): boolean => props.placed.includes(path) || form.inputs[path]?.is === 'hidden';
/** A box around nothing is not shown. */
const hasContent = (block: BlockSchema): boolean => {
  if (block.is === 'input') return !isPlaced(block.path) && form.shown.value[block.path!];
  return form.isMet(block.when) && (block.blocks === undefined || block.blocks.some(hasContent));
};
const pathsIn = (block: BlockSchema): string[] => [...(block.path ? [block.path] : []), ...(block.blocks ?? []).flatMap(pathsIn)];
const isShown = computed(() => hasContent(props.block));
// A hidden question stays on the page, so that its editor or upload goes on when it comes back.
const isHere = computed(() => !isInput.value || !isPlaced(props.block.path));

/** Tabs and steps say more about what is in them, and a part that opens which questions it hides. */
const pages = computed<FormPage[] | undefined>(() => (['tabs', 'steps'].includes(props.block.is) || props.block.blocks?.[0]?.is === 'page'
  ? (props.block.blocks ?? []).map((page) => ({ title: String(page.props?.title ?? ''), icon: String(page.props?.icon ?? ''), isShown: hasContent(page), paths: pathsIn(page) }))
  : undefined));
const more = computed(() => ({ ...(pages.value && { pages: pages.value }), ...(props.block.is === 'fold' && { paths: pathsIn(props.block) }) }));
</script>

<template>
  <component :is="part" v-if="isInput && isHere" :path="block.path" :input="input" :data-jcck-key="block.key" />
  <component :is="part" v-else-if="pages" v-show="isShown" v-bind="{ ...block.props, ...more }" :data-jcck-key="block.key">
    <template v-for="(page, i) in block.blocks" :key="i" #[`page-${i}`]>
      <BlockSlot v-for="(child, j) in page.blocks ?? []" :key="child.key ?? child.path ?? j" :block="child" :placed="placed" />
    </template>
  </component>
  <component :is="part" v-else-if="!isInput" v-show="isShown" v-bind="{ ...block.props, ...more }" :data-jcck-key="block.key">
    <BlockSlot v-for="(child, i) in block.blocks ?? []" :key="child.key ?? child.path ?? i" :block="child" :placed="placed" />
  </component>
</template>

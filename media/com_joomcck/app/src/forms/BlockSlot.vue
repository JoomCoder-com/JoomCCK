<script setup lang="ts">
// A block with what is in it. Questions that have a place of their own on the page are left out here.
import { computed } from 'vue';
import { partFor } from './registry';
import { useForm } from './state';
import type { BlockSchema } from './types';

const props = defineProps<{ block: BlockSchema; placed: string[] }>();
const form = useForm();

const isInput = computed(() => props.block.is === 'input');
const input = computed(() => form.inputs[props.block.path ?? '']);
const part = computed(() => partFor(isInput.value ? 'field' : props.block.is, form.settings.parts[isInput.value ? 'field' : props.block.is]));

/** A box around nothing is not shown. */
const hasContent = (block: BlockSchema): boolean => {
  if (block.is === 'input') return !props.placed.includes(block.path!) && form.inputs[block.path!].is !== 'hidden' && form.shown.value[block.path!];
  return form.isMet(block.when) && (block.blocks === undefined || block.blocks.some(hasContent));
};
const isShown = computed(() => hasContent(props.block));
// A hidden question stays on the page, so that its editor or upload goes on when it comes back.
const isHere = computed(() => !isInput.value || (input.value.is !== 'hidden' && !props.placed.includes(props.block.path!)));
</script>

<template>
  <component :is="part" v-if="isInput && isHere" :path="block.path" :input="input" />
  <component :is="part" v-else-if="!isInput" v-show="isShown" v-bind="block.props">
    <BlockSlot v-for="(child, i) in block.blocks ?? []" :key="child.path ?? i" :block="child" :placed="placed" />
  </component>
</template>

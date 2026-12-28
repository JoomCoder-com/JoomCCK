<script setup lang="ts">
// The parts of a form, inside each other as they are in the form.
import { computed } from 'vue';
import { t } from '../lib/api';
import type { Part } from './arrangement';
import { useBuilder } from './context';
import PartSettings from './PartSettings.vue';

const { inside = '', blocks } = defineProps<{ blocks: Part[]; inside?: string }>();
const builder = useBuilder();

const rows = computed(() => blocks.map((part) => {
  const question = part.path ? builder.questions[part.path] : undefined;
  const change = part.path ? builder.form.value.inputs[part.path] : undefined;
  const required = change?.required ?? 'same';

  return {
    part,
    name: builder.nameOf(part),
    icon: question?.icon ?? builder.kinds[part.is]?.icon ?? 'triangle-exclamation',
    holds: builder.holds(part),
    isRequired: question !== undefined && (question.isAlways || required === '1' || (required === 'same' && question.isRequired)),
    isOpen: builder.chosen.value === part.key,
    hasError: Object.keys(builder.errors.value).some((path) => path.startsWith(`${part.key}.`)),
    hints: [
      ...(part.when || change?.when ? [t('DEPENDS')] : []),
      ...(change?.lock ? [t('LOCKED')] : []),
      ...(change?.fill?.length ? [t('FILLS_IN')] : []),
      ...(question && !question.isOn ? [t('IS_OFF')] : []),
      ...(!question && !builder.kinds[part.is] ? [t('PART_UNKNOWN')] : []),
    ],
  };
}));

function keys(event: KeyboardEvent, key: string): void {
  const way = { ArrowUp: -1, ArrowDown: 1 }[event.key] as -1 | 1 | undefined;
  if (!way) return;
  event.preventDefault();
  builder.move(key, way);
}
</script>

<template>
  <ul class="jcck-parts" :class="{ 'jcck-parts-inside': inside }" :data-inside="inside || undefined">
    <li
      v-for="{ part, name, icon, holds, isRequired, isOpen, hasError, hints } in rows" :key="part.key" :data-part="part.key" class="jcck-part"
      :class="{ 'jcck-part-holds': holds, 'jcck-part-open': isOpen, 'jcck-part-wrong': hasError, 'jcck-part-dragged': builder.dragged.value === part.key }"
    >
      <div class="jcck-part-row">
        <button type="button" class="jcck-part-handle" :aria-label="t('MOVE_X', name)" aria-describedby="jcck-move-help" @pointerdown="builder.start($event, part.key)" @keydown="keys($event, part.key)">
          <svg viewBox="0 0 10 16" width="10" height="16" fill="currentColor" aria-hidden="true"><path d="M1 1h3v3H1zM6 1h3v3H6zM1 6.5h3v3H1zM6 6.5h3v3H6zM1 12h3v3H1zM6 12h3v3H6z" /></svg>
        </button>
        <button type="button" class="jcck-part-name" :aria-expanded="isOpen" @click="builder.choose(isOpen ? '' : part.key)">
          <span class="jcck:flex jcck:gap-2">
            <span :class="`fa fa-${icon}`" class="jcck-part-icon" aria-hidden="true" />
            <span>{{ name }}<span v-if="isRequired" class="jcck:text-rose-700 jcck:dark:text-rose-300" aria-hidden="true"> *</span></span>
          </span>
          <small v-for="hint in hints" :key="hint">{{ hint }}</small>
          <small v-if="hasError" class="jcck-part-error">{{ t('LOOK_HERE') }}</small>
        </button>
        <span class="jcck-part-moves">
          <button type="button" class="jcck-icon-btn" data-way="-1" :aria-disabled="!builder.canMove(part.key, -1) || undefined" :aria-label="t('MOVE_UP', name)" @click="builder.move(part.key, -1)">&uarr;</button>
          <button type="button" class="jcck-icon-btn" data-way="1" :aria-disabled="!builder.canMove(part.key, 1) || undefined" :aria-label="t('MOVE_DOWN', name)" @click="builder.move(part.key, 1)">&darr;</button>
        </span>
      </div>
      <PartSettings v-if="isOpen" :key="`${part.key}-${builder.turn.value}`" :part="part" />
      <template v-if="holds">
        <PartList :blocks="part.blocks ?? []" :inside="part.key" />
        <button v-if="holds === 'pages'" type="button" class="jcck-part-add" @click="builder.addPage(part.key)">+ {{ t(part.is === 'steps' ? 'ADD_STEP' : 'ADD_TAB') }}</button>
      </template>
    </li>
    <li v-if="inside && !rows.length" class="jcck-part-empty">{{ t('NOTHING_IN_IT') }}</li>
  </ul>
</template>

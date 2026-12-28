<script setup lang="ts">
// Rules that each have a condition: what a question is filled in with, or which of its choices are offered.
import { computed, nextTick, useTemplateRef } from 'vue';
import type { Condition } from '../forms/types';
import { t } from '../lib/api';
import type { AnswerRule, Question } from './arrangement';
import ConditionEditor from './ConditionEditor.vue';

const props = defineProps<{ id: string; kind: 'fill' | 'only'; question: Question; rules: AnswerRule[]; questions: Question[]; errors: (name: string) => string[] }>();
const emit = defineEmits<{ change: [rules: AnswerRule[]] }>();
const box = useTemplateRef<HTMLElement>('box');

const isText = computed(() => props.kind === 'fill' && props.question.fillsWith === 'text');
const isOne = computed(() => props.kind === 'fill' && !isText.value && !props.question.isMultiple);
const choices = computed(() => props.question.choices.filter(({ value }) => value !== ''));
const sources = computed(() => props.questions.filter(({ hasText }) => hasText));
const chosen = ({ value }: AnswerRule): string[] => (Array.isArray(value) ? value : value ? [value] : []);

const replace = (index: number, change: Partial<AnswerRule>): void => emit('change', props.rules.map((rule, i) => (i === index ? { ...rule, ...change } : rule)));
const setWhen = (index: number, when: Condition | null): void => replace(index, { when });

function tick(index: number, value: string, isOn: boolean): void {
  const now = chosen(props.rules[index]!);
  replace(index, { value: choices.value.map((option) => option.value).filter((one) => (one === value ? isOn : now.includes(one))) });
}

/** Puts an answer where the caret is, and leaves the caret behind it. */
async function insert(index: number, event: Event): Promise<void> {
  const menu = event.target as HTMLSelectElement;
  const field = box.value?.querySelector<HTMLTextAreaElement>(`#${CSS.escape(`${props.id}-${index}`)}`);
  if (!field || !menu.value) return;

  const word = `{${menu.value}}`;
  const at = field.selectionStart;
  menu.value = '';
  replace(index, { value: field.value.slice(0, at) + word + field.value.slice(field.selectionEnd) });
  await nextTick();
  field.focus();
  field.setSelectionRange(at + word.length, at + word.length);
}

async function add(): Promise<void> {
  emit('change', [...props.rules, { value: isText.value || isOne.value ? '' : [], when: null }]);
  await nextTick();
  box.value?.querySelector<HTMLElement>(':scope > ul > li:last-child :is(textarea, select, input)')?.focus();
}

async function drop(index: number): Promise<void> {
  emit('change', props.rules.filter((_rule, i) => i !== index));
  await nextTick();
  box.value?.querySelector<HTMLElement>(':scope > .jcck-rule-add')?.focus();
}
</script>

<template>
  <fieldset ref="box" class="jcck-rules" :aria-describedby="rules.length ? `${id}-help` : undefined">
    <legend v-if="rules.length" class="jcck-label">{{ t(kind === 'fill' ? 'FILL' : 'OFFER') }}</legend>
    <p v-if="rules.length" :id="`${id}-help`" class="jcck-help jcck:mt-0! jcck:mb-2!">{{ t(kind === 'fill' ? 'FILL_HELP' : 'OFFER_HELP') }}</p>
    <ul v-if="rules.length" class="jcck-answer-rules">
      <li v-for="(rule, i) in rules" :key="i">
        <div class="jcck-answer-rule">
          <template v-if="isText">
            <textarea :id="`${id}-${i}`" class="jcck-control" rows="1" :aria-label="t('FILL')" :value="String(rule.value)" @input="replace(i, { value: ($event.target as HTMLTextAreaElement).value })" />
            <select v-if="sources.length" class="jcck-control" :aria-label="t('INSERT_ANSWER')" @change="insert(i, $event)">
              <option value="">+ {{ t('INSERT_ANSWER') }}</option>
              <option v-for="source in sources" :key="source.path" :value="source.path">{{ source.label }}</option>
            </select>
          </template>
          <select v-else-if="isOne" :id="`${id}-${i}`" class="jcck-control" :aria-label="t('FILL')" :value="chosen(rule)[0] ?? ''" @change="replace(i, { value: ($event.target as HTMLSelectElement).value })">
            <option v-if="!chosen(rule).length" value="">{{ t('CHOOSE') }}</option>
            <option v-for="option in choices" :key="option.value" :value="option.value">{{ '\u00a0\u00a0\u00a0'.repeat(option.level ?? 0) + option.text }}</option>
          </select>
          <div v-else class="jcck-rule-choices" role="group" :aria-label="t(kind === 'fill' ? 'FILL' : 'OFFER')">
            <label v-for="option in choices" :key="option.value" class="jcck-choice" :style="option.level ? { marginInlineStart: `${option.level * 1.25}rem` } : undefined">
              <input type="checkbox" :checked="chosen(rule).includes(option.value)" @change="tick(i, option.value, ($event.target as HTMLInputElement).checked)">
              <span>{{ option.text }}</span>
            </label>
          </div>
          <button type="button" class="jcck-icon-btn" :aria-label="t('REMOVE_RULE')" @click="drop(i)">&times;</button>
        </div>
        <p v-for="mistake in errors(`${kind}.${i}`)" :key="mistake" class="jcck-error">{{ mistake }}</p>
        <ConditionEditor :id="`${id}-${i}-when`" :label="t('WHEN')" :condition="rule.when ?? null" :questions="questions" :errors="errors(`${kind}.${i}.when`)" @change="setWhen(i, $event)" />
      </li>
    </ul>
    <button type="button" class="jcck-link-btn jcck-rule-add jcck:text-sm" @click="add">+ {{ t(`ADD_${kind === 'fill' ? 'FILL' : 'OFFER'}${rules.length ? '_RULE' : ''}`) }}</button>
  </fieldset>
</template>

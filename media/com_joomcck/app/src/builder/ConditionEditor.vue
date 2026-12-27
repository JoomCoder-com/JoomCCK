<script setup lang="ts">
// When something is shown or required: one or more comparisons, all of them or any.
import { computed, nextTick, useTemplateRef } from 'vue';
import type { Condition, Operator } from '../forms/types';
import { t } from '../lib/api';
import type { Question } from './arrangement';

type Rule = [Operator, string, string[]];

const props = defineProps<{ id: string; label: string; condition: Condition | null; questions: Question[]; errors: string[]; isNeeded?: boolean }>();
const emit = defineEmits<{ change: [condition: Condition | null] }>();
const box = useTemplateRef<HTMLElement>('box');

const isGroup = (condition: Condition): boolean => condition[0] === 'all' || condition[0] === 'any';
const joined = computed<'all' | 'any'>(() => (props.condition?.[0] === 'any' ? 'any' : 'all'));
const rules = computed<Rule[]>(() => {
  if (!props.condition) return [];
  return (isGroup(props.condition) ? props.condition.slice(1) : [props.condition]) as Rule[];
});
/** Rules inside rules can come from a file or a program. They work, but there is no place for them here. */
const isNested = computed(() => rules.value.some((rule) => isGroup(rule as Condition)));

const questionOf = (path: string): Question | undefined => props.questions.find((question) => question.path === path);
const operators = (path: string): Operator[] => ({
  choice: ['is', 'not', 'filled', 'blank'],
  number: ['is', 'not', 'above', 'below', 'filled', 'blank'],
  text: ['is', 'not', 'filled', 'blank'],
  any: ['filled', 'blank'],
} satisfies Record<Question['answers'], Operator[]>)[questionOf(path)?.answers ?? 'any'];
const hasValue = ([operator]: Rule): boolean => operator !== 'filled' && operator !== 'blank';

function set(next: Rule[], how = joined.value): void {
  emit('change', next.length ? [how, ...next] : null);
}

const replace = (index: number, rule: Rule): void => set(rules.value.map((old, i) => (i === index ? rule : old)));

function ask(index: number, path: string): void {
  replace(index, [operators(path)[0]!, path, []]);
}

async function add(): Promise<void> {
  const [first] = props.questions;
  if (!first) return;
  set([...rules.value, [operators(first.path)[0]!, first.path, []]]);
  await nextTick();
  box.value?.querySelector<HTMLElement>('li:last-child select')?.focus();
}

async function drop(index: number): Promise<void> {
  set(rules.value.filter((_rule, i) => i !== index));
  await nextTick();
  box.value?.querySelector<HTMLElement>('.jcck-rule-add')?.focus();
}

function tick(index: number, value: string, isOn: boolean): void {
  const [operator, path, values] = rules.value[index]!;
  replace(index, [operator, path, isOn ? [...values, value] : values.filter((one) => one !== value)]);
}
</script>

<template>
  <fieldset :id="id" ref="box" class="jcck-rules" :aria-describedby="errors.length ? `${id}-error` : undefined">
    <legend class="jcck-label">{{ label }}</legend>
    <template v-if="isNested">
      <p class="jcck-help jcck:mb-2!">{{ t('RULES_NESTED') }}</p>
      <button type="button" class="jcck-btn jcck-btn-small" @click="emit('change', null)">{{ t('REMOVE_RULES') }}</button>
    </template>
    <template v-else>
      <p v-if="!rules.length && !isNeeded" class="jcck-help jcck:mt-0! jcck:mb-2!">{{ t('ALWAYS') }}</p>
      <select v-if="rules.length > 1" class="jcck-control jcck:mb-2!" :aria-label="label" :value="joined" @change="set(rules, ($event.target as HTMLSelectElement).value as 'all' | 'any')">
        <option value="all">{{ t('RULES_ALL') }}</option>
        <option value="any">{{ t('RULES_ANY') }}</option>
      </select>
      <ul v-if="rules.length" class="jcck-rule-list">
        <li v-for="(rule, i) in rules" :key="i">
          <select class="jcck-control" :aria-label="t('RULE_QUESTION')" :value="rule[1]" @change="ask(i, ($event.target as HTMLSelectElement).value)">
            <option v-if="!questionOf(rule[1])" :value="rule[1]">{{ rule[1] }}</option>
            <option v-for="question in questions" :key="question.path" :value="question.path">{{ question.label }}</option>
          </select>
          <select class="jcck-control" :aria-label="t('RULE_HOW')" :value="rule[0]" @change="replace(i, [($event.target as HTMLSelectElement).value as Operator, rule[1], rule[2]])">
            <option v-for="operator in operators(rule[1])" :key="operator" :value="operator">{{ t(`RULE_${operator.toUpperCase()}`) }}</option>
          </select>
          <button type="button" class="jcck-icon-btn" :aria-label="t('REMOVE_RULE')" @click="drop(i)">&times;</button>
          <template v-if="hasValue(rule)">
            <div v-if="questionOf(rule[1])?.answers === 'choice'" class="jcck-rule-choices" role="group" :aria-label="t('RULE_VALUE')">
              <label v-for="option in questionOf(rule[1])!.choices.filter(({ value }) => value !== '')" :key="option.value" class="jcck-choice">
                <input type="checkbox" :checked="rule[2].includes(option.value)" @change="tick(i, option.value, ($event.target as HTMLInputElement).checked)">
                <span>{{ option.text }}</span>
              </label>
            </div>
            <input
              v-else class="jcck-control jcck-rule-value" :type="questionOf(rule[1])?.answers === 'number' ? 'number' : 'text'" step="any" :aria-label="t('RULE_VALUE')"
              :value="rule[2][0] ?? ''" @input="replace(i, [rule[0], rule[1], ($event.target as HTMLInputElement).value === '' ? [] : [($event.target as HTMLInputElement).value]])"
            >
          </template>
        </li>
      </ul>
      <button type="button" class="jcck-link-btn jcck-rule-add jcck:text-sm" @click="add">+ {{ t(rules.length ? 'ADD_RULE' : isNeeded ? 'ADD_FIRST_RULE' : 'ONLY_WHEN') }}</button>
    </template>
    <p v-if="errors.length" :id="`${id}-error`" class="jcck-error">{{ errors.join(' ') }}</p>
  </fieldset>
</template>
